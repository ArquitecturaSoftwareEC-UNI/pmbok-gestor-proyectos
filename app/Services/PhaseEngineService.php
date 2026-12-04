<?php

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\User;
use DomainException;

class PhaseEngineService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function deliverablesForPhase(Project $project, ProjectPhase $phase): array
    {
        $deliverables = $project->deliverables;

        return array_values(array_filter(
            $deliverables,
            static fn (array $item): bool => ($item['phase'] ?? '') === $phase->value,
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function missingRequiredDeliverables(Project $project): array
    {
        $currentDeliverables = $this->deliverablesForPhase($project, $project->phaseEnum());

        return array_values(array_filter(
            $currentDeliverables,
            static fn (array $item): bool => (bool) ($item['required'] ?? false) && ! (bool) ($item['completed'] ?? false),
        ));
    }

    public function canAdvance(Project $project): bool
    {
        if ($project->isClosed()) {
            return false;
        }

        if ($project->phaseEnum()->next() === null) {
            return false;
        }

        return $this->missingRequiredDeliverables($project) === [];
    }

    public function toggleDeliverable(Project $project, string $code, User $actor, ?string $ipAddress = null): Project
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden modificar entregables de un proyecto cerrado.');
        }

        $deliverables = $project->deliverables;
        $currentPhase = $project->phaseEnum()->value;
        $found = false;
        $previousState = false;
        $newState = false;

        foreach ($deliverables as $index => $item) {
            if (($item['code'] ?? '') !== $code) {
                continue;
            }

            if (($item['phase'] ?? '') !== $currentPhase) {
                throw new DomainException('Solo se pueden modificar entregables de la fase actual.');
            }

            $previousState = (bool) ($item['completed'] ?? false);
            $newState = ! $previousState;

            $deliverables[$index]['completed'] = $newState;
            $deliverables[$index]['completed_at'] = $newState ? now()->toIso8601String() : null;
            $deliverables[$index]['completed_by'] = $newState ? $actor->name : null;
            $found = true;
            break;
        }

        if (! $found) {
            throw new DomainException('El entregable indicado no existe en este proyecto.');
        }

        $project->deliverables = $deliverables;
        $project->save();

        $this->auditLogService->record(
            action: 'project.deliverable_updated',
            entityType: 'Project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: ['code' => $code, 'completed' => $previousState],
            newValues: ['code' => $code, 'completed' => $newState],
            ipAddress: $ipAddress,
        );

        return $project;
    }

    public function setDeliverableState(
        Project $project,
        string $code,
        bool $completed,
        User $actor,
        ?string $ipAddress = null,
    ): Project {
        if ($project->isClosed()) {
            return $project;
        }

        $deliverables = $project->deliverables;
        $currentPhase = $project->phaseEnum()->value;
        $updated = false;
        $previousState = false;

        foreach ($deliverables as $index => $item) {
            if (($item['code'] ?? '') !== $code || ($item['phase'] ?? '') !== $currentPhase) {
                continue;
            }

            $previousState = (bool) ($item['completed'] ?? false);

            if ($previousState === $completed) {
                return $project;
            }

            $deliverables[$index]['completed'] = $completed;
            $deliverables[$index]['completed_at'] = $completed ? now()->toIso8601String() : null;
            $deliverables[$index]['completed_by'] = $completed ? $actor->name : null;
            $updated = true;
            break;
        }

        if (! $updated) {
            return $project;
        }

        $project->deliverables = $deliverables;
        $project->save();

        $this->auditLogService->record(
            action: 'project.deliverable_updated',
            entityType: 'Project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: ['code' => $code, 'completed' => $previousState],
            newValues: ['code' => $code, 'completed' => $completed],
            ipAddress: $ipAddress,
        );

        return $project;
    }

    public function advancePhase(Project $project, User $actor, string $comment, ?string $ipAddress = null): Project
    {
        if ($project->isClosed()) {
            throw new DomainException('No se puede avanzar la fase de un proyecto cerrado.');
        }

        $currentPhase = $project->phaseEnum();
        $nextPhase = $currentPhase->next();

        if ($nextPhase === null) {
            throw new DomainException('El proyecto ya se encuentra en la fase final de Cierre.');
        }

        if ($this->missingRequiredDeliverables($project) !== []) {
            throw new DomainException('No se puede avanzar de fase: faltan entregables obligatorios pendientes.');
        }

        $trimmedComment = trim($comment);

        if ($trimmedComment === '') {
            throw new DomainException('El comentario de aprobación es obligatorio.');
        }

        $approvals = $project->phase_approvals;
        $approvals[] = [
            'from_phase' => $currentPhase->value,
            'to_phase' => $nextPhase->value,
            'approved_by_id' => (string) $actor->getKey(),
            'approved_by_name' => $actor->name,
            'approved_at' => now()->toIso8601String(),
            'comment' => $trimmedComment,
        ];

        $project->phase_approvals = $approvals;
        $project->current_phase = $nextPhase->value;
        $project->phase_started_at = now();
        $project->save();

        $this->auditLogService->record(
            action: 'project.phase_advanced',
            entityType: 'Project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: ['current_phase' => $currentPhase->value],
            newValues: [
                'current_phase' => $nextPhase->value,
                'comment' => $trimmedComment,
            ],
            ipAddress: $ipAddress,
        );

        return $project;
    }
}
