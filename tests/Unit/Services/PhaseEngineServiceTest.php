<?php

use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PhaseEngineService;
use App\Services\PhaseTemplateService;
use App\Services\ProjectService;

beforeEach(function (): void {
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('bloquea el avance de fase si existen entregables obligatorios pendientes', function (): void {
    $actor = User::query()->create([
        'name' => 'Gerente A',
        'email' => 'gerente@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $projectService = new ProjectService(new PhaseTemplateService($audit), $audit);
    $engine = new PhaseEngineService($audit);

    $project = $projectService->create([
        'code' => 'PRJ-001',
        'name' => 'Sistema ERP',
        'description' => 'Proyecto de prueba',
        'sponsor' => 'Dirección TI',
        'manager_id' => (string) $actor->getKey(),
        'preliminary_budget' => 50000,
    ], $actor);

    expect($engine->canAdvance($project))->toBeFalse()
        ->and($engine->missingRequiredDeliverables($project))->toHaveCount(2);

    expect(fn () => $engine->advancePhase($project, $actor, 'Aprobado por sponsor'))
        ->toThrow(DomainException::class, 'entregables obligatorios pendientes');
});

it('impide modificar un entregable de una fase distinta a la actual', function (): void {
    $actor = User::query()->create([
        'name' => 'Gerente A',
        'email' => 'gerente@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $projectService = new ProjectService(new PhaseTemplateService($audit), $audit);
    $engine = new PhaseEngineService($audit);

    $project = $projectService->create([
        'code' => 'PRJ-002',
        'name' => 'Portal Web',
        'description' => 'Descripción',
        'sponsor' => 'Gerencia General',
        'manager_id' => (string) $actor->getKey(),
        'preliminary_budget' => 25000,
    ], $actor);

    expect(fn () => $engine->toggleDeliverable($project, 'PLA-ENFOQUE', $actor))
        ->toThrow(DomainException::class, 'fase actual');
});

it('avanza de Inicio a Planificación al completar los entregables obligatorios y registra aprobación y auditoría', function (): void {
    $actor = User::query()->create([
        'name' => 'Gerente A',
        'email' => 'gerente@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $projectService = new ProjectService(new PhaseTemplateService($audit), $audit);
    $engine = new PhaseEngineService($audit);

    $project = $projectService->create([
        'code' => 'PRJ-003',
        'name' => 'App Móvil',
        'description' => 'Descripción',
        'sponsor' => 'Sponsor',
        'manager_id' => (string) $actor->getKey(),
        'preliminary_budget' => 30000,
    ], $actor);

    $project = $engine->toggleDeliverable($project, 'INI-ACTA', $actor);
    $project = $engine->toggleDeliverable($project, 'INI-INTERESADOS', $actor);

    expect($engine->canAdvance($project))->toBeTrue();

    $advanced = $engine->advancePhase($project, $actor, 'Acta e interesados validados por el sponsor.');

    expect($advanced->current_phase)->toBe(ProjectPhase::Planificacion->value)
        ->and($advanced->phase_approvals)->toHaveCount(1)
        ->and($advanced->phase_approvals[0]['from_phase'])->toBe(ProjectPhase::Inicio->value)
        ->and($advanced->phase_approvals[0]['to_phase'])->toBe(ProjectPhase::Planificacion->value)
        ->and($advanced->phase_approvals[0]['comment'])->toBe('Acta e interesados validados por el sponsor.')
        ->and(AuditLog::query()->where('action', 'project.phase_advanced')->count())->toBe(1);
});

it('impide avanzar más allá de la fase final de Cierre', function (): void {
    $actor = User::query()->create([
        'name' => 'Superadmin',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $engine = new PhaseEngineService($audit);

    $project = Project::query()->create([
        'code' => 'PRJ-END',
        'name' => 'Proyecto en Cierre',
        'description' => 'Desc',
        'sponsor' => 'Sponsor',
        'manager_id' => (string) $actor->getKey(),
        'manager_name' => $actor->name,
        'current_phase' => ProjectPhase::Cierre->value,
        'phase_started_at' => now(),
        'status' => 'activo',
        'preliminary_budget' => 10000,
        'deliverables' => [],
        'phase_approvals' => [],
    ]);

    expect($engine->canAdvance($project))->toBeFalse();

    expect(fn () => $engine->advancePhase($project, $actor, 'Intento de paso'))
        ->toThrow(DomainException::class, 'fase final de Cierre');
});
