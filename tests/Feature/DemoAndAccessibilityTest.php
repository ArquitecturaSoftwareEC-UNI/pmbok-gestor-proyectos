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
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    Stakeholder::query()->delete();
    ProjectCharter::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('siembra de forma idempotente 1 superadmin, 3 gerentes y 5 proyectos en distintas fases PMBOK 7', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', UserRole::Superadmin->value)->count())->toBe(1)
        ->and(User::query()->where('role', UserRole::Administrador->value)->count())->toBe(3)
        ->and(Project::query()->count())->toBe(5)
        ->and(ProjectCharter::query()->count())->toBeGreaterThanOrEqual(4)
        ->and(Stakeholder::query()->count())->toBeGreaterThanOrEqual(5);

    $seededPhases = Project::query()->pluck('current_phase')->unique()->values()->all();
    foreach (ProjectPhase::values() as $expectedPhase) {
        expect($seededPhases)->toContain($expectedPhase);
    }
});

it('presenta mensajes de validación del framework en español mediante lang/es', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'mgr@pmbok.test', 'Gerente');

    $response = $this->actingAs($pmo)
        ->from('/proyectos/crear')
        ->post('/proyectos', [
            'code' => str_repeat('X', 45),
            'name' => 'Proyecto Prueba Idioma',
            'description' => 'Descripción válida',
            'sponsor' => 'Sponsor',
            'manager_id' => (string) $manager->getKey(),
            'preliminary_budget' => 10000,
            'start_date' => 'fecha-invalida',
        ]);

    $response->assertRedirect('/proyectos/crear')
        ->assertSessionHasErrors(['code', 'start_date']);

    $errors = $response->getSession()->get('errors')->all();
    expect(implode(' ', $errors))->toContain('caracteres')
        ->and(implode(' ', $errors))->toContain('fecha válida')
        ->and(implode(' ', $errors))->not->toContain('must not be greater');
});

it('cumple controles WCAG 2.2 AA, modal dialog seguro y preserva fechas al editar proyectos', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'g@pmbok.test', 'Gerente O\'Connor');

    $project = createTestProject($manager, [
        'code' => 'PRJ-UX-01',
        'name' => 'Proyecto Accesible',
        'start_date' => '2026-03-01',
        'end_date' => '2026-11-30',
    ]);

    $this->actingAs($pmo)
        ->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('id="contenido-principal" tabindex="-1"', false)
        ->assertSee('id="confirm-dialog"', false)
        ->assertSee('aria-current="page"', false)
        ->assertDontSee('onsubmit="return confirm', false);

    $this->actingAs($pmo)
        ->get('/proyectos/'.$project->getKey().'/editar')
        ->assertOk()
        ->assertSee('name="start_date"', false)
        ->assertSee('2026-03-01')
        ->assertSee('2026-11-30');

    $this->actingAs($pmo)
        ->put('/proyectos/'.$project->getKey(), [
            'code' => 'PRJ-UX-01',
            'name' => 'Proyecto Accesible Editado',
            'description' => 'Descripción actualizada',
            'sponsor' => 'Sponsor',
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo->value,
            'preliminary_budget' => 25000,
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    $project->refresh();
    expect($project->start_date)->toBe('2026-03-01')
        ->and($project->end_date)->toBe('2026-11-30');

    $closedProject = createTestProject($manager, [
        'code' => 'PRJ-UX-CLS',
        'name' => 'Proyecto Cerrado UX',
        'current_phase' => ProjectPhase::Cierre->value,
        'status' => ProjectStatus::Cerrado->value,
    ]);

    $this->actingAs($manager)
        ->get('/proyectos/'.$closedProject->getKey().'/inicio')
        ->assertOk()
        ->assertSee('Proyecto en modo de solo lectura');
});
