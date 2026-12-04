<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectPhase;
use App\Http\Requests\Admin\StorePhaseTemplateRequest;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;
use App\Services\PhaseTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PhaseTemplateController
{
    public function __construct(
        private readonly PhaseTemplateService $phaseTemplateService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', PhaseDeliverableTemplate::class);

        return view('admin.phase-templates.index', [
            'storedTemplates' => PhaseDeliverableTemplate::query()->orderBy('phase')->orderBy('code')->get(),
            'defaultTemplates' => $this->phaseTemplateService->defaultTemplates(),
            'phases' => ProjectPhase::cases(),
        ]);
    }

    public function store(StorePhaseTemplateRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $rawDomains = (string) $request->validated('pmbok_domains');
        $domains = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            explode(',', $rawDomains),
        )));

        $this->phaseTemplateService->createTemplate([
            'code' => (string) $request->validated('code'),
            'name' => (string) $request->validated('name'),
            'phase' => (string) $request->validated('phase'),
            'pmbok_domains' => $domains,
            'required' => $request->boolean('required'),
        ], $actor, $request->ip());

        return redirect()
            ->route('admin.phase-templates.index')
            ->with('status', 'Plantilla de entregable registrada correctamente.');
    }

    public function destroy(Request $request, PhaseDeliverableTemplate $plantilla): RedirectResponse
    {
        Gate::authorize('manage', PhaseDeliverableTemplate::class);

        /** @var User $actor */
        $actor = $request->user();

        $this->phaseTemplateService->deleteTemplate($plantilla, $actor, $request->ip());

        return redirect()
            ->route('admin.phase-templates.index')
            ->with('status', 'Plantilla eliminada correctamente.');
    }
}
