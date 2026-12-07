<?php

use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\RaciRole;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PlanningBaseline;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\RaciEntry;
use App\Models\User;

beforeEach(function (): void {
    RaciEntry::query()->delete();
    ProjectRisk::query()->delete();
    PlanningBaseline::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite completar Planificación, congelar líneas base y avanzar a Ejecución', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente A');
    $project = createManagedProject($pmo, $manager, 'PRJ-PLA-01');
    $project->current_phase = ProjectPhase::Planificacion->value;
    $project->save();

    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey().'/planificacion')
        ->assertOk()
        ->assertSee('Fase de Planificación');

    $this->actingAs($manager)
        ->put('/proyectos/'.$project->getKey().'/planificacion/alcance', [
            'development_approach' => DevelopmentApproach::Hibrido->value,
            'tailoring_notes' => 'Enfoque híbrido con entregas iterativas.',
            'scope_statement' => 'Sistema de gestión PMBOK 7 completo.',
            'wbs_items' => [
                [
                    'code' => 'EDT-1.1',
                    'title' => 'Gestión de Planificación',
                    'deliverable' => 'Líneas base aprobadas',
                    'acceptance_criteria' => 'Validado por PMO',
                    'estimated_hours' => 32,
                ],
            ],
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    $this->actingAs($manager)
        ->put('/proyectos/'.$project->getKey().'/planificacion/cronograma', [
            'planned_start_date' => '2026-02-01',
            'planned_end_date' => '2026-06-30',
            'cost_baseline' => 50000,
            'schedule_milestones' => [
                [
                    'name' => 'Hito 1: Aprobación de arquitectura',
                    'due_date' => '2026-03-01',
                    'deliverable_code' => 'EDT-1.1',
                    'planned_value' => 15000,
                ],
            ],
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/planificacion/linea-base/aprobar', [
            'approval_notes' => 'Línea base validada y congelada.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/planificacion/riesgos', [
            'code' => 'RSK-01',
            'title' => 'Retraso en integración MongoDB',
            'description' => 'Incompatibilidad de índices en consultas.',
            'category' => 'Técnico',
            'probability' => RiskLevel::Medio->value,
            'impact' => RiskLevel::Alto->value,
            'response_strategy' => 'Mitigar',
            'mitigation_plan' => 'Pruebas de integración tempranas con Docker.',
            'owner' => 'Líder Técnico',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/planificacion/raci', [
            'activity' => 'EDT-1.1 Gestión de Planificación',
            'role_name' => 'Gerente de Proyecto',
            'raci' => RaciRole::A->value,
            'notes' => 'Aprueba líneas base.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/avanzar-fase', [
            'comment' => 'Líneas base congeladas, RACI y riesgos completados.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey())
        ->assertSessionHas('status');

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Ejecucion->value);

    $risk = ProjectRisk::query()->where('project_id', (string) $project->getKey())->firstOrFail();
    $raci = RaciEntry::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)
        ->delete('/proyectos/'.$project->getKey().'/planificacion/riesgos/'.$risk->getKey())
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    $this->actingAs($manager)
        ->delete('/proyectos/'.$project->getKey().'/planificacion/raci/'.$raci->getKey())
        ->assertRedirect('/proyectos/'.$project->getKey().'/planificacion');

    expect(ProjectRisk::query()->count())->toBe(0)
        ->and(RaciEntry::query()->count())->toBe(0);
});

it('impide el acceso a la fase Planificación a un gerente ajeno al proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'owner@pmbok.test', 'Propietario');
    $other = createTestUser(UserRole::Administrador, 'other@pmbok.test', 'Ajeno');
    $project = createManagedProject($pmo, $owner, 'PRJ-PLA-PRIV');

    $this->actingAs($other)
        ->get('/proyectos/'.$project->getKey().'/planificacion')
        ->assertForbidden();

    $this->actingAs($other)
        ->put('/proyectos/'.$project->getKey().'/planificacion/alcance', [
            'development_approach' => DevelopmentApproach::Hibrido->value,
            'scope_statement' => 'Intento no autorizado',
            'wbs_items' => [
                [
                    'code' => 'EDT-1',
                    'title' => 'Item',
                    'deliverable' => 'Del',
                    'acceptance_criteria' => 'Crit',
                    'estimated_hours' => 8,
                ],
            ],
        ])
        ->assertForbidden();
});
