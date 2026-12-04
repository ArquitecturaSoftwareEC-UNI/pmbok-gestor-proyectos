<?php

namespace App\Http\Controllers;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController
{
    public function __construct(
        private readonly ProjectService $projectService,
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $user */
        $user = $request->user();

        $filters = [
            'phase' => $request->string('phase')->toString() ?: null,
            'status' => $request->string('status')->toString() ?: null,
            'manager_id' => $request->string('manager_id')->toString() ?: null,
        ];

        $managers = $user->isSuperadmin()
            ? User::query()->where('role', UserRole::Administrador->value)->orderBy('name')->get()
            : collect();

        return view('projects.index', [
            'projects' => $this->projectService->paginateForUser($user, $filters),
            'filters' => $filters,
            'phases' => ProjectPhase::cases(),
            'statuses' => ProjectStatus::cases(),
            'managers' => $managers,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        $managers = User::query()
            ->where('role', UserRole::Administrador->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('projects.create', [
            'managers' => $managers,
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, description: string, sponsor: string, manager_id: string, preliminary_budget: float|int|string, start_date?: string|null, end_date?: string|null} $data */
        $data = $request->validated();

        $this->projectService->create($data, $actor, $request->ip());

        return redirect()
            ->route('projects.index')
            ->with('status', 'Proyecto creado correctamente en fase de Inicio.');
    }

    public function show(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        $currentPhase = $proyecto->phaseEnum();

        return view('projects.show', [
            'project' => $proyecto,
            'phases' => ProjectPhase::cases(),
            'currentPhase' => $currentPhase,
            'nextPhase' => $currentPhase->next(),
            'currentDeliverables' => $this->phaseEngineService->deliverablesForPhase($proyecto, $currentPhase),
            'missingRequired' => $this->phaseEngineService->missingRequiredDeliverables($proyecto),
            'canAdvance' => $this->phaseEngineService->canAdvance($proyecto),
        ]);
    }

    public function edit(Project $proyecto): View
    {
        Gate::authorize('update', $proyecto);

        $managers = User::query()
            ->where('role', UserRole::Administrador->value)
            ->orderBy('name')
            ->get();

        return view('projects.edit', [
            'project' => $proyecto,
            'managers' => $managers,
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $proyecto): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, description: string, sponsor: string, manager_id: string, status: string, preliminary_budget: float|int|string, start_date?: string|null, end_date?: string|null} $data */
        $data = $request->validated();

        $this->projectService->update($proyecto, $data, $actor, $request->ip());

        return redirect()
            ->route('projects.show', $proyecto)
            ->with('status', 'Proyecto actualizado correctamente.');
    }
}
