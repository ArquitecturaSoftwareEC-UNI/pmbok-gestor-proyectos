@extends('layouts.app')

@php
    /** @var array<string, mixed> $snapshot */
    $project = $snapshot['project'];
    $phase = $snapshot['phase'];
    $status = $snapshot['status'];
    $semaphore = $snapshot['semaphore'];
    $breakdown = $snapshot['phase_breakdown'];
    $analytics = $snapshot['analytics'];
    $latestEvm = $analytics['latest_evm'];
    $evmSeries = $analytics['evm_series'];
    $domainsBreakdown = $snapshot['domains_breakdown'];

    $evmLabels = array_map(static fn (array $row): string => $row['measurement_date'], $evmSeries);
    $evmDatasets = [
        [
            'label' => 'PV (Valor Planificado)',
            'data' => array_map(static fn (array $row): float => $row['pv'], $evmSeries),
            'borderColor' => '#1d4ed8',
            'backgroundColor' => 'rgba(29, 78, 216, 0.12)',
            'tension' => 0.25,
        ],
        [
            'label' => 'EV (Valor Ganado)',
            'data' => array_map(static fn (array $row): float => $row['ev'], $evmSeries),
            'borderColor' => '#047857',
            'backgroundColor' => 'rgba(4, 120, 87, 0.12)',
            'tension' => 0.25,
        ],
        [
            'label' => 'AC (Costo Real)',
            'data' => array_map(static fn (array $row): float => $row['ac'], $evmSeries),
            'borderColor' => '#b91c1c',
            'backgroundColor' => 'rgba(185, 28, 28, 0.12)',
            'tension' => 0.25,
        ],
    ];

    $chartLabels = array_map(static fn (array $row): string => $row['label'], $breakdown);
    $chartDatasets = [
        [
            'label' => 'Completados',
            'data' => array_map(static fn (array $row): int => $row['completed'], $breakdown),
            'backgroundColor' => '#047857',
        ],
        [
            'label' => 'Pendientes',
            'data' => array_map(static fn (array $row): int => $row['pending'], $breakdown),
            'backgroundColor' => '#cbd5e1',
        ],
    ];
@endphp

