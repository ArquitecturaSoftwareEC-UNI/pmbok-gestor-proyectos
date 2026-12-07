@extends('layouts.app')

@section('title', 'Fase Ejecución · '.$project->name)

@section('content')
@php
    $canEdit = auth()->user()?->can('managePhase', $project) ?? false;
@endphp

<section aria-labelledby="titulo-ejecucion" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }} · PMBOK 7.ª edición</p>
            <h1 id="titulo-ejecucion" class="text-2xl font-bold text-slate-900">
                Fase de Ejecución: Entregables, Avance y Equipo
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Proyecto: <strong class="text-slate-900">{{ $project->name }}</strong> ·
                Dominios: Entrega, Trabajo del proyecto y Equipo.
            </p>
        </div>

        <a href="{{ route('projects.show', $project) }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Volver al proyecto
        </a>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-600">Entregables aceptados</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['accepted_deliverables'] }} / {{ $summary['total_deliverables'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-600">Horas trabajadas</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($summary['total_hours'], 1) }} h</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-600">Costo real acumulado (AC)</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">${{ number_format($summary['total_actual_cost'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-600">Valor ganado estimado (EV)</p>
            <p class="mt-1 text-2xl font-bold text-emerald-800">${{ number_format($summary['earned_value_estimate'], 2) }}</p>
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
        {{-- 1. Entregables y Aceptación del Cliente (EJE-ENTREGABLES) --}}
        <article aria-labelledby="titulo-entregables" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-entregables" class="text-lg font-semibold text-slate-900">
                    1. Entregables y Aceptación del Cliente
                </h2>
                <span class="font-mono text-xs font-semibold text-slate-600">EJE-ENTREGABLES</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.execution.deliverables.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="del_wbs" class="block text-xs font-medium text-slate-700">Código EDT</label>
                        <input id="del_wbs" type="text" name="wbs_code" placeholder="EDT-1.1" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="del_pv" class="block text-xs font-medium text-slate-700">Valor planificado ($)</label>
                        <input id="del_pv" type="number" step="0.01" min="0" name="planned_value" value="0" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="del_title" class="block text-xs font-medium text-slate-700">Título del entregable</label>
                        <input id="del_title" type="text" name="title" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="del_resp" class="block text-xs font-medium text-slate-700">Responsable</label>
                        <input id="del_resp" type="text" name="responsible_name" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="del_criteria" class="block text-xs font-medium text-slate-700">Criterio de aceptación</label>
                        <input id="del_criteria" type="text" name="acceptance_criteria" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Registrar entregable
                        </button>
                    </div>
                </form>
            @endif

            <div class="space-y-3">
                @forelse ($deliverables as $del)
                    <div class="rounded-lg border border-slate-200 p-4 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-blue-700">{{ $del->wbs_code }}</span>
                                <h3 class="font-semibold text-slate-900">{{ $del->title }}</h3>
                                <p class="text-xs text-slate-600">
                                    Responsable: {{ $del->responsible_name }} · Avance: {{ $del->progress_percent }} % · PV: ${{ number_format($del->planned_value, 2) }}
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $del->status === 'aceptado' ? 'bg-emerald-100 text-emerald-900' : ($del->status === 'rechazado' ? 'bg-red-100 text-red-900' : 'bg-slate-100 text-slate-800') }}">
                                {{ $del->statusEnum()->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-700">Criterio: {{ $del->acceptance_criteria }}</p>
                        @if ($del->client_accepted_by)
                            <p class="text-xs text-emerald-800">
                                Aceptado por <strong>{{ $del->client_accepted_by }}</strong>: {{ $del->acceptance_notes }}
                            </p>
                        @endif

                        @if ($canEdit && $del->status !== 'aceptado')
                            <form method="POST" action="{{ route('projects.execution.deliverables.accept', [$project, $del]) }}" class="grid gap-2 pt-2 sm:grid-cols-3">
                                @csrf
                                <input type="text" name="client_accepted_by" placeholder="Nombre del cliente" required aria-label="Nombre del cliente" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <input type="text" name="acceptance_notes" placeholder="Notas de aceptación" required aria-label="Notas de aceptación" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <button type="submit" class="rounded bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">
                                    Aceptar entrega
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-600">No hay entregables registrados aún.</p>
                @endforelse
            </div>
        </article>

        {{-- 2. Registro de Avance, Horas y Costos Reales (EJE-AVANCE) --}}
        <article aria-labelledby="titulo-avance" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-avance" class="text-lg font-semibold text-slate-900">
                    2. Registro de Avance, Horas y Costos Reales
                </h2>
                <span class="font-mono text-xs font-semibold text-slate-600">EJE-AVANCE</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.execution.worklogs.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="wl_member" class="block text-xs font-medium text-slate-700">Integrante</label>
                        <input id="wl_member" type="text" name="team_member" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="wl_date" class="block text-xs font-medium text-slate-700">Fecha</label>
                        <input id="wl_date" type="date" name="work_date" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="wl_hours" class="block text-xs font-medium text-slate-700">Horas trabajadas</label>
                        <input id="wl_hours" type="number" step="0.5" min="0.5" name="hours_worked" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="wl_cost" class="block text-xs font-medium text-slate-700">Costo real AC ($)</label>
                        <input id="wl_cost" type="number" step="0.01" min="0" name="actual_cost" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="wl_del" class="block text-xs font-medium text-slate-700">Entregable asociado (opcional)</label>
                        <select id="wl_del" name="deliverable_id" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            <option value="">General del proyecto</option>
                            @foreach ($deliverables as $del)
                                <option value="{{ $del->getKey() }}">{{ $del->wbs_code }} · {{ $del->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="wl_pct" class="block text-xs font-medium text-slate-700">Avance del entregable (%)</label>
                        <input id="wl_pct" type="number" min="0" max="100" name="progress_percent" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="wl_summary" class="block text-xs font-medium text-slate-700">Resumen del avance</label>
                        <textarea id="wl_summary" name="progress_summary" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Registrar avance y costo
                        </button>
                    </div>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Historial de horas y costos reales</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                        <tr>
                            <th scope="col" class="px-3 py-2">Fecha / Equipo</th>
                            <th scope="col" class="px-3 py-2">Horas</th>
                            <th scope="col" class="px-3 py-2">Costo real</th>
                            <th scope="col" class="px-3 py-2">Avance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($workLogs as $log)
                            <tr>
                                <td class="px-3 py-2">
                                    <p class="font-medium text-slate-900">{{ $log->team_member }}</p>
                                    <p class="text-xs text-slate-600">{{ $log->work_date }} @if ($log->deliverable_code) · {{ $log->deliverable_code }} @endif</p>
                                </td>
                                <td class="px-3 py-2">{{ number_format($log->hours_worked, 1) }} h</td>
                                <td class="px-3 py-2">${{ number_format($log->actual_cost, 2) }}</td>
                                <td class="px-3 py-2 text-xs text-slate-700">{{ $log->progress_summary }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-4 text-center text-sm text-slate-600">No hay registros de avance aún.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </div>

    {{-- 3. Impedimentos del Equipo --}}
    <article aria-labelledby="titulo-impedimentos" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
        <h2 id="titulo-impedimentos" class="text-lg font-semibold text-slate-900">3. Impedimentos e Incidentes Operativos</h2>

        @if ($canEdit)
            <form method="POST" action="{{ route('projects.execution.issues.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-4">
                @csrf
                <div>
                    <label for="iss_code" class="block text-xs font-medium text-slate-700">Código</label>
                    <input id="iss_code" type="text" name="code" placeholder="IMP-01" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                </div>
                <div>
                    <label for="iss_title" class="block text-xs font-medium text-slate-700">Impedimento</label>
                    <input id="iss_title" type="text" name="title" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                </div>
                <div>
                    <label for="iss_sev" class="block text-xs font-medium text-slate-700">Severidad</label>
                    <select id="iss_sev" name="severity" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        @foreach ($severities as $sev)
                            <option value="{{ $sev->value }}">{{ $sev->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="iss_owner" class="block text-xs font-medium text-slate-700">Responsable</label>
                    <input id="iss_owner" type="text" name="owner" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-4">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                        Registrar impedimento
                    </button>
                </div>
            </form>
        @endif

        <div class="space-y-3">
            @forelse ($issues as $issue)
                <div class="flex flex-col gap-2 rounded-lg border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="font-mono text-xs font-semibold text-slate-700">{{ $issue->code }}</span>
                        <span class="ml-2 font-medium text-slate-900">{{ $issue->title }}</span>
                        <p class="text-xs text-slate-600">Responsable: {{ $issue->owner }} · Severidad: {{ $issue->severity }} · Estado: {{ $issue->statusEnum()->label() }}</p>
                        @if ($issue->resolution_notes)
                            <p class="text-xs text-emerald-800">Resolución: {{ $issue->resolution_notes }}</p>
                        @endif
                    </div>

                    @if ($canEdit && $issue->status !== 'resuelto')
                        <form method="POST" action="{{ route('projects.execution.issues.resolve', [$project, $issue]) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="resolution_notes" placeholder="Acción de resolución" required aria-label="Notas de resolución" class="rounded border border-slate-300 px-2.5 py-1 text-xs">
                            <button type="submit" class="rounded bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">
                                Resolver
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-600">No hay impedimentos registrados.</p>
            @endforelse
        </div>
    </article>
</section>
@endsection
