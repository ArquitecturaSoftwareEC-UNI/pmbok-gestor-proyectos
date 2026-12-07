<?php

use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\EvmMeasurement;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    EvmMeasurement::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite al Superadmin filtrar el CMI del portafolio y exportar CSV de portafolio y proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo-exp@pmbok.test', 'PMO Export');
    $manager = createTestUser(UserRole::Administrador, 'ger-exp@pmbok.test', 'Gerente Export');
    $project = createManagedProject($pmo, $manager, 'PRJ-EXP-01');

    EvmMeasurement::query()->create([
        'project_id' => (string) $project->getKey(),
        'measurement_date' => '2026-05-20',
        'bac' => 30000,
        'pv' => 15000,
        'ev' => 15000,
        'ac' => 14500,
        'cv' => 500,
        'sv' => 0,
        'cpi' => 1.03,
        'spi' => 1.00,
        'eac' => 29126.21,
        'etc' => 14626.21,
        'vac' => 873.79,
        'recorded_by_id' => (string) $manager->getKey(),
        'recorded_by_name' => $manager->name,
    ]);

    $this->actingAs($pmo)
        ->get(route('cmi.portfolio', ['fase' => ProjectPhase::Inicio->value]))
        ->assertOk()
        ->assertSee('Exportar CSV del portafolio')
        ->assertSee('PRJ-EXP-01');

    $portfolioCsv = $this->actingAs($pmo)
        ->get(route('cmi.portfolio.export', ['fase' => ProjectPhase::Inicio->value]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    expect($portfolioCsv->getContent())->toContain('PRJ-EXP-01');

    $this->actingAs($pmo)
        ->get(route('projects.cmi', $project))
        ->assertOk()
        ->assertSee('Desempeño de Valor Ganado (EVM) y Curva S')
        ->assertSee('Cobertura de los 8 Dominios de Desempeño PMBOK 7');

    $projectCsv = $this->actingAs($pmo)
        ->get(route('projects.cmi.export', $project))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    expect($projectCsv->getContent())->toContain('PRJ-EXP-01')
        ->and($projectCsv->getContent())->toContain('2026-05-20');
});

it('aísla la exportación CSV por rol y bloquea acceso de Administradores al portafolio o proyectos ajenos', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo-iso@pmbok.test', 'PMO');
    $managerA = createTestUser(UserRole::Administrador, 'gera-iso@pmbok.test', 'Gerente A');
    $managerB = createTestUser(UserRole::Administrador, 'gerb-iso@pmbok.test', 'Gerente B');

    $projectA = createManagedProject($pmo, $managerA, 'PRJ-ISO-A');
    $projectB = createManagedProject($pmo, $managerB, 'PRJ-ISO-B');

    $this->actingAs($managerA)
        ->get(route('cmi.portfolio.export'))
        ->assertForbidden();

    $this->actingAs($managerA)
        ->get(route('projects.cmi.export', $projectB))
        ->assertForbidden();

    $this->actingAs($managerA)
        ->get(route('projects.cmi.export', $projectA))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});
