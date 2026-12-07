<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CmiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __construct(
        private readonly CmiService $cmiService,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'portfolioCmi' => $user->isSuperadmin() ? $this->cmiService->portfolioMetrics() : null,
            'managerCmi' => ! $user->isSuperadmin() ? $this->cmiService->managerDashboardMetrics($user) : null,
        ]);
    }
}
