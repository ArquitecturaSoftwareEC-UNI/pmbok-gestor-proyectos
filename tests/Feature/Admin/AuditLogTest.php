<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;

beforeEach(function (): void {
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite al Superadmin consultar y filtrar la bitácora de auditoría', function (): void {
    $superadmin = User::query()->create([
        'name' => 'Líder PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $service = new AuditLogService;
    $service->record('auth.login', 'Auth', null, $superadmin, null, ['email' => 'pmo@pmbok.test']);
    $service->record('user.created', 'User', 'u-99', $superadmin, null, ['email' => 'nuevo@pmbok.test']);

    $this->actingAs($superadmin)
        ->get('/admin/auditoria')
        ->assertOk()
        ->assertSee('Bitácora de auditoría')
        ->assertSee('auth.login')
        ->assertSee('user.created');

    $this->actingAs($superadmin)
        ->get('/admin/auditoria?action=user.created')
        ->assertOk()
        ->assertSee('user.created')
        ->assertDontSee('auth.login');
});

it('deniega al Administrador la consulta de la bitácora de auditoría (403)', function (): void {
    $manager = User::query()->create([
        'name' => 'Gerente',
        'email' => 'gerente@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Administrador->value,
        'is_active' => true,
    ]);

    $this->actingAs($manager)
        ->get('/admin/auditoria')
        ->assertForbidden();
});
