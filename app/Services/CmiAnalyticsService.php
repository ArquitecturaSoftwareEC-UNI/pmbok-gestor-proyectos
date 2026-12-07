<?php

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\DeliverableStatus;
use App\Enums\TeamIssueStatus;
use App\Models\ChangeRequest;
use App\Models\EvmMeasurement;
use App\Models\ExecutionDeliverable;
use App\Models\LessonLearned;
use App\Models\PlanningBaseline;
use App\Models\Project;
use App\Models\ProjectClosure;
use App\Models\ProjectIssue;
use App\Models\ProjectRisk;
use App\Models\RaciEntry;
use App\Models\WorkLog;
use Illuminate\Database\Eloquent\Collection;

/**
 * @phpstan-type EvmPoint array{
 *     measurement_date: string,
 *     bac: float,
 *     pv: float,
 *     ev: float,
 *     ac: float,
 *     cv: float,
 *     sv: float,
 *     cpi: float,
 *     spi: float,
 *     eac: float,
 *     etc: float,
 *     vac: float
 * }
 * @phpstan-type ProjectAnalytics array{
 *     baseline_status: string,
 *     baseline_version: int,
 *     baseline_cost: float,
 *     risks_total: int,
 *     risks_high_critical: int,
 *     raci_count: int,
 *     exec_deliverables_total: int,
 *     exec_deliverables_accepted: int,
 *     exec_deliverables_pct: float,
 *     hours_worked_total: float,
 *     actual_cost_total: float,
 *     issues_open: int,
 *     issues_critical_open: int,
 *     latest_evm: EvmPoint|null,
 *     evm_series: list<EvmPoint>,
 *     changes_total: int,
 *     changes_pending: int,
 *     changes_approved: int,
 *     approved_cost_delta: float,
 *     closure_status: string,
 *     final_cost: float|null,
 *     lessons_count: int
 * }
 * @phpstan-type DomainBreakdownItem array{
 *     domain: string,
 *     completed: int,
 *     total: int,
 *     pct: float
 * }
 */
class CmiAnalyticsService
{
    /**
     * @var list<string>
     */
    public const PMBOK_DOMAINS = [
        'Interesados',
        'Equipo',
        'Enfoque de desarrollo y ciclo de vida',
        'Planificación',
        'Trabajo del proyecto',
        'Entrega',
        'Medición',
        'Incertidumbre',
    ];

    /**
     * @return ProjectAnalytics
     */
    public function forProject(Project $project): array
    {
        $pid = (string) $project->getKey();
        $map = $this->forProjectIds([$pid]);

        return $map[$pid];
    }

    /**
     * @param  list<string>  $projectIds
     * @return array<string, ProjectAnalytics>
     */
    public function forProjectIds(array $projectIds): array
    {
        if ($projectIds === []) {
            return [];
        }

        /** @var array<string, ProjectAnalytics> $result */
        $result = [];
        foreach ($projectIds as $pid) {
            $result[$pid] = $this->emptyAnalytics();
        }

        $this->hydratePlanning($projectIds, $result);
        $this->hydrateExecution($projectIds, $result);
        $this->hydrateMonitoring($projectIds, $result);
        $this->hydrateClosure($projectIds, $result);

        return $result;
    }

    /**
     * @return list<DomainBreakdownItem>
     */
    public function domainsBreakdown(Project $project): array
    {
        $counters = [];
        foreach (self::PMBOK_DOMAINS as $domain) {
            $counters[$domain] = ['domain' => $domain, 'completed' => 0, 'total' => 0, 'pct' => 0.0];
        }

        foreach ($project->deliverables as $item) {
            $itemDomains = is_array($item['pmbok_domains'] ?? null) ? $item['pmbok_domains'] : [];
            $isCompleted = (bool) ($item['completed'] ?? false);

            foreach ($itemDomains as $rawDomain) {
                $matched = $this->matchDomain((string) $rawDomain);
                if ($matched === null) {
                    continue;
                }

                $counters[$matched]['total']++;
                if ($isCompleted) {
                    $counters[$matched]['completed']++;
                }
            }
        }

        foreach ($counters as $key => $row) {
            $counters[$key]['pct'] = $row['total'] > 0
                ? round(($row['completed'] / $row['total']) * 100, 1)
                : 0.0;
        }

        return array_values($counters);
    }

