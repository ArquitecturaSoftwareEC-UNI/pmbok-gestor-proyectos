<?php

use App\Enums\ChangeImpactArea;
use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\EvmMeasurement;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MonitoringService;
use App\Services\PhaseEngineService;

beforeEach(function (): void {
    ChangeRequest::query()->delete();
    EvmMeasurement::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

function moveProjectToMonitoring(Project $project): Project
{
    $project->current_phase = ProjectPhase::SeguimientoControl->value;
    $project->save();

    return $project;
}

it('calcula métricas EVM exactas con casos numéricos conocidos y sincroniza SEG-EVM', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToMonitoring(createManagedProject($pmo, $manager, 'PRJ-SEG-01'));

    $audit = new AuditLogService;
    $service = new MonitoringService($audit, new PhaseEngineService($audit));

    $metrics = $service->calculateEvmMetrics(100000.0, 50000.0, 40000.0, 50000.0);

    expect($metrics['cv'])->toBe(-10000.0)
        ->and($metrics['sv'])->toBe(-10000.0)
        ->and($metrics['cpi'])->toBe(0.8)
        ->and($metrics['spi'])->toBe(0.8)
        ->and($metrics['eac'])->toBe(125000.0)
        ->and($metrics['etc'])->toBe(75000.0)
        ->and($metrics['vac'])->toBe(-25000.0);

    $measurement = $service->recordEvmMeasurement($project, [
        'measurement_date' => '2026-04-01',
        'bac' => 100000,
        'pv' => 50000,
        'ev' => 40000,
        'ac' => 50000,
        'notes' => 'Corte mensual abril: desviación de costo y cronograma.',
    ], $manager);

    $project->refresh();
    $segEvm = collect($project->deliverables)->firstWhere('code', 'SEG-EVM');

    expect($measurement->cpi)->toBe(0.8)
        ->and($measurement->vac)->toBe(-25000.0)
        ->and($segEvm['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'evm.recorded')->count())->toBe(1);
});

it('gestiona solicitudes de cambio, versiona línea base aprobada y sincroniza SEG-CAMBIOS', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToMonitoring(createManagedProject($pmo, $manager, 'PRJ-SEG-02'));

    $audit = new AuditLogService;
    $service = new MonitoringService($audit, new PhaseEngineService($audit));

    $cr = $service->createChangeRequest($project, [
        'code' => 'SC-01',
        'title' => 'Ampliación de módulo de auditoría',
        'description' => 'Agregar exportación CSV firmada.',
        'impact_area' => ChangeImpactArea::Costo->value,
        'cost_delta' => 5000,
        'schedule_delta_days' => 7,
        'justification' => 'Requisito regulatorio nuevo.',
    ], $manager);

    $project->refresh();
    $segCambiosPending = collect($project->deliverables)->firstWhere('code', 'SEG-CAMBIOS');

    expect($cr->status)->toBe(ChangeRequestStatus::Solicitada->value)
        ->and($segCambiosPending['completed'])->toBeFalse();

    $approved = $service->approveChangeRequest($project, $cr, 'Aprobada por comité de control de cambios.', $manager);
    $project->refresh();
    $segCambiosApproved = collect($project->deliverables)->firstWhere('code', 'SEG-CAMBIOS');

    expect($approved->status)->toBe(ChangeRequestStatus::Aprobada->value)
        ->and($segCambiosApproved['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'change_request.approved')->count())->toBe(1);
});

it('bloquea mutaciones de seguimiento en proyectos cerrados o solicitudes de otro proyecto', function (): void {
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $closed = createTestProject($manager, [
        'code' => 'PRJ-SEG-CLS',
        'current_phase' => ProjectPhase::SeguimientoControl->value,
        'status' => ProjectStatus::Cerrado->value,
    ]);
    $other = createTestProject($manager, [
        'code' => 'PRJ-SEG-OTH',
        'current_phase' => ProjectPhase::SeguimientoControl->value,
    ]);
    $active = createTestProject($manager, [
        'code' => 'PRJ-SEG-ACT',
        'current_phase' => ProjectPhase::SeguimientoControl->value,
    ]);

    $audit = new AuditLogService;
    $service = new MonitoringService($audit, new PhaseEngineService($audit));

    expect(fn () => $service->recordEvmMeasurement($closed, [
        'measurement_date' => '2026-04-01',
        'bac' => 10000,
        'pv' => 5000,
        'ev' => 5000,
        'ac' => 5000,
    ], $manager))->toThrow(DomainException::class, 'proyecto cerrado');

    $foreignCr = $service->createChangeRequest($other, [
        'code' => 'SC-99',
        'title' => 'Cambio externo',
        'description' => 'Test',
        'impact_area' => ChangeImpactArea::Alcance->value,
        'cost_delta' => 0,
        'schedule_delta_days' => 0,
        'justification' => 'Test',
    ], $manager);

    expect(fn () => $service->rejectChangeRequest($active, $foreignCr, 'No aplica', $manager))
        ->toThrow(DomainException::class, 'no pertenece al proyecto');
});
