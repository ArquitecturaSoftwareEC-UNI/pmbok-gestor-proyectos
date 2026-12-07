<?php

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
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

it('permite al Superadmin consultar el CMI del portafolio y deniega acceso a gerentes', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'Líder PMO');
    $managerA = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente Ana');
    $managerB = createTestUser(UserRole::Administrador, 'b@pmbok.test', 'Gerente Bruno');

    createManagedProject($pmo, $managerA, 'PRJ-PORT-01');
    $critical = createTestProject($managerB, [
        'code' => 'PRJ-PORT-02',
        'name' => 'Sistema Core Financiero',
        'current_phase' => ProjectPhase::Planificacion->value,
        'phase_started_at' => now()->subDays(35),
        'deliverables' => [
            [
                'code' => 'PLA-ENFOQUE',
                'name' => 'Enfoque de desarrollo',
                'phase' => ProjectPhase::Planificacion->value,
                'pmbok_domains' => ['Planificación'],
                'required' => true,
                'completed' => false,
            ],
        ],
    ]);

    $this->actingAs($pmo)
        ->get('/portafolio/cmi')
        ->assertOk()
        ->assertSee('Cuadro de Mando Integral del Portafolio')
        ->assertSee('PRJ-PORT-01')
        ->assertSee($critical->name)
        ->assertSee('Gerente Ana')
        ->assertSee('Gerente Bruno')
        ->assertSee('Crítico');

    $this->actingAs($managerA)
        ->get('/portafolio/cmi')
        ->assertForbidden();
});

it('permite consultar el CMI individual al gerente asignado y al Superadmin pero bloquea a otros gerentes', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'owner@pmbok.test', 'Gerente Propietario');
    $intruder = createTestUser(UserRole::Administrador, 'other@pmbok.test', 'Gerente Ajeno');

    $project = createManagedProject($pmo, $owner, 'PRJ-CMI-IND');
    $project->status = ProjectStatus::Pausado->value;
    $project->phase_started_at = now()->subDays(9);
    $project->save();

    $this->actingAs($owner)
        ->get('/proyectos/'.$project->getKey().'/cmi')
        ->assertOk()
        ->assertSee('Cuadro de Mando Integral')
        ->assertSee('PRJ-CMI-IND')
        ->assertSee('En atención')
        ->assertSee('Acta de constitución del proyecto');

    $this->actingAs($pmo)
        ->get('/proyectos/'.$project->getKey().'/cmi')
        ->assertOk()
        ->assertSee('PRJ-CMI-IND');

    $this->actingAs($intruder)
        ->get('/proyectos/'.$project->getKey().'/cmi')
        ->assertForbidden();
});

it('muestra en el panel principal únicamente los indicadores CMI correspondientes al rol autenticado', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'Directora PMO');
    $managerA = createTestUser(UserRole::Administrador, 'a@pmbok.test', 'Gerente Alfa');
    $managerB = createTestUser(UserRole::Administrador, 'b@pmbok.test', 'Gerente Beta');

    createTestProject($managerA, [
        'code' => 'PRJ-SOLO-A',
        'name' => 'Portal Académico Alfa',
    ]);

    createTestProject($managerB, [
        'code' => 'PRJ-SOLO-B',
        'name' => 'ERP Administrativo Beta',
    ]);

    $this->actingAs($managerA)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Bienvenido, Gerente Alfa')
        ->assertSee('Portal Académico Alfa')
        ->assertDontSee('ERP Administrativo Beta')
        ->assertDontSee('Abrir CMI del portafolio');

    $this->actingAs($pmo)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Bienvenido, Directora PMO')
        ->assertSee('Abrir CMI del portafolio');
});
