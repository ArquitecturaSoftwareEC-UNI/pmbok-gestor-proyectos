<?php

namespace App\Http\Controllers;

use App\Enums\RiskLevel;
use App\Http\Controllers\Concerns\ExecutesPhaseMutations;
use App\Http\Requests\Execution\AcceptDeliverableRequest;
use App\Http\Requests\Execution\RejectDeliverableRequest;
use App\Http\Requests\Execution\ResolveIssueRequest;
use App\Http\Requests\Execution\StoreExecutionDeliverableRequest;
use App\Http\Requests\Execution\StoreIssueRequest;
use App\Http\Requests\Execution\StoreWorkLogRequest;
use App\Models\ExecutionDeliverable;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\User;
use App\Services\ExecutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectExecutionController
{
    use ExecutesPhaseMutations;

    private const PHASE_ROUTE = 'projects.execution.show';

    public function __construct(
        private readonly ExecutionService $executionService,
    ) {}

    public function show(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        return view('projects.execution.show', [
            'project' => $proyecto,
            'deliverables' => $this->executionService->listDeliverables($proyecto),
            'workLogs' => $this->executionService->listWorkLogs($proyecto),
            'issues' => $this->executionService->listIssues($proyecto),
            'summary' => $this->executionService->summarizeExecution($proyecto),
            'severities' => RiskLevel::cases(),
        ]);
    }

    public function storeDeliverable(StoreExecutionDeliverableRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executePhaseMutation(
            $request,
            $proyecto,
            self::PHASE_ROUTE,
            'deliverable',
            'Entregable de ejecución registrado correctamente.',
            fn (User $actor): mixed => $this->executionService->createDeliverable(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function acceptDeliverable(
        AcceptDeliverableRequest $request,
        Project $proyecto,
        ExecutionDeliverable $entregable,
    ): RedirectResponse {
        $validated = $request->validated();

        return $this->executePhaseMutation(
            $request,
            $proyecto,
            self::PHASE_ROUTE,
            'deliverable',
            'Entregable aceptado por el cliente. Estado de EJE-ENTREGABLES actualizado.',
            fn (User $actor): mixed => $this->executionService->acceptDeliverable(
                $proyecto,
                $entregable,
                (string) $validated['client_accepted_by'],
                (string) $validated['acceptance_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }

    public function rejectDeliverable(
        RejectDeliverableRequest $request,
        Project $proyecto,
        ExecutionDeliverable $entregable,
    ): RedirectResponse {
        $validated = $request->validated();

        return $this->executePhaseMutation(
            $request,
            $proyecto,
            self::PHASE_ROUTE,
            'deliverable',
            'Entregable marcado con observaciones para ajuste.',
            fn (User $actor): mixed => $this->executionService->rejectDeliverable(
                $proyecto,
                $entregable,
                (string) $validated['acceptance_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }

    public function storeWorkLog(StoreWorkLogRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executePhaseMutation(
            $request,
            $proyecto,
            self::PHASE_ROUTE,
            'worklog',
            'Avance, horas y costo real registrados. Entregable EJE-AVANCE actualizado.',
            fn (User $actor): mixed => $this->executionService->recordWorkLog(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function storeIssue(StoreIssueRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executePhaseMutation(
            $request,
            $proyecto,
            self::PHASE_ROUTE,
            'issue',
            'Impedimento registrado en la bitácora de ejecución.',
            fn (User $actor): mixed => $this->executionService->createIssue(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function resolveIssue(
        ResolveIssueRequest $request,
        Project $proyecto,
        ProjectIssue $impedimento,
    ): RedirectResponse {
        $validated = $request->validated();

        return $this->executePhaseMutation(
            $request,
            $proyecto,
            self::PHASE_ROUTE,
            'issue',
            'Impedimento marcado como resuelto.',
            fn (User $actor): mixed => $this->executionService->resolveIssue(
                $proyecto,
                $impedimento,
                (string) $validated['resolution_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }
}
