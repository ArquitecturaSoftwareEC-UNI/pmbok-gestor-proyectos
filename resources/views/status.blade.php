@extends('layouts.app')

@section('title', 'Estado del sistema · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-estado" class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="titulo-estado" class="text-2xl font-bold tracking-tight text-slate-900">
                Estado del sistema
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Verificación en tiempo real de la aplicación web y la base de datos MongoDB.
            </p>
        </div>

        <span role="status"
              aria-live="polite"
              class="inline-flex items-center gap-2 self-start rounded-full px-4 py-1.5 text-sm font-semibold {{ $healthy ? 'bg-emerald-100 text-emerald-900 ring-1 ring-emerald-300' : 'bg-red-100 text-red-900 ring-1 ring-red-300' }}">
            <span class="h-2.5 w-2.5 rounded-full {{ $healthy ? 'bg-emerald-600' : 'bg-red-600' }}" aria-hidden="true"></span>
            {{ $healthy ? 'Operativo' : 'Degradado' }}
        </span>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Aplicación</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Nombre</dt>
                    <dd class="font-medium text-slate-900">{{ $report['app']['name'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Entorno</dt>
                    <dd class="font-medium text-slate-900">{{ $report['app']['environment'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Estado</dt>
                    <dd class="font-semibold text-emerald-800">Activo</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Base de datos (MongoDB)</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Motor</dt>
                    <dd class="font-medium text-slate-900">{{ $report['database']['driver'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Estado</dt>
                    <dd class="font-semibold {{ $report['database']['status'] === 'ok' ? 'text-emerald-800' : 'text-red-800' }}">
                        {{ $report['database']['status'] === 'ok' ? 'Conectado' : 'Error de conexión' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-600">Detalle</dt>
                    <dd class="font-medium text-slate-900">{{ $report['database']['message'] }}</dd>
                </div>
            </dl>
        </article>
    </div>

    <p class="text-xs text-slate-600">
        Última comprobación: <time datetime="{{ $report['timestamp'] }}">{{ $report['timestamp'] }}</time>
    </p>
</section>
@endsection
