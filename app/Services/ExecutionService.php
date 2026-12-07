<?php

namespace App\Services;

use App\Enums\DeliverableStatus;
use App\Enums\RiskLevel;
use App\Enums\TeamIssueStatus;
use App\Models\ExecutionDeliverable;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\User;
use App\Models\WorkLog;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class ExecutionService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    /**
     * @return Collection<int, ExecutionDeliverable>
     */
    public function listDeliverables(Project $project): Collection
    {
        return ExecutionDeliverable::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('wbs_code')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDeliverable(Project $project, array $data, User $actor, ?string $ipAddress = null): ExecutionDeliverable
    {
        $this->guardOpenProject($project, 'No se pueden registrar entregables en un proyecto cerrado.');

        /** @var ExecutionDeliverable $deliverable */
        $deliverable = ExecutionDeliverable::query()->create([
            'project_id' => (string) $project->getKey(),
            'wbs_code' => strtoupper(trim((string) $data['wbs_code'])),
            'title' => trim((string) $data['title']),
            'description' => isset($data['description']) && $data['description'] !== '' ? trim((string) $data['description']) : null,
            'acceptance_criteria' => trim((string) $data['acceptance_criteria']),
            'responsible_name' => trim((string) $data['responsible_name']),
            'planned_value' => max(0.0, (float) ($data['planned_value'] ?? 0)),
            'progress_percent' => 0,
            'status' => DeliverableStatus::Pendiente->value,
        ]);

        $this->auditLogService->record(
            action: 'execution_deliverable.created',
            entityType: 'ExecutionDeliverable',
            entityId: (string) $deliverable->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $deliverable->project_id,
                'wbs_code' => $deliverable->wbs_code,
                'title' => $deliverable->title,
                'planned_value' => $deliverable->planned_value,
            ],
            ipAddress: $ipAddress,
        );

        return $deliverable;
    }

    public function acceptDeliverable(
        Project $project,
        ExecutionDeliverable $deliverable,
        string $clientName,
        string $notes,
        User $actor,
        ?string $ipAddress = null,
    ): ExecutionDeliverable {
        $this->guardOpenProject($project, 'No se pueden aceptar entregables de un proyecto cerrado.');
        $this->guardBelongsToProject($project, $deliverable->project_id, 'El entregable no pertenece al proyecto indicado.');

        $deliverable->status = DeliverableStatus::Aceptado->value;
        $deliverable->progress_percent = 100;
        $deliverable->client_accepted_by = trim($clientName);
        $deliverable->client_accepted_at = now();
        $deliverable->acceptance_notes = trim($notes);
        $deliverable->save();

        $this->syncAcceptedDeliverablesFlag($project, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'execution_deliverable.accepted',
            entityType: 'ExecutionDeliverable',
            entityId: (string) $deliverable->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $deliverable->project_id,
                'wbs_code' => $deliverable->wbs_code,
                'client_accepted_by' => $deliverable->client_accepted_by,
            ],
            ipAddress: $ipAddress,
        );

        return $deliverable;
    }

    public function rejectDeliverable(
        Project $project,
        ExecutionDeliverable $deliverable,
        string $notes,
        User $actor,
        ?string $ipAddress = null,
    ): ExecutionDeliverable {
        $this->guardOpenProject($project, 'No se pueden rechazar entregables de un proyecto cerrado.');
        $this->guardBelongsToProject($project, $deliverable->project_id, 'El entregable no pertenece al proyecto indicado.');

        $deliverable->status = DeliverableStatus::Rechazado->value;
        $deliverable->client_accepted_by = null;
        $deliverable->client_accepted_at = null;
        $deliverable->acceptance_notes = trim($notes);
        $deliverable->save();

        $this->syncAcceptedDeliverablesFlag($project, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'execution_deliverable.rejected',
            entityType: 'ExecutionDeliverable',
            entityId: (string) $deliverable->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $deliverable->project_id,
                'wbs_code' => $deliverable->wbs_code,
                'acceptance_notes' => $deliverable->acceptance_notes,
            ],
            ipAddress: $ipAddress,
        );

        return $deliverable;
    }

    /**
     * @return Collection<int, WorkLog>
     */
    public function listWorkLogs(Project $project): Collection
    {
        return WorkLog::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('work_date')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordWorkLog(Project $project, array $data, User $actor, ?string $ipAddress = null): WorkLog
    {
        $this->guardOpenProject($project, 'No se pueden registrar avances en un proyecto cerrado.');

        $deliverableCode = null;
        $deliverableId = isset($data['deliverable_id']) && $data['deliverable_id'] !== '' ? (string) $data['deliverable_id'] : null;

        if ($deliverableId !== null) {
            /** @var ExecutionDeliverable|null $deliverable */
            $deliverable = ExecutionDeliverable::query()->find($deliverableId);
            if ($deliverable === null || $deliverable->project_id !== (string) $project->getKey()) {
                throw new DomainException('El entregable asociado no pertenece al proyecto indicado.');
            }

            $deliverableCode = $deliverable->wbs_code;

            if (isset($data['progress_percent'])) {
                $progress = max(0, min(100, (int) $data['progress_percent']));
                $deliverable->progress_percent = $progress;
                if ($deliverable->status !== DeliverableStatus::Aceptado->value && $progress > 0) {
                    $deliverable->status = DeliverableStatus::EnProgreso->value;
                }
                $deliverable->save();
            }
        }

        /** @var WorkLog $log */
        $log = WorkLog::query()->create([
            'project_id' => (string) $project->getKey(),
            'deliverable_id' => $deliverableId,
            'deliverable_code' => $deliverableCode,
            'team_member' => trim((string) $data['team_member']),
            'work_date' => trim((string) $data['work_date']),
            'hours_worked' => max(0.0, (float) $data['hours_worked']),
            'actual_cost' => max(0.0, (float) $data['actual_cost']),
            'progress_summary' => trim((string) $data['progress_summary']),
            'recorded_by_id' => (string) $actor->getKey(),
            'recorded_by_name' => $actor->name,
        ]);

        $this->phaseEngineService->setDeliverableState($project, 'EJE-AVANCE', true, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'work_log.created',
            entityType: 'WorkLog',
            entityId: (string) $log->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $log->project_id,
                'hours_worked' => $log->hours_worked,
                'actual_cost' => $log->actual_cost,
            ],
            ipAddress: $ipAddress,
        );

        return $log;
    }

    /**
     * @return array{total_hours: float, total_actual_cost: float, accepted_deliverables: int, total_deliverables: int, earned_value_estimate: float}
     */
    public function summarizeExecution(Project $project): array
    {
        $logs = $this->listWorkLogs($project);
        $deliverables = $this->listDeliverables($project);

        $totalHours = 0.0;
        $totalCost = 0.0;

        foreach ($logs as $log) {
            /** @var WorkLog $log */
            $totalHours += (float) $log->hours_worked;
            $totalCost += (float) $log->actual_cost;
        }

        $accepted = 0;
        $earnedValue = 0.0;

        foreach ($deliverables as $item) {
            /** @var ExecutionDeliverable $item */
            if ($item->status === DeliverableStatus::Aceptado->value) {
                $accepted++;
                $earnedValue += (float) $item->planned_value;
            } else {
                $earnedValue += (float) $item->planned_value * ((float) $item->progress_percent / 100.0);
            }
        }

        return [
            'total_hours' => round($totalHours, 2),
            'total_actual_cost' => round($totalCost, 2),
            'accepted_deliverables' => $accepted,
            'total_deliverables' => $deliverables->count(),
            'earned_value_estimate' => round($earnedValue, 2),
        ];
    }

    /**
     * @return Collection<int, ProjectIssue>
     */
    public function listIssues(Project $project): Collection
    {
        return ProjectIssue::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('status')
            ->orderBy('code')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createIssue(Project $project, array $data, User $actor, ?string $ipAddress = null): ProjectIssue
    {
        $this->guardOpenProject($project, 'No se pueden registrar impedimentos en un proyecto cerrado.');

        $severity = RiskLevel::from((string) $data['severity']);

        /** @var ProjectIssue $issue */
        $issue = ProjectIssue::query()->create([
            'project_id' => (string) $project->getKey(),
            'code' => strtoupper(trim((string) $data['code'])),
            'title' => trim((string) $data['title']),
            'severity' => $severity->value,
            'owner' => trim((string) $data['owner']),
            'status' => TeamIssueStatus::Abierto->value,
        ]);

        $this->auditLogService->record(
            action: 'project_issue.created',
            entityType: 'ProjectIssue',
            entityId: (string) $issue->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $issue->project_id,
                'code' => $issue->code,
                'severity' => $issue->severity,
            ],
            ipAddress: $ipAddress,
        );

        return $issue;
    }

    public function resolveIssue(
        Project $project,
        ProjectIssue $issue,
        string $resolutionNotes,
        User $actor,
        ?string $ipAddress = null,
    ): ProjectIssue {
        $this->guardOpenProject($project, 'No se pueden resolver impedimentos de un proyecto cerrado.');
        $this->guardBelongsToProject($project, $issue->project_id, 'El impedimento no pertenece al proyecto indicado.');

        $issue->status = TeamIssueStatus::Resuelto->value;
        $issue->resolution_notes = trim($resolutionNotes);
        $issue->resolved_at = now();
        $issue->save();

        $this->auditLogService->record(
            action: 'project_issue.resolved',
            entityType: 'ProjectIssue',
            entityId: (string) $issue->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $issue->project_id,
                'code' => $issue->code,
                'status' => $issue->status,
            ],
            ipAddress: $ipAddress,
        );

        return $issue;
    }

    private function syncAcceptedDeliverablesFlag(Project $project, User $actor, ?string $ipAddress): void
    {
        $hasAccepted = ExecutionDeliverable::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', DeliverableStatus::Aceptado->value)
            ->exists();

        $this->phaseEngineService->setDeliverableState($project, 'EJE-ENTREGABLES', $hasAccepted, $actor, $ipAddress);
    }

    private function guardOpenProject(Project $project, string $message): void
    {
        if ($project->isClosed()) {
            throw new DomainException($message);
        }
    }

    private function guardBelongsToProject(Project $project, string $entityProjectId, string $message): void
    {
        if ($entityProjectId !== (string) $project->getKey()) {
            throw new DomainException($message);
        }
    }
}
