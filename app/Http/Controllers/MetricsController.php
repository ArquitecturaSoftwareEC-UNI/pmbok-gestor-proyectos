<?php

namespace App\Http\Controllers;

use App\Services\PrometheusMetricsService;
use Illuminate\Http\Response;

class MetricsController
{
    public function __construct(
        private readonly PrometheusMetricsService $metricsService,
    ) {}

    public function index(): Response
    {
        return response($this->metricsService->renderPrometheusText(), 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
