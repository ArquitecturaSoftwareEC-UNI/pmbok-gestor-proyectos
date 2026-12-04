<?php

use App\Enums\ProjectPhase;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\HealthCheckService;
use App\Services\PrometheusMetricsService;

beforeEach(function (): void {
    Project::query()->delete();
    User::query()->delete();
    (new PrometheusMetricsService(new HealthCheckService))->reset();
});

it('registra peticiones HTTP, errores, buckets de latencia y calcula el resumen', function (): void {
    $service = new PrometheusMetricsService(new HealthCheckService);

    $service->recordRequest('GET', 'projects.index', 200, 0.03);
    $service->recordRequest('GET', 'projects.index', 200, 0.08);
    $service->recordRequest('POST', 'projects.store', 422, 0.12);
    $service->recordRequest('GET', 'projects.show', 500, 0.40);

    $snapshot = $service->summarySnapshot();

    expect($snapshot['total_requests'])->toBe(4)
        ->and($snapshot['error_requests'])->toBe(1)
        ->and($snapshot['error_rate_pct'])->toBe(25.0)
        ->and($snapshot['p95_ms'])->toBe(500.0)
        ->and($snapshot['mongodb_up'])->toBeTrue();
});

it('renderiza métricas en formato Prometheus incluyendo proyectos por fase y usuarios activos', function (): void {
    $manager = createTestUser(UserRole::Administrador, 'metrics@pmbok.test', 'Gerente Métricas');
    createTestProject($manager, [
        'code' => 'PRJ-MET',
        'current_phase' => ProjectPhase::Planificacion->value,
    ]);

    $service = new PrometheusMetricsService(new HealthCheckService);
    $service->recordRequest('GET', 'health', 200, 0.02);

    $output = $service->renderPrometheusText();

    expect($output)
        ->toContain('# TYPE pmbok_http_requests_total counter')
        ->toContain('pmbok_http_requests_total{method="GET",route="health",status="200"} 1')
        ->toContain('pmbok_http_request_duration_seconds_bucket{le="+Inf"} 1')
        ->toContain('pmbok_mongodb_up 1')
        ->toContain('pmbok_projects_total{phase="planificacion"} 1')
        ->toContain('pmbok_users_active_total 1');
});
