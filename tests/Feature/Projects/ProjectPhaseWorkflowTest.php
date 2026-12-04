<?php

use App\Enums\ProjectPhase;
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

it('bloquea el avance con entregables pendientes y permite avanzar tras completarlos', function (): void {
    $pmo = User::query()->create([
        'name' => 'PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $manager = User::query()->create([
        'name' => 'Gerente A',
        'email' => 'a@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $otherManager = User::query()->create([
        'name' => 'Gerente B',
        'email' => 'b@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $audit = new AuditLogService;
    $project = (new ProjectService(new PhaseTemplateService($audit), $audit))->create([
        'code' => 'PRJ-FLOW',
        'name' => 'Proyecto Flujo',
        'description' => 'Prueba de motor de fases',
        'sponsor' => 'Sponsor',
        'manager_id' => (string) $manager->getKey(),
        'preliminary_budget' => 50000,
    ], $pmo);

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/avanzar-fase', [
            'comment' => 'Intento sin completar entregables',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey())
        ->assertSessionHasErrors('phase');

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Inicio->value);

    $this->actingAs($otherManager)
        ->patch('/proyectos/'.$project->getKey().'/entregables/INI-ACTA')
        ->assertForbidden();

    $this->actingAs($manager)
        ->patch('/proyectos/'.$project->getKey().'/entregables/INI-ACTA')
        ->assertRedirect('/proyectos/'.$project->getKey());

    $this->actingAs($manager)
        ->patch('/proyectos/'.$project->getKey().'/entregables/INI-INTERESADOS')
        ->assertRedirect('/proyectos/'.$project->getKey());

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/avanzar-fase', [
            'comment' => 'Aprobado formalmente para pasar a Planificación.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey())
        ->assertSessionHas('status');

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Planificacion->value)
        ->and($project->phase_approvals)->toHaveCount(1);
});
