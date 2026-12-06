@extends('layouts.app')

@php
    /** @var array<string, mixed> $portfolio */
    $totals = $portfolio['totals'];
    $byPhase = $portfolio['by_phase'];
    $byManager = $portfolio['by_manager'];
    $alertProjects = $portfolio['alert_projects'];
    $allProjects = $portfolio['all_projects'];

    $phaseLabels = array_map(static fn (array $r): string => $r['label'], $byPhase);
    $phaseDatasets = [[
        'label' => 'Proyectos',
        'data' => array_map(static fn (array $r): int => $r['count'], $byPhase),
        'backgroundColor' => ['#1d4ed8', '#2563eb', '#0284c7', '#0d9488', '#047857'],
    ]];

    $healthLabels = ['Saludable', 'En atención', 'Crítico'];
    $healthDatasets = [[
        'label' => 'Proyectos',
        'data' => [
            $totals['healthy_projects'],
            $totals['warning_projects'],
            $totals['critical_projects'],
        ],
        'backgroundColor' => ['#047857', '#d97706', '#b91c1c'],
    ]];
@endphp

@section('title', 'CMI del Portafolio · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-cmi-portafolio" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">PMO · Visión Consolidada PMBOK 7.ª edición</p>
            <h1 id="titulo-cmi-portafolio" class="text-2xl font-bold text-slate-900">
                Cuadro de Mando Integral del Portafolio
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Distribución ejecutiva por fase y por gerente, monitoreo temprano de alertas y acceso al CMI de cada proyecto.
            </p>
        </div>

        <a href="{{ route('projects.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Ver listado del portafolio
        </a>
    </div>

    {{-- KPIs Globales del Portafolio --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Proyectos en portafolio</h2>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totals['total_projects'] }}</p>
            <p class="mt-1 text-xs text-slate-600">
                Activos: {{ $totals['active_projects'] }} · Pausados: {{ $totals['paused_projects'] }} · Cerrados: {{ $totals['closed_projects'] }}
            </p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Proyectos con alertas</h2>
            <p class="mt-2 text-2xl font-bold {{ $totals['critical_projects'] > 0 ? 'text-red-800' : 'text-slate-900' }}">
                {{ $totals['alert_projects'] }}
            </p>
            <p class="mt-1 text-xs text-slate-600">
                Críticos (◆): {{ $totals['critical_projects'] }} · En atención (▲): {{ $totals['warning_projects'] }}
            </p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 id="lbl-avance-portafolio" class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                Cumplimiento promedio
            </h2>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totals['avg_overall_pct'], 1) }} %</p>
            <progress class="cmi-progress mt-2 h-2.5 w-full"
                      max="100"
                      value="{{ $totals['avg_overall_pct'] }}"
                      aria-labelledby="lbl-avance-portafolio"></progress>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Presupuesto consolidado</h2>
            <p class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($totals['total_budget'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-600">Suma de presupuestos vigentes del portafolio</p>
        </article>
    </div>

    {{-- Gráficas + Tablas Espejo Accesibles --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Distribución de proyectos por fase PMBOK 7</h2>
                <p class="text-xs text-slate-600">Concentración actual a lo largo del ciclo de vida.</p>
            </div>

            <div class="h-56 w-full">
                <canvas role="img"
                        aria-label="Gráfica de barras con la cantidad de proyectos en cada una de las cinco fases PMBOK 7"
                        data-cmi-chart="bar"
                        data-cmi-labels="{{ json_encode($phaseLabels, JSON_UNESCAPED_UNICODE) }}"
                        data-cmi-datasets="{{ json_encode($phaseDatasets, JSON_UNESCAPED_UNICODE) }}"></canvas>
            </div>

            <div tabindex="0" role="region" aria-labelledby="cap-dist-fases" class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption id="cap-dist-fases" class="sr-only">Distribución de proyectos por fase PMBOK 7</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-2">Fase</th>
                            <th scope="col" class="px-4 py-2">Proyectos</th>
                            <th scope="col" class="px-4 py-2">Proporción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($byPhase as $row)
                            <tr>
                                <th scope="row" class="px-4 py-2 font-medium text-slate-900">{{ $row['label'] }}</th>
                                <td class="px-4 py-2 text-slate-800">{{ $row['count'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ number_format($row['pct'], 1) }} %</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Salud del portafolio y carga por gerente</h2>
                <p class="text-xs text-slate-600">Estado de semáforos y proyectos asignados a cada gerente.</p>
            </div>

            <div class="h-56 w-full">
                <canvas role="img"
                        aria-label="Gráfica de dona con proyectos saludables, en atención y críticos"
                        data-cmi-chart="doughnut"
                        data-cmi-labels="{{ json_encode($healthLabels, JSON_UNESCAPED_UNICODE) }}"
                        data-cmi-datasets="{{ json_encode($healthDatasets, JSON_UNESCAPED_UNICODE) }}"></canvas>
            </div>

            <div tabindex="0" role="region" aria-labelledby="cap-dist-gerentes" class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption id="cap-dist-gerentes" class="sr-only">Distribución de proyectos y salud por gerente</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-2">Gerente</th>
                            <th scope="col" class="px-4 py-2">Asignados</th>
                            <th scope="col" class="px-4 py-2">Con alerta</th>
                            <th scope="col" class="px-4 py-2">Avance prom.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($byManager as $mgr)
                            <tr>
                                <th scope="row" class="px-4 py-2 font-medium text-slate-900">{{ $mgr['manager_name'] }}</th>
                                <td class="px-4 py-2 text-slate-800">{{ $mgr['total'] }}</td>
                                <td class="px-4 py-2 {{ $mgr['alerts'] > 0 ? 'font-semibold text-amber-900' : 'text-slate-600' }}">
                                    {{ $mgr['alerts'] }}
                                </td>
                                <td class="px-4 py-2 text-slate-700">{{ number_format($mgr['avg_overall_pct'], 1) }} %</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-4 text-center text-slate-600">
                                    Sin proyectos asignados a gerentes todavía.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Proyectos con Alertas Priorizadas --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Proyectos con alertas activas</h2>
        <p class="mt-1 text-xs text-slate-600">
            Proyectos en estado Crítico o En atención ordenados por prioridad de intervención.
        </p>

        @if (empty($alertProjects))
            <p class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                ● Todos los proyectos del portafolio se encuentran en estado Saludable.
            </p>
        @else
            <div tabindex="0" role="region" aria-labelledby="cap-alertas" class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption id="cap-alertas" class="sr-only">Listado priorizado de proyectos con alertas</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3">Proyecto</th>
                            <th scope="col" class="px-4 py-3">Gerente</th>
                            <th scope="col" class="px-4 py-3">Fase y días</th>
                            <th scope="col" class="px-4 py-3">Semáforo y motivo</th>
                            <th scope="col" class="px-4 py-3 text-right">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($alertProjects as $item)
                            @php
                                $proj = $item['project'];
                                $sem = $item['semaphore'];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <th scope="row" class="px-4 py-3 font-medium text-slate-900">
                                    <span class="block font-mono text-xs font-semibold text-blue-700">{{ $proj->code }}</span>
                                    {{ $proj->name }}
                                </th>
                                <td class="px-4 py-3 text-slate-700">{{ $proj->manager_name }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $item['phase']->label() }}
                                    <span class="block text-xs text-slate-600">{{ $item['days_in_phase'] }} días en fase</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sem->badgeClasses() }}">
                                        <span aria-hidden="true">{{ $sem->indicatorSymbol() }}</span>
                                        <span>{{ $sem->label() }}</span>
                                    </span>
                                    <span class="mt-1 block text-xs text-slate-600">{{ $item['health_reason'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('projects.cmi', $proj) }}"
                                       class="inline-flex rounded-md bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                        Ver CMI <span class="sr-only">de {{ $proj->name }}</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Acceso directo al CMI de todos los proyectos --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-slate-900">Resumen general de proyectos del portafolio</h2>
        <div tabindex="0" role="region" aria-labelledby="cap-todos-proyectos" class="mt-4 overflow-x-auto rounded-lg border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption id="cap-todos-proyectos" class="sr-only">Resumen de salud de todos los proyectos del portafolio</caption>
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Código</th>
                        <th scope="col" class="px-4 py-3">Proyecto</th>
                        <th scope="col" class="px-4 py-3">Gerente</th>
                        <th scope="col" class="px-4 py-3">Fase actual</th>
                        <th scope="col" class="px-4 py-3">Obligatorios fase</th>
                        <th scope="col" class="px-4 py-3">Salud</th>
                        <th scope="col" class="px-4 py-3 text-right">Cuadro de mando</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($allProjects as $item)
                        @php
                            $proj = $item['project'];
                            $sem = $item['semaphore'];
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $proj->code }}</td>
                            <th scope="row" class="px-4 py-3 font-medium text-slate-900">{{ $proj->name }}</th>
                            <td class="px-4 py-3 text-slate-700">{{ $proj->manager_name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item['phase']->label() }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $item['phase_required_completed'] }}/{{ $item['phase_required_total'] }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sem->badgeClasses() }}">
                                    <span aria-hidden="true">{{ $sem->indicatorSymbol() }}</span>
                                    <span>{{ $sem->label() }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('projects.cmi', $proj) }}"
                                   class="inline-flex rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                    Abrir CMI <span class="sr-only">de {{ $proj->name }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-600">
                                Aún no existen proyectos registrados en el portafolio.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
