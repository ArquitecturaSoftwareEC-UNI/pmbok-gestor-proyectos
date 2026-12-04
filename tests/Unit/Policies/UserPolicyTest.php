<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    User::query()->delete();
});

it('permite al Superadmin gestionar usuarios y consultar auditoría, pero no desactivarse a sí mismo', function (): void {
    $superadmin = User::query()->create([
        'name' => 'PMO Lead',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $manager = User::query()->create([
        'name' => 'Gerente 1',
        'email' => 'gerente1@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $userPolicy = new UserPolicy;
    $auditPolicy = new AuditLogPolicy;

    expect($userPolicy->viewAny($superadmin))->toBeTrue()
        ->and($userPolicy->create($superadmin))->toBeTrue()
        ->and($userPolicy->update($superadmin, $manager))->toBeTrue()
        ->and($userPolicy->toggleActive($superadmin, $manager))->toBeTrue()
        ->and($userPolicy->toggleActive($superadmin, $superadmin))->toBeFalse()
        ->and($auditPolicy->viewAny($superadmin))->toBeTrue();
});

it('deniega al Administrador la gestión de usuarios y la consulta de auditoría', function (): void {
    $manager = User::query()->create([
        'name' => 'Gerente 1',
        'email' => 'gerente1@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $otherManager = User::query()->create([
        'name' => 'Gerente 2',
        'email' => 'gerente2@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $userPolicy = new UserPolicy;
    $auditPolicy = new AuditLogPolicy;

    expect($userPolicy->viewAny($manager))->toBeFalse()
        ->and($userPolicy->create($manager))->toBeFalse()
        ->and($userPolicy->update($manager, $otherManager))->toBeFalse()
        ->and($userPolicy->toggleActive($manager, $otherManager))->toBeFalse()
        ->and($auditPolicy->viewAny($manager))->toBeFalse();
});

it('garantiza el aislamiento por proyecto mediante el Gate access-project', function (): void {
    $superadmin = User::query()->create([
        'name' => 'PMO Lead',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $managerA = User::query()->create([
        'name' => 'Gerente A',
        'email' => 'a@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $managerB = User::query()->create([
        'name' => 'Gerente B',
        'email' => 'b@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $inactiveManager = User::query()->create([
        'name' => 'Gerente Inactivo',
        'email' => 'inactivo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => false,
    ]);

    $projectOwnerId = (string) $managerA->getKey();

    expect(Gate::forUser($superadmin)->allows('access-project', $projectOwnerId))->toBeTrue()
        ->and(Gate::forUser($managerA)->allows('access-project', $projectOwnerId))->toBeTrue()
        ->and(Gate::forUser($managerB)->allows('access-project', $projectOwnerId))->toBeFalse()
        ->and(Gate::forUser($inactiveManager)->allows('access-project', (string) $inactiveManager->getKey()))->toBeFalse();
});
