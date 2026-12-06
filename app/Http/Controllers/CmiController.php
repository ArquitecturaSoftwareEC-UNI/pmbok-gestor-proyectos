<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CmiService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CmiController
{
    public function __construct(
        private readonly CmiService $cmiService,
    ) {}

    public function portfolio(): View
    {
        Gate::authorize('viewPortfolioCmi', Project::class);

        return view('cmi.portfolio', [
            'portfolio' => $this->cmiService->portfolioMetrics(),
        ]);
    }

    public function project(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        return view('cmi.project', [
            'snapshot' => $this->cmiService->projectMetrics($proyecto),
        ]);
    }
}
