<?php

namespace App\Http\Controllers;

use App\Enums\DevelopmentApproach;
use App\Enums\RaciRole;
use App\Enums\RiskLevel;
use App\Http\Requests\Planning\ApproveBaselineRequest;
use App\Http\Requests\Planning\SaveScheduleBaselineRequest;
use App\Http\Requests\Planning\SaveScopeRequest;
use App\Http\Requests\Planning\StoreRaciRequest;
use App\Http\Requests\Planning\StoreRiskRequest;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\RaciEntry;
use App\Models\User;
use App\Services\PlanningService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectPlanningController
{
    public function __construct(
        private readonly PlanningService $planningService,
    ) {}

    public function show(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        return view('projects.planning.show', [
            'project' => $proyecto,
            'baseline' => $this->planningService->findBaseline($proyecto),
            'risks' => $this->planningService->listRisks($proyecto),
            'raciEntries' => $this->planningService->listRaciEntries($proyecto),
            'approaches' => DevelopmentApproach::cases(),
            'riskLevels' => RiskLevel::cases(),
            'raciRoles' => RaciRole::cases(),
        ]);
    }

    public function saveScope(SaveScopeRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'scope',
            'Enfoque de desarrollo y alcance (EDT/Backlog) guardados. Entregable PLA-ENFOQUE actualizado.',
            fn (User $actor): mixed => $this->planningService->saveScopeAndApproach(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function saveSchedule(SaveScheduleBaselineRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'schedule',
            'Cronograma con hitos y línea base de presupuesto guardados. Entregable PLA-CRONOGRAMA actualizado.',
            fn (User $actor): mixed => $this->planningService->saveScheduleAndCost(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function approveBaseline(ApproveBaselineRequest $request, Project $proyecto): RedirectResponse
    {
        $validated = $request->validated();

        return $this->executeMutation(
            $request,
            $proyecto,
            'baseline',
            'Líneas base aprobadas y congeladas formalmente. Solo podrán modificarse vía solicitud de cambio.',
            fn (User $actor): mixed => $this->planningService->approveBaseline(
                $proyecto,
                (string) $validated['approval_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }

    public function storeRisk(StoreRiskRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'risk',
            'Riesgo registrado con cálculo automático de severidad.',
            fn (User $actor): mixed => $this->planningService->addRisk(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function destroyRisk(Request $request, Project $proyecto, ProjectRisk $riesgo): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'risk',
            'Riesgo eliminado del registro.',
            fn (User $actor): null => $this->removeRiskAction($proyecto, $riesgo, $actor, $request->ip()),
        );
    }

    public function storeRaci(StoreRaciRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'raci',
            'Asignación RACI registrada en la matriz de responsabilidades.',
            fn (User $actor): mixed => $this->planningService->addRaciEntry(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function destroyRaci(Request $request, Project $proyecto, RaciEntry $asignacion): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'raci',
            'Asignación RACI eliminada de la matriz.',
            fn (User $actor): null => $this->removeRaciAction($proyecto, $asignacion, $actor, $request->ip()),
        );
    }

    private function removeRiskAction(Project $project, ProjectRisk $risk, User $actor, ?string $ipAddress): null
    {
        $this->planningService->removeRisk($project, $risk, $actor, $ipAddress);

        return null;
    }

    private function removeRaciAction(Project $project, RaciEntry $entry, User $actor, ?string $ipAddress): null
    {
        $this->planningService->removeRaciEntry($project, $entry, $actor, $ipAddress);

        return null;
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
                ->route('projects.planning.show', $project)
                ->withErrors([$errorKey => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.planning.show', $project)
            ->with('status', $successMessage);
    }
}
