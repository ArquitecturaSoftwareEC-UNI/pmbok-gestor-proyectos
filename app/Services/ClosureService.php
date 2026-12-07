<?php

namespace App\Services;

use App\Enums\ClosureStatus;
use App\Enums\LessonType;
use App\Enums\ProjectStatus;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectClosure;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class ClosureService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function findClosure(Project $project): ?ProjectClosure
    {
        return ProjectClosure::query()
            ->where('project_id', (string) $project->getKey())
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveClosure(Project $project, array $data, User $actor, ?string $ipAddress = null): ProjectClosure
    {
        if ($project->isClosed()) {
            throw new DomainException('No se puede modificar el informe de cierre de un proyecto cerrado.');
        }

        $existing = $this->findClosure($project);

        $payload = [
            'project_id' => (string) $project->getKey(),
            'executive_summary' => trim((string) $data['executive_summary']),
            'objectives_achievement' => trim((string) $data['objectives_achievement']),
            'final_cost' => max(0.0, (float) ($data['final_cost'] ?? 0)),
            'actual_end_date' => trim((string) $data['actual_end_date']),
            'handover_notes' => isset($data['handover_notes']) && $data['handover_notes'] !== '' ? trim((string) $data['handover_notes']) : null,
            'status' => ClosureStatus::Borrador->value,
        ];

        if ($existing === null) {
            /** @var ProjectClosure $closure */
            $closure = ProjectClosure::query()->create($payload);
        } else {
            $existing->fill($payload);
            $existing->save();
            $closure = $existing;
        }

        $this->phaseEngineService->setDeliverableState($project, 'CIE-INFORME', true, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'closure.saved',
            entityType: 'ProjectClosure',
            entityId: (string) $closure->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $closure->project_id,
                'final_cost' => $closure->final_cost,
                'actual_end_date' => $closure->actual_end_date,
            ],
            ipAddress: $ipAddress,
        );

        return $closure;
    }

    /**
     * @return Collection<int, LessonLearned>
     */
    public function listLessons(Project $project): Collection
    {
        return LessonLearned::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addLesson(Project $project, array $data, User $actor, ?string $ipAddress = null): LessonLearned
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden registrar lecciones aprendidas en un proyecto cerrado.');
        }

        $type = LessonType::from((string) $data['type']);

        /** @var LessonLearned $lesson */
        $lesson = LessonLearned::query()->create([
            'project_id' => (string) $project->getKey(),
            'category' => trim((string) $data['category']),
            'type' => $type->value,
            'situation' => trim((string) $data['situation']),
            'impact' => trim((string) $data['impact']),
            'recommendation' => trim((string) $data['recommendation']),
            'recorded_by_name' => $actor->name,
        ]);

        $this->phaseEngineService->setDeliverableState($project, 'CIE-LECCIONES', true, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'lesson.created',
            entityType: 'LessonLearned',
            entityId: (string) $lesson->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $lesson->project_id,
                'category' => $lesson->category,
                'type' => $lesson->type,
            ],
            ipAddress: $ipAddress,
        );

        return $lesson;
    }

    public function removeLesson(Project $project, LessonLearned $lesson, User $actor, ?string $ipAddress = null): void
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden eliminar lecciones aprendidas de un proyecto cerrado.');
        }

        if ($lesson->project_id !== (string) $project->getKey()) {
            throw new DomainException('La lección aprendida no pertenece al proyecto indicado.');
        }

        $oldValues = [
            'project_id' => $lesson->project_id,
            'category' => $lesson->category,
        ];
        $entityId = (string) $lesson->getKey();

        $lesson->delete();

        $remaining = LessonLearned::query()
            ->where('project_id', (string) $project->getKey())
            ->exists();

        if (! $remaining) {
            $this->phaseEngineService->setDeliverableState($project, 'CIE-LECCIONES', false, $actor, $ipAddress);
        }

        $this->auditLogService->record(
            action: 'lesson.deleted',
            entityType: 'LessonLearned',
            entityId: $entityId,
            actor: $actor,
            oldValues: $oldValues,
            ipAddress: $ipAddress,
        );
    }

    public function closeProject(
        Project $project,
        string $sponsorAcceptanceName,
        string $closureNotes,
        User $actor,
        ?string $ipAddress = null,
    ): ProjectClosure {
        if ($project->isClosed()) {
            throw new DomainException('El proyecto ya se encuentra cerrado formalmente.');
        }

        $closure = $this->findClosure($project);

        if ($closure === null) {
            throw new DomainException('Debes guardar el Informe Final de Cierre antes de cerrar el proyecto.');
        }

        $hasLesson = LessonLearned::query()
            ->where('project_id', (string) $project->getKey())
            ->exists();

        if (! $hasLesson) {
            throw new DomainException('Debes registrar al menos una lección aprendida antes de cerrar el proyecto.');
        }

        $this->phaseEngineService->setDeliverableState($project, 'CIE-INFORME', true, $actor, $ipAddress);
        $this->phaseEngineService->setDeliverableState($project, 'CIE-LECCIONES', true, $actor, $ipAddress);

        $closure->status = ClosureStatus::Cerrado->value;
        $closure->sponsor_acceptance_name = trim($sponsorAcceptanceName);
        $closure->closed_by_id = (string) $actor->getKey();
        $closure->closed_by_name = $actor->name;
        $closure->closed_at = now();
        $closure->closure_notes = trim($closureNotes);
        $closure->save();

        $project->status = ProjectStatus::Cerrado->value;
        $project->save();

        $this->auditLogService->record(
            action: 'project.closed',
            entityType: 'Project',
            entityId: (string) $project->getKey(),
            actor: $actor,
            oldValues: ['status' => ProjectStatus::Activo->value],
            newValues: [
                'status' => ProjectStatus::Cerrado->value,
                'sponsor_acceptance_name' => $closure->sponsor_acceptance_name,
            ],
            ipAddress: $ipAddress,
        );

        return $closure;
    }
}
