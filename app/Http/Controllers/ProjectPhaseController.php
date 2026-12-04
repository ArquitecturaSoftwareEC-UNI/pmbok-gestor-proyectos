<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\AdvancePhaseRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectPhaseController
{
    public function __construct(
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function toggleDeliverable(Request $request, Project $proyecto, string $code): RedirectResponse
    {
        Gate::authorize('managePhase', $proyecto);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->phaseEngineService->toggleDeliverable($proyecto, $code, $actor, $request->ip());

            return redirect()
                ->route('projects.show', $proyecto)
                ->with('status', 'Estado del entregable actualizado.');
        } catch (DomainException $exception) {
            return redirect()
                ->route('projects.show', $proyecto)
                ->withErrors(['phase' => $exception->getMessage()]);
        }
    }

    public function advance(AdvancePhaseRequest $request, Project $proyecto): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $comment = (string) $request->validated('comment');

        try {
            $updated = $this->phaseEngineService->advancePhase($proyecto, $actor, $comment, $request->ip());

            return redirect()
                ->route('projects.show', $updated)
                ->with('status', 'El proyecto avanzó correctamente a la fase '.$updated->phaseEnum()->label().'.');
        } catch (DomainException $exception) {
            return redirect()
                ->route('projects.show', $proyecto)
                ->withErrors(['phase' => $exception->getMessage()]);
        }
    }
}
