<?php

use App\Enums\BaselineStatus;
use App\Enums\ChangeImpactArea;
use App\Enums\ChangeRequestStatus;
use App\Enums\ClosureStatus;
use App\Enums\DeliverableStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\HealthSemaphore;
use App\Enums\LessonType;
use App\Enums\ProjectPhase;
use App\Enums\RaciRole;
use App\Enums\RiskLevel;
use App\Enums\TeamIssueStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\EvmMeasurement;
use App\Models\ExecutionDeliverable;
use App\Models\LessonLearned;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PlanningBaseline;
use App\Models\Project;
use App\Models\ProjectClosure;
use App\Models\ProjectIssue;
use App\Models\ProjectRisk;
use App\Models\RaciEntry;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\CmiAnalyticsService;
use App\Services\CmiService;

beforeEach(function (): void {
    LessonLearned::query()->delete();
    ProjectClosure::query()->delete();
    ChangeRequest::query()->delete();
    EvmMeasurement::query()->delete();
    ProjectIssue::query()->delete();
    WorkLog::query()->delete();
    ExecutionDeliverable::query()->delete();
    RaciEntry::query()->delete();
    ProjectRisk::query()->delete();
    PlanningBaseline::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

it('consolida analítica de las 5 fases, 8 dominios PMBOK 7 y exportación CSV para un proyecto', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo-cmi10@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'ger-cmi10@pmbok.test', 'Gerente CMI');
    $project = createManagedProject($pmo, $manager, 'PRJ-CMI10-01');
    $pid = (string) $project->getKey();

    PlanningBaseline::query()->create([
        'project_id' => $pid,
        'version' => 2,
        'development_approach' => DevelopmentApproach::Hibrido->value,
        'scope_statement' => 'Alcance congelado',
        'wbs_items' => [['code' => 'EDT-1', 'title' => 'Módulo', 'deliverable' => 'API', 'acceptance_criteria' => 'OK', 'estimated_hours' => 40]],
        'schedule_milestones' => [['name' => 'Hito 1', 'due_date' => '2026-07-01', 'deliverable_code' => 'EDT-1', 'planned_value' => 10000]],
        'cost_baseline' => 50000,
        'status' => BaselineStatus::Aprobada->value,
    ]);

    ProjectRisk::query()->create([
        'project_id' => $pid,
        'code' => 'RSK-01',
        'title' => 'Riesgo crítico',
        'category' => 'Técnico',
        'probability' => RiskLevel::Alto->value,
        'impact' => RiskLevel::Alto->value,
        'severity_score' => 9,
        'severity_level' => 'Crítico',
        'response_strategy' => 'Mitigar',
        'mitigation_plan' => 'Plan',
        'owner' => 'Líder',
        'status' => 'abierto',
    ]);

    RaciEntry::query()->create([
        'project_id' => $pid,
        'deliverable_code' => 'EDT-1',
        'deliverable_name' => 'API',
        'member_name' => 'Dev 1',
        'raci_role' => RaciRole::R->value,
    ]);

    ExecutionDeliverable::query()->create([
        'project_id' => $pid,
        'wbs_code' => 'EDT-1',
        'title' => 'API REST',
        'acceptance_criteria' => 'Pruebas verdes',
        'responsible_name' => 'Dev 1',
        'planned_value' => 10000,
        'progress_percent' => 100,
        'status' => DeliverableStatus::Aceptado->value,
    ]);

    WorkLog::query()->create([
        'project_id' => $pid,
        'team_member' => 'Dev 1',
        'work_date' => '2026-05-10',
        'hours_worked' => 24.5,
        'actual_cost' => 1850,
        'progress_summary' => 'Entrega completada',
        'recorded_by_id' => (string) $manager->getKey(),
        'recorded_by_name' => $manager->name,
    ]);

    ProjectIssue::query()->create([
        'project_id' => $pid,
        'code' => 'IMP-01',
        'title' => 'Bloqueo de ambiente',
        'severity' => RiskLevel::Alto->value,
        'owner' => 'DevOps',
        'status' => TeamIssueStatus::Abierto->value,
    ]);

    EvmMeasurement::query()->create([
        'project_id' => $pid,
        'measurement_date' => '2026-05-01',
        'bac' => 50000,
        'pv' => 10000,
        'ev' => 10500,
        'ac' => 9800,
        'cv' => 700,
        'sv' => 500,
        'cpi' => 1.07,
        'spi' => 1.05,
        'eac' => 46728.97,
        'etc' => 36928.97,
        'vac' => 3271.03,
        'recorded_by_id' => (string) $manager->getKey(),
        'recorded_by_name' => $manager->name,
    ]);

    ChangeRequest::query()->create([
        'project_id' => $pid,
        'code' => 'CR-01',
        'title' => 'Cambio menor',
        'description' => 'Ajuste',
        'impact_area' => ChangeImpactArea::Alcance->value,
        'cost_delta' => 1200,
        'schedule_delta_days' => 2,
        'justification' => 'Valor',
        'status' => ChangeRequestStatus::Aprobada->value,
        'requested_by_id' => (string) $manager->getKey(),
        'requested_by_name' => $manager->name,
    ]);

    ChangeRequest::query()->create([
        'project_id' => $pid,
        'code' => 'CR-02',
        'title' => 'Cambio pendiente',
        'description' => 'Evaluar',
        'impact_area' => ChangeImpactArea::Costo->value,
        'cost_delta' => 500,
        'schedule_delta_days' => 0,
        'justification' => 'Revisión',
        'status' => ChangeRequestStatus::Solicitada->value,
        'requested_by_id' => (string) $manager->getKey(),
        'requested_by_name' => $manager->name,
    ]);

    ProjectClosure::query()->create([
        'project_id' => $pid,
        'executive_summary' => 'Resumen',
        'objectives_achievement' => 'Logrados',
        'final_cost' => 48000,
        'actual_end_date' => '2026-06-30',
        'status' => ClosureStatus::Borrador->value,
    ]);

    LessonLearned::query()->create([
        'project_id' => $pid,
        'category' => 'Planificación',
        'type' => LessonType::Exito->value,
        'situation' => 'Línea base clara',
        'impact' => 'Menor retrabajo',
        'recommendation' => 'Replicar',
        'recorded_by_name' => $manager->name,
    ]);

    $analyticsService = new CmiAnalyticsService;
    $cmiService = new CmiService($analyticsService);
    $snapshot = $cmiService->projectMetrics($project);
    $analytics = $snapshot['analytics'];

    expect($analytics['baseline_version'])->toBe(2)
        ->and($analytics['baseline_cost'])->toBe(50000.0)
        ->and($analytics['risks_total'])->toBe(1)
        ->and($analytics['risks_high_critical'])->toBe(1)
        ->and($analytics['raci_count'])->toBe(1)
        ->and($analytics['exec_deliverables_accepted'])->toBe(1)
        ->and($analytics['exec_deliverables_pct'])->toBe(100.0)
        ->and($analytics['hours_worked_total'])->toBe(24.5)
        ->and($analytics['actual_cost_total'])->toBe(1850.0)
        ->and($analytics['issues_open'])->toBe(1)
        ->and($analytics['issues_critical_open'])->toBe(1)
        ->and($analytics['latest_evm'])->not->toBeNull()
        ->and($analytics['latest_evm']['cpi'])->toBe(1.07)
        ->and($analytics['changes_pending'])->toBe(1)
        ->and($analytics['changes_approved'])->toBe(1)
        ->and($analytics['approved_cost_delta'])->toBe(1200.0)
        ->and($analytics['lessons_count'])->toBe(1)
        ->and($snapshot['domains_breakdown'])->toHaveCount(8);

    $projectCsv = $analyticsService->projectToCsv($snapshot);
    expect($projectCsv)->toStartWith("\xEF\xBB\xBF")
        ->and($projectCsv)->toContain('PRJ-CMI10-01')
        ->and($projectCsv)->toContain('2026-05-01');
});

