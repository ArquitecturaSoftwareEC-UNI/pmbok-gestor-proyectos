<?php

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite al Superadmin crear, editar y consultar el portafolio de proyectos', function (): void {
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

    $this->actingAs($pmo)
        ->get('/proyectos/crear')
        ->assertOk()
        ->assertSee('Nuevo proyecto');

    $this->actingAs($pmo)
        ->post('/proyectos', [
            'code' => 'PRJ-2026',
            'name' => 'Plataforma Analítica',
            'description' => 'Sistema de analítica para la PMO',
            'sponsor' => 'Dirección Ejecutiva',
            'manager_id' => (string) $manager->getKey(),
            'preliminary_budget' => 80000,
            'start_date' => '2026-02-01',
            'end_date' => '2026-10-01',
        ])
        ->assertRedirect('/proyectos');

    $project = Project::query()->where('code', 'PRJ-2026')->first();
    expect($project)->not->toBeNull();

    $this->actingAs($pmo)
        ->get('/proyectos')
        ->assertOk()
        ->assertSee('Plataforma Analítica');

    $this->actingAs($pmo)
        ->get('/proyectos/'.$project->getKey().'/editar')
        ->assertOk()
        ->assertSee('Editar proyecto');

    $this->actingAs($pmo)
        ->put('/proyectos/'.$project->getKey(), [
            'code' => 'PRJ-2026',
            'name' => 'Plataforma Analítica v2',
            'description' => 'Actualizado',
            'sponsor' => 'Dirección Ejecutiva',
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Pausado->value,
            'preliminary_budget' => 95000,
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    $project->refresh();
    expect($project->name)->toBe('Plataforma Analítica v2')
        ->and($project->status)->toBe(ProjectStatus::Pausado->value);
});

it('aísla estrictamente a los gerentes en el portafolio y detalle de proyectos', function (): void {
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

    $this->actingAs($pmo)->post('/proyectos', [
        'code' => 'PRJ-A1',
        'name' => 'Proyecto Confidencial A',
        'description' => 'Desc A',
        'sponsor' => 'Sponsor A',
        'manager_id' => (string) $managerA->getKey(),
        'preliminary_budget' => 40000,
    ]);

    $this->actingAs($pmo)->post('/proyectos', [
        'code' => 'PRJ-B1',
        'name' => 'Proyecto Confidencial B',
        'description' => 'Desc B',
        'sponsor' => 'Sponsor B',
        'manager_id' => (string) $managerB->getKey(),
        'preliminary_budget' => 60000,
    ]);

    $projectA = Project::query()->where('code', 'PRJ-A1')->firstOrFail();
    $projectB = Project::query()->where('code', 'PRJ-B1')->firstOrFail();

    $this->actingAs($managerA)
        ->get('/proyectos')
        ->assertOk()
        ->assertSee('Proyecto Confidencial A')
        ->assertDontSee('Proyecto Confidencial B');

    $this->actingAs($managerA)
        ->get('/proyectos/'.$projectA->getKey())
        ->assertOk()
        ->assertSee('Proyecto Confidencial A');

    $this->actingAs($managerA)
        ->get('/proyectos/'.$projectB->getKey())
        ->assertForbidden();

    $this->actingAs($managerA)
        ->get('/proyectos/crear')
        ->assertForbidden();
});
