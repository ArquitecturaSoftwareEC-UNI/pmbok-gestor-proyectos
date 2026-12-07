<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

trait ExecutesPhaseMutations
{
    /**
     * @param  callable(User): mixed  $callback
     */
    protected function executePhaseMutation(
        Request $request,
        Project $project,
        string $redirectRoute,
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
                ->route($redirectRoute, $project)
                ->withErrors([$errorKey => $e->getMessage()]);
        }

        return redirect()
            ->route($redirectRoute, $project)
            ->with('status', $successMessage);
    }
}
