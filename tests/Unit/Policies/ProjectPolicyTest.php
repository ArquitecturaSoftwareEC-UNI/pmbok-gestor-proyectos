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
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $owner = createTestUser(UserRole::Administrador, 'propio@pmbok.test', 'Gerente Propio');
    $other = createTestUser(UserRole::Administrador, 'ajeno@pmbok.test', 'Gerente Ajeno');

    $activeProject = createTestProject($owner, [
        'code' => 'PRJ-ACT',
        'name' => 'Activo',
    ]);

    $closedProject = createTestProject($owner, [
        'code' => 'PRJ-CLS',
        'name' => 'Cerrado',
        'current_phase' => ProjectPhase::Cierre->value,
        'status' => ProjectStatus::Cerrado->value,
    ]);

    $inactivePmo = createTestUser(UserRole::Superadmin, 'inactivo-pmo@pmbok.test', 'PMO Inactivo');
    $inactivePmo->is_active = false;
    $inactivePmo->save();

    $policy = new ProjectPolicy;
    $templatePolicy = new PhaseDeliverableTemplatePolicy;

    expect($policy->create($pmo))->toBeTrue()
        ->and($policy->create($owner))->toBeFalse()
        ->and($policy->viewPortfolioCmi($pmo))->toBeTrue()
        ->and($policy->viewPortfolioCmi($owner))->toBeFalse()
        ->and($policy->viewPortfolioCmi($inactivePmo))->toBeFalse()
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