    /**
     * @param  array<string, mixed>  $portfolio
     */
    public function portfolioToCsv(array $portfolio): string
    {
        $rows = [[
            'Código',
            'Proyecto',
            'Gerente',
            'Fase actual',
            'Estado',
            'Semáforo',
            'Avance global (%)',
            'Presupuesto ($)',
            'CPI',
            'SPI',
            'Costo real ($)',
            'Riesgos altos/críticos',
            'Impedimentos abiertos',
            'Cambios pendientes',
            'Lecciones aprendidas',
        ]];

        /** @var list<array<string, mixed>> $projects */
        $projects = $portfolio['filtered_projects'] ?? $portfolio['all_projects'] ?? [];

        foreach ($projects as $item) {
            /** @var Project $proj */
            $proj = $item['project'];
            /** @var ProjectAnalytics $analytics */
            $analytics = $item['analytics'];
            $latestEvm = $analytics['latest_evm'];

            $rows[] = [
                $proj->code,
                $proj->name,
                $proj->manager_name,
                $item['phase']->label(),
                $item['status']->label(),
                $item['semaphore']->label(),
                number_format((float) $item['overall_pct'], 1, '.', ''),
                number_format((float) $item['effective_budget'], 2, '.', ''),
                $latestEvm !== null ? number_format($latestEvm['cpi'], 2, '.', '') : 'N/A',
                $latestEvm !== null ? number_format($latestEvm['spi'], 2, '.', '') : 'N/A',
                number_format($analytics['actual_cost_total'], 2, '.', ''),
                (string) $analytics['risks_high_critical'],
                (string) $analytics['issues_open'],
                (string) $analytics['changes_pending'],
                (string) $analytics['lessons_count'],
            ];
        }

        return $this->encodeCsv($rows);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function projectToCsv(array $snapshot): string
    {
        /** @var Project $project */
        $project = $snapshot['project'];
        /** @var ProjectAnalytics $analytics */
        $analytics = $snapshot['analytics'];
        $latestEvm = $analytics['latest_evm'];

        $rows = [
            ['Indicador', 'Valor'],
            ['Código', $project->code],
            ['Proyecto', $project->name],
            ['Gerente', $project->manager_name],
            ['Fase actual', $snapshot['phase']->label()],
            ['Estado', $snapshot['status']->label()],
            ['Semáforo de salud', $snapshot['semaphore']->label()],
            ['Motivo de salud', (string) $snapshot['health_reason']],
            ['Avance global (%)', number_format((float) $snapshot['overall_pct'], 1, '.', '')],
            ['Presupuesto vigente ($)', number_format((float) $snapshot['effective_budget'], 2, '.', '')],
            ['Línea base planificación', $analytics['baseline_status']],
            ['Riesgos altos/críticos', (string) $analytics['risks_high_critical']],
            ['Entregables ejecución aceptados', $analytics['exec_deliverables_accepted'].'/'.$analytics['exec_deliverables_total']],
            ['Costo real acumulado ($)', number_format($analytics['actual_cost_total'], 2, '.', '')],
            ['Impedimentos abiertos', (string) $analytics['issues_open']],
            ['Solicitudes de cambio pendientes', (string) $analytics['changes_pending']],
            ['Estado de cierre', $analytics['closure_status']],
            ['Lecciones aprendidas', (string) $analytics['lessons_count']],
            ['CPI actual', $latestEvm !== null ? number_format($latestEvm['cpi'], 2, '.', '') : 'N/A'],
            ['SPI actual', $latestEvm !== null ? number_format($latestEvm['spi'], 2, '.', '') : 'N/A'],
            ['', ''],
            ['Fecha EVM', 'PV ($)', 'EV ($)', 'AC ($)', 'CPI', 'SPI', 'EAC ($)', 'VAC ($)'],
        ];

        foreach ($analytics['evm_series'] as $point) {
            $rows[] = [
                $point['measurement_date'],
                number_format($point['pv'], 2, '.', ''),
                number_format($point['ev'], 2, '.', ''),
                number_format($point['ac'], 2, '.', ''),
                number_format($point['cpi'], 2, '.', ''),
                number_format($point['spi'], 2, '.', ''),
                number_format($point['eac'], 2, '.', ''),
                number_format($point['vac'], 2, '.', ''),
            ];
        }

        return $this->encodeCsv($rows);
    }

    /**
     * @param  list<string>  $projectIds
     * @param  array<string, ProjectAnalytics>  $result
     */
    private function hydratePlanning(array $projectIds, array &$result): void
    {
        /** @var Collection<int, PlanningBaseline> $baselines */
        $baselines = PlanningBaseline::query()->whereIn('project_id', $projectIds)->get();
        foreach ($baselines as $baseline) {
            $pid = (string) $baseline->project_id;
            if (! isset($result[$pid])) {
                continue;
            }
            $result[$pid]['baseline_status'] = $baseline->statusEnum()->label();
            $result[$pid]['baseline_version'] = (int) $baseline->version;
            $result[$pid]['baseline_cost'] = round((float) $baseline->cost_baseline, 2);
        }

        /** @var Collection<int, ProjectRisk> $risks */
        $risks = ProjectRisk::query()->whereIn('project_id', $projectIds)->get(['project_id', 'severity_score']);
        foreach ($risks as $risk) {
            $pid = (string) $risk->project_id;
            if (! isset($result[$pid])) {
                continue;
            }
            $result[$pid]['risks_total']++;
            if ((int) $risk->severity_score >= 6) {
                $result[$pid]['risks_high_critical']++;
            }
        }

        /** @var Collection<int, RaciEntry> $raciEntries */
        $raciEntries = RaciEntry::query()->whereIn('project_id', $projectIds)->get(['project_id']);
        foreach ($raciEntries as $entry) {
            $pid = (string) $entry->project_id;
            if (isset($result[$pid])) {
                $result[$pid]['raci_count']++;
            }
        }
    }

    /**
     * @param  list<string>  $projectIds
     * @param  array<string, ProjectAnalytics>  $result
     */
    private function hydrateExecution(array $projectIds, array &$result): void
    {
        /** @var Collection<int, ExecutionDeliverable> $deliverables */
        $deliverables = ExecutionDeliverable::query()->whereIn('project_id', $projectIds)->get(['project_id', 'status']);
        foreach ($deliverables as $deliverable) {
            $pid = (string) $deliverable->project_id;
            if (! isset($result[$pid])) {
                continue;
            }
            $result[$pid]['exec_deliverables_total']++;
            if ($deliverable->status === DeliverableStatus::Aceptado->value) {
                $result[$pid]['exec_deliverables_accepted']++;
            }
        }

        foreach ($result as $pid => $row) {
            if ($row['exec_deliverables_total'] > 0) {
                $result[$pid]['exec_deliverables_pct'] = round(
                    ($row['exec_deliverables_accepted'] / $row['exec_deliverables_total']) * 100,
                    1,
                );
            }
        }

        /** @var Collection<int, WorkLog> $workLogs */
        $workLogs = WorkLog::query()->whereIn('project_id', $projectIds)->get(['project_id', 'hours_worked', 'actual_cost']);
        foreach ($workLogs as $log) {
            $pid = (string) $log->project_id;
            if (! isset($result[$pid])) {
                continue;
            }
            $result[$pid]['hours_worked_total'] = round($result[$pid]['hours_worked_total'] + (float) $log->hours_worked, 2);
            $result[$pid]['actual_cost_total'] = round($result[$pid]['actual_cost_total'] + (float) $log->actual_cost, 2);
        }

        /** @var Collection<int, ProjectIssue> $issues */
        $issues = ProjectIssue::query()->whereIn('project_id', $projectIds)->get(['project_id', 'status', 'severity']);
        foreach ($issues as $issue) {
            $pid = (string) $issue->project_id;
            if (! isset($result[$pid]) || $issue->status === TeamIssueStatus::Resuelto->value) {
                continue;
            }
            $result[$pid]['issues_open']++;
            if (in_array(strtolower((string) $issue->severity), ['alto', 'critico', 'crítico'], true)) {
                $result[$pid]['issues_critical_open']++;
            }
        }
    }

    /**
     * @param  list<string>  $projectIds
     * @param  array<string, ProjectAnalytics>  $result
     */
    private function hydrateMonitoring(array $projectIds, array &$result): void
    {
        /** @var Collection<int, EvmMeasurement> $measurements */
        $measurements = EvmMeasurement::query()
            ->whereIn('project_id', $projectIds)
            ->orderBy('measurement_date')
            ->orderBy('created_at')
            ->get();

        foreach ($measurements as $measurement) {
            $pid = (string) $measurement->project_id;
            if (! isset($result[$pid])) {
                continue;
            }

            $point = [
                'measurement_date' => (string) $measurement->measurement_date,
                'bac' => round((float) $measurement->bac, 2),
                'pv' => round((float) $measurement->pv, 2),
                'ev' => round((float) $measurement->ev, 2),
                'ac' => round((float) $measurement->ac, 2),
                'cv' => round((float) $measurement->cv, 2),
                'sv' => round((float) $measurement->sv, 2),
                'cpi' => round((float) $measurement->cpi, 2),
                'spi' => round((float) $measurement->spi, 2),
                'eac' => round((float) $measurement->eac, 2),
                'etc' => round((float) $measurement->etc, 2),
                'vac' => round((float) $measurement->vac, 2),
            ];

            $result[$pid]['evm_series'][] = $point;
            $result[$pid]['latest_evm'] = $point;
        }

        /** @var Collection<int, ChangeRequest> $changes */
        $changes = ChangeRequest::query()->whereIn('project_id', $projectIds)->get(['project_id', 'status', 'cost_delta']);
        foreach ($changes as $change) {
            $pid = (string) $change->project_id;
            if (! isset($result[$pid])) {
                continue;
            }
            $result[$pid]['changes_total']++;
            if ($change->status === ChangeRequestStatus::Solicitada->value) {
                $result[$pid]['changes_pending']++;
            } elseif ($change->status === ChangeRequestStatus::Aprobada->value) {
                $result[$pid]['changes_approved']++;
                $result[$pid]['approved_cost_delta'] = round(
                    $result[$pid]['approved_cost_delta'] + (float) $change->cost_delta,
                    2,
                );
            }
        }
    }

    /**
     * @param  list<string>  $projectIds
     * @param  array<string, ProjectAnalytics>  $result
     */
    private function hydrateClosure(array $projectIds, array &$result): void
    {
        /** @var Collection<int, ProjectClosure> $closures */
        $closures = ProjectClosure::query()->whereIn('project_id', $projectIds)->get();
        foreach ($closures as $closure) {
            $pid = (string) $closure->project_id;
            if (! isset($result[$pid])) {
                continue;
            }
            $result[$pid]['closure_status'] = $closure->statusEnum()->label();
            $result[$pid]['final_cost'] = round((float) $closure->final_cost, 2);
        }

        /** @var Collection<int, LessonLearned> $lessons */
        $lessons = LessonLearned::query()->whereIn('project_id', $projectIds)->get(['project_id']);
        foreach ($lessons as $lesson) {
            $pid = (string) $lesson->project_id;
            if (isset($result[$pid])) {
                $result[$pid]['lessons_count']++;
            }
        }
    }

    /**
     * @return ProjectAnalytics
     */
    private function emptyAnalytics(): array
    {
        return [
            'baseline_status' => 'Sin definir',
            'baseline_version' => 0,
            'baseline_cost' => 0.0,
            'risks_total' => 0,
            'risks_high_critical' => 0,
            'raci_count' => 0,
            'exec_deliverables_total' => 0,
            'exec_deliverables_accepted' => 0,
            'exec_deliverables_pct' => 0.0,
            'hours_worked_total' => 0.0,
            'actual_cost_total' => 0.0,
            'issues_open' => 0,
            'issues_critical_open' => 0,
            'latest_evm' => null,
            'evm_series' => [],
            'changes_total' => 0,
            'changes_pending' => 0,
            'changes_approved' => 0,
            'approved_cost_delta' => 0.0,
            'closure_status' => 'Pendiente',
            'final_cost' => null,
            'lessons_count' => 0,
        ];
    }

    private function matchDomain(string $raw): ?string
    {
        $needle = mb_strtolower(trim($raw));
        if ($needle === '') {
            return null;
        }

        foreach (self::PMBOK_DOMAINS as $domain) {
            $haystack = mb_strtolower($domain);
            if ($needle === $haystack || str_contains($haystack, $needle) || str_contains($needle, $haystack)) {
                return $domain;
            }
        }

        return null;
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function encodeCsv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }

        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($stream, $row, ',', '"', '\\');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return is_string($csv) ? $csv : '';
    }
}
