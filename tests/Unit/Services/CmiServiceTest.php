<?php

use App\Enums\CharterStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\HealthSemaphore;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\StakeholderLevel;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\CmiService;

beforeEach(function (): void {
    Stakeholder::query()->delete();
    ProjectCharter::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('calcula métricas de proyecto, contexto de Inicio y semáforo saludable al cumplir entregables', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente A');
    $project = createManagedProject($pmo, $manager, 'PRJ-CMI-01');

    $deliverables = $project->deliverables;
    foreach ($deliverables as $idx => $item) {
        if (($item['phase'] ?? '') === ProjectPhase::Inicio->value) {
            $deliverables[$idx]['completed'] = true;
        }
    }
    $project->deliverables = $deliverables;
    $project->phase_started_at = now()->subDays(5);
    $project->save();

    ProjectCharter::query()->create([
        'project_id' => (string) $project->getKey(),
        'justification' => 'Justificación CMI',
        'objectives' => 'Objetivos medibles',
        'high_level_scope' => 'Alcance inicial',
        'approved_budget' => 72500,
        'development_approach' => DevelopmentApproach::Hibrido->value,
        'status' => CharterStatus::Aprobada->value,
        'sponsor_name' => 'Sponsor Ejecutivo',
        'approved_at' => now(),
    ]);

    Stakeholder::query()->create([
        'project_id' => (string) $project->getKey(),
        'name' => 'Ana Directora',
        'role' => 'Sponsor',
        'organization' => 'Dirección',
        'power' => StakeholderLevel::Alto->value,
        'interest' => StakeholderLevel::Alto->value,
        'engagement_strategy' => 'Gestionar de cerca',
    ]);

    $service = new CmiService;
    $snapshot = $service->projectMetrics($project);

    expect($snapshot['days_in_phase'])->toBe(5)
        ->and($snapshot['phase_required_total'])->toBe(2)
        ->and($snapshot['phase_required_completed'])->toBe(2)
        ->and($snapshot['phase_required_pending'])->toBe(0)
        ->and($snapshot['phase_required_pct'])->toBe(100.0)
        ->and($snapshot['semaphore'])->toBe(HealthSemaphore::Saludable)
        ->and($snapshot['has_alert'])->toBeFalse()
        ->and($snapshot['charter_status'])->toBe('Aprobada por Sponsor')
        ->and($snapshot['effective_budget'])->toBe(72500.0)
        ->and($snapshot['stakeholders_count'])->toBe(1)
        ->and($snapshot['phase_breakdown'])->toHaveCount(5);
});

it('evalúa los umbrales predeterminados del semáforo para estados en atención, crítico y cerrado', function (): void {
    $manager = createTestUser(UserRole::Administrador, 'umbrales@pmbok.test', 'Gerente Umbrales');
    $pendingDeliverable = [
        [
            'code' => 'INI-ACTA',
            'name' => 'Acta de constitución',
            'phase' => ProjectPhase::Inicio->value,
            'pmbok_domains' => ['Interesados'],
            'required' => true,
            'completed' => false,
        ],
    ];

    $service = new CmiService;

    $paused = createTestProject($manager, [
        'code' => 'PRJ-PAU',
        'status' => ProjectStatus::Pausado->value,
        'deliverables' => $pendingDeliverable,
    ]);
    expect($service->projectMetrics($paused)['semaphore'])->toBe(HealthSemaphore::Atencion);

    $slowStart = createTestProject($manager, [
        'code' => 'PRJ-D10',
        'phase_started_at' => now()->subDays(10),
        'deliverables' => $pendingDeliverable,
    ]);
    expect($service->projectMetrics($slowStart)['semaphore'])->toBe(HealthSemaphore::Atencion);

    $warningDays = createTestProject($manager, [
        'code' => 'PRJ-D18',
        'phase_started_at' => now()->subDays(18),
        'deliverables' => array_merge($pendingDeliverable, [
            [
                'code' => 'INI-INTERESADOS',
                'name' => 'Interesados',
                'phase' => ProjectPhase::Inicio->value,
                'pmbok_domains' => ['Interesados'],
                'required' => true,
                'completed' => true,
            ],
        ]),
    ]);
    expect($service->projectMetrics($warningDays)['semaphore'])->toBe(HealthSemaphore::Atencion);

    $criticalDays = createTestProject($manager, [
        'code' => 'PRJ-D35',
        'phase_started_at' => now()->subDays(35),
        'deliverables' => $pendingDeliverable,
    ]);
    expect($service->projectMetrics($criticalDays)['semaphore'])->toBe(HealthSemaphore::Critico);

    $overdue = createTestProject($manager, [
        'code' => 'PRJ-EXP',
        'phase_started_at' => now()->subDays(2),
        'end_date' => now()->subDays(3)->toDateString(),
        'deliverables' => $pendingDeliverable,
    ]);
    expect($service->projectMetrics($overdue)['semaphore'])->toBe(HealthSemaphore::Critico);

    $closed = createTestProject($manager, [
        'code' => 'PRJ-END',
        'current_phase' => ProjectPhase::Cierre->value,
        'status' => ProjectStatus::Cerrado->value,
        'end_date' => now()->subDays(20)->toDateString(),
        'deliverables' => $pendingDeliverable,
    ]);
    $closedSnapshot = $service->projectMetrics($closed);
    expect($closedSnapshot['semaphore'])->toBe(HealthSemaphore::Saludable)
        ->and($closedSnapshot['has_alert'])->toBeFalse();
});

it('agrupa métricas del portafolio por fase y gerente, prioriza alertas y aísla las métricas por gerente', function (): void {
    $managerA = createTestUser(UserRole::Administrador, 'ga@pmbok.test', 'Gerente Alfa');
    $managerB = createTestUser(UserRole::Administrador, 'gb@pmbok.test', 'Gerente Beta');

    $reqPending = [
        [
            'code' => 'PLA-CRONOGRAMA',
            'name' => 'Cronograma',
            'phase' => ProjectPhase::Planificacion->value,
            'pmbok_domains' => ['Planificación'],
            'required' => true,
            'completed' => false,
        ],
    ];

    createTestProject($managerA, [
        'code' => 'PRJ-OK',
        'name' => 'Proyecto Saludable',
        'phase_started_at' => now()->subDays(2),
        'preliminary_budget' => 30000,
    ]);

    createTestProject($managerA, [
        'code' => 'PRJ-WARN',
        'name' => 'Proyecto Atención',
        'status' => ProjectStatus::Pausado->value,
        'phase_started_at' => now()->subDays(12),
        'preliminary_budget' => 40000,
    ]);

    createTestProject($managerB, [
        'code' => 'PRJ-CRIT',
        'name' => 'Proyecto Crítico',
        'current_phase' => ProjectPhase::Planificacion->value,
        'phase_started_at' => now()->subDays(40),
        'preliminary_budget' => 50000,
        'deliverables' => $reqPending,
    ]);

    $service = new CmiService;
    $portfolio = $service->portfolioMetrics();

    expect($portfolio['totals']['total_projects'])->toBe(3)
        ->and($portfolio['totals']['healthy_projects'])->toBe(1)
        ->and($portfolio['totals']['warning_projects'])->toBe(1)
        ->and($portfolio['totals']['critical_projects'])->toBe(1)
        ->and($portfolio['totals']['total_budget'])->toBe(120000.0)
        ->and($portfolio['alert_projects'])->toHaveCount(2)
        ->and($portfolio['alert_projects'][0]['project']->code)->toBe('PRJ-CRIT')
        ->and($portfolio['by_phase'])->toHaveCount(5)
        ->and($portfolio['by_manager'])->toHaveCount(2);

    $managerPanel = $service->managerDashboardMetrics($managerA);
    expect($managerPanel['totals']['total_projects'])->toBe(2)
        ->and($managerPanel['totals']['alert_projects'])->toBe(1);
});
