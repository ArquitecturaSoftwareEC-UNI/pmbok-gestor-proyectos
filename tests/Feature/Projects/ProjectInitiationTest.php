<?php

use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\StakeholderLevel;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;

beforeEach(function (): void {
    Stakeholder::query()->delete();
    ProjectCharter::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite completar Acta e Interesados y desbloquear el paso de Inicio a Planificación', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente A');
    $project = createManagedProject($pmo, $manager, 'PRJ-INI-01');

    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey().'/inicio')
        ->assertOk()
        ->assertSee('Acta de Constitución del Proyecto');

    $this->actingAs($manager)
        ->put('/proyectos/'.$project->getKey().'/inicio/acta', [
            'justification' => 'Alinear proyectos con PMBOK 7.',
            'objectives' => 'Trazabilidad del 100 % de entregables.',
            'high_level_scope' => 'Portafolio, fases e indicadores.',
            'approved_budget' => 65000,
            'development_approach' => DevelopmentApproach::Adaptativo->value,
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/inicio');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/inicio/acta/aprobar', [
            'sponsor_name' => 'Vicerrectorado Académico',
            'approval_notes' => 'Acta aprobada formalmente.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/inicio');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/inicio/interesados', [
            'name' => 'María Líder',
            'role' => 'Product Owner',
            'organization' => 'TI',
            'email' => 'maria@pmbok.test',
            'power' => StakeholderLevel::Bajo->value,
            'interest' => StakeholderLevel::Alto->value,
            'expectations' => 'Entregas quincenales claras.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/inicio');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/avanzar-fase', [
            'comment' => 'Acta aprobada e interesados registrados.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey())
        ->assertSessionHas('status');

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Planificacion->value);

    $stakeholder = Stakeholder::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)
        ->delete('/proyectos/'.$project->getKey().'/inicio/interesados/'.$stakeholder->getKey())
        ->assertRedirect('/proyectos/'.$project->getKey().'/inicio');

    expect(Stakeholder::query()->count())->toBe(0);
});

it('impide el acceso a la fase Inicio a un gerente ajeno al proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'owner@pmbok.test', 'Propietario');
    $other = createTestUser(UserRole::Administrador, 'other@pmbok.test', 'Ajeno');
    $project = createManagedProject($pmo, $owner, 'PRJ-PRIV');

    $this->actingAs($other)
        ->get('/proyectos/'.$project->getKey().'/inicio')
        ->assertForbidden();

    $this->actingAs($other)
        ->put('/proyectos/'.$project->getKey().'/inicio/acta', [
            'justification' => 'Intento',
            'objectives' => 'Intento',
            'high_level_scope' => 'Intento',
            'approved_budget' => 1000,
            'development_approach' => DevelopmentApproach::Hibrido->value,
        ])
        ->assertForbidden();
});
