@extends('layouts.app')

@section('title', $project->name.' · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-proyecto" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }}</p>
            <h1 id="titulo-proyecto" class="text-2xl font-bold text-slate-900">{{ $project->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $project->description }}</p>
            <p class="mt-2 text-xs text-slate-600">
                Gerente: <strong class="text-slate-900">{{ $project->manager_name }}</strong> ·
                Sponsor: <strong class="text-slate-900">{{ $project->sponsor }}</strong> ·
                Presupuesto preliminar: <strong class="text-slate-900">${{ number_format($project->preliminary_budget, 2) }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.cmi', $project) }}"
               class="rounded-lg border border-blue-300 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-900 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                CMI del proyecto
            </a>
            <a href="{{ route('projects.initiation.show', $project) }}"
               class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Fase Inicio: Acta e Interesados
            </a>
            <a href="{{ route('projects.planning.show', $project) }}"
               class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">
                Fase Planificación: Líneas Base y Riesgos
            </a>
            <a href="{{ route('projects.execution.show', $project) }}"
               class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                Fase Ejecución: Entregables y Avance
            </a>
            <a href="{{ route('projects.monitoring.show', $project) }}"
               class="rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                Fase Seguimiento: EVM y Cambios
            </a>
            <a href="{{ route('projects.closure.show', $project) }}"
               class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-800">
                Fase Cierre: Informe y Lecciones
            </a>
            @can('update', $project)
                <a href="{{ route('projects.edit', $project) }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Editar proyecto
                </a>
            @endcan
            <a href="{{ route('projects.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Volver al portafolio
            </a>
        </div>
    </div>

    @error('phase')
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Ciclo de vida PMBOK 7.ª edición</h2>
        <ol aria-label="Progreso del ciclo de vida PMBOK" class="mt-4 grid gap-3 sm:grid-cols-5">
            @foreach ($phases as $phase)
                @php
                    $isCurrent = $phase->value === $currentPhase->value;
                    $isDone = $phase->order() < $currentPhase->order();
                @endphp
                <li @if ($isCurrent) aria-current="step" @endif
                    class="rounded-lg border p-3 text-sm {{ $isCurrent ? 'border-blue-700 bg-blue-50 text-blue-950' : ($isDone ? 'border-emerald-300 bg-emerald-50 text-emerald-950' : 'border-slate-200 bg-slate-50 text-slate-600') }}">
                    <span class="block text-xs font-semibold uppercase">Fase {{ $phase->order() }}</span>
                    <span class="mt-0.5 block font-semibold">{{ $phase->label() }}</span>
                    <span class="mt-1 block text-xs">
                        {{ $isDone ? 'Completada' : ($isCurrent ? 'Fase actual' : 'Pendiente') }}
                    </span>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">
                Entregables de la fase actual: {{ $currentPhase->label() }}
            </h2>
            <p class="mt-1 text-xs text-slate-600">
                Dominios PMBOK 7: {{ implode(', ', $currentPhase->pmbokDomains()) }}.
            </p>

            <ul class="mt-4 divide-y divide-slate-200">
                @forelse ($currentDeliverables as $item)
                    <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-slate-700">{{ $item['code'] }}</span>
                                <span class="font-medium text-slate-900">{{ $item['name'] }}</span>
                                @if (! empty($item['required']))
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">Obligatorio</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-600">
                                Dominios: {{ implode(', ', $item['pmbok_domains'] ?? []) }}
                                @if (! empty($item['completed']) && ! empty($item['completed_by']))
                                    · Completado por {{ $item['completed_by'] }}
                                @endif
                            </p>
                        </div>

                        @can('managePhase', $project)
                            <form method="POST" action="{{ route('projects.deliverables.toggle', [$project, $item['code']]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="rounded-md px-3 py-1.5 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 {{ ! empty($item['completed']) ? 'bg-emerald-700 text-white hover:bg-emerald-800' : 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-100' }}">
                                    {{ ! empty($item['completed']) ? 'Completado' : 'Marcar completo' }}
                                </button>
                            </form>
                        @endcan
                    </li>
                @empty
                    <li class="py-6 text-sm text-slate-600">No hay entregables configurados para esta fase.</li>
                @endforelse
            </ul>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Compuerta de paso de fase</h2>

            @if ($nextPhase === null)
                <p class="mt-2 text-sm text-slate-600">
                    El proyecto ya se encuentra en la fase final de <strong>Cierre</strong>.
                </p>
            @elseif (! $canAdvance)
                <p class="mt-2 text-sm text-slate-700">
                    Faltan <strong>{{ count($missingRequired) }}</strong> entregables obligatorios antes de avanzar a <strong>{{ $nextPhase->label() }}</strong>:
                </p>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-red-800">
                    @foreach ($missingRequired as $missing)
                        <li>{{ $missing['name'] }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-sm text-emerald-900">
                    Todos los entregables obligatorios están completos. Registra la aprobación para avanzar a <strong>{{ $nextPhase->label() }}</strong>.
                </p>

                @can('managePhase', $project)
                    <form method="POST"
                          action="{{ route('projects.phases.advance', $project) }}"
                          data-confirm="¿Confirmas registrar la aprobación de compuerta y avanzar el proyecto a {{ $nextPhase->label() }}? Esta transición no se puede revertir."
                          class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="comment" class="block text-sm font-medium text-slate-900">Comentario de aprobación</label>
                            <textarea id="comment"
                                      name="comment"
                                      rows="3"
                                      required
                                      aria-invalid="{{ $errors->has('comment') ? 'true' : 'false' }}"
                                      @if ($errors->has('comment')) aria-describedby="comment-error" @endif
                                      placeholder="Indica el acta o criterio que respalda el paso de fase..."
                                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">{{ old('comment') }}</textarea>
                            @error('comment') <p id="comment-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit"
                                class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                            Aprobar y avanzar a {{ $nextPhase->label() }}
                        </button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Historial de aprobaciones de fase</h2>
        @if (empty($project->phase_approvals))
            <p class="mt-2 text-sm text-slate-600">Aún no se han registrado aprobaciones de paso de fase.</p>
        @else
            <ul class="mt-4 divide-y divide-slate-200 text-sm">
                @foreach ($project->phase_approvals as $approval)
                    <li class="py-3">
                        <p class="font-medium text-slate-900">
                            {{ $approval['from_phase'] }} → {{ $approval['to_phase'] }}
                            <span class="text-xs font-normal text-slate-600">
                                · Aprobado por {{ $approval['approved_by_name'] }} ({{ $approval['approved_at'] }})
                            </span>
                        </p>
                        <p class="mt-1 text-slate-700">{{ $approval['comment'] }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
@endsection