@section('title', 'CMI · '.$project->name.' · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-cmi-proyecto" class="space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }} · Dominio de Medición PMBOK 7</p>
            <h1 id="titulo-cmi-proyecto" class="text-2xl font-bold text-slate-900">
                Cuadro de Mando Integral: {{ $project->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Gerente responsable: <strong class="text-slate-900">{{ $project->manager_name }}</strong> ·
                Sponsor: <strong class="text-slate-900">{{ $project->sponsor }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.cmi.export', $project) }}"
               class="rounded-lg border border-emerald-700 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                Exportar CSV ejecutivo
            </a>
            <a href="{{ route('projects.show', $project) }}"
               class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Gestionar proyecto
            </a>
            @if (auth()->user()->isSuperadmin())
                <a href="{{ route('cmi.portfolio') }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    CMI del portafolio
                </a>
            @else
                <a href="{{ route('projects.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Mis proyectos
                </a>
            @endif
        </div>
    </div>

    {{-- Banda de Semáforo de Salud --}}
    <div role="status" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Estado de salud general (umbrales MVP)</p>
                <p class="text-sm font-medium text-slate-900">{{ $snapshot['health_reason'] }}</p>
            </div>
            <span class="inline-flex items-center gap-2 self-start rounded-full px-4 py-1.5 text-sm font-semibold {{ $semaphore->badgeClasses() }}">
                <span aria-hidden="true">{{ $semaphore->indicatorSymbol() }}</span>
                <span>{{ $semaphore->label() }}</span>
            </span>
        </div>
    </div>

    {{-- Tarjetas KPI (<article> semántico según modern-web-guidance/card.md) --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Fase actual PMBOK 7</h2>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ $phase->label() }}</p>
            <p class="mt-1 text-xs text-slate-600">
                Fase {{ $phase->order() }} de 5 · Estado: <strong class="text-slate-800">{{ $status->label() }}</strong>
            </p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Permanencia en la fase</h2>
            <p class="mt-2 text-xl font-bold text-slate-900">{{ $snapshot['days_in_phase'] }} días</p>
            <p class="mt-1 text-xs text-slate-600">
                Umbral preventivo: 15 d · Umbral crítico: 30 d
            </p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 id="lbl-progreso-fase" class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                Obligatorios de {{ $phase->label() }}
            </h2>
            <p class="mt-2 text-xl font-bold text-slate-900">
                {{ $snapshot['phase_required_completed'] }} / {{ $snapshot['phase_required_total'] }}
                <span class="text-sm font-semibold text-slate-600">({{ number_format($snapshot['phase_required_pct'], 0) }} %)</span>
            </p>
            <progress class="cmi-progress mt-2 h-2.5 w-full"
                      max="100"
                      value="{{ $snapshot['phase_required_pct'] }}"
                      aria-labelledby="lbl-progreso-fase"></progress>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 id="lbl-progreso-global" class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                Avance global ciclo de vida
            </h2>
            <p class="mt-2 text-xl font-bold text-slate-900">
                {{ $snapshot['completed_deliverables'] }} / {{ $snapshot['total_deliverables'] }}
                <span class="text-sm font-semibold text-slate-600">({{ number_format($snapshot['overall_pct'], 0) }} %)</span>
            </p>
            <progress class="cmi-progress mt-2 h-2.5 w-full"
                      max="100"
                      value="{{ $snapshot['overall_pct'] }}"
                      aria-labelledby="lbl-progreso-global"></progress>
        </article>
    </div>

    {{-- Desglose visual + Tabla accesible y Pendientes de Compuerta --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Entregables completos y pendientes por fase PMBOK 7</h2>
                <p class="mt-1 text-xs text-slate-600">
                    Comparativa visual y tabular del cumplimiento a lo largo de las 5 fases del ciclo de vida.
                </p>
            </div>

            <div class="h-64 w-full">
                <canvas role="img"
                        aria-label="Gráfica de barras de entregables completados y pendientes por fase para el proyecto {{ $project->name }}"
                        data-cmi-chart="bar"
                        data-cmi-labels="{{ json_encode($chartLabels, JSON_UNESCAPED_UNICODE) }}"
                        data-cmi-datasets="{{ json_encode($chartDatasets, JSON_UNESCAPED_UNICODE) }}"></canvas>
            </div>

            <div tabindex="0" role="region" aria-labelledby="caption-fases-proyecto" class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption id="caption-fases-proyecto" class="sr-only">
                        Resumen de entregables completos y pendientes por fase del proyecto {{ $project->name }}
                    </caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Fase PMBOK 7</th>
                            <th scope="col" class="px-4 py-2.5">Completos</th>
                            <th scope="col" class="px-4 py-2.5">Pendientes</th>
                            <th scope="col" class="px-4 py-2.5">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($breakdown as $row)
                            <tr class="{{ $row['phase'] === $phase->value ? 'bg-blue-50/60 font-medium' : '' }}">
                                <th scope="row" class="px-4 py-2.5 font-medium text-slate-900">
                                    {{ $row['label'] }}
                                    @if ($row['phase'] === $phase->value)
                                        <span class="ml-1 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-900">Actual</span>
                                    @endif
                                </th>
                                <td class="px-4 py-2.5 text-emerald-800">{{ $row['completed'] }}</td>
                                <td class="px-4 py-2.5 text-slate-700">{{ $row['pending'] }}</td>
                                <td class="px-4 py-2.5 text-slate-900">{{ $row['total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Pendientes para avanzar de fase</h2>
                @if (empty($snapshot['missing_required_names']))
                    <p class="mt-2 text-sm font-medium text-emerald-900">
                        Todos los entregables obligatorios de {{ $phase->label() }} están completos.
                    </p>
                @else
                    <p class="mt-2 text-xs text-slate-600">
                        Completa estos entregables obligatorios antes de solicitar la compuerta de paso:
                    </p>
                    <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-red-900">
                        @foreach ($snapshot['missing_required_names'] as $missingName)
                            <li>{{ $missingName }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-4">
                    <a href="{{ route('projects.initiation.show', $project) }}"
                       class="inline-flex items-center text-sm font-semibold text-blue-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Revisar artefactos de Fase Inicio →
                    </a>
                </div>
            </article>

            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-semibold text-slate-900">Síntesis de Inicio y Gobernanza</h2>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Acta de Constitución</dt>
                        <dd class="font-semibold text-slate-900">{{ $snapshot['charter_status'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Interesados registrados</dt>
                        <dd class="font-semibold text-slate-900">{{ $snapshot['stakeholders_count'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Presupuesto de referencia</dt>
                        <dd class="font-semibold text-slate-900">${{ number_format($snapshot['effective_budget'], 2) }}</dd>
                    </div>
                    @if ($project->end_date)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-600">Fecha preliminar fin</dt>
                            <dd class="font-semibold text-slate-900">{{ $project->end_date }}</dd>
                        </div>
                    @endif
                </dl>
            </article>
        </div>
    </div>

    {{-- Sección Spec 010: Valor Ganado (EVM) y Curva S --}}
    <div class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Desempeño de Valor Ganado (EVM) y Curva S</h2>
                <p class="text-xs text-slate-600">
                    Consolidación histórica de Valor Planificado (PV), Valor Ganado (EV), Costo Real (AC) e índices CPI/SPI.
                </p>
            </div>
            <a href="{{ route('projects.monitoring.show', $project) }}"
               class="text-sm font-semibold text-blue-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Ir a Monitoreo y Control →
            </a>
        </div>

        @if ($latestEvm === null)
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                Aún no se registran mediciones de Valor Ganado (EVM) para este proyecto.
            </p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">CPI (Eficiencia de costo)</h3>
                    <p class="mt-1 text-2xl font-bold {{ $latestEvm['cpi'] < 0.80 ? 'text-red-800' : ($latestEvm['cpi'] < 0.95 ? 'text-amber-800' : 'text-emerald-800') }}">
                        {{ number_format($latestEvm['cpi'], 2) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">CV: ${{ number_format($latestEvm['cv'], 2) }}</p>
                </article>
                <article class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">SPI (Eficiencia de cronograma)</h3>
                    <p class="mt-1 text-2xl font-bold {{ $latestEvm['spi'] < 0.80 ? 'text-red-800' : ($latestEvm['spi'] < 0.95 ? 'text-amber-800' : 'text-emerald-800') }}">
                        {{ number_format($latestEvm['spi'], 2) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">SV: ${{ number_format($latestEvm['sv'], 2) }}</p>
                </article>
                <article class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">EAC (Costo estimado al finalizar)</h3>
                    <p class="mt-1 text-2xl font-bold text-slate-900">${{ number_format($latestEvm['eac'], 2) }}</p>
                    <p class="mt-1 text-xs text-slate-600">BAC: ${{ number_format($latestEvm['bac'], 2) }}</p>
                </article>
                <article class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">VAC (Variación al finalizar)</h3>
                    <p class="mt-1 text-2xl font-bold {{ $latestEvm['vac'] < 0 ? 'text-red-800' : 'text-emerald-800' }}">
                        ${{ number_format($latestEvm['vac'], 2) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-600">Corte: {{ $latestEvm['measurement_date'] }}</p>
                </article>
            </div>

            <div class="h-64 w-full">
                <canvas role="img"
                        aria-label="Gráfica de líneas Curva S EVM con evolución de PV, EV y AC para {{ $project->name }}"
                        data-cmi-chart="line"
                        data-cmi-labels="{{ json_encode($evmLabels, JSON_UNESCAPED_UNICODE) }}"
                        data-cmi-datasets="{{ json_encode($evmDatasets, JSON_UNESCAPED_UNICODE) }}"></canvas>
            </div>

            <div tabindex="0" role="region" aria-labelledby="cap-evm-series" class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption id="cap-evm-series" class="sr-only">Serie histórica de Valor Ganado EVM</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-2">Fecha</th>
                            <th scope="col" class="px-4 py-2">PV</th>
                            <th scope="col" class="px-4 py-2">EV</th>
                            <th scope="col" class="px-4 py-2">AC</th>
                            <th scope="col" class="px-4 py-2">CPI</th>
                            <th scope="col" class="px-4 py-2">SPI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($evmSeries as $point)
                            <tr>
                                <th scope="row" class="px-4 py-2 font-medium text-slate-900">{{ $point['measurement_date'] }}</th>
                                <td class="px-4 py-2 text-slate-700">${{ number_format($point['pv'], 2) }}</td>
                                <td class="px-4 py-2 text-emerald-800">${{ number_format($point['ev'], 2) }}</td>
                                <td class="px-4 py-2 text-slate-700">${{ number_format($point['ac'], 2) }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-900">{{ number_format($point['cpi'], 2) }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-900">{{ number_format($point['spi'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Sección Spec 010: Consolidado Operativo de las 5 Fases y 8 Dominios PMBOK 7 --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <article class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Consolidado Operativo de las 5 Fases</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <dt class="text-slate-600">Planificación · Línea base</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $analytics['baseline_status'] }} (v{{ $analytics['baseline_version'] }}) · ${{ number_format($analytics['baseline_cost'], 2) }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <dt class="text-slate-600">Planificación · Riesgos altos/críticos y RACI</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $analytics['risks_high_critical'] }} / {{ $analytics['risks_total'] }} riesgos · {{ $analytics['raci_count'] }} RACI
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <dt class="text-slate-600">Ejecución · Entregables aceptados</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $analytics['exec_deliverables_accepted'] }} / {{ $analytics['exec_deliverables_total'] }} ({{ number_format($analytics['exec_deliverables_pct'], 1) }} %)
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <dt class="text-slate-600">Ejecución · Esfuerzo, costo real e impedimentos</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ number_format($analytics['hours_worked_total'], 1) }} h · ${{ number_format($analytics['actual_cost_total'], 2) }} · {{ $analytics['issues_open'] }} abiertos
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <dt class="text-slate-600">Monitoreo · Solicitudes de cambio</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $analytics['changes_pending'] }} pendientes · {{ $analytics['changes_approved'] }} aprobadas (Δ ${{ number_format($analytics['approved_cost_delta'], 2) }})
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-slate-600">Cierre · Estado y lecciones aprendidas</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $analytics['closure_status'] }} · {{ $analytics['lessons_count'] }} lecciones
                    </dd>
                </div>
            </dl>
            <nav aria-label="Accesos rápidos a las fases del proyecto" class="flex flex-wrap gap-2 pt-2">
                <a href="{{ route('projects.planning.show', $project) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100">Planificación</a>
                <a href="{{ route('projects.execution.show', $project) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100">Ejecución</a>
                <a href="{{ route('projects.monitoring.show', $project) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100">Monitoreo</a>
                <a href="{{ route('projects.closure.show', $project) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100">Cierre</a>
            </nav>
        </article>

        <article class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Cobertura de los 8 Dominios de Desempeño PMBOK 7</h2>
            <div class="space-y-3">
                @foreach ($domainsBreakdown as $idx => $domain)
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span id="lbl-dom-{{ $idx }}" class="font-medium text-slate-800">{{ $domain['domain'] }}</span>
                            <span class="font-semibold text-slate-700">{{ $domain['completed'] }}/{{ $domain['total'] }} ({{ number_format($domain['pct'], 0) }} %)</span>
                        </div>
                        <progress class="cmi-progress mt-1 h-2 w-full"
                                  max="100"
                                  value="{{ $domain['pct'] }}"
                                  aria-labelledby="lbl-dom-{{ $idx }}"></progress>
                    </div>
                @endforeach
            </div>
        </article>
    </div>
</section>
@endsection
