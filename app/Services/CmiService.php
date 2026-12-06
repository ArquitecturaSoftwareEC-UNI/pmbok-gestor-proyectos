<?php

namespace App\Services;

use App\Enums\HealthSemaphore;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * @phpstan-type PhaseBreakdownItem array{
 *     phase: string,
 *     label: string,
 *     total: int,
 *     completed: int,
 *     pending: int
 * }
 * @phpstan-type ProjectCmiSnapshot array{
 *     project: Project,
 *     phase: ProjectPhase,
 *     status: ProjectStatus,
 *     days_in_phase: int,
 *     phase_required_total: int,
 *     phase_required_completed: int,
 *     phase_required_pending: int,
 *     phase_required_pct: float,
 *     total_deliverables: int,
 *     completed_deliverables: int,
 *     pending_deliverables: int,
 *     overall_pct: float,
 *     missing_required_names: list<string>,
 *     phase_breakdown: list<PhaseBreakdownItem>,
 *     charter_status: string,
 *     effective_budget: float,
 *     stakeholders_count: int,
 *     semaphore: HealthSemaphore,
 *     health_reason: string,
 *     has_alert: bool
 * }
 */
class CmiService
{
    public const EARLY_PROGRESS_DAYS = 7;

    public const WARNING_DAYS_IN_PHASE = 15;

    public const CRITICAL_DAYS_IN_PHASE = 30;

    public const MIN_EARLY_REQUIRED_PCT = 50.0;

    /**
     * @return ProjectCmiSnapshot
     */
    public function projectMetrics(
        Project $project,
        ?ProjectCharter $charter = null,
        ?int $stakeholdersCount = null,
        bool $charterPreloaded = false,
    ): array {
        $projectId = (string) $project->getKey();

        /** @var ProjectCharter|null $resolvedCharter */
        $resolvedCharter = $charterPreloaded
            ? $charter
            : ($charter ?? ProjectCharter::query()->where('project_id', $projectId)->first());

        $resolvedStakeholders = $stakeholdersCount
            ?? Stakeholder::query()->where('project_id', $projectId)->count();

        $phase = $project->phaseEnum();
        $status = $project->statusEnum();
        $daysInPhase = $project->phase_started_at !== null
            ? max(0, (int) floor($project->phase_started_at->diffInDays(now(), false)))
            : 0;

        $deliverables = $project->deliverables;
        $totalDeliverables = count($deliverables);
        $completedDeliverables = 0;
        $phaseRequiredTotal = 0;
        $phaseRequiredCompleted = 0;
        $missingRequiredNames = [];

        /** @var array<string, PhaseBreakdownItem> $byPhaseCounts */
        $byPhaseCounts = [];
        foreach (ProjectPhase::cases() as $case) {
            $byPhaseCounts[$case->value] = [
                'phase' => $case->value,
                'label' => $case->label(),
                'total' => 0,
                'completed' => 0,
                'pending' => 0,
            ];
        }

        foreach ($deliverables as $item) {
            $itemPhase = (string) ($item['phase'] ?? '');
            $isCompleted = (bool) ($item['completed'] ?? false);
            $isRequired = (bool) ($item['required'] ?? false);

            if ($isCompleted) {
                $completedDeliverables++;
            }

            if (isset($byPhaseCounts[$itemPhase])) {
                $byPhaseCounts[$itemPhase]['total']++;
                if ($isCompleted) {
                    $byPhaseCounts[$itemPhase]['completed']++;
                } else {
                    $byPhaseCounts[$itemPhase]['pending']++;
                }
            }

            if ($itemPhase === $phase->value && $isRequired) {
                $phaseRequiredTotal++;
                if ($isCompleted) {
                    $phaseRequiredCompleted++;
                } else {
                    $missingRequiredNames[] = (string) ($item['name'] ?? $item['code'] ?? 'Entregable pendiente');
                }
            }
        }

        $phaseRequiredPending = max(0, $phaseRequiredTotal - $phaseRequiredCompleted);
        $phaseRequiredPct = $phaseRequiredTotal > 0
            ? round(($phaseRequiredCompleted / $phaseRequiredTotal) * 100, 1)
            : 100.0;
        $overallPct = $totalDeliverables > 0
            ? round(($completedDeliverables / $totalDeliverables) * 100, 1)
            : 0.0;

        [$semaphore, $healthReason] = $this->evaluateHealth(
            project: $project,
            status: $status,
            daysInPhase: $daysInPhase,
            phaseRequiredTotal: $phaseRequiredTotal,
            phaseRequiredPending: $phaseRequiredPending,
            phaseRequiredPct: $phaseRequiredPct,
        );

        $charterStatus = $resolvedCharter !== null
            ? $resolvedCharter->statusEnum()->label()
            : 'Sin redactar';

        $effectiveBudget = $resolvedCharter !== null && $resolvedCharter->approved_budget > 0
            ? (float) $resolvedCharter->approved_budget
            : (float) $project->preliminary_budget;

        return [
            'project' => $project,
            'phase' => $phase,
            'status' => $status,
            'days_in_phase' => $daysInPhase,
            'phase_required_total' => $phaseRequiredTotal,
            'phase_required_completed' => $phaseRequiredCompleted,
            'phase_required_pending' => $phaseRequiredPending,
            'phase_required_pct' => $phaseRequiredPct,
            'total_deliverables' => $totalDeliverables,
            'completed_deliverables' => $completedDeliverables,
            'pending_deliverables' => max(0, $totalDeliverables - $completedDeliverables),
            'overall_pct' => $overallPct,
            'missing_required_names' => $missingRequiredNames,
            'phase_breakdown' => array_values($byPhaseCounts),
            'charter_status' => $charterStatus,
            'effective_budget' => $effectiveBudget,
            'stakeholders_count' => $resolvedStakeholders,
            'semaphore' => $semaphore,
            'health_reason' => $healthReason,
            'has_alert' => $semaphore !== HealthSemaphore::Saludable,
        ];
    }

