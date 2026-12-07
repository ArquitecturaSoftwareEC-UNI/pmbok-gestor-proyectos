<?php

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProjectService
{
    public function __construct(
        private readonly PhaseTemplateService $phaseTemplateService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array{phase?: string|null, status?: string|null, manager_id?: string|null}  $filters
     * @return LengthAwarePaginator<int, Project>
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Project::query()->orderByDesc('created_at');

        if (! $user->isSuperadmin()) {
            $query->where('manager_id', (string) $user->getKey());
        } elseif (! empty($filters['manager_id'])) {
            $query->where('manager_id', $filters['manager_id']);
        }

        if (! empty($filters['phase'])) {
            $query->where('current_phase', $filters['phase']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        /** @var LengthAwarePaginator<int, Project> $paginator */
        $paginator = $query->paginate($perPage)->withQueryString();

        return $paginator;
    }

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     description: string,
     *     sponsor: string,
     *     manager_id: string,
     *     preliminary_budget: float|int|string,
     *     start_date?: string|null,
     *     end_date?: string|null
     * }  $data
     */
    public function create(array $data, User $actor, ?string $ipAddress = null): Project
    {
        /** @var User|null $manager */
        $manager = User::query()->find($data['manager_id']);

        /** @var Project $project */
        $project = Project::query()->create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'sponsor' => trim($data['sponsor']),
            'manager_id' => (string) $data['manager_id'],
            'manager_name' => $manager !== null ? $manager->name : 'Sin asignar',
            'current_phase' => ProjectPhase::Inicio->value,
            'phase_started_at' => now(),
            'status' => ProjectStatus::Activo->value,
            'preliminary_budget' => (float) $data['preliminary_budget'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'deliverables' => $this->phaseTemplateService->buildInitialDeliverables(),
            'phase_approvals' => [],
        ]);

        $this->auditLogService->record(
            action: 'project.created',
            entityType: 'Project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'code' => $project->code,
                'name' => $project->name,
                'manager_id' => $project->manager_id,
                'current_phase' => $project->current_phase,
            ],
            ipAddress: $ipAddress,
        );

        return $project;
    }

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     description: string,
     *     sponsor: string,
     *     manager_id: string,
     *     status: string,
     *     preliminary_budget: float|int|string,
     *     start_date?: string|null,
     *     end_date?: string|null
     * }  $data
     */
    public function update(Project $project, array $data, User $actor, ?string $ipAddress = null): Project
    {
        $oldValues = [
            'code' => $project->code,
            'name' => $project->name,
            'manager_id' => $project->manager_id,
            'status' => $project->status,
            'preliminary_budget' => $project->preliminary_budget,
        ];

        /** @var User|null $manager */
        $manager = User::query()->find($data['manager_id']);

        $startDate = array_key_exists('start_date', $data) ? $data['start_date'] : $project->start_date;
        $endDate = array_key_exists('end_date', $data) ? $data['end_date'] : $project->end_date;

        $project->fill([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'sponsor' => trim($data['sponsor']),
            'manager_id' => (string) $data['manager_id'],
            'manager_name' => $manager !== null ? $manager->name : $project->manager_name,
            'status' => $data['status'],
            'preliminary_budget' => (float) $data['preliminary_budget'],
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        $project->save();

        $this->auditLogService->record(
            action: 'project.updated',
            entityType: 'Project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: [
                'code' => $project->code,
                'name' => $project->name,
                'manager_id' => $project->manager_id,
                'status' => $project->status,
                'preliminary_budget' => $project->preliminary_budget,
            ],
            ipAddress: $ipAddress,
        );

        return $project;
    }
}
