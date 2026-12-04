<?php

namespace App\Http\Controllers;

use App\Enums\DevelopmentApproach;
use App\Enums\StakeholderLevel;
use App\Http\Requests\Initiation\ApproveCharterRequest;
use App\Http\Requests\Initiation\SaveCharterRequest;
use App\Http\Requests\Initiation\StoreStakeholderRequest;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\InitiationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectInitiationController extends Controller
{
    public function __construct(
        private readonly InitiationService $initiationService,
    ) {}

    public function show(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        $charter = $this->initiationService->findCharter($proyecto);
        $stakeholders = $this->initiationService->listStakeholders($proyecto);

        return view('projects.initiation.show', [
            'project' => $proyecto,
            'charter' => $charter,
            'stakeholders' => $stakeholders,
            'matrix' => $this->initiationService->powerInterestMatrix($stakeholders),
            'approaches' => DevelopmentApproach::cases(),
            'levels' => StakeholderLevel::cases(),
        ]);
    }

    public function saveCharter(SaveCharterRequest $request, Project $proyecto): RedirectResponse
    {
        Gate::authorize('managePhase', $proyecto);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->initiationService->saveCharter($proyecto, $request->validated(), $actor, $request->ip());
        } catch (DomainException $e) {
            return redirect()
                ->route('projects.initiation.show', $proyecto)
                ->withErrors(['charter' => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.show', $proyecto)
            ->with('status', 'Acta de Constitución guardada correctamente.');
    }

    public function approveCharter(ApproveCharterRequest $request, Project $proyecto): RedirectResponse
    {
        Gate::authorize('managePhase', $proyecto);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        try {
            $this->initiationService->approveCharter(
                $proyecto,
                (string) $validated['sponsor_name'],
                (string) $validated['approval_notes'],
                $actor,
                $request->ip(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('projects.initiation.show', $proyecto)
                ->withErrors(['charter' => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.show', $proyecto)
            ->with('status', 'Acta de Constitución aprobada. Entregable INI-ACTA marcado como completado.');
    }

    public function storeStakeholder(StoreStakeholderRequest $request, Project $proyecto): RedirectResponse
    {
        Gate::authorize('managePhase', $proyecto);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->initiationService->addStakeholder($proyecto, $request->validated(), $actor, $request->ip());
        } catch (DomainException $e) {
            return redirect()
                ->route('projects.initiation.show', $proyecto)
                ->withErrors(['stakeholder' => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.show', $proyecto)
            ->with('status', 'Interesado registrado y clasificado en la matriz Poder/Interés.');
    }

    public function destroyStakeholder(Request $request, Project $proyecto, Stakeholder $interesado): RedirectResponse
    {
        Gate::authorize('managePhase', $proyecto);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->initiationService->removeStakeholder($proyecto, $interesado, $actor, $request->ip());
        } catch (DomainException $e) {
            return redirect()
                ->route('projects.initiation.show', $proyecto)
                ->withErrors(['stakeholder' => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.initiation.show', $proyecto)
            ->with('status', 'Interesado eliminado del registro.');
    }
}
