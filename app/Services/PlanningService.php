<?php

namespace App\Services;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\RaciRole;
use App\Enums\RiskLevel;
use App\Models\PlanningBaseline;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\RaciEntry;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class PlanningService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function findBaseline(Project $project): ?PlanningBaseline
    {
        return PlanningBaseline::query()
            ->where('project_id', (string) $project->getKey())
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveScopeAndApproach(Project $project, array $data, User $actor, ?string $ipAddress = null): PlanningBaseline
    {
        $baseline = $this->guardEditableBaseline($project, 'No se puede modificar el alcance de un proyecto cerrado.');

        $wbsItems = $this->normalizeWbsItems($data['wbs_items'] ?? []);
        $approach = DevelopmentApproach::from((string) ($data['development_approach'] ?? DevelopmentApproach::Hibrido->value));
        $scopeStatement = trim((string) $data['scope_statement']);

        $payload = [
            'project_id' => (string) $project->getKey(),
            'version' => $baseline !== null ? $baseline->version : 1,
            'development_approach' => $approach->value,
            'tailoring_notes' => $this->nullableTrim($data['tailoring_notes'] ?? null),
            'scope_statement' => $scopeStatement,
            'wbs_items' => $wbsItems,
            'status' => BaselineStatus::Borrador->value,
        ];

        $saved = $this->upsertBaseline($baseline, $payload);

        $this->phaseEngineService->setDeliverableState(
            $project,
            'PLA-ENFOQUE',
            $scopeStatement !== '' && $wbsItems !== [],
            $actor,
            $ipAddress,
        );

        $this->auditLogService->record(
            action: 'planning_baseline.scope_saved',
            entityType: 'PlanningBaseline',
            entityId: (string) $saved->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $saved->project_id,
                'development_approach' => $saved->development_approach,
                'wbs_count' => count($wbsItems),
            ],
            ipAddress: $ipAddress,
        );

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveScheduleAndCost(Project $project, array $data, User $actor, ?string $ipAddress = null): PlanningBaseline
    {
        $baseline = $this->guardEditableBaseline($project, 'No se puede modificar el cronograma de un proyecto cerrado.');

        $milestones = $this->normalizeMilestones($data['schedule_milestones'] ?? []);
        $costBaseline = (float) ($data['cost_baseline'] ?? 0);

        $payload = [
            'project_id' => (string) $project->getKey(),
            'version' => $baseline !== null ? $baseline->version : 1,
            'planned_start_date' => $this->nullableTrim($data['planned_start_date'] ?? null),
            'planned_end_date' => $this->nullableTrim($data['planned_end_date'] ?? null),
            'schedule_milestones' => $milestones,
            'cost_baseline' => $costBaseline,
            'status' => BaselineStatus::Borrador->value,
        ];

        $saved = $this->upsertBaseline($baseline, $payload);

        $this->phaseEngineService->setDeliverableState(
            $project,
            'PLA-CRONOGRAMA',
            $milestones !== [] && $costBaseline > 0,
            $actor,
            $ipAddress,
        );

        $this->auditLogService->record(
            action: 'planning_baseline.schedule_saved',
            entityType: 'PlanningBaseline',
            entityId: (string) $saved->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $saved->project_id,
                'cost_baseline' => $saved->cost_baseline,
                'milestones_count' => count($milestones),
            ],
            ipAddress: $ipAddress,
        );

        return $saved;
    }

    public function approveBaseline(Project $project, string $approvalNotes, User $actor, ?string $ipAddress = null): PlanningBaseline
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden aprobar líneas base de un proyecto cerrado.');
        }

        $baseline = $this->findBaseline($project);

        if ($baseline === null || trim((string) $baseline->scope_statement) === '' || $baseline->wbs_items === []) {
            throw new DomainException('Debes completar el alcance y al menos un ítem de EDT/Backlog antes de aprobar.');
        }

        if ($baseline->schedule_milestones === [] || $baseline->cost_baseline <= 0) {
            throw new DomainException('Debes registrar al menos un hito y una línea base de presupuesto mayor a 0 antes de aprobar.');
        }

        $trimmedNotes = trim($approvalNotes);

        if ($trimmedNotes === '') {
            throw new DomainException('Las notas de aprobación de la línea base son obligatorias.');
        }

        $baseline->status = BaselineStatus::Aprobada->value;
        $baseline->approved_by_id = (string) $actor->getKey();
        $baseline->approved_by_name = $actor->name;
        $baseline->approved_at = now();
        $baseline->approval_notes = $trimmedNotes;
        $baseline->save();

        $this->auditLogService->record(
            action: 'planning_baseline.approved',
            entityType: 'PlanningBaseline',
            entityId: (string) $baseline->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $baseline->project_id,
                'version' => $baseline->version,
                'cost_baseline' => $baseline->cost_baseline,
                'status' => $baseline->status,
            ],
            ipAddress: $ipAddress,
        );

        return $baseline;
    }

    /**
     * @return Collection<int, ProjectRisk>
     */
    public function listRisks(Project $project): Collection
    {
        return ProjectRisk::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('severity_score')
            ->orderBy('code')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addRisk(Project $project, array $data, User $actor, ?string $ipAddress = null): ProjectRisk
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden registrar riesgos en un proyecto cerrado.');
        }

        $probability = RiskLevel::from((string) $data['probability']);
        $impact = RiskLevel::from((string) $data['impact']);
        $score = ProjectRisk::calculateSeverityScore($probability, $impact);
        $level = ProjectRisk::classifySeverity($score);

        /** @var ProjectRisk $risk */
        $risk = ProjectRisk::query()->create([
            'project_id' => (string) $project->getKey(),
            'code' => strtoupper(trim((string) $data['code'])),
            'title' => trim((string) $data['title']),
            'description' => $this->nullableTrim($data['description'] ?? null),
            'category' => trim((string) $data['category']),
            'probability' => $probability->value,
            'impact' => $impact->value,
            'severity_score' => $score,
            'severity_level' => $level,
            'response_strategy' => trim((string) $data['response_strategy']),
            'mitigation_plan' => trim((string) $data['mitigation_plan']),
            'owner' => trim((string) $data['owner']),
            'status' => 'identificado',
        ]);

        $this->syncRiskAndRaciDeliverable($project, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'risk.created',
            entityType: 'ProjectRisk',
            entityId: (string) $risk->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $risk->project_id,
                'code' => $risk->code,
                'severity_score' => $risk->severity_score,
                'severity_level' => $risk->severity_level,
            ],
            ipAddress: $ipAddress,
        );

        return $risk;
    }

    public function removeRisk(Project $project, ProjectRisk $risk, User $actor, ?string $ipAddress = null): void
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden eliminar riesgos de un proyecto cerrado.');
        }

        if ($risk->project_id !== (string) $project->getKey()) {
            throw new DomainException('El riesgo no pertenece al proyecto indicado.');
        }

        $oldValues = [
            'project_id' => $risk->project_id,
            'code' => $risk->code,
            'title' => $risk->title,
        ];
        $entityId = (string) $risk->getKey();

        $risk->delete();

        $this->syncRiskAndRaciDeliverable($project, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'risk.deleted',
            entityType: 'ProjectRisk',
            entityId: $entityId,
            actor: $actor,
            oldValues: $oldValues,
            ipAddress: $ipAddress,
        );
    }

    /**
     * @return Collection<int, RaciEntry>
     */
    public function listRaciEntries(Project $project): Collection
    {
        return RaciEntry::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('activity')
            ->orderBy('role_name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addRaciEntry(Project $project, array $data, User $actor, ?string $ipAddress = null): RaciEntry
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden registrar asignaciones RACI en un proyecto cerrado.');
        }

        $raci = RaciRole::from((string) $data['raci']);

        /** @var RaciEntry $entry */
        $entry = RaciEntry::query()->create([
            'project_id' => (string) $project->getKey(),
            'activity' => trim((string) $data['activity']),
            'role_name' => trim((string) $data['role_name']),
            'raci' => $raci->value,
            'notes' => $this->nullableTrim($data['notes'] ?? null),
        ]);

        $this->syncRiskAndRaciDeliverable($project, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'raci.created',
            entityType: 'RaciEntry',
            entityId: (string) $entry->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $entry->project_id,
                'activity' => $entry->activity,
                'role_name' => $entry->role_name,
                'raci' => $entry->raci,
            ],
            ipAddress: $ipAddress,
        );

        return $entry;
    }

    public function removeRaciEntry(Project $project, RaciEntry $entry, User $actor, ?string $ipAddress = null): void
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden eliminar asignaciones RACI de un proyecto cerrado.');
        }

        if ($entry->project_id !== (string) $project->getKey()) {
            throw new DomainException('La asignación RACI no pertenece al proyecto indicado.');
        }

        $oldValues = [
            'project_id' => $entry->project_id,
            'activity' => $entry->activity,
            'role_name' => $entry->role_name,
        ];
        $entityId = (string) $entry->getKey();

        $entry->delete();

        $this->syncRiskAndRaciDeliverable($project, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'raci.deleted',
            entityType: 'RaciEntry',
            entityId: $entityId,
            actor: $actor,
            oldValues: $oldValues,
            ipAddress: $ipAddress,
        );
    }

    private function guardEditableBaseline(Project $project, string $closedMessage): ?PlanningBaseline
    {
        if ($project->isClosed()) {
            throw new DomainException($closedMessage);
        }

        $baseline = $this->findBaseline($project);

        if ($baseline !== null && $baseline->isApproved()) {
            throw new DomainException('Las líneas base están congeladas; solo pueden modificarse mediante una solicitud de cambio aprobada.');
        }

        return $baseline;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function upsertBaseline(?PlanningBaseline $existing, array $payload): PlanningBaseline
    {
        if ($existing === null) {
            /** @var PlanningBaseline $created */
            $created = PlanningBaseline::query()->create(array_merge([
                'wbs_items' => [],
                'schedule_milestones' => [],
                'cost_baseline' => 0.0,
                'history' => [],
            ], $payload));

            return $created;
        }

        $existing->fill($payload);
        $existing->save();

        return $existing;
    }

    private function syncRiskAndRaciDeliverable(Project $project, User $actor, ?string $ipAddress): void
    {
        $projectId = (string) $project->getKey();
        $hasRisk = ProjectRisk::query()->where('project_id', $projectId)->exists();
        $hasRaci = RaciEntry::query()->where('project_id', $projectId)->exists();

        $this->phaseEngineService->setDeliverableState(
            $project,
            'PLA-RIESGOS',
            $hasRisk && $hasRaci,
            $actor,
            $ipAddress,
        );
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<array{code: string, title: string, deliverable: string, acceptance_criteria: string, estimated_hours: float}>
     */
    private function normalizeWbsItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $code = strtoupper(trim((string) ($item['code'] ?? '')));
            $title = trim((string) ($item['title'] ?? ''));

            if ($code === '' || $title === '') {
                continue;
            }

            $normalized[] = [
                'code' => $code,
                'title' => $title,
                'deliverable' => trim((string) ($item['deliverable'] ?? '')),
                'acceptance_criteria' => trim((string) ($item['acceptance_criteria'] ?? '')),
                'estimated_hours' => max(0.0, (float) ($item['estimated_hours'] ?? 0)),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $milestones
     * @return list<array{name: string, due_date: string, deliverable_code: string, planned_value: float}>
     */
    private function normalizeMilestones(array $milestones): array
    {
        $normalized = [];

        foreach ($milestones as $milestone) {
            if (! is_array($milestone)) {
                continue;
            }

            $name = trim((string) ($milestone['name'] ?? ''));
            $dueDate = trim((string) ($milestone['due_date'] ?? ''));

            if ($name === '' || $dueDate === '') {
                continue;
            }

            $normalized[] = [
                'name' => $name,
                'due_date' => $dueDate,
                'deliverable_code' => strtoupper(trim((string) ($milestone['deliverable_code'] ?? ''))),
                'planned_value' => max(0.0, (float) ($milestone['planned_value'] ?? 0)),
            ];
        }

        return $normalized;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
