<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
/** @var Kernel $kernel */
$kernel = $app->make(Kernel::class);

$endpoints = ['/', '/health', '/login'];
$iterations = 20;
$latenciesMs = [];
$errors = 0;
$total = 0;

$suiteStart = hrtime(true);

for ($i = 0; $i < $iterations; $i++) {
    foreach ($endpoints as $uri) {
        $reqStart = hrtime(true);
        $request = Request::create($uri, 'GET');
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        $elapsedMs = (hrtime(true) - $reqStart) / 1_000_000;
        $latenciesMs[] = $elapsedMs;
        $total++;

        if ($response->getStatusCode() >= 500) {
            $errors++;
        }
    }
}

$metricsRequest = Request::create('/metrics', 'GET');
$metricsResponse = $kernel->handle($metricsRequest);
$kernel->terminate($metricsRequest, $metricsResponse);
$metricsOk = $metricsResponse->getStatusCode() === 200
    && str_contains((string) $metricsResponse->getContent(), 'pmbok_http_requests_total');

$totalSeconds = max(0.001, (hrtime(true) - $suiteStart) / 1_000_000_000);
sort($latenciesMs);

$p50Index = (int) floor((count($latenciesMs) - 1) * 0.50);
$p95Index = (int) floor((count($latenciesMs) - 1) * 0.95);

$summary = [
    'total_requests' => $total,
    'errors_5xx' => $errors,
    'error_rate_pct' => $total > 0 ? round(($errors / $total) * 100, 2) : 0.0,
    'rps' => round($total / $totalSeconds, 2),
    'p50_ms' => round($latenciesMs[$p50Index] ?? 0.0, 2),
    'p95_ms' => round($latenciesMs[$p95Index] ?? 0.0, 2),
    'memory_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
    'metrics_ok' => $metricsOk,
];

if (! is_dir(__DIR__.'/../build/logs')) {
    mkdir(__DIR__.'/../build/logs', 0755, true);
}

file_put_contents(
    __DIR__.'/../build/logs/perf-summary.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n",
);

echo sprintf(
    "Load test completado: %d reqs | p95=%.2f ms | RPS=%.2f | errores=%.2f%% | memoria=%.2f MB | /metrics=%s\n",
    $summary['total_requests'],
    $summary['p95_ms'],
    $summary['rps'],
    $summary['error_rate_pct'],
    $summary['memory_peak_mb'],
    $summary['metrics_ok'] ? 'OK' : 'FAIL',
);

exit($metricsOk && $errors === 0 ? 0 : 1);
