<?php

use App\Services\HealthCheckService;
use App\Services\PrometheusMetricsService;

beforeEach(function (): void {
    (new PrometheusMetricsService(new HealthCheckService))->reset();
});

it('expone /metrics en formato Prometheus y registra peticiones HTTP vía middleware sin contarse a sí mismo', function (): void {
    $this->get('/health')->assertOk();
    $this->get('/login')->assertOk();

    $response = $this->get('/metrics');

    $response->assertOk();
    expect((string) $response->headers->get('Content-Type'))
        ->toContain('text/plain');

    $body = (string) $response->getContent();

    expect($body)
        ->toContain('pmbok_http_requests_total{method="GET",route="health",status="200"} 1')
        ->toContain('pmbok_http_requests_total{method="GET",route="login",status="200"} 1')
        ->toContain('pmbok_http_request_duration_seconds_count 2')
        ->toContain('pmbok_php_memory_usage_bytes')
        ->toContain('pmbok_mongodb_up 1')
        ->not->toContain('route="metrics"');
});
