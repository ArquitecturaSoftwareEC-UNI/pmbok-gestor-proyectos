<?php

namespace App\Services;

use App\Enums\CharterStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\StakeholderLevel;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class InitiationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function findCharter(Project $project): ?ProjectCharter
    {
        return ProjectCharter::query()
            ->where('project_id', (string) $project->getKey())
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveCharter(Project $project, array $data, User $actor, ?string $ipAddress = null): ProjectCharter
    {
        if ($project->isClosed()) {
            throw new DomainException('No se puede modificar el Acta de Constitución de un proyecto cerrado.');
        }

        $existing = $this->findCharter($project);
        $status = $existing !== null && $existing->isApproved()
            ? CharterStatus::Aprobada->value
            : CharterStatus::Borrador->value;

        $payload = [
            'project_id' => (string) $project->getKey(),
            'justification' => trim((string) $data['justification']),
            'objectives' => trim((string) $data['objectives']),
            'high_level_scope' => trim((string) $data['high_level_scope']),
            'milestones_summary' => isset($data['milestones_summary']) && $data['milestones_summary'] !== '' ? trim((string) $data['milestones_summary']) : null,
            'assumptions' => isset($data['assumptions']) && $data['assumptions'] !== '' ? trim((string) $data['assumptions']) : null,
            'constraints' => isset($data['constraints']) && $data['constraints'] !== '' ? trim((string) $data['constraints']) : null,
            'approved_budget' => (float) ($data['approved_budget'] ?? 0),
            'development_approach' => (string) ($data['development_approach'] ?? DevelopmentApproach::Hibrido->value),
            'status' => $status,
        ];

        if ($existing === null) {
            $charter = ProjectCharter::query()->create($payload);
        } else {
            $existing->fill($payload);
            $existing->save();
            $charter = $existing;
        }

        $this->auditLogService->record(
            action: 'charter.saved',
            entityType: 'ProjectCharter',
            entityId: (string) $charter->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $charter->project_id,
                'development_approach' => $charter->development_approach,
                'approved_budget' => $charter->approved_budget,
                'status' => $charter->status,
            ],
            ipAddress: $ipAddress,
        );

        return $charter;
    }

    public function approveCharter(
        Project $project,
        string $sponsorName,
        string $approvalNotes,
        User $actor,
        ?string $ipAddress = null,
    ): ProjectCharter {
        if ($project->isClosed()) {
            throw new DomainException('No se puede aprobar el Acta de Constitución de un proyecto cerrado.');
        }

        $charter = $this->findCharter($project);

        if ($charter === null) {
            throw new DomainException('Debes guardar el Acta de Constitución antes de aprobarla.');
        }

        $charter->status = CharterStatus::Aprobada->value;
        $charter->sponsor_name = trim($sponsorName);
        $charter->approval_notes = trim($approvalNotes);
        $charter->approved_by_id = (string) $actor->getKey();
        $charter->approved_by_name = $actor->name;
        $charter->approved_at = now();
        $charter->save();

        $this->phaseEngineService->setDeliverableState($project, 'INI-ACTA', true, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'charter.approved',
            entityType: 'ProjectCharter',
            entityId: (string) $charter->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $charter->project_id,
                'sponsor_name' => $charter->sponsor_name,
                'status' => $charter->status,
            ],
            ipAddress: $ipAddress,
        );

        return $charter;
    }

    /**
     * @return Collection<int, Stakeholder>
     */
    public function listStakeholders(Project $project): Collection
    {
        return Stakeholder::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  Collection<int, Stakeholder>  $stakeholders
     * @return array<string, array{title: string, strategy: string, items: list<Stakeholder>}>
     */
    public function powerInterestMatrix(Collection $stakeholders): array
    {
        $matrix = [
            'alto_alto' => [
                'title' => 'Alto poder · Alto interés',
                'strategy' => Stakeholder::quadrantStrategy(StakeholderLevel::Alto, StakeholderLevel::Alto),
                'items' => [],
            ],
            'alto_bajo' => [
                'title' => 'Alto poder · Bajo interés',
                'strategy' => Stakeholder::quadrantStrategy(StakeholderLevel::Alto, StakeholderLevel::Bajo),
                'items' => [],
            ],
            'bajo_alto' => [
                'title' => 'Bajo poder · Alto interés',
                'strategy' => Stakeholder::quadrantStrategy(StakeholderLevel::Bajo, StakeholderLevel::Alto),
                'items' => [],
            ],
            'bajo_bajo' => [
                'title' => 'Bajo poder · Bajo interés',
                'strategy' => Stakeholder::quadrantStrategy(StakeholderLevel::Bajo, StakeholderLevel::Bajo),
                'items' => [],
            ],
        ];

        foreach ($stakeholders as $stakeholder) {
            $key = $stakeholder->quadrantKey();
            if (array_key_exists($key, $matrix)) {
                $matrix[$key]['items'][] = $stakeholder;
            }
        }

        return $matrix;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addStakeholder(Project $project, array $data, User $actor, ?string $ipAddress = null): Stakeholder
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden registrar interesados en un proyecto cerrado.');
        }

        $power = StakeholderLevel::from((string) $data['power']);
        $interest = StakeholderLevel::from((string) $data['interest']);

        $stakeholder = Stakeholder::query()->create([
            'project_id' => (string) $project->getKey(),
            'name' => trim((string) $data['name']),
            'role' => trim((string) $data['role']),
            'organization' => trim((string) $data['organization']),
            'email' => isset($data['email']) && $data['email'] !== '' ? trim((string) $data['email']) : null,
            'power' => $power->value,
            'interest' => $interest->value,
            'engagement_strategy' => Stakeholder::quadrantStrategy($power, $interest),
            'expectations' => isset($data['expectations']) && $data['expectations'] !== '' ? trim((string) $data['expectations']) : null,
        ]);

        $this->phaseEngineService->setDeliverableState($project, 'INI-INTERESADOS', true, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'stakeholder.created',
            entityType: 'Stakeholder',
            entityId: (string) $stakeholder->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $stakeholder->project_id,
                'name' => $stakeholder->name,
                'engagement_strategy' => $stakeholder->engagement_strategy,
            ],
            ipAddress: $ipAddress,
        );

        return $stakeholder;
    }

    public function removeStakeholder(Project $project, Stakeholder $stakeholder, User $actor, ?string $ipAddress = null): void
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden eliminar interesados de un proyecto cerrado.');
        }

        if ($stakeholder->project_id !== (string) $project->getKey()) {
            throw new DomainException('El interesado no pertenece al proyecto indicado.');
        }

        $oldValues = [
            'project_id' => $stakeholder->project_id,
            'name' => $stakeholder->name,
        ];
        $entityId = (string) $stakeholder->getKey();

        $stakeholder->delete();

        $remaining = Stakeholder::query()
            ->where('project_id', (string) $project->getKey())
            ->count();

        if ($remaining === 0) {
            $this->phaseEngineService->setDeliverableState($project, 'INI-INTERESADOS', false, $actor, $ipAddress);
        }

        $this->auditLogService->record(
            action: 'stakeholder.deleted',
            entityType: 'Stakeholder',
            entityId: $entityId,
            actor: $actor,
            oldValues: $oldValues,
            ipAddress: $ipAddress,
        );
    }
}
