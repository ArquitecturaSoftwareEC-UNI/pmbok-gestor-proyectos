<?php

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

beforeEach(function (): void {
    LessonLearned::query()->delete();
    ProjectClosure::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite registrar informe de cierre, lecciones aprendidas y cerrar formalmente el proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente A');
    $project = createManagedProject($pmo, $manager, 'PRJ-CIE-01');
    $project->current_phase = ProjectPhase::Cierre->value;
    $project->save();

    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey().'/cierre')
        ->assertOk()
        ->assertSee('Fase de Cierre');

    $this->actingAs($manager)
        ->put('/proyectos/'.$project->getKey().'/cierre/informe', [
            'executive_summary' => 'Entrega completa del gestor PMBOK 7.',
            'objectives_achievement' => '100 % de entregables aceptados.',
            'final_cost' => 49000,
            'actual_end_date' => '2026-07-01',
            'handover_notes' => 'Manual operativo entregado.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/cierre');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/cierre/lecciones', [
            'category' => 'Equipo',
            'type' => LessonType::Exito->value,
            'situation' => 'Revisiones semanales con el Sponsor.',
            'impact' => 'Aprobación ágil sin rechazos.',
            'recommendation' => 'Replicar cadencia semanal en futuros proyectos.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/cierre');

    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/cierre/cerrar', [
            'sponsor_acceptance_name' => 'Dirección de TI',
            'closure_notes' => 'Cierre formal aprobado sin pendientes.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey().'/cierre')
        ->assertSessionHas('status');

    $project->refresh();
    expect($project->status)->toBe(ProjectStatus::Cerrado->value)
        ->and($project->isClosed())->toBeTrue();
});

it('impide el acceso a la fase Cierre a un gerente ajeno al proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'owner@pmbok.test', 'Propietario');
    $other = createTestUser(UserRole::Administrador, 'other@pmbok.test', 'Ajeno');
    $project = createManagedProject($pmo, $owner, 'PRJ-CIE-PRIV');

    $this->actingAs($other)
        ->get('/proyectos/'.$project->getKey().'/cierre')
        ->assertForbidden();

    $this->actingAs($other)
        ->put('/proyectos/'.$project->getKey().'/cierre/informe', [
            'executive_summary' => 'Intento no autorizado',
            'objectives_achievement' => 'Intento',
            'final_cost' => 1000,
            'actual_end_date' => '2026-07-01',
        ])
        ->assertForbidden();
});
