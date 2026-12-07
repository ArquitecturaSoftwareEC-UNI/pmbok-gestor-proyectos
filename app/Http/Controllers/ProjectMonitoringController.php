<?php

namespace App\Http\Controllers;

use App\Enums\ChangeImpactArea;
use App\Http\Requests\Monitoring\ReviewChangeRequestRequest;
use App\Http\Requests\Monitoring\StoreChangeRequestRequest;
use App\Http\Requests\Monitoring\StoreEvmMeasurementRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\MonitoringService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectMonitoringController
{
    public function __construct(
        private readonly MonitoringService $monitoringService,
    ) {}

    public function show(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        $measurements = $this->monitoringService->listEvmMeasurements($proyecto);

        return view('projects.monitoring.show', [
            'project' => $proyecto,
            'measurements' => $measurements,
            'latestEvm' => $measurements->first(),
            'changeRequests' => $this->monitoringService->listChangeRequests($proyecto),
            'impactAreas' => ChangeImpactArea::cases(),
        ]);
    }

    public function storeEvm(StoreEvmMeasurementRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'evm',
            'Medición de Valor Ganado (EVM) registrada. Entregable SEG-EVM actualizado.',
            fn (User $actor): mixed => $this->monitoringService->recordEvmMeasurement(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function storeChangeRequest(StoreChangeRequestRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'change',
            'Solicitud de cambio registrada para evaluación del comité.',
            fn (User $actor): mixed => $this->monitoringService->createChangeRequest(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function approveChangeRequest(
        ReviewChangeRequestRequest $request,
        Project $proyecto,
        ChangeRequest $cambio,
    ): RedirectResponse {
        $validated = $request->validated();

        return $this->executeMutation(
            $request,
            $proyecto,
            'change',
            'Solicitud de cambio aprobada. Entregable SEG-CAMBIOS actualizado.',
            fn (User $actor): mixed => $this->monitoringService->approveChangeRequest(
                $proyecto,
                $cambio,
                (string) $validated['review_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }

    public function rejectChangeRequest(
        ReviewChangeRequestRequest $request,
        Project $proyecto,
        ChangeRequest $cambio,
    ): RedirectResponse {
        $validated = $request->validated();

        return $this->executeMutation(
            $request,
            $proyecto,
            'change',
            'Solicitud de cambio rechazada. Entregable SEG-CAMBIOS actualizado.',
            fn (User $actor): mixed => $this->monitoringService->rejectChangeRequest(
                $proyecto,
                $cambio,
                (string) $validated['review_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }

    /**
     * @param  callable(User): mixed  $callback
     */
    private function executeMutation(
        Request $request,
        Project $project,
        string $errorKey,
        string $successMessage,
        callable $callback,
    ): RedirectResponse {
        Gate::authorize('managePhase', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $callback($actor);
        } catch (DomainException $e) {
            return redirect()
                ->route('projects.monitoring.show', $project)
                ->withErrors([$errorKey => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.monitoring.show', $project)
            ->with('status', $successMessage);
    }
}
