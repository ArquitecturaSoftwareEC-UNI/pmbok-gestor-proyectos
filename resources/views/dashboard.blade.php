@extends('layouts.app')

@section('title', 'Panel principal · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-panel" class="space-y-6">
    <div>
        <h1 id="titulo-panel" class="text-2xl font-bold text-slate-900">
            Bienvenido, {{ $user->name }}
        </h1>
        <p class="mt-1 text-sm text-slate-600">
            Rol activo: <strong class="font-semibold text-slate-900">{{ $user->roleLabel() }}</strong>
        </p>
    </div>

    @if ($user->isSuperadmin() && isset($portfolioCmi))
        @php
            $totals = $portfolioCmi['totals'];
        @endphp
        <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Resumen Ejecutivo del Portafolio (CMI)</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Visión consolidada de fases PMBOK 7, carga por gerente y semáforos tempranos de salud.
                    </p>
                </div>
                <a href="{{ route('cmi.portfolio') }}"
                   class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Abrir CMI del portafolio
                </a>
            </div>

            <dl class="mt-5 grid gap-4 sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Proyectos totales</dt>
                    <dd class="mt-1 text-xl font-bold text-slate-900">{{ $totals['total_projects'] }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Saludables (●)</dt>
                    <dd class="mt-1 text-xl font-bold text-emerald-800">{{ $totals['healthy_projects'] }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Con alertas (▲/◆)</dt>
                    <dd class="mt-1 text-xl font-bold {{ $totals['alert_projects'] > 0 ? 'text-amber-900' : 'text-slate-900' }}">
                        {{ $totals['alert_projects'] }}
                    </dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Avance promedio</dt>
                    <dd class="mt-1 text-xl font-bold text-slate-900">{{ number_format($totals['avg_overall_pct'], 1) }} %</dd>
                </div>
            </dl>
        </article>

        <div class="grid gap-6 md:grid-cols-2">
            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-semibold text-slate-900">Gestión de usuarios y roles</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Crea cuentas, asigna roles de Superadmin o Administrador y activa o desactiva accesos.
                </p>
                <a href="{{ route('admin.users.index') }}"
                   class="mt-4 inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Administrar usuarios
                </a>
            </article>

            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-semibold text-slate-900">Bitácora de auditoría</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Consulta quién realizó cada acción, cuándo ocurrió y los valores anteriores y nuevos.
                </p>
                <a href="{{ route('admin.audit-logs.index') }}"
                   class="mt-4 inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Ver bitácora
                </a>
            </article>
        </div>
    @else
        @php
            $mgrTotals = $managerCmi['totals'] ?? ['total_projects' => 0, 'healthy_projects' => 0, 'alert_projects' => 0, 'avg_overall_pct' => 0.0];
            $mgrProjects = $managerCmi['projects'] ?? [];
        @endphp

        <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Tus proyectos asignados y Cuadros de Mando</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Monitorea el semáforo de salud, los días en fase y el cumplimiento de entregables de tus proyectos.
                    </p>
                </div>
                <a href="{{ route('projects.index') }}"
                   class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Ir a mis proyectos
                </a>
            </div>

            <dl class="mt-5 grid gap-4 sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Asignados</dt>
                    <dd class="mt-1 text-xl font-bold text-slate-900">{{ $mgrTotals['total_projects'] }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Saludables (●)</dt>
                    <dd class="mt-1 text-xl font-bold text-emerald-800">{{ $mgrTotals['healthy_projects'] }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Con alerta (▲/◆)</dt>
                    <dd class="mt-1 text-xl font-bold {{ $mgrTotals['alert_projects'] > 0 ? 'text-amber-900' : 'text-slate-900' }}">
                        {{ $mgrTotals['alert_projects'] }}
                    </dd>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase text-slate-600">Avance promedio</dt>
                    <dd class="mt-1 text-xl font-bold text-slate-900">{{ number_format($mgrTotals['avg_overall_pct'], 1) }} %</dd>
                </div>
            </dl>
        </article>

        @if (empty($mgrProjects))
            <article class="rounded-xl border border-slate-200 bg-white p-6 text-center shadow-xs">
                <p class="text-sm text-slate-600">
                    Aún no tienes proyectos asignados por la PMO. Cuando te asignen un proyecto aparecerá aquí su cuadro de mando integral.
                </p>
            </article>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($mgrProjects as $item)
                    @php
                        $proj = $item['project'];
                        $sem = $item['semaphore'];
                    @endphp
                    <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-mono text-xs font-semibold text-blue-700">{{ $proj->code }}</p>
                                    <h3 class="text-base font-semibold text-slate-900">{{ $proj->name }}</h3>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sem->badgeClasses() }}">
                                    <span aria-hidden="true">{{ $sem->indicatorSymbol() }}</span>
                                    <span>{{ $sem->label() }}</span>
                                </span>
                            </div>

                            <p class="mt-2 text-xs text-slate-600">
                                Fase: <strong class="text-slate-900">{{ $item['phase']->label() }}</strong> ·
                                {{ $item['days_in_phase'] }} días en fase ·
                                Obligatorios: {{ $item['phase_required_completed'] }}/{{ $item['phase_required_total'] }}
                            </p>
                        </div>

                        <footer class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                            <a href="{{ route('projects.cmi', $proj) }}"
                               class="rounded-md bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                Ver CMI <span class="sr-only">de {{ $proj->name }}</span>
                            </a>
                            <a href="{{ route('projects.show', $proj) }}"
                               class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                Gestionar <span class="sr-only">{{ $proj->name }}</span>
                            </a>
                        </footer>
                    </article>
                @endforeach
            </div>
        @endif
    @endif
</section>
@endsection
