@extends('layouts.app')

@section('title', 'Fase Planificación · '.$project->name)

@section('content')
@php
    $isFrozen = $baseline !== null && $baseline->isApproved();
    $canEdit = auth()->user()?->can('managePhase', $project) ?? false;
    $canEditBaseline = $canEdit && ! $isFrozen;
    $wbsItems = old('wbs_items', $baseline?->wbs_items ?? [['code' => 'EDT-1.1', 'title' => '', 'deliverable' => '', 'acceptance_criteria' => '', 'estimated_hours' => 16]]);
    $milestones = old('schedule_milestones', $baseline?->schedule_milestones ?? [['name' => '', 'due_date' => '', 'deliverable_code' => 'EDT-1.1', 'planned_value' => 0]]);
@endphp

<section aria-labelledby="titulo-planificacion" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }} · PMBOK 7.ª edición</p>
            <h1 id="titulo-planificacion" class="text-2xl font-bold text-slate-900">
                Fase de Planificación: Alcance, Líneas Base y Riesgos
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Proyecto: <strong class="text-slate-900">{{ $project->name }}</strong> ·
                Dominios: Planificación, Enfoque de desarrollo y ciclo de vida, Equipo e Incertidumbre.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isFrozen)
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">
                    Líneas base congeladas (v{{ $baseline->version }})
                </span>
            @else
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                    Líneas base en borrador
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
        {{-- 1. Enfoque de desarrollo y Alcance (PLA-ENFOQUE) --}}
        <article aria-labelledby="titulo-alcance" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-alcance" class="text-lg font-semibold text-slate-900">
                    1. Enfoque de desarrollo y Alcance (EDT / Backlog)
                </h2>
                <span class="font-mono text-xs font-semibold text-slate-600">PLA-ENFOQUE</span>
            </div>

            <form method="POST" action="{{ route('projects.planning.scope.save', $project) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="development_approach" class="block text-sm font-medium text-slate-800">
                        Enfoque de desarrollo PMBOK 7
                    </label>
                    <select id="development_approach"
                            name="development_approach"
                            @disabled(! $canEditBaseline)
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        @foreach ($approaches as $approach)
                            <option value="{{ $approach->value }}" @selected(old('development_approach', $baseline?->development_approach ?? 'hibrido') === $approach->value)>
                                {{ $approach->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tailoring_notes" class="block text-sm font-medium text-slate-800">
                        Criterios de adaptación (Tailoring)
                    </label>
                    <textarea id="tailoring_notes"
                              name="tailoring_notes"
                              rows="2"
                              @disabled(! $canEditBaseline)
                              class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">{{ old('tailoring_notes', $baseline?->tailoring_notes) }}</textarea>
                </div>

                <div>
                    <label for="scope_statement" class="block text-sm font-medium text-slate-800">
                        Enunciado del alcance <span class="text-red-700">*</span>
                    </label>
                    <textarea id="scope_statement"
                              name="scope_statement"
                              rows="3"
                              required
                              @disabled(! $canEditBaseline)
                              class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">{{ old('scope_statement', $baseline?->scope_statement) }}</textarea>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">Ítems de EDT / Backlog</h3>
                        @if ($canEditBaseline)
                            <button type="button"
                                    onclick="addWbsRow()"
                                    class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100">
                                + Agregar ítem EDT
                            </button>
                        @endif
                    </div>

                    <div id="wbs-rows" class="space-y-3">
                        @foreach ($wbsItems as $idx => $item)
                            <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2">
                                <div>
                                    <label for="wbs_code_{{ $idx }}" class="block text-xs font-medium text-slate-700">Código</label>
                                    <input id="wbs_code_{{ $idx }}" type="text" name="wbs_items[{{ $idx }}][code]" value="{{ $item['code'] ?? '' }}" required @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                </div>
                                <div>
                                    <label for="wbs_title_{{ $idx }}" class="block text-xs font-medium text-slate-700">Título del paquete</label>
                                    <input id="wbs_title_{{ $idx }}" type="text" name="wbs_items[{{ $idx }}][title]" value="{{ $item['title'] ?? '' }}" required @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                </div>
                                <div>
                                    <label for="wbs_deliverable_{{ $idx }}" class="block text-xs font-medium text-slate-700">Entregable</label>
                                    <input id="wbs_deliverable_{{ $idx }}" type="text" name="wbs_items[{{ $idx }}][deliverable]" value="{{ $item['deliverable'] ?? '' }}" @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                </div>
                                <div>
                                    <label for="wbs_hours_{{ $idx }}" class="block text-xs font-medium text-slate-700">Horas estimadas</label>
                                    <input id="wbs_hours_{{ $idx }}" type="number" step="0.5" min="0" name="wbs_items[{{ $idx }}][estimated_hours]" value="{{ $item['estimated_hours'] ?? 0 }}" @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($canEditBaseline)
                    <button type="submit"
                            class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Guardar enfoque y alcance
                    </button>
                @endif
            </form>
        </article>

        {{-- 2. Cronograma y Línea Base de Presupuesto (PLA-CRONOGRAMA) --}}
        <article aria-labelledby="titulo-cronograma" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-6">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <h2 id="titulo-cronograma" class="text-lg font-semibold text-slate-900">
                        2. Cronograma, Hitos y Línea Base de Costo
                    </h2>
                    <span class="font-mono text-xs font-semibold text-slate-600">PLA-CRONOGRAMA</span>
                </div>

                <form method="POST" action="{{ route('projects.planning.schedule.save', $project) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="planned_start_date" class="block text-sm font-medium text-slate-800">Inicio planificado</label>
                            <input id="planned_start_date" type="date" name="planned_start_date" value="{{ old('planned_start_date', $baseline?->planned_start_date) }}" required @disabled(! $canEditBaseline) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                        </div>
                        <div>
                            <label for="planned_end_date" class="block text-sm font-medium text-slate-800">Fin planificado</label>
                            <input id="planned_end_date" type="date" name="planned_end_date" value="{{ old('planned_end_date', $baseline?->planned_end_date) }}" required @disabled(! $canEditBaseline) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                        </div>
                        <div>
                            <label for="cost_baseline" class="block text-sm font-medium text-slate-800">Presupuesto BAC ($)</label>
                            <input id="cost_baseline" type="number" step="0.01" min="1" name="cost_baseline" value="{{ old('cost_baseline', $baseline?->cost_baseline ?? $project->preliminary_budget) }}" required @disabled(! $canEditBaseline) class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 disabled:bg-slate-100">
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-slate-900">Hitos del cronograma</h3>
                            @if ($canEditBaseline)
                                <button type="button"
                                        onclick="addMilestoneRow()"
                                        class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100">
                                    + Agregar hito
                                </button>
                            @endif
                        </div>

                        <div id="milestone-rows" class="space-y-3">
                            @foreach ($milestones as $idx => $ms)
                                <div class="grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2">
                                    <div>
                                        <label for="ms_name_{{ $idx }}" class="block text-xs font-medium text-slate-700">Nombre del hito</label>
                                        <input id="ms_name_{{ $idx }}" type="text" name="schedule_milestones[{{ $idx }}][name]" value="{{ $ms['name'] ?? '' }}" required @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                    </div>
                                    <div>
                                        <label for="ms_date_{{ $idx }}" class="block text-xs font-medium text-slate-700">Fecha objetivo</label>
                                        <input id="ms_date_{{ $idx }}" type="date" name="schedule_milestones[{{ $idx }}][due_date]" value="{{ $ms['due_date'] ?? '' }}" required @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                    </div>
                                    <div>
                                        <label for="ms_code_{{ $idx }}" class="block text-xs font-medium text-slate-700">Código EDT</label>
                                        <input id="ms_code_{{ $idx }}" type="text" name="schedule_milestones[{{ $idx }}][deliverable_code]" value="{{ $ms['deliverable_code'] ?? '' }}" @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                    </div>
                                    <div>
                                        <label for="ms_pv_{{ $idx }}" class="block text-xs font-medium text-slate-700">Valor planificado (PV $)</label>
                                        <input id="ms_pv_{{ $idx }}" type="number" step="0.01" min="0" name="schedule_milestones[{{ $idx }}][planned_value]" value="{{ $ms['planned_value'] ?? 0 }}" @disabled(! $canEditBaseline) class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($canEditBaseline)
                        <button type="submit"
                                class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                            Guardar cronograma y presupuesto
                        </button>
                    @endif
                </form>
            </div>

            <div class="border-t border-slate-200 pt-5">
                <h3 class="text-sm font-semibold text-slate-900">Aprobación y congelamiento de líneas base</h3>
                @if ($isFrozen)
                    <p class="mt-2 text-sm text-emerald-900">
                        Línea base aprobada por <strong>{{ $baseline->approved_by_name }}</strong>
                        el {{ $baseline->approved_at?->format('d/m/Y H:i') }}.
                        Notas: {{ $baseline->approval_notes }}
                    </p>
                @elseif ($canEdit)
                    <form method="POST" action="{{ route('projects.planning.baseline.approve', $project) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="approval_notes" class="block text-xs font-medium text-slate-700">
                                Notas de aprobación y congelamiento <span class="text-red-700">*</span>
                            </label>
                            <textarea id="approval_notes" name="approval_notes" rows="2" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                        </div>
                        <button type="submit"
                                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                            Aprobar y congelar líneas base
                        </button>
                    </form>
                @endif
            </div>
        </article>
    </div>

    {{-- 3. Registro de Riesgos y Matriz RACI (PLA-RIESGOS) --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <article aria-labelledby="titulo-riesgos" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-riesgos" class="text-lg font-semibold text-slate-900">3. Registro de Riesgos</h2>
                <span class="font-mono text-xs font-semibold text-slate-600">PLA-RIESGOS</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.planning.risks.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="risk_code" class="block text-xs font-medium text-slate-700">Código</label>
                        <input id="risk_code" type="text" name="code" placeholder="RSK-01" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="risk_category" class="block text-xs font-medium text-slate-700">Categoría</label>
                        <input id="risk_category" type="text" name="category" placeholder="Técnico / Alcance" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="risk_title" class="block text-xs font-medium text-slate-700">Título del riesgo</label>
                        <input id="risk_title" type="text" name="title" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="risk_probability" class="block text-xs font-medium text-slate-700">Probabilidad</label>
                        <select id="risk_probability" name="probability" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            @foreach ($riskLevels as $level)
                                <option value="{{ $level->value }}">{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="risk_impact" class="block text-xs font-medium text-slate-700">Impacto</label>
                        <select id="risk_impact" name="impact" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            @foreach ($riskLevels as $level)
                                <option value="{{ $level->value }}">{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="risk_strategy" class="block text-xs font-medium text-slate-700">Estrategia</label>
                        <select id="risk_strategy" name="response_strategy" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            <option value="Mitigar">Mitigar</option>
                            <option value="Evitar">Evitar</option>
                            <option value="Transferir">Transferir</option>
                            <option value="Aceptar">Aceptar</option>
                            <option value="Explotar">Explotar</option>
                        </select>
                    </div>
                    <div>
                        <label for="risk_owner" class="block text-xs font-medium text-slate-700">Responsable</label>
                        <input id="risk_owner" type="text" name="owner" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="risk_mitigation" class="block text-xs font-medium text-slate-700">Plan de mitigación</label>
                        <textarea id="risk_mitigation" name="mitigation_plan" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Registrar riesgo
                        </button>
                    </div>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Listado de riesgos identificados</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                        <tr>
                            <th scope="col" class="px-3 py-2">Riesgo</th>
                            <th scope="col" class="px-3 py-2">Severidad</th>
                            <th scope="col" class="px-3 py-2">Respuesta</th>
                            @if ($canEdit)<th scope="col" class="px-3 py-2">Acción</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($risks as $risk)
                            <tr>
                                <td class="px-3 py-2">
                                    <span class="font-mono text-xs font-semibold text-slate-700">{{ $risk->code }}</span>
                                    <p class="font-medium text-slate-900">{{ $risk->title }}</p>
                                    <p class="text-xs text-slate-600">{{ $risk->category }} · {{ $risk->owner }}</p>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $risk->severity_score >= 6 ? 'bg-red-100 text-red-900' : ($risk->severity_score >= 3 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900') }}">
                                        {{ $risk->severity_level }} ({{ $risk->severity_score }})
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-xs text-slate-700">{{ $risk->response_strategy }}: {{ $risk->mitigation_plan }}</td>
                                @if ($canEdit)
                                    <td class="px-3 py-2">
                                        <form method="POST" action="{{ route('projects.planning.risks.destroy', [$project, $risk]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Eliminar</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-4 text-center text-sm text-slate-600">No hay riesgos registrados aún.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article aria-labelledby="titulo-raci" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-raci" class="text-lg font-semibold text-slate-900">4. Matriz de Responsabilidades (RACI)</h2>
                <span class="font-mono text-xs font-semibold text-slate-600">PLA-RIESGOS</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.planning.raci.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="raci_activity" class="block text-xs font-medium text-slate-700">Actividad o paquete EDT</label>
                        <input id="raci_activity" type="text" name="activity" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="raci_role_name" class="block text-xs font-medium text-slate-700">Rol o integrante</label>
                        <input id="raci_role_name" type="text" name="role_name" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="raci_code" class="block text-xs font-medium text-slate-700">Asignación RACI</label>
                        <select id="raci_code" name="raci" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            @foreach ($raciRoles as $role)
                                <option value="{{ $role->value }}">{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="raci_notes" class="block text-xs font-medium text-slate-700">Notas</label>
                        <input id="raci_notes" type="text" name="notes" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Agregar asignación RACI
                        </button>
                    </div>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Matriz RACI del proyecto</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                        <tr>
                            <th scope="col" class="px-3 py-2">Actividad</th>
                            <th scope="col" class="px-3 py-2">Rol / Integrante</th>
                            <th scope="col" class="px-3 py-2">RACI</th>
                            @if ($canEdit)<th scope="col" class="px-3 py-2">Acción</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($raciEntries as $entry)
                            <tr>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $entry->activity }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $entry->role_name }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 font-mono text-xs font-bold text-indigo-900">
                                        {{ $entry->raci }}
                                    </span>
                                </td>
                                @if ($canEdit)
                                    <td class="px-3 py-2">
                                        <form method="POST" action="{{ route('projects.planning.raci.destroy', [$project, $entry]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Eliminar</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-4 text-center text-sm text-slate-600">No hay asignaciones RACI registradas aún.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </div>
</section>

<script>
function addWbsRow() {
    const container = document.getElementById('wbs-rows');
    const idx = container.children.length;
    const row = document.createElement('div');
    row.className = 'grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2';
    row.innerHTML = `
        <div><label for="wbs_code_${idx}" class="block text-xs font-medium text-slate-700">Código</label><input id="wbs_code_${idx}" type="text" name="wbs_items[${idx}][code]" required class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
        <div><label for="wbs_title_${idx}" class="block text-xs font-medium text-slate-700">Título del paquete</label><input id="wbs_title_${idx}" type="text" name="wbs_items[${idx}][title]" required class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
        <div><label for="wbs_deliverable_${idx}" class="block text-xs font-medium text-slate-700">Entregable</label><input id="wbs_deliverable_${idx}" type="text" name="wbs_items[${idx}][deliverable]" class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
        <div><label for="wbs_hours_${idx}" class="block text-xs font-medium text-slate-700">Horas estimadas</label><input id="wbs_hours_${idx}" type="number" step="0.5" min="0" name="wbs_items[${idx}][estimated_hours]" value="0" class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
    `;
    container.appendChild(row);
}

function addMilestoneRow() {
    const container = document.getElementById('milestone-rows');
    const idx = container.children.length;
    const row = document.createElement('div');
    row.className = 'grid gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2';
    row.innerHTML = `
        <div><label for="ms_name_${idx}" class="block text-xs font-medium text-slate-700">Nombre del hito</label><input id="ms_name_${idx}" type="text" name="schedule_milestones[${idx}][name]" required class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
        <div><label for="ms_date_${idx}" class="block text-xs font-medium text-slate-700">Fecha objetivo</label><input id="ms_date_${idx}" type="date" name="schedule_milestones[${idx}][due_date]" required class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
        <div><label for="ms_code_${idx}" class="block text-xs font-medium text-slate-700">Código EDT</label><input id="ms_code_${idx}" type="text" name="schedule_milestones[${idx}][deliverable_code]" class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
        <div><label for="ms_pv_${idx}" class="block text-xs font-medium text-slate-700">Valor planificado (PV $)</label><input id="ms_pv_${idx}" type="number" step="0.01" min="0" name="schedule_milestones[${idx}][planned_value]" value="0" class="mt-0.5 block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900"></div>
    `;
    container.appendChild(row);
}
</script>
@endsection
