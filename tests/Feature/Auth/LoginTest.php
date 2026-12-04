<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;

beforeEach(function (): void {
    AuditLog::query()->delete();
    User::query()->delete();
});

it('muestra el formulario de inicio de sesión en español', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Iniciar sesión')
        ->assertSee('Correo electrónico')
        ->assertSee('Contraseña');
});

it('permite iniciar y cerrar sesión a un usuario activo y registra auditoría', function (): void {
    $user = User::query()->create([
        'name' => 'Gerente Activo',
        'email' => 'gerente@pmbok.test',
        'password' => 'ClaveSegura123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $this->post('/login', [
        'email' => 'gerente@pmbok.test',
        'password' => 'ClaveSegura123!',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect(AuditLog::query()->where('action', 'auth.login')->count())->toBe(1);

    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('Gerente Activo');

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.logout')->count())->toBe(1);
});

it('rechaza credenciales inválidas con mensaje claro', function (): void {
    User::query()->create([
        'name' => 'Usuario',
        'email' => 'usuario@pmbok.test',
        'password' => 'ClaveCorrecta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => 'usuario@pmbok.test',
            'password' => 'Incorrecta999!',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('impide iniciar sesión a un usuario desactivado', function (): void {
    User::query()->create([
        'name' => 'Usuario Inactivo',
        'email' => 'inactivo@pmbok.test',
        'password' => 'ClaveSegura123!',
        'role' => UserRole::Administrador->value,
        'is_active' => false,
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => 'inactivo@pmbok.test',
            'password' => 'ClaveSegura123!',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('bloquea una sesión activa si el usuario fue desactivado', function (): void {
    $user = User::query()->create([
        'name' => 'Usuario Desactivado',
        'email' => 'bloqueado@pmbok.test',
        'password' => 'ClaveSegura123!',
        'role' => UserRole::Administrador->value,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
