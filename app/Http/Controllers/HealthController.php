<?php

namespace App\Http\Controllers;

use App\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class HealthController
{
    public function __construct(
        private readonly HealthCheckService $healthCheckService,
    ) {}

    public function index(): Response
    {
        $report = $this->healthCheckService->check();
        $healthy = $this->healthCheckService->isHealthy($report);

        return response()
            ->view('status', [
                'report' => $report,
                'healthy' => $healthy,
            ], $healthy ? 200 : 503);
    }

    public function health(): JsonResponse
    {
        $report = $this->healthCheckService->check();
        $healthy = $this->healthCheckService->isHealthy($report);

        return response()->json($report, $healthy ? 200 : 503);
    }
}
