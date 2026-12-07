@extends('layouts.app')

@section('title', 'Fase Cierre · '.$project->name)

@section('content')
@php
    $isClosed = $project->isClosed();
    $canEdit = ! $isClosed && (auth()->user()?->can('managePhase', $project) ?? false);
@endphp

<section aria-labelledby="titulo-cierre" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }} · PMBOK 7.ª edición</p>
            <h1 id="titulo-cierre" class="text-2xl font-bold text-slate-900">
                Fase de Cierre: Informe Final y Lecciones Aprendidas
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Proyecto: <strong class="text-slate-900">{{ $project->name }}</strong> ·
                Dominios: Entrega y Medición.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isClosed)
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">
                    Proyecto cerrado formalmente
                </span>
            @else
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                    Cierre en preparación
                </span>
            @endif
            <a href="{{ route('projects.show', $project) }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Volver al proyecto
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
            <p class="font-semibold">Revisa los siguientes mensajes:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- 1. Informe Final de Cierre (CIE-INFORME) --}}
        <article aria-labelledby="titulo-informe" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-6">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <h2 id="titulo-informe" class="text-lg font-semibold text-slate-900">
                        1. Informe Final de Cierre
                    </h2>
                    <span class="font-mono text-xs font-semibold text-slate-600">CIE-INFORME</span>
                </div>

                <form method="POST" action="{{ route('projects.closure.save', $project) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="executive_summary" class="block text-sm font-medium text-slate-800">
                            Resumen ejecutivo de resultados <span class="text-red-700">*</span>
                        </label>
                        <textarea id="executive_summary" name="executive_summary" rows="3" required @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">{{ old('executive_summary', $closure?->executive_summary) }}</textarea>
                    </div>

                    <div>
                        <label for="objectives_achievement" class="block text-sm font-medium text-slate-800">
                            Cumplimiento de objetivos del Acta <span class="text-red-700">*</span>
                        </label>
                        <textarea id="objectives_achievement" name="objectives_achievement" rows="2" required @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">{{ old('objectives_achievement', $closure?->objectives_achievement) }}</textarea>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="final_cost" class="block text-sm font-medium text-slate-800">Costo final real ($)</label>
                            <input id="final_cost" type="number" step="0.01" min="0" name="final_cost" value="{{ old('final_cost', $closure?->final_cost ?? $project->preliminary_budget) }}" required @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                        </div>
                        <div>
                            <label for="actual_end_date" class="block text-sm font-medium text-slate-800">Fecha real de fin</label>
                            <input id="actual_end_date" type="date" name="actual_end_date" value="{{ old('actual_end_date', $closure?->actual_end_date) }}" required @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                        </div>
                    </div>

                    <div>
                        <label for="handover_notes" class="block text-sm font-medium text-slate-800">
                            Transición operativa y liberación de recursos
                        </label>
                        <textarea id="handover_notes" name="handover_notes" rows="2" @disabled(! $canEdit) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">{{ old('handover_notes', $closure?->handover_notes) }}</textarea>
                    </div>

                    @if ($canEdit)
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Guardar informe de cierre
                        </button>
                    @endif
                </form>
            </div>

            <div class="border-t border-slate-200 pt-5">
                <h3 class="text-sm font-semibold text-slate-900">Aceptación formal y cierre definitivo</h3>
                @if ($isClosed && $closure)
                    <p class="mt-2 text-sm text-emerald-900">
                        Aceptado por <strong>{{ $closure->sponsor_acceptance_name }}</strong> ·
                        Cerrado por <strong>{{ $closure->closed_by_name }}</strong>
                        el {{ $closure->closed_at?->format('d/m/Y H:i') }}.
                        Notas: {{ $closure->closure_notes }}
                    </p>
                @elseif ($canEdit)
                    <form method="POST" action="{{ route('projects.closure.close', $project) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="sponsor_acceptance_name" class="block text-xs font-medium text-slate-700">
                                Nombre del Sponsor o cliente que acepta <span class="text-red-700">*</span>
                            </label>
                            <input id="sponsor_acceptance_name" type="text" name="sponsor_acceptance_name" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="closure_notes" class="block text-xs font-medium text-slate-700">
                                Comentario final de cierre <span class="text-red-700">*</span>
                            </label>
                            <textarea id="closure_notes" name="closure_notes" rows="2" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                            Cerrar proyecto formalmente
                        </button>
                    </form>
                @endif
            </div>
        </article>

        {{-- 2. Lecciones Aprendidas (CIE-LECCIONES) --}}
        <article aria-labelledby="titulo-lecciones" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-lecciones" class="text-lg font-semibold text-slate-900">
                    2. Lecciones Aprendidas Consolidadas
                </h2>
                <span class="font-mono text-xs font-semibold text-slate-600">CIE-LECCIONES</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.closure.lessons.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="les_cat" class="block text-xs font-medium text-slate-700">Categoría</label>
                        <input id="les_cat" type="text" name="category" placeholder="Planificación / Equipo" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="les_type" class="block text-xs font-medium text-slate-700">Tipo</label>
                        <select id="les_type" name="type" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            @foreach ($lessonTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="les_sit" class="block text-xs font-medium text-slate-700">Situación observada</label>
                        <textarea id="les_sit" name="situation" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="les_imp" class="block text-xs font-medium text-slate-700">Impacto</label>
                        <textarea id="les_imp" name="impact" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="les_rec" class="block text-xs font-medium text-slate-700">Recomendación</label>
                        <textarea id="les_rec" name="recommendation" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Registrar lección aprendida
                        </button>
                    </div>
                </form>
            @endif

            <div class="space-y-3">
                @forelse ($lessons as $lesson)
                    <div class="rounded-lg border border-slate-200 p-4 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lesson->type === 'exito' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                {{ $lesson->category }} · {{ $lesson->typeEnum()->label() }}
                            </span>
                            @if ($canEdit)
                                <form method="POST" action="{{ route('projects.closure.lessons.destroy', [$project, $lesson]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Eliminar</button>
                                </form>
                            @endif
                        </div>
                        <p class="text-sm font-medium text-slate-900">{{ $lesson->situation }}</p>
                        <p class="text-xs text-slate-600">Impacto: {{ $lesson->impact }}</p>
                        <p class="text-xs text-slate-800">Recomendación: {{ $lesson->recommendation }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-600">No hay lecciones aprendidas registradas aún.</p>
                @endforelse
            </div>
        </article>
    </div>
</section>
@endsection
