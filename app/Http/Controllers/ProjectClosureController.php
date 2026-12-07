<?php

namespace App\Http\Controllers;

use App\Enums\LessonType;
use App\Http\Requests\Closure\CloseProjectRequest;
use App\Http\Requests\Closure\SaveClosureRequest;
use App\Http\Requests\Closure\StoreLessonRequest;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\ClosureService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectClosureController
{
    public function __construct(
        private readonly ClosureService $closureService,
    ) {}

    public function show(Project $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        return view('projects.closure.show', [
            'project' => $proyecto,
            'closure' => $this->closureService->findClosure($proyecto),
            'lessons' => $this->closureService->listLessons($proyecto),
            'lessonTypes' => LessonType::cases(),
        ]);
    }

    public function saveClosure(SaveClosureRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'closure',
            'Informe Final de Cierre guardado. Entregable CIE-INFORME actualizado.',
            fn (User $actor): mixed => $this->closureService->saveClosure(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function storeLesson(StoreLessonRequest $request, Project $proyecto): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'lesson',
            'Lección aprendida registrada. Entregable CIE-LECCIONES actualizado.',
            fn (User $actor): mixed => $this->closureService->addLesson(
                $proyecto,
                $request->validated(),
                $actor,
                $request->ip(),
            ),
        );
    }

    public function destroyLesson(Request $request, Project $proyecto, LessonLearned $leccion): RedirectResponse
    {
        return $this->executeMutation(
            $request,
            $proyecto,
            'lesson',
            'Lección aprendida eliminada.',
            fn (User $actor): null => $this->removeLessonAction($proyecto, $leccion, $actor, $request->ip()),
        );
    }

    public function closeProject(CloseProjectRequest $request, Project $proyecto): RedirectResponse
    {
        $validated = $request->validated();

        return $this->executeMutation(
            $request,
            $proyecto,
            'closure',
            'Proyecto cerrado formalmente. El registro queda en modo solo lectura.',
            fn (User $actor): mixed => $this->closureService->closeProject(
                $proyecto,
                (string) $validated['sponsor_acceptance_name'],
                (string) $validated['closure_notes'],
                $actor,
                $request->ip(),
            ),
        );
    }

    private function removeLessonAction(Project $project, LessonLearned $lesson, User $actor, ?string $ipAddress): null
    {
        $this->closureService->removeLesson($project, $lesson, $actor, $ipAddress);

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
                ->route('projects.closure.show', $project)
                ->withErrors([$errorKey => $e->getMessage()]);
        }

        return redirect()
            ->route('projects.closure.show', $project)
            ->with('status', $successMessage);
    }
}
