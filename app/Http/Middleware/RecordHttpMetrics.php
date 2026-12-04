<?php

namespace App\Http\Middleware;

use App\Services\PrometheusMetricsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordHttpMetrics
{
    public function __construct(
        private readonly PrometheusMetricsService $metricsService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('metrics')) {
            return $next($request);
        }

        $start = hrtime(true);

        /** @var Response $response */
        $response = $next($request);

        $durationSeconds = (hrtime(true) - $start) / 1_000_000_000;
        $routeName = $request->route()?->getName() ?: '/'.ltrim($request->path(), '/');

        $this->metricsService->recordRequest(
            $request->method(),
            (string) $routeName,
            $response->getStatusCode(),
            $durationSeconds,
        );

        return $response;
    }
}
