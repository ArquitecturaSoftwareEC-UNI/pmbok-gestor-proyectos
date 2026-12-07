<?php

use App\Enums\ClosureStatus;
use App\Enums\LessonType;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\LessonLearned;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectClosure;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ClosureService;
use App\Services\PhaseEngineService;

beforeEach(function (): void {
    LessonLearned::query()->delete();
    ProjectClosure::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

function moveProjectToClosure(Project $project): Project
{
    $project->current_phase = ProjectPhase::Cierre->value;
    $project->save();

    return $project;
}

it('guarda el informe de cierre, registra lecciones aprendidas y cierra formalmente el proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToClosure(createManagedProject($pmo, $manager, 'PRJ-CIE-01'));

    $audit = new AuditLogService;
    $service = new ClosureService($audit, new PhaseEngineService($audit));

    expect(fn () => $service->closeProject($project, 'Sponsor', 'Cierre', $manager))
        ->toThrow(DomainException::class, 'Informe Final de Cierre');

    $closure = $service->saveClosure($project, [
        'executive_summary' => 'Proyecto entregado con el 100 % del alcance aprobado.',
        'objectives_achievement' => 'Todos los KPIs de calidad y tiempo cumplidos.',
        'final_cost' => 47500,
        'actual_end_date' => '2026-06-28',
        'handover_notes' => 'Transferencia completada al equipo de soporte.',
    ], $manager);

    $project->refresh();
    $cieInforme = collect($project->deliverables)->firstWhere('code', 'CIE-INFORME');

    expect($closure->status)->toBe(ClosureStatus::Borrador->value)
        ->and($cieInforme['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'closure.saved')->count())->toBe(1);

    expect(fn () => $service->closeProject($project, 'Sponsor', 'Cierre', $manager))
        ->toThrow(DomainException::class, 'lección aprendida');

    $lesson = $service->addLesson($project, [
        'category' => 'Planificación',
        'type' => LessonType::Exito->value,
        'situation' => 'Congelamiento temprano de líneas base.',
        'impact' => 'Redujo retrabajo en un 30 %.',
        'recommendation' => 'Mantener revisión formal de líneas base antes de Ejecución.',
    ], $manager);

    $project->refresh();
    $cieLecciones = collect($project->deliverables)->firstWhere('code', 'CIE-LECCIONES');

    expect($lesson->type)->toBe(LessonType::Exito->value)
        ->and($cieLecciones['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'lesson.created')->count())->toBe(1);

    $closed = $service->closeProject($project, 'Vicerrectorado TI', 'Proyecto cerrado y aceptado formalmente.', $manager);
    $project->refresh();

    expect($closed->status)->toBe(ClosureStatus::Cerrado->value)
        ->and($project->isClosed())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'project.closed')->count())->toBe(1);

    expect(fn () => $service->addLesson($project, [
        'category' => 'Equipo',
        'type' => LessonType::Mejora->value,
        'situation' => 'Intento tras cierre',
        'impact' => 'N/A',
        'recommendation' => 'N/A',
    ], $manager))->toThrow(DomainException::class, 'proyecto cerrado');
});

it('revierte CIE-LECCIONES al eliminar todas las lecciones de un proyecto abierto y bloquea lecciones ajenas', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToClosure(createManagedProject($pmo, $manager, 'PRJ-CIE-02'));
    $other = moveProjectToClosure(createManagedProject($pmo, $manager, 'PRJ-CIE-OTH'));

    $audit = new AuditLogService;
    $service = new ClosureService($audit, new PhaseEngineService($audit));

    $lesson = $service->addLesson($project, [
        'category' => 'Técnico',
        'type' => LessonType::Mejora->value,
        'situation' => 'Falta de índices en consultas.',
        'impact' => 'Latencia alta en pruebas iniciales.',
        'recommendation' => 'Definir índices en MongoDB desde Planificación.',
    ], $manager);

    expect(fn () => $service->removeLesson($other, $lesson, $manager))
        ->toThrow(DomainException::class, 'no pertenece al proyecto');

    $service->removeLesson($project, $lesson, $manager);
    $project->refresh();
    $cieLecciones = collect($project->deliverables)->firstWhere('code', 'CIE-LECCIONES');

    expect($cieLecciones['completed'])->toBeFalse()
        ->and(AuditLog::query()->where('action', 'lesson.deleted')->count())->toBe(1);
});
