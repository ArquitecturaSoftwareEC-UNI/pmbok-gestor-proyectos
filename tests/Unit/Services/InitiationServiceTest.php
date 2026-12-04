<?php

use App\Enums\CharterStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectStatus;
use App\Enums\StakeholderLevel;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\InitiationService;
use App\Services\PhaseEngineService;

beforeEach(function (): void {
    Stakeholder::query()->delete();
    ProjectCharter::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('guarda y aprueba el Acta de Constitución completando automáticamente INI-ACTA', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = createManagedProject($pmo, $manager, 'PRJ-ACTA');

    $audit = new AuditLogService;
    $engine = new PhaseEngineService($audit);
    $service = new InitiationService($audit, $engine);

    expect(fn () => $service->approveCharter($project, 'Sponsor', 'Aprobado', $manager))
        ->toThrow(DomainException::class, 'Debes guardar el Acta');

    $charter = $service->saveCharter($project, [
        'justification' => 'Modernizar la plataforma institucional.',
        'objectives' => 'Reducir tiempos de respuesta en 40 %.',
        'high_level_scope' => 'Módulos de portafolio, fases y reportes.',
        'approved_budget' => 75000,
        'development_approach' => DevelopmentApproach::Hibrido->value,
    ], $manager);

    expect($charter->status)->toBe(CharterStatus::Borrador->value)
        ->and($charter->approachEnum())->toBe(DevelopmentApproach::Hibrido)
        ->and(AuditLog::query()->where('action', 'charter.saved')->count())->toBe(1);

    $approved = $service->approveCharter($project, 'Dirección General', 'Aprobada en comité.', $manager);
    $project->refresh();

    $actaDeliverable = collect($project->deliverables)->firstWhere('code', 'INI-ACTA');

    expect($approved->isApproved())->toBeTrue()
        ->and($actaDeliverable['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'charter.approved')->count())->toBe(1);
});

it('calcula la matriz Poder/Interés y sincroniza el entregable INI-INTERESADOS', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = createManagedProject($pmo, $manager, 'PRJ-STK');

    $audit = new AuditLogService;
    $service = new InitiationService($audit, new PhaseEngineService($audit));

    $s1 = $service->addStakeholder($project, [
        'name' => 'Ana Directora',
        'role' => 'Sponsor',
        'organization' => 'Rectorado',
        'power' => StakeholderLevel::Alto->value,
        'interest' => StakeholderLevel::Alto->value,
    ], $manager);

    $s2 = $service->addStakeholder($project, [
        'name' => 'Luis Auditor',
        'role' => 'Auditor',
        'organization' => 'Control Interno',
        'power' => StakeholderLevel::Alto->value,
        'interest' => StakeholderLevel::Bajo->value,
    ], $manager);

    $project->refresh();
    $deliverable = collect($project->deliverables)->firstWhere('code', 'INI-INTERESADOS');
    $matrix = $service->powerInterestMatrix($service->listStakeholders($project));

    expect($s1->engagement_strategy)->toBe('Gestionar de cerca')
        ->and($s2->engagement_strategy)->toBe('Mantener satisfecho')
        ->and($deliverable['completed'])->toBeTrue()
        ->and($matrix['alto_alto']['items'])->toHaveCount(1)
        ->and($matrix['alto_bajo']['items'])->toHaveCount(1);

    $service->removeStakeholder($project, $s1, $manager);
    $service->removeStakeholder($project, $s2, $manager);

    $project->refresh();
    $deliverableAfter = collect($project->deliverables)->firstWhere('code', 'INI-INTERESADOS');

    expect($deliverableAfter['completed'])->toBeFalse()
        ->and(AuditLog::query()->where('action', 'stakeholder.deleted')->count())->toBe(2);
});

it('bloquea modificaciones de fase Inicio en proyectos cerrados', function (): void {
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $closed = createTestProject($manager, [
        'code' => 'PRJ-CLS',
        'status' => ProjectStatus::Cerrado->value,
    ]);

    $audit = new AuditLogService;
    $service = new InitiationService($audit, new PhaseEngineService($audit));

    expect(fn () => $service->saveCharter($closed, [
        'justification' => 'Test',
        'objectives' => 'Test',
        'high_level_scope' => 'Test',
        'approved_budget' => 1000,
        'development_approach' => DevelopmentApproach::Predictivo->value,
    ], $manager))->toThrow(DomainException::class, 'proyecto cerrado');

    expect(fn () => $service->addStakeholder($closed, [
        'name' => 'Persona',
        'role' => 'Rol',
        'organization' => 'Org',
        'power' => StakeholderLevel::Bajo->value,
        'interest' => StakeholderLevel::Bajo->value,
    ], $manager))->toThrow(DomainException::class, 'proyecto cerrado');
});
