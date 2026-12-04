<?php

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PhaseTemplateService;
use App\Services\ProjectService;

beforeEach(function (): void {
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('crea un proyecto en fase Inicio con entregables PMBOK y auditoría', function (): void {
    $pmo = User::query()->create([
        'name' => 'Líder PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $manager = User::query()->create([
        'name' => 'Gerente Uno',
        'email' => 'g1@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $service = new ProjectService(new PhaseTemplateService($audit), $audit);

    $project = $service->create([
        'code' => 'prj-100',
        'name' => 'Migración Cloud',
        'description' => 'Migración de servicios críticos',
        'sponsor' => 'CTO',
        'manager_id' => (string) $manager->getKey(),
        'preliminary_budget' => 120000,
        'start_date' => '2026-01-15',
        'end_date' => '2026-08-30',
    ], $pmo);

    expect($project->code)->toBe('PRJ-100')
        ->and($project->current_phase)->toBe(ProjectPhase::Inicio->value)
        ->and($project->status)->toBe(ProjectStatus::Activo->value)
        ->and($project->manager_name)->toBe('Gerente Uno')
        ->and(count($project->deliverables))->toBeGreaterThanOrEqual(10)
        ->and(AuditLog::query()->where('action', 'project.created')->count())->toBe(1);
});

it('aísla el portafolio por gerente y permite filtros al Superadmin', function (): void {
    $pmo = User::query()->create([
        'name' => 'PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $managerA = User::query()->create([
        'name' => 'Gerente A',
        'email' => 'a@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $managerB = User::query()->create([
        'name' => 'Gerente B',
        'email' => 'b@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $service = new ProjectService(new PhaseTemplateService($audit), $audit);

    $projectA = $service->create([
        'code' => 'PRJ-A',
        'name' => 'Proyecto A',
        'description' => 'Desc A',
        'sponsor' => 'Sponsor A',
        'manager_id' => (string) $managerA->getKey(),
        'preliminary_budget' => 10000,
    ], $pmo);

    $service->create([
        'code' => 'PRJ-B',
        'name' => 'Proyecto B',
        'description' => 'Desc B',
        'sponsor' => 'Sponsor B',
        'manager_id' => (string) $managerB->getKey(),
        'preliminary_budget' => 20000,
    ], $pmo);

    expect($service->paginateForUser($managerA)->total())->toBe(1)
        ->and($service->paginateForUser($managerA)->items()[0]->code)->toBe('PRJ-A')
        ->and($service->paginateForUser($pmo)->total())->toBe(2)
        ->and($service->paginateForUser($pmo, ['manager_id' => (string) $managerB->getKey()])->total())->toBe(1);

    $updated = $service->update($projectA, [
        'code' => 'PRJ-A',
        'name' => 'Proyecto A Renovado',
        'description' => 'Desc A',
        'sponsor' => 'Sponsor A',
        'manager_id' => (string) $managerA->getKey(),
        'status' => ProjectStatus::Pausado->value,
        'preliminary_budget' => 15000,
    ], $pmo);

    expect($updated->status)->toBe(ProjectStatus::Pausado->value)
        ->and(AuditLog::query()->where('action', 'project.updated')->count())->toBe(1);
});
