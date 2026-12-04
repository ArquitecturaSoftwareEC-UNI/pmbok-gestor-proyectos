<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;

beforeEach(function (): void {
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite al Superadmin listar, crear, editar y desactivar usuarios', function (): void {
    $superadmin = User::query()->create([
        'name' => 'Líder PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $this->actingAs($superadmin)
        ->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('Gestión de usuarios')
        ->assertSee('Líder PMO');

    $this->actingAs($superadmin)
        ->get('/admin/usuarios/crear')
        ->assertOk()
        ->assertSee('Crear usuario');

    $this->actingAs($superadmin)
        ->post('/admin/usuarios', [
            'name' => 'María Gerente',
            'email' => 'maria@pmbok.test',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
            'role' => UserRole::Administrador->value,
        ])
        ->assertRedirect('/admin/usuarios');

    $created = User::query()->where('email', 'maria@pmbok.test')->first();
    expect($created)->not->toBeNull()
        ->and($created->isAdministrador())->toBeTrue();

    $this->actingAs($superadmin)
        ->get('/admin/usuarios/'.$created->getKey().'/editar')
        ->assertOk()
        ->assertSee('Editar usuario');

    $this->actingAs($superadmin)
        ->put('/admin/usuarios/'.$created->getKey(), [
            'name' => 'María PMO',
            'email' => 'maria@pmbok.test',
            'role' => UserRole::Superadmin->value,
        ])
        ->assertRedirect('/admin/usuarios');

    $created->refresh();
    expect($created->name)->toBe('María PMO')
        ->and($created->role)->toBe(UserRole::Superadmin->value);

    $this->actingAs($superadmin)
        ->patch('/admin/usuarios/'.$created->getKey().'/estado')
        ->assertRedirect('/admin/usuarios');

    $created->refresh();
    expect($created->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('action', 'user.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'user.updated')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'user.deactivated')->count())->toBe(1);
});

it('impide al Administrador acceder a la gestión de usuarios (403)', function (): void {
    $manager = User::query()->create([
        'name' => 'Gerente',
        'email' => 'gerente@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $this->actingAs($manager)
        ->get('/admin/usuarios')
        ->assertForbidden();

    $this->actingAs($manager)
        ->post('/admin/usuarios', [
            'name' => 'Intento',
            'email' => 'intento@pmbok.test',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
            'role' => UserRole::Administrador->value,
        ])
        ->assertForbidden();
});
