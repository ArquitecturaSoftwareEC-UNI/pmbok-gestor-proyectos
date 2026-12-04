<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;

beforeEach(function (): void {
    AuditLog::query()->delete();
    User::query()->delete();
});

it('registra un evento de auditoría con actor, acción, valores anteriores y nuevos', function (): void {
    $actor = User::query()->create([
        'name' => 'Líder PMO',
        'email' => 'pmo@pmbok.test',
        'password' => 'Secreta123!',
        'role' => UserRole::Superadmin->value,
        'is_active' => true,
    ]);

    $service = new AuditLogService;

    $log = $service->record(
        action: 'user.updated',
        entityType: 'User',
        entityId: 'user-123',
        actor: $actor,
        oldValues: ['role' => 'administrador'],
        newValues: ['role' => 'superadmin'],
        ipAddress: '127.0.0.1',
    );

    expect($log->actor_id)->toBe((string) $actor->getKey())
        ->and($log->actor_name)->toBe('Líder PMO')
        ->and($log->actor_email)->toBe('pmo@pmbok.test')
        ->and($log->action)->toBe('user.updated')
        ->and($log->entity_type)->toBe('User')
        ->and($log->entity_id)->toBe('user-123')
        ->and($log->old_values)->toBe(['role' => 'administrador'])
        ->and($log->new_values)->toBe(['role' => 'superadmin'])
        ->and($log->ip_address)->toBe('127.0.0.1');
});

it('filtra la bitácora por acción y por tipo de entidad', function (): void {
    $service = new AuditLogService;

    $service->record('auth.login', 'Auth', null, null, null, ['email' => 'a@pmbok.test']);
    $service->record('user.created', 'User', 'u1', null, null, ['email' => 'b@pmbok.test']);
    $service->record('user.deactivated', 'User', 'u1', null, ['is_active' => true], ['is_active' => false]);

    $byAction = $service->search(['action' => 'user.created']);
    expect($byAction->total())->toBe(1)
        ->and($byAction->items()[0]->action)->toBe('user.created');

    $byEntity = $service->search(['entity_type' => 'User']);
    expect($byEntity->total())->toBe(2);
});