it('dispara semáforo crítico y preventivo según índices EVM y filtra el portafolio', function (): void {
    $managerA = createTestUser(UserRole::Administrador, 'evma@pmbok.test', 'Gerente Uno');
    $managerB = createTestUser(UserRole::Administrador, 'evmb@pmbok.test', 'Gerente Dos');

    $criticalProject = createTestProject($managerA, [
        'code' => 'PRJ-EVM-CRIT',
        'current_phase' => ProjectPhase::Ejecucion->value,
        'phase_started_at' => now()->subDays(2),
    ]);
    EvmMeasurement::query()->create([
        'project_id' => (string) $criticalProject->getKey(),
        'measurement_date' => '2026-05-15',
        'bac' => 40000,
        'pv' => 20000,
        'ev' => 14000,
        'ac' => 20000,
        'cv' => -6000,
        'sv' => -6000,
        'cpi' => 0.70,
        'spi' => 0.70,
        'eac' => 57142.86,
        'etc' => 37142.86,
        'vac' => -17142.86,
        'recorded_by_id' => (string) $managerA->getKey(),
        'recorded_by_name' => $managerA->name,
    ]);

    $warnProject = createTestProject($managerB, [
        'code' => 'PRJ-EVM-WARN',
        'current_phase' => ProjectPhase::SeguimientoControl->value,
        'phase_started_at' => now()->subDays(2),
    ]);
    EvmMeasurement::query()->create([
        'project_id' => (string) $warnProject->getKey(),
        'measurement_date' => '2026-05-15',
        'bac' => 40000,
        'pv' => 20000,
        'ev' => 18000,
        'ac' => 20000,
        'cv' => -2000,
        'sv' => -2000,
        'cpi' => 0.90,
        'spi' => 0.90,
        'eac' => 44444.44,
        'etc' => 24444.44,
        'vac' => -4444.44,
        'recorded_by_id' => (string) $managerB->getKey(),
        'recorded_by_name' => $managerB->name,
    ]);

    $analyticsService = new CmiAnalyticsService;
    $cmiService = new CmiService($analyticsService);

    expect($cmiService->projectMetrics($criticalProject)['semaphore'])->toBe(HealthSemaphore::Critico)
        ->and($cmiService->projectMetrics($warnProject)['semaphore'])->toBe(HealthSemaphore::Atencion);

    $filtered = $cmiService->portfolioMetrics(
        phaseFilter: ProjectPhase::SeguimientoControl->value,
        healthFilter: HealthSemaphore::Atencion->value,
        managerFilter: (string) $managerB->getKey(),
    );

    expect($filtered['portfolio_evm']['projects_with_evm'])->toBe(2)
        ->and($filtered['portfolio_evm']['avg_cpi'])->toBe(0.8)
        ->and($filtered['filtered_projects'])->toHaveCount(1)
        ->and($filtered['filtered_projects'][0]['project']->code)->toBe('PRJ-EVM-WARN');

    $portfolioCsv = $analyticsService->portfolioToCsv($filtered);
    expect($portfolioCsv)->toStartWith("\xEF\xBB\xBF")
        ->and($portfolioCsv)->toContain('PRJ-EVM-WARN')
        ->and($portfolioCsv)->not->toContain('PRJ-EVM-CRIT');
});
