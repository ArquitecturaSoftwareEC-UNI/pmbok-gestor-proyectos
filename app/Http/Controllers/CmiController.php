<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CmiAnalyticsService;
use App\Services\CmiService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CmiController
{
    public function __construct(
        private readonly CmiService $cmiService,
        private readonly CmiAnalyticsService $analyticsService,
    ) {}

    public function portfolio(Request $request): View
    {
        Gate::authorize('viewPortfolioCmi', Project::class);

        return view('cmi.portfolio', [
            'portfolio' => $this->cmiService->portfolioMetrics(
                phaseFilter: $this->queryString($request, 'fase'),
                healthFilter: $this->queryString($request, 'salud'),
                managerFilter: $this->queryString($request, 'gerente'),
            ),
        ]);
    }

    public function exportPortfolio(Request $request): Response
    {
        Gate::authorize('viewPortfolioCmi', Project::class);

        $portfolio = $this->cmiService->portfolioMetrics(
            phaseFilter: $this->queryString($request, 'fase'),
            healthFilter: $this->queryString($request, 'salud'),
            managerFilter: $this->queryString($request, 'gerente'),
        );

        return $this->csvDownload(
            $this->analyticsService->portfolioToCsv($portfolio),
            'cmi-portafolio-pmbok.csv',
        );
    }

    public function project(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        return view('cmi.project', [
            'snapshot' => $this->cmiService->projectMetrics($proyecto),
        ]);
    }

    public function exportProject(Project $proyecto): Response
    {
        Gate::authorize('view', $proyecto);

        $snapshot = $this->cmiService->projectMetrics($proyecto);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', strtolower($proyecto->code)) ?? 'proyecto';

        return $this->csvDownload(
            $this->analyticsService->projectToCsv($snapshot),
            'cmi-proyecto-'.$safeCode.'.csv',
        );
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function csvDownload(string $content, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
