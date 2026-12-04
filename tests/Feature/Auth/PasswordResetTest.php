<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function (): void {
    AuditLog::query()->delete();
    User::query()->delete();
    DB::connection('mongodb')->table('password_reset_tokens')->delete();
});

it('muestra el formulario de recuperación de contraseña', function (): void {
    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('Recuperar contraseña');
});

it('envía enlace de recuperación y permite restablecer la contraseña auditando el evento', function (): void {
    Notification::fake();

    $user = User::query()->create([
        'name' => 'Gerente Recuperación',
        'email' => 'recuperar@pmbok.test',
        'password' => 'Anterior123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $this->post('/forgot-password', [
        'email' => 'recuperar@pmbok.test',
    ])->assertSessionHas('status');

    $token = Password::broker()->createToken($user);

    $this->get('/reset-password/'.$token.'?email=recuperar@pmbok.test')
        ->assertOk()
        ->assertSee('Nueva contraseña');

    $this->post('/reset-password', [
        'token' => $token,
        'email' => 'recuperar@pmbok.test',
        'password' => 'NuevaClave456!',
        'password_confirmation' => 'NuevaClave456!',
    ])->assertRedirect('/login')
        ->assertSessionHas('status');

    $user->refresh();
    expect(Hash::check('NuevaClave456!', $user->password))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'auth.password_reset')->count())->toBe(1);
});
