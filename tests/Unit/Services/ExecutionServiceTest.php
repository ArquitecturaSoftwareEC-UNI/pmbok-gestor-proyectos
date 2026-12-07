<?php

use App\Enums\DeliverableStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Enums\TeamIssueStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ExecutionDeliverable;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\AuditLogService;
use App\Services\ExecutionService;
use App\Services\PhaseEngineService;

beforeEach(function (): void {
    ProjectIssue::query()->delete();
    WorkLog::query()->delete();
    ExecutionDeliverable::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

function moveProjectToExecution(Project $project): Project
{
    $project->current_phase = ProjectPhase::Ejecucion->value;
    $project->save();

    return $project;
}

it('gestiona entregables con aceptación/rechazo del cliente y sincroniza EJE-ENTREGABLES', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToExecution(createManagedProject($pmo, $manager, 'PRJ-EJE-01'));

    $audit = new AuditLogService;
    $service = new ExecutionService($audit, new PhaseEngineService($audit));

    $deliverable = $service->createDeliverable($project, [
        'wbs_code' => 'EDT-1.1',
        'title' => 'Módulo de Autenticación y Roles',
        'description' => 'Control de acceso basado en roles.',
        'acceptance_criteria' => 'Pruebas de autorización al 100 %.',
        'responsible_name' => 'Ana Desarrolladora',
        'planned_value' => 12000,
    ], $manager);

    $project->refresh();
    $ejeEntregables = collect($project->deliverables)->firstWhere('code', 'EJE-ENTREGABLES');

    expect($deliverable->status)->toBe(DeliverableStatus::Pendiente->value)
        ->and($ejeEntregables['completed'])->toBeFalse();

    $accepted = $service->acceptDeliverable($project, $deliverable, 'Director TI', 'Cumple criterios de calidad.', $manager);
    $project->refresh();
    $ejeEntregablesAfterAccept = collect($project->deliverables)->firstWhere('code', 'EJE-ENTREGABLES');

    expect($accepted->status)->toBe(DeliverableStatus::Aceptado->value)
        ->and($accepted->progress_percent)->toBe(100)
        ->and($ejeEntregablesAfterAccept['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'execution_deliverable.accepted')->count())->toBe(1);

    $rejected = $service->rejectDeliverable($project, $accepted, 'Requiere ajuste en mensajes de error.', $manager);
    $project->refresh();
    $ejeEntregablesAfterReject = collect($project->deliverables)->firstWhere('code', 'EJE-ENTREGABLES');

    expect($rejected->status)->toBe(DeliverableStatus::Rechazado->value)
        ->and($ejeEntregablesAfterReject['completed'])->toBeFalse()
        ->and(AuditLog::query()->where('action', 'execution_deliverable.rejected')->count())->toBe(1);
});

it('registra horas, costos reales, impedimentos y sincroniza EJE-AVANCE', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToExecution(createManagedProject($pmo, $manager, 'PRJ-EJE-02'));

    $audit = new AuditLogService;
    $service = new ExecutionService($audit, new PhaseEngineService($audit));

    $deliverable = $service->createDeliverable($project, [
        'wbs_code' => 'EDT-2.1',
        'title' => 'API de Reportes',
        'acceptance_criteria' => 'Latencia menor a 300ms.',
        'responsible_name' => 'Carlos Backend',
        'planned_value' => 10000,
    ], $manager);

    $log = $service->recordWorkLog($project, [
        'deliverable_id' => (string) $deliverable->getKey(),
        'team_member' => 'Carlos Backend',
        'work_date' => '2026-03-10',
        'hours_worked' => 16,
        'actual_cost' => 1200,
        'progress_summary' => 'Endpoints implementados y probados.',
        'progress_percent' => 60,
    ], $manager);

    $deliverable->refresh();
    $project->refresh();
    $ejeAvance = collect($project->deliverables)->firstWhere('code', 'EJE-AVANCE');
    $summary = $service->summarizeExecution($project);

    expect($log->hours_worked)->toBe(16.0)
        ->and($deliverable->progress_percent)->toBe(60)
        ->and($deliverable->status)->toBe(DeliverableStatus::EnProgreso->value)
        ->and($ejeAvance['completed'])->toBeTrue()
        ->and($summary['total_hours'])->toBe(16.0)
        ->and($summary['total_actual_cost'])->toBe(1200.0)
        ->and($summary['earned_value_estimate'])->toBe(6000.0);

    $issue = $service->createIssue($project, [
        'code' => 'IMP-01',
        'title' => 'Bloqueo en servidor de pruebas',
        'severity' => RiskLevel::Alto->value,
        'owner' => 'DevOps',
    ], $manager);

    $resolved = $service->resolveIssue($project, $issue, 'Contenedor reiniciado y memoria ampliada.', $manager);

    expect($resolved->status)->toBe(TeamIssueStatus::Resuelto->value)
        ->and(AuditLog::query()->where('action', 'project_issue.resolved')->count())->toBe(1);
});

it('bloquea mutaciones de ejecución en proyectos cerrados o entregables de otro proyecto', function (): void {
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $closed = createTestProject($manager, [
        'code' => 'PRJ-EJE-CLS',
        'current_phase' => ProjectPhase::Ejecucion->value,
        'status' => ProjectStatus::Cerrado->value,
    ]);
    $other = createTestProject($manager, [
        'code' => 'PRJ-EJE-OTH',
        'current_phase' => ProjectPhase::Ejecucion->value,
    ]);
    $active = createTestProject($manager, [
        'code' => 'PRJ-EJE-ACT',
        'current_phase' => ProjectPhase::Ejecucion->value,
    ]);

    $audit = new AuditLogService;
    $service = new ExecutionService($audit, new PhaseEngineService($audit));

    expect(fn () => $service->createDeliverable($closed, [
        'wbs_code' => 'EDT-1',
        'title' => 'Test',
        'acceptance_criteria' => 'Test',
        'responsible_name' => 'Test',
        'planned_value' => 100,
    ], $manager))->toThrow(DomainException::class, 'proyecto cerrado');

    $foreignDeliverable = $service->createDeliverable($other, [
        'wbs_code' => 'EDT-9',
        'title' => 'Otro',
        'acceptance_criteria' => 'Otro',
        'responsible_name' => 'Otro',
        'planned_value' => 500,
    ], $manager);

    expect(fn () => $service->acceptDeliverable($active, $foreignDeliverable, 'Cliente', 'Ok', $manager))
        ->toThrow(DomainException::class, 'no pertenece al proyecto');
});