    /**
     * @return array{
     *     totals: array{
     *         total_projects: int,
     *         healthy_projects: int,
     *         alert_projects: int,
     *         avg_overall_pct: float
     *     },
     *     projects: list<ProjectCmiSnapshot>
     * }
     */
    public function managerDashboardMetrics(User $manager): array
    {
        /** @var Collection<int, Project> $projects */
        $projects = Project::query()
            ->where('manager_id', (string) $manager->getKey())
            ->orderByDesc('created_at')
            ->get();

        $snapshots = $this->buildSnapshotsForCollection($projects);
        $total = count($snapshots);
        $alerts = count(array_filter($snapshots, static fn (array $s): bool => $s['has_alert']));
        $avgPct = $total > 0
            ? round(array_sum(array_column($snapshots, 'overall_pct')) / $total, 1)
            : 0.0;

        return [
            'totals' => [
                'total_projects' => $total,
                'healthy_projects' => $total - $alerts,
                'alert_projects' => $alerts,
                'avg_overall_pct' => $avgPct,
            ],
            'projects' => $snapshots,
        ];
    }

    /**
     * @return array{
     *     totals: array{
     *         total_projects: int,
     *         active_projects: int,
     *         paused_projects: int,
     *         closed_projects: int,
     *         healthy_projects: int,
     *         warning_projects: int,
     *         critical_projects: int,
     *         alert_projects: int,
     *         total_budget: float,
     *         avg_overall_pct: float
     *     },
     *     by_phase: list<array{phase: string, label: string, count: int, pct: float}>,
     *     by_manager: list<array{
     *         manager_id: string,
     *         manager_name: string,
     *         total: int,
     *         healthy: int,
     *         alerts: int,
     *         avg_overall_pct: float
     *     }>,
     *     alert_projects: list<ProjectCmiSnapshot>,
     *     all_projects: list<ProjectCmiSnapshot>
     * }
     */
    public function portfolioMetrics(): array
    {
        /** @var Collection<int, Project> $projects */
        $projects = Project::query()->orderByDesc('created_at')->get();
        $snapshots = $this->buildSnapshotsForCollection($projects);
        $total = count($snapshots);

        $active = 0;
        $paused = 0;
        $closed = 0;
        $healthy = 0;
        $warning = 0;
        $critical = 0;
        $totalBudget = 0.0;
        $sumOverallPct = 0.0;

        /** @var array<string, array{phase: string, label: string, count: int, pct: float}> $phaseCounters */
        $phaseCounters = [];
        foreach (ProjectPhase::cases() as $phase) {
            $phaseCounters[$phase->value] = [
                'phase' => $phase->value,
                'label' => $phase->label(),
                'count' => 0,
                'pct' => 0.0,
            ];
        }

        /** @var array<string, array{manager_id: string, manager_name: string, total: int, healthy: int, alerts: int, pct_sum: float}> $managerBuckets */
        $managerBuckets = [];
        /** @var list<ProjectCmiSnapshot> $alertProjects */
        $alertProjects = [];

        foreach ($snapshots as $snapshot) {
            $proj = $snapshot['project'];
            $totalBudget += $snapshot['effective_budget'];
            $sumOverallPct += $snapshot['overall_pct'];

            match ($snapshot['status']) {
                ProjectStatus::Activo => $active++,
                ProjectStatus::Pausado => $paused++,
                ProjectStatus::Cerrado => $closed++,
            };

            match ($snapshot['semaphore']) {
                HealthSemaphore::Saludable => $healthy++,
                HealthSemaphore::Atencion => $warning++,
                HealthSemaphore::Critico => $critical++,
            };

            if ($snapshot['has_alert']) {
                $alertProjects[] = $snapshot;
            }

            $phaseKey = $snapshot['phase']->value;
            if (isset($phaseCounters[$phaseKey])) {
                $phaseCounters[$phaseKey]['count']++;
            }

            $managerKey = (string) $proj->manager_id;
            if (! isset($managerBuckets[$managerKey])) {
                $managerBuckets[$managerKey] = [
                    'manager_id' => $managerKey,
                    'manager_name' => $proj->manager_name !== '' ? $proj->manager_name : 'Sin asignar',
                    'total' => 0,
                    'healthy' => 0,
                    'alerts' => 0,
                    'pct_sum' => 0.0,
                ];
            }

            $managerBuckets[$managerKey]['total']++;
            $managerBuckets[$managerKey]['pct_sum'] += $snapshot['overall_pct'];
            if ($snapshot['has_alert']) {
                $managerBuckets[$managerKey]['alerts']++;
            } else {
                $managerBuckets[$managerKey]['healthy']++;
            }
        }

        foreach ($phaseCounters as $key => $row) {
            $phaseCounters[$key]['pct'] = $total > 0 ? round(($row['count'] / $total) * 100, 1) : 0.0;
        }

        usort($alertProjects, static function (array $a, array $b): int {
            $weightDiff = $b['semaphore']->severityWeight() <=> $a['semaphore']->severityWeight();
            if ($weightDiff !== 0) {
                return $weightDiff;
            }

            return $b['days_in_phase'] <=> $a['days_in_phase'];
        });

        $byManager = [];
        foreach ($managerBuckets as $bucket) {
            $byManager[] = [
                'manager_id' => $bucket['manager_id'],
                'manager_name' => $bucket['manager_name'],
                'total' => $bucket['total'],
                'healthy' => $bucket['healthy'],
                'alerts' => $bucket['alerts'],
                'avg_overall_pct' => $bucket['total'] > 0
                    ? round($bucket['pct_sum'] / $bucket['total'], 1)
                    : 0.0,
            ];
        }

        usort($byManager, static fn (array $a, array $b): int => strcmp($a['manager_name'], $b['manager_name']));

        return [
            'totals' => [
                'total_projects' => $total,
                'active_projects' => $active,
                'paused_projects' => $paused,
                'closed_projects' => $closed,
                'healthy_projects' => $healthy,
                'warning_projects' => $warning,
                'critical_projects' => $critical,
                'alert_projects' => $warning + $critical,
                'total_budget' => round($totalBudget, 2),
                'avg_overall_pct' => $total > 0 ? round($sumOverallPct / $total, 1) : 0.0,
            ],
            'by_phase' => array_values($phaseCounters),
            'by_manager' => $byManager,
            'alert_projects' => $alertProjects,
            'all_projects' => $snapshots,
        ];
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @return list<ProjectCmiSnapshot>
     */
    private function buildSnapshotsForCollection(Collection $projects): array
    {
        if ($projects->isEmpty()) {
            return [];
        }

        $ids = [];
        foreach ($projects as $project) {
            $ids[] = (string) $project->getKey();
        }

        /** @var Collection<int, ProjectCharter> $charters */
        $charters = ProjectCharter::query()->whereIn('project_id', $ids)->get();
        $charterByProject = [];
        foreach ($charters as $charter) {
            $charterByProject[(string) $charter->project_id] = $charter;
        }

        /** @var Collection<int, Stakeholder> $stakeholders */
        $stakeholders = Stakeholder::query()->whereIn('project_id', $ids)->get(['project_id']);
        $stakeholderCounts = [];
        foreach ($stakeholders as $stakeholder) {
            $pid = (string) $stakeholder->project_id;
            $stakeholderCounts[$pid] = ($stakeholderCounts[$pid] ?? 0) + 1;
        }

        $snapshots = [];
        foreach ($projects as $project) {
            $pid = (string) $project->getKey();
            $snapshots[] = $this->projectMetrics(
                project: $project,
                charter: $charterByProject[$pid] ?? null,
                stakeholdersCount: $stakeholderCounts[$pid] ?? 0,
                charterPreloaded: true,
            );
        }

        return $snapshots;
    }

    /**
     * @return array{0: HealthSemaphore, 1: string}
     */
    private function evaluateHealth(
        Project $project,
        ProjectStatus $status,
        int $daysInPhase,
        int $phaseRequiredTotal,
        int $phaseRequiredPending,
        float $phaseRequiredPct,
    ): array {
        if ($status === ProjectStatus::Cerrado) {
            return [HealthSemaphore::Saludable, 'Proyecto cerrado formalmente.'];
        }

        $today = now()->toDateString();
        if (is_string($project->end_date) && $project->end_date !== '' && $project->end_date < $today) {
            return [
                HealthSemaphore::Critico,
                'La fecha preliminar de fin ('.$project->end_date.') se encuentra vencida.',
            ];
        }

        if ($phaseRequiredPending > 0 && $daysInPhase >= self::CRITICAL_DAYS_IN_PHASE) {
            return [
                HealthSemaphore::Critico,
                'Acumula '.$daysInPhase.' días en la fase con entregables obligatorios pendientes.',
            ];
        }

        if ($status === ProjectStatus::Pausado) {
            return [HealthSemaphore::Atencion, 'El proyecto se encuentra en estado pausado.'];
        }

        if ($phaseRequiredTotal > 0 && $phaseRequiredPending === 0) {
            return [
                HealthSemaphore::Saludable,
                'Todos los entregables obligatorios de la fase actual están completos.',
            ];
        }

        if ($phaseRequiredPending > 0 && $daysInPhase >= self::WARNING_DAYS_IN_PHASE) {
            return [
                HealthSemaphore::Atencion,
                'Supera los '.self::WARNING_DAYS_IN_PHASE.' días en la fase con entregables obligatorios pendientes.',
            ];
        }

        if (
            $phaseRequiredTotal > 0
            && $daysInPhase >= self::EARLY_PROGRESS_DAYS
            && $phaseRequiredPct < self::MIN_EARLY_REQUIRED_PCT
        ) {
            return [
                HealthSemaphore::Atencion,
                'Avance obligatorio menor al 50 % tras '.$daysInPhase.' días en la fase.',
            ];
        }

        return [HealthSemaphore::Saludable, 'Avance dentro de los umbrales esperados para la fase actual.'];
    }
}
