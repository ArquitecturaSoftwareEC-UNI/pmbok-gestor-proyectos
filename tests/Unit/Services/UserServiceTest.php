<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\UserService;

beforeEach(function (): void {
    AuditLog::query()->delete();
    User::query()->delete();
});

it('crea un usuario y registra la acción en la bitácora de auditoría', function (): void {
    $actor = User::query()->create([
        'name' => 'Superadmin',
        'email' => 'admin@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $service = new UserService(new AuditLogService);

    $created = $service->create([
        'name' => 'Ana Gerente',
        'email' => 'ANA@PMBOK.TEST',
        'password' => 'ClaveSegura123!',
        'role' => UserRole::Administrador->value,
    ], $actor, '10.0.0.1');

    expect($created->email)->toBe('ana@pmbok.test')
        ->and($created->role)->toBe(UserRole::Administrador->value)
        ->and($created->is_active)->toBeTrue();

    $log = AuditLog::query()->where('action', 'user.created')->first();
    expect($log)->not->toBeNull()
        ->and($log->entity_id)->toBe((string) $created->getKey())
        ->and($log->new_values['email'])->toBe('ana@pmbok.test');
});

it('actualiza rol y nombre de usuario registrando valores anteriores y nuevos', function (): void {
    $actor = User::query()->create([
        'name' => 'Superadmin',
        'email' => 'admin@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $target = User::query()->create([
        'name' => 'Carlos',
        'email' => 'carlos@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $service = new UserService(new AuditLogService);

    $updated = $service->update($target, [
        'name' => 'Carlos PMO',
        'email' => 'carlos@pmbok.test',
        'role' => UserRole::Superadmin->value,
    ], $actor);

    expect($updated->name)->toBe('Carlos PMO')
        ->and($updated->role)->toBe(UserRole::Superadmin->value);

    $log = AuditLog::query()->where('action', 'user.updated')->first();
    expect($log)->not->toBeNull()
        ->and($log->old_values['role'])->toBe(UserRole::Administrador->value)
        ->and($log->new_values['role'])->toBe(UserRole::Superadmin->value);
});

it('desactiva y reactiva un usuario registrando ambos eventos en la auditoría', function (): void {
    $actor = User::query()->create([
        'name' => 'Superadmin',
        'email' => 'admin@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $target = User::query()->create([
        'name' => 'Luis',
        'email' => 'luis@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $service = new UserService(new AuditLogService);

    $deactivated = $service->toggleActive($target, $actor);
    expect($deactivated->is_active)->toBeFalse();

    $reactivated = $service->toggleActive($deactivated, $actor);
    expect($reactivated->is_active)->toBeTrue();

    expect(AuditLog::query()->where('action', 'user.deactivated')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'user.activated')->count())->toBe(1);
});
