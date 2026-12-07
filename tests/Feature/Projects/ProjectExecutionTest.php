<?php

use App\Enums\ProjectPhase;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ExecutionDeliverable;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\User;
use App\Models\WorkLog;

beforeEach(function (): void {
    ProjectIssue::query()->delete();
    WorkLog::query()->delete();
    ExecutionDeliverable::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite completar Ejecución (entregables aceptados + avance) y avanzar a Seguimiento y control', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente A');
    $project = createManagedProject($pmo, $manager, 'PRJ-EJE-01');
    $project->current_phase = ProjectPhase::Ejecucion->value;
    $project->save();

    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey().'/ejecucion')
        ->assertOk()
        ->assertSee('Fase de Ejecución');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/ejecucion/entregables', [
            'wbs_code' => 'EDT-1.1',
            'title' => 'Portal Web PMBOK 7',
            'description' => 'Interfaz principal de portafolio y fases.',
            'acceptance_criteria' => 'WCAG 2.2 AA verificado.',
            'responsible_name' => 'Equipo Frontend',
            'planned_value' => 15000,
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/ejecucion');

    $deliverable = ExecutionDeliverable::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/ejecucion/entregables/'.$deliverable->getKey().'/aceptar', [
            'client_accepted_by' => 'Sponsor Institucional',
            'acceptance_notes' => 'Entregable validado sin observaciones.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/ejecucion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/ejecucion/avance', [
            'deliverable_id' => (string) $deliverable->getKey(),
            'team_member' => 'Ana Desarrolladora',
            'work_date' => '2026-03-15',
            'hours_worked' => 24,
            'actual_cost' => 1800,
            'progress_summary' => 'Desarrollo e integración completados.',
            'progress_percent' => 100,
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/ejecucion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/ejecucion/impedimentos', [
            'code' => 'IMP-01',
            'title' => 'Acceso a ambiente QA',
            'severity' => RiskLevel::Medio->value,
            'owner' => 'Infraestructura',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/ejecucion');

    $issue = ProjectIssue::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/ejecucion/impedimentos/'.$issue->getKey().'/resolver', [
            'resolution_notes' => 'Credenciales habilitadas.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/ejecucion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/avanzar-fase', [
            'comment' => 'Entregables aceptados por el cliente y avance registrado.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey())
        ->assertSessionHas('status');

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::SeguimientoControl->value);
});

it('impide el acceso a la fase Ejecución a un gerente ajeno al proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'owner@pmbok.test', 'Propietario');
    $other = createTestUser(UserRole::Administrador, 'other@pmbok.test', 'Ajeno');
    $project = createManagedProject($pmo, $owner, 'PRJ-EJE-PRIV');

    $this->actingAs($other)
        ->get('/proyectos/'.$project->getKey().'/ejecucion')
        ->assertForbidden();

    $this->actingAs($other)
        ->post('/proyectos/'.$project->getKey().'/ejecucion/avance', [
            'team_member' => 'Intruso',
            'work_date' => '2026-03-15',
            'hours_worked' => 4,
            'actual_cost' => 100,
            'progress_summary' => 'Intento no autorizado.',
        ])
        ->assertForbidden();
});
