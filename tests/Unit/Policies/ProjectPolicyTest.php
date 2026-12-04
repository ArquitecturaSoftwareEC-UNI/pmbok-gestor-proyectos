<?php

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Policies\PhaseDeliverableTemplatePolicy;
use App\Policies\ProjectPolicy;

beforeEach(function (): void {
    Project::query()->delete();
    User::query()->delete();
});

it('autoriza correctamente proyectos y fases según rol y propiedad del proyecto', function (): void {
    $pmo = User::query()->create([
        'name' => 'PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $owner = User::query()->create([
        'name' => 'Gerente Propio',
        'email' => 'propio@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $other = User::query()->create([
        'name' => 'Gerente Ajeno',
        'email' => 'ajeno@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $activeProject = Project::query()->create([
        'code' => 'PRJ-ACT',
        'name' => 'Activo',
        'description' => 'Desc',
        'sponsor' => 'Sponsor',
        'manager_id' => (string) $owner->getKey(),
        'manager_name' => $owner->name,
        'current_phase' => ProjectPhase::Inicio->value,
        'phase_started_at' => now(),
        'status' => ProjectStatus::Activo->value,
        'preliminary_budget' => 10000,
        'deliverables' => [],
        'phase_approvals' => [],
    ]);

    $closedProject = Project::query()->create([
        'code' => 'PRJ-CLS',
        'name' => 'Cerrado',
        'description' => 'Desc',
        'sponsor' => 'Sponsor',
        'manager_id' => (string) $owner->getKey(),
        'manager_name' => $owner->name,
        'current_phase' => ProjectPhase::Cierre->value,
        'phase_started_at' => now(),
        'status' => ProjectStatus::Cerrado->value,
        'preliminary_budget' => 10000,
        'deliverables' => [],
        'phase_approvals' => [],
    ]);

    $policy = new ProjectPolicy;
    $templatePolicy = new PhaseDeliverableTemplatePolicy;

    expect($policy->create($pmo))->toBeTrue()
        ->and($policy->create($owner))->toBeFalse()
        ->and($policy->view($pmo, $activeProject))->toBeTrue()
        ->and($policy->view($owner, $activeProject))->toBeTrue()
        ->and($policy->view($other, $activeProject))->toBeFalse()
        ->and($policy->managePhase($owner, $activeProject))->toBeTrue()
        ->and($policy->managePhase($other, $activeProject))->toBeFalse()
        ->and($policy->update($pmo, $closedProject))->toBeFalse()
        ->and($policy->managePhase($pmo, $closedProject))->toBeFalse()
        ->and($templatePolicy->manage($pmo))->toBeTrue()
        ->and($templatePolicy->manage($owner))->toBeFalse();
});
