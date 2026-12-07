<?php

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\RaciRole;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PlanningBaseline;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\RaciEntry;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PhaseEngineService;
use App\Services\PlanningService;

beforeEach(function (): void {
    RaciEntry::query()->delete();
    ProjectRisk::query()->delete();
    PlanningBaseline::query()->delete();
    Project::query()->delete();
    PhaseDeliverableTemplate::query()->delete();
    AuditLog::query()->delete();
    User::query()->delete();
});

function moveProjectToPlanning(Project $project): Project
{
    $project->current_phase = ProjectPhase::Planificacion->value;
    $project->save();

    return $project;
}

it('guarda alcance, cronograma y congela las líneas base sincronizando PLA-ENFOQUE y PLA-CRONOGRAMA', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToPlanning(createManagedProject($pmo, $manager, 'PRJ-PLA-01'));

    $audit = new AuditLogService;
    $service = new PlanningService($audit, new PhaseEngineService($audit));

    expect(fn () => $service->approveBaseline($project, 'Línea base aprobada', $manager))
        ->toThrow(DomainException::class, 'Debes completar el alcance');

    $baseline = $service->saveScopeAndApproach($project, [
        'development_approach' => DevelopmentApproach::Hibrido->value,
        'tailoring_notes' => 'Sprints quincenales con hitos contractuales.',
        'scope_statement' => 'Plataforma web de gestión PMBOK 7 con MongoDB.',
        'wbs_items' => [
            [
                'code' => 'EDT-1.1',
                'title' => 'Módulo de Planificación',
                'deliverable' => 'Líneas base y riesgos',
                'acceptance_criteria' => 'Pruebas Pest al 80 %',
                'estimated_hours' => 40,
            ],
        ],
    ], $manager);

    $project->refresh();
    $enfoqueDeliverable = collect($project->deliverables)->firstWhere('code', 'PLA-ENFOQUE');

    expect($baseline->status)->toBe(BaselineStatus::Borrador->value)
        ->and($baseline->wbs_items)->toHaveCount(1)
        ->and($enfoqueDeliverable['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'planning_baseline.scope_saved')->count())->toBe(1);

    $baseline = $service->saveScheduleAndCost($project, [
        'planned_start_date' => '2026-01-10',
        'planned_end_date' => '2026-04-30',
        'cost_baseline' => 48000,
        'schedule_milestones' => [
            [
                'name' => 'Entrega MVP Planificación',
                'due_date' => '2026-02-15',
                'deliverable_code' => 'EDT-1.1',
                'planned_value' => 24000,
            ],
        ],
    ], $manager);

    $project->refresh();
    $cronogramaDeliverable = collect($project->deliverables)->firstWhere('code', 'PLA-CRONOGRAMA');

    expect($baseline->cost_baseline)->toBe(48000.0)
        ->and($baseline->schedule_milestones)->toHaveCount(1)
        ->and($cronogramaDeliverable['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'planning_baseline.schedule_saved')->count())->toBe(1);

    $approved = $service->approveBaseline($project, 'Aprobado en comité de cambios.', $manager);

    expect($approved->isApproved())->toBeTrue()
        ->and($approved->version)->toBe(1)
        ->and(AuditLog::query()->where('action', 'planning_baseline.approved')->count())->toBe(1);

    expect(fn () => $service->saveScopeAndApproach($project, [
        'development_approach' => DevelopmentApproach::Predictivo->value,
        'scope_statement' => 'Intento de cambio directo',
        'wbs_items' => [
            [
                'code' => 'EDT-1.2',
                'title' => 'Otro',
                'deliverable' => 'Otro',
                'acceptance_criteria' => 'N/A',
                'estimated_hours' => 10,
            ],
        ],
    ], $manager))->toThrow(DomainException::class, 'congeladas');

    expect(fn () => $service->saveScheduleAndCost($project, [
        'planned_start_date' => '2026-01-10',
        'planned_end_date' => '2026-05-30',
        'cost_baseline' => 99000,
        'schedule_milestones' => [
            [
                'name' => 'Otro hito',
                'due_date' => '2026-03-01',
                'deliverable_code' => 'EDT-1.1',
                'planned_value' => 1000,
            ],
        ],
    ], $manager))->toThrow(DomainException::class, 'congeladas');
});

it('calcula severidad de riesgos, gestiona RACI y sincroniza PLA-RIESGOS', function (): void {
    $pmo = createTestUser(UserRole::Superadmin, 'pmo@pmbok.test', 'PMO');
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $project = moveProjectToPlanning(createManagedProject($pmo, $manager, 'PRJ-PLA-02'));

    $audit = new AuditLogService;
    $service = new PlanningService($audit, new PhaseEngineService($audit));

    $risk = $service->addRisk($project, [
        'code' => 'RSK-01',
        'title' => 'Rotación de desarrolladores clave',
        'description' => 'Salida de personal técnico en sprint crítico.',
        'category' => 'Equipo',
        'probability' => RiskLevel::Alto->value,
        'impact' => RiskLevel::Alto->value,
        'response_strategy' => 'Mitigar',
        'mitigation_plan' => 'Documentación continua y programación en pares.',
        'owner' => 'Gerente de Proyecto',
    ], $manager);

    $project->refresh();
    $deliverableAfterRiskOnly = collect($project->deliverables)->firstWhere('code', 'PLA-RIESGOS');

    expect($risk->severity_score)->toBe(9)
        ->and($risk->severity_level)->toBe('Crítico')
        ->and($deliverableAfterRiskOnly['completed'])->toBeFalse();

    $raci = $service->addRaciEntry($project, [
        'activity' => 'EDT-1.1 Módulo de Planificación',
        'role_name' => 'Arquitecto de Software',
        'raci' => RaciRole::R->value,
        'notes' => 'Responsable de diseño técnico.',
    ], $manager);

    $project->refresh();
    $deliverableAfterBoth = collect($project->deliverables)->firstWhere('code', 'PLA-RIESGOS');

    expect($raci->raci)->toBe('R')
        ->and($deliverableAfterBoth['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'risk.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'raci.created')->count())->toBe(1);

    $service->removeRisk($project, $risk, $manager);
    $project->refresh();
    $deliverableAfterDelete = collect($project->deliverables)->firstWhere('code', 'PLA-RIESGOS');

    expect($deliverableAfterDelete['completed'])->toBeFalse()
        ->and(AuditLog::query()->where('action', 'risk.deleted')->count())->toBe(1);
});

it('bloquea mutaciones de planificación en proyectos cerrados o registros de otro proyecto', function (): void {
    $manager = createTestUser(UserRole::Administrador, 'gerente@pmbok.test', 'Gerente');
    $closed = createTestProject($manager, [
        'code' => 'PRJ-PLA-CLS',
        'current_phase' => ProjectPhase::Planificacion->value,
        'status' => ProjectStatus::Cerrado->value,
    ]);
    $otherProject = createTestProject($manager, [
        'code' => 'PRJ-PLA-OTH',
        'current_phase' => ProjectPhase::Planificacion->value,
    ]);

    $audit = new AuditLogService;
    $service = new PlanningService($audit, new PhaseEngineService($audit));

    expect(fn () => $service->saveScopeAndApproach($closed, [
        'development_approach' => DevelopmentApproach::Adaptativo->value,
        'scope_statement' => 'Test',
        'wbs_items' => [
            [
                'code' => 'EDT-1',
                'title' => 'Item',
                'deliverable' => 'Del',
                'acceptance_criteria' => 'Crit',
                'estimated_hours' => 5,
            ],
        ],
    ], $manager))->toThrow(DomainException::class, 'proyecto cerrado');

    $riskOnOther = $service->addRisk($otherProject, [
        'code' => 'RSK-99',
        'title' => 'Riesgo externo',
        'category' => 'Externo',
        'probability' => RiskLevel::Bajo->value,
        'impact' => RiskLevel::Medio->value,
        'response_strategy' => 'Aceptar',
        'mitigation_plan' => 'Monitoreo mensual.',
        'owner' => 'PMO',
    ], $manager);

    $activeProject = createTestProject($manager, [
        'code' => 'PRJ-PLA-ACT',
        'current_phase' => ProjectPhase::Planificacion->value,
    ]);

    expect(fn () => $service->removeRisk($activeProject, $riskOnOther, $manager))
        ->toThrow(DomainException::class, 'no pertenece al proyecto');
});
