<?php

use App\Enums\ChangeImpactArea;
use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\EvmMeasurement;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    ChangeRequest::query()->delete();
    EvmMeasurement::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite completar Seguimiento y control (EVM + cambios) y avanzar a Cierre', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente A');
    $project = createManagedProject($pmo, $manager, 'PRJ-SEG-01');
    $project->current_phase = ProjectPhase::SeguimientoControl->value;
    $project->save();

    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey().'/monitoreo')
        ->assertOk()
        ->assertSee('Fase de Seguimiento y Control');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/monitoreo/evm', [
            'measurement_date' => '2026-04-15',
            'bac' => 100000,
            'pv' => 60000,
            'ev' => 60000,
            'ac' => 50000,
            'notes' => 'Desempeño favorable bajo presupuesto.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/monitoreo');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/monitoreo/cambios', [
            'code' => 'SC-01',
            'title' => 'Optimización de consultas MongoDB',
            'description' => 'Agregar índices compuestos.',
            'impact_area' => ChangeImpactArea::Alcance->value,
            'cost_delta' => 0,
            'schedule_delta_days' => 2,
            'justification' => 'Mejora de latencia p95.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/monitoreo');

    $cr = ChangeRequest::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/monitoreo/cambios/'.$cr->getKey().'/aprobar', [
            'review_notes' => 'Aprobado sin impacto en presupuesto.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/monitoreo');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/avanzar-fase', [
            'comment' => 'EVM y control de cambios completados.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey())
        ->assertSessionHas('status');

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Cierre->value);
});

it('impide el acceso a Seguimiento y control a un gerente ajeno al proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'owner@pmbok.test', 'Propietario');
    $other = createTestUser(UserRole::Administrador, 'other@pmbok.test', 'Ajeno');
    $project = createManagedProject($pmo, $owner, 'PRJ-SEG-PRIV');

    $this->actingAs($other)
        ->get('/proyectos/'.$project->getKey().'/monitoreo')
        ->assertForbidden();

    $this->actingAs($other)
        ->post('/proyectos/'.$project->getKey().'/monitoreo/evm', [
            'measurement_date' => '2026-04-15',
            'bac' => 10000,
            'pv' => 5000,
            'ev' => 5000,
            'ac' => 5000,
        ])
        ->assertForbidden();
});
