<?php

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PrometheusMetricsService
{
    private const CACHE_KEY = 'pmbok_prometheus_metrics_v1';

    /**
     * @var list<float>
     */
    private const BUCKETS = [0.05, 0.1, 0.25, 0.5, 1.0, 2.5];

    public function __construct(
        private readonly HealthCheckService $healthCheckService,
    ) {}

    public function recordRequest(string $method, string $route, int $statusCode, float $durationSeconds): void
    {
        $state = $this->loadState();

        $key = sprintf('%s|%s|%d', strtoupper($method), $route, $statusCode);
        $state['requests'][$key] = ($state['requests'][$key] ?? 0) + 1;

        if ($statusCode >= 500) {
            $state['errors']['5xx'] = ($state['errors']['5xx'] ?? 0) + 1;
        } elseif ($statusCode >= 400) {
            $state['errors']['4xx'] = ($state['errors']['4xx'] ?? 0) + 1;
        }

        foreach (self::BUCKETS as $bound) {
            $bucketKey = (string) $bound;
            if ($durationSeconds <= $bound) {
                $state['buckets'][$bucketKey] = ($state['buckets'][$bucketKey] ?? 0) + 1;
            }
        }

        $state['buckets']['+Inf'] = ($state['buckets']['+Inf'] ?? 0) + 1;
        $state['duration_sum'] = (float) ($state['duration_sum'] ?? 0.0) + max(0.0, $durationSeconds);
        $state['duration_count'] = (int) ($state['duration_count'] ?? 0) + 1;

        Cache::forever(self::CACHE_KEY, $state);
    }

    public function reset(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{
     *     total_requests: int,
     *     error_requests: int,
     *     error_rate_pct: float,
     *     p95_ms: float,
     *     memory_peak_mb: float,
     *     mongodb_up: bool
     * }
     */
    public function summarySnapshot(): array
    {
        $state = $this->loadState();
        $total = (int) ($state['duration_count'] ?? 0);
        $errors5xx = (int) ($state['errors']['5xx'] ?? 0);
        $errorRate = $total > 0 ? round(($errors5xx / $total) * 100, 2) : 0.0;

        $health = $this->healthCheckService->check();

        return [
            'total_requests' => $total,
            'error_requests' => $errors5xx,
            'error_rate_pct' => $errorRate,
            'p95_ms' => $this->estimateP95Ms($state),
            'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
            'mongodb_up' => $health['status'] === 'ok',
        ];
    }

    public function renderPrometheusText(): string
    {
        $state = $this->loadState();
        $lines = [];

        $lines[] = '# HELP pmbok_http_requests_total Total de peticiones HTTP atendidas por la aplicación.';
        $lines[] = '# TYPE pmbok_http_requests_total counter';
        foreach ($state['requests'] as $compositeKey => $count) {
            [$method, $route, $status] = explode('|', $compositeKey, 3);
            $lines[] = sprintf(
                'pmbok_http_requests_total{method="%s",route="%s",status="%s"} %d',
                $this->escapeLabel($method),
                $this->escapeLabel($route),
                $this->escapeLabel($status),
                $count,
            );
        }

        $lines[] = '# HELP pmbok_http_errors_total Total de respuestas HTTP con error agrupadas por clase.';
        $lines[] = '# TYPE pmbok_http_errors_total counter';
        foreach (['4xx', '5xx'] as $statusClass) {
            $lines[] = sprintf(
                'pmbok_http_errors_total{status_class="%s"} %d',
                $statusClass,
                (int) ($state['errors'][$statusClass] ?? 0),
            );
        }

        $lines[] = '# HELP pmbok_http_request_duration_seconds Duración de peticiones HTTP en segundos.';
        $lines[] = '# TYPE pmbok_http_request_duration_seconds histogram';
        foreach (self::BUCKETS as $bound) {
            $bucketKey = (string) $bound;
            $lines[] = sprintf(
                'pmbok_http_request_duration_seconds_bucket{le="%s"} %d',
                $bucketKey,
                (int) ($state['buckets'][$bucketKey] ?? 0),
            );
        }
        $lines[] = sprintf('pmbok_http_request_duration_seconds_bucket{le="+Inf"} %d', (int) ($state['buckets']['+Inf'] ?? 0));
        $lines[] = sprintf('pmbok_http_request_duration_seconds_sum %.6f', (float) ($state['duration_sum'] ?? 0.0));
        $lines[] = sprintf('pmbok_http_request_duration_seconds_count %d', (int) ($state['duration_count'] ?? 0));

        $lines[] = '# HELP pmbok_php_memory_usage_bytes Memoria PHP actualmente asignada en bytes.';
        $lines[] = '# TYPE pmbok_php_memory_usage_bytes gauge';
        $lines[] = sprintf('pmbok_php_memory_usage_bytes %d', memory_get_usage(true));

        $lines[] = '# HELP pmbok_php_memory_peak_bytes Pico de memoria PHP en bytes.';
        $lines[] = '# TYPE pmbok_php_memory_peak_bytes gauge';
        $lines[] = sprintf('pmbok_php_memory_peak_bytes %d', memory_get_peak_usage(true));

        $health = $this->healthCheckService->check();
        $lines[] = '# HELP pmbok_mongodb_up Disponibilidad de MongoDB (1 = activo, 0 = degradado).';
        $lines[] = '# TYPE pmbok_mongodb_up gauge';
        $lines[] = sprintf('pmbok_mongodb_up %d', $health['status'] === 'ok' ? 1 : 0);

        $lines[] = '# HELP pmbok_projects_total Total de proyectos registrados por fase PMBOK 7.';
        $lines[] = '# TYPE pmbok_projects_total gauge';
        foreach ($this->projectCountsByPhase() as $phase => $count) {
            $lines[] = sprintf('pmbok_projects_total{phase="%s"} %d', $this->escapeLabel($phase), $count);
        }

        $lines[] = '# HELP pmbok_users_active_total Total de usuarios activos en la plataforma.';
        $lines[] = '# TYPE pmbok_users_active_total gauge';
        $lines[] = sprintf('pmbok_users_active_total %d', $this->activeUsersCount());

        return implode("\n", $lines)."\n";
    }

    /**
     * @return array{
     *     requests: array<string, int>,
     *     errors: array<string, int>,
     *     buckets: array<string, int>,
     *     duration_sum: float,
     *     duration_count: int
     * }
     */
    private function loadState(): array
    {
        /** @var array{requests: array<string, int>, errors: array<string, int>, buckets: array<string, int>, duration_sum: float, duration_count: int} $default */
        $default = [
            'requests' => [],
            'errors' => ['4xx' => 0, '5xx' => 0],
            'buckets' => ['+Inf' => 0],
            'duration_sum' => 0.0,
            'duration_count' => 0,
        ];

        $stored = Cache::get(self::CACHE_KEY);

        if (! is_array($stored)) {
            return $default;
        }

        return array_merge($default, $stored);
    }

    /**
     * @param  array{buckets: array<string, int>, duration_count: int}  $state
     */
    private function estimateP95Ms(array $state): float
    {
        $total = (int) ($state['duration_count'] ?? 0);

        if ($total === 0) {
            return 0.0;
        }

        $target = (int) ceil($total * 0.95);

        foreach (self::BUCKETS as $bound) {
            if ((int) ($state['buckets'][(string) $bound] ?? 0) >= $target) {
                return round($bound * 1000, 2);
            }
        }

        return round(2.5 * 1000, 2);
    }

    /**
     * @return array<string, int>
     */
    private function projectCountsByPhase(): array
    {
        $counts = [];

        foreach (ProjectPhase::cases() as $phase) {
            $counts[$phase->value] = 0;
        }

        try {
            foreach (ProjectPhase::cases() as $phase) {
                $counts[$phase->value] = Project::query()
                    ->where('current_phase', $phase->value)
                    ->count();
            }
        } catch (Throwable) {
            return $counts;
        }

        return $counts;
    }

    private function activeUsersCount(): int
    {
        try {
            return User::query()->where('is_active', true)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    private function escapeLabel(string $value): string
    {
        return str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $value);
    }
}
