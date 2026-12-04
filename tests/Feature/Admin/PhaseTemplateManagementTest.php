<?php

use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;

beforeEach(function (): void {
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('permite al Superadmin gestionar plantillas de entregables por fase y bloquea al Administrador', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');

    $this->actingAs($manager)
        ->get('/admin/entregables-fase')
        ->assertForbidden();

    $this->actingAs($pmo)
        ->get('/admin/entregables-fase')
        ->assertOk()
        ->assertSee('Entregables obligatorios por fase');

    $this->actingAs($pmo)
        ->post('/admin/entregables-fase', [
            'code' => 'INI-CASO-NEGOCIO',
            'name' => 'Caso de negocio',
            'phase' => ProjectPhase::Inicio->value,
            'pmbok_domains' => 'Interesados, Enfoque de desarrollo y ciclo de vida',
            'required' => '1',
        ])
        ->assertRedirect('/admin/entregables-fase');

    $tpl = PhaseDeliverableTemplate::query()->where('code', 'INI-CASO-NEGOCIO')->first();
    expect($tpl)->not->toBeNull()
        ->and($tpl->required)->toBeTrue();

    $this->actingAs($pmo)
        ->delete('/admin/entregables-fase/'.$tpl->getKey())
        ->assertRedirect('/admin/entregables-fase');

    expect(PhaseDeliverableTemplate::query()->where('code', 'INI-CASO-NEGOCIO')->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'phase_template.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'phase_template.deleted')->count())->toBe(1);
});
