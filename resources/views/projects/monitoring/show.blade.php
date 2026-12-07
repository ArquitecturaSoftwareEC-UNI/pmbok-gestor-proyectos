@extends('layouts.app')

@section('title', 'Fase Seguimiento y Control · '.$project->name)

@section('content')
@php
    $canEdit = auth()->user()?->can('managePhase', $project) ?? false;
@endphp

<section aria-labelledby="titulo-monitoreo" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }} · PMBOK 7.ª edición</p>
            <h1 id="titulo-monitoreo" class="text-2xl font-bold text-slate-900">
                Fase de Seguimiento y Control: EVM y Control de Cambios
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Proyecto: <strong class="text-slate-900">{{ $project->name }}</strong> ·
                Dominios: Medición e Incertidumbre.
            </p>
        </div>

        <a href="{{ route('projects.show', $project) }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Volver al proyecto
        </a>
    </div>

    @if ($latestEvm)
        <div class="grid gap-4 sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-600">Índice de Costo (CPI)</p>
                <p class="mt-1 text-2xl font-bold {{ $latestEvm->cpi >= 1 ? 'text-emerald-800' : 'text-red-800' }}">
                    {{ number_format($latestEvm->cpi, 2) }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-600">Índice de Cronograma (SPI)</p>
                <p class="mt-1 text-2xl font-bold {{ $latestEvm->spi >= 1 ? 'text-emerald-800' : 'text-amber-800' }}">
                    {{ number_format($latestEvm->spi, 2) }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-600">Estimación a la conclusión (EAC)</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">${{ number_format($latestEvm->eac, 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-xs font-medium text-slate-600">Variación a la conclusión (VAC)</p>
                <p class="mt-1 text-2xl font-bold {{ $latestEvm->vac >= 0 ? 'text-emerald-800' : 'text-red-800' }}">
                    ${{ number_format($latestEvm->vac, 2) }}
                </p>
            </div>
        </div>
    @endif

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
        {{-- 1. Informe de Valor Ganado EVM (SEG-EVM) --}}
        <article aria-labelledby="titulo-evm" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-evm" class="text-lg font-semibold text-slate-900">1. Valor Ganado (EVM)</h2>
                <span class="font-mono text-xs font-semibold text-slate-600">SEG-EVM</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.monitoring.evm.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="evm_date" class="block text-xs font-medium text-slate-700">Fecha de corte</label>
                        <input id="evm_date" type="date" name="measurement_date" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="evm_bac" class="block text-xs font-medium text-slate-700">Presupuesto BAC ($)</label>
                        <input id="evm_bac" type="number" step="0.01" min="1" name="bac" value="{{ $project->preliminary_budget }}" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="evm_pv" class="block text-xs font-medium text-slate-700">Valor Planificado PV ($)</label>
                        <input id="evm_pv" type="number" step="0.01" min="0" name="pv" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="evm_ev" class="block text-xs font-medium text-slate-700">Valor Ganado EV ($)</label>
                        <input id="evm_ev" type="number" step="0.01" min="0" name="ev" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="evm_ac" class="block text-xs font-medium text-slate-700">Costo Real AC ($)</label>
                        <input id="evm_ac" type="number" step="0.01" min="0" name="ac" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="evm_notes" class="block text-xs font-medium text-slate-700">Notas</label>
                        <input id="evm_notes" type="text" name="notes" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Calcular y registrar corte EVM
                        </button>
                    </div>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <caption class="sr-only">Historial de mediciones EVM</caption>
                    <thead class="bg-slate-50 font-semibold uppercase text-slate-700">
                        <tr>
                            <th scope="col" class="px-2 py-2">Corte</th>
                            <th scope="col" class="px-2 py-2">CV / SV</th>
                            <th scope="col" class="px-2 py-2">CPI / SPI</th>
                            <th scope="col" class="px-2 py-2">EAC / ETC / VAC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($measurements as $m)
                            <tr>
                                <td class="px-2 py-2 font-medium text-slate-900">{{ $m->measurement_date }}</td>
                                <td class="px-2 py-2">${{ number_format($m->cv, 2) }} / ${{ number_format($m->sv, 2) }}</td>
                                <td class="px-2 py-2">{{ number_format($m->cpi, 2) }} / {{ number_format($m->spi, 2) }}</td>
                                <td class="px-2 py-2">${{ number_format($m->eac, 0) }} / ${{ number_format($m->etc, 0) }} / ${{ number_format($m->vac, 0) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-2 py-4 text-center text-sm text-slate-600">No hay mediciones EVM registradas aún.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        {{-- 2. Control Integrado de Cambios (SEG-CAMBIOS) --}}
        <article aria-labelledby="titulo-cambios" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="titulo-cambios" class="text-lg font-semibold text-slate-900">2. Control Integrado de Cambios</h2>
                <span class="font-mono text-xs font-semibold text-slate-600">SEG-CAMBIOS</span>
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('projects.monitoring.changes.store', $project) }}" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="cr_code" class="block text-xs font-medium text-slate-700">Código</label>
                        <input id="cr_code" type="text" name="code" placeholder="SC-01" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="cr_area" class="block text-xs font-medium text-slate-700">Área de impacto</label>
                        <select id="cr_area" name="impact_area" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            @foreach ($impactAreas as $area)
                                <option value="{{ $area->value }}">{{ $area->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cr_title" class="block text-xs font-medium text-slate-700">Título del cambio</label>
                        <input id="cr_title" type="text" name="title" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="cr_cost" class="block text-xs font-medium text-slate-700">Impacto en costo ($)</label>
                        <input id="cr_cost" type="number" step="0.01" name="cost_delta" value="0" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div>
                        <label for="cr_days" class="block text-xs font-medium text-slate-700">Impacto en plazo (días)</label>
                        <input id="cr_days" type="number" name="schedule_delta_days" value="0" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cr_desc" class="block text-xs font-medium text-slate-700">Descripción</label>
                        <textarea id="cr_desc" name="description" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="cr_just" class="block text-xs font-medium text-slate-700">Justificación</label>
                        <textarea id="cr_just" name="justification" rows="2" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                            Registrar solicitud de cambio
                        </button>
                    </div>
                </form>
            @endif

            <div class="space-y-3">
                @forelse ($changeRequests as $cr)
                    <div class="rounded-lg border border-slate-200 p-4 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-semibold text-blue-700">{{ $cr->code }}</span>
                                <h3 class="font-semibold text-slate-900">{{ $cr->title }}</h3>
                                <p class="text-xs text-slate-600">
                                    Impacto: {{ $cr->impactAreaEnum()->label() }} · Costo: ${{ number_format($cr->cost_delta, 2) }} · Plazo: {{ $cr->schedule_delta_days }} días
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cr->status === 'aprobada' ? 'bg-emerald-100 text-emerald-900' : ($cr->status === 'rechazada' ? 'bg-red-100 text-red-900' : 'bg-amber-100 text-amber-900') }}">
                                {{ $cr->statusEnum()->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-700">{{ $cr->description }}</p>

                        @if ($canEdit && $cr->status === 'solicitada')
                            <div class="grid gap-2 pt-2 sm:grid-cols-2">
                                <form method="POST" action="{{ route('projects.monitoring.changes.approve', [$project, $cr]) }}" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="review_notes" placeholder="Motivo de aprobación" required aria-label="Notas de aprobación" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded bg-emerald-700 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-800">Aprobar</button>
                                </form>
                                <form method="POST" action="{{ route('projects.monitoring.changes.reject', [$project, $cr]) }}" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="review_notes" placeholder="Motivo de rechazo" required aria-label="Notas de rechazo" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded bg-red-700 px-3 py-1 text-xs font-semibold text-white hover:bg-red-800">Rechazar</button>
                                </form>
                            </div>
                        @elseif ($cr->review_notes)
                            <p class="text-xs text-slate-700">Revisión ({{ $cr->reviewed_by_name }}): {{ $cr->review_notes }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-600">No hay solicitudes de cambio registradas.</p>
                @endforelse
            </div>
        </article>
    </div>
</section>
@endsection
