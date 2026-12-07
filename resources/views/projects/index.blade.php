@extends('layouts.app')

@section('title', 'Portafolio de proyectos · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-portafolio" class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="titulo-portafolio" class="text-2xl font-bold text-slate-900">Portafolio de proyectos</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ auth()->user()->isSuperadmin() ? 'Vista consolidada de todos los proyectos de la organización.' : 'Proyectos asignados bajo tu gestión.' }}
            </p>
        </div>

        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Nuevo proyecto
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('projects.index') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
        <div>
            <label for="phase" class="block text-xs font-semibold text-slate-700">Fase PMBOK</label>
            <select id="phase" name="phase" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                <option value="">Todas las fases</option>
                @foreach ($phases as $phase)
                    <option value="{{ $phase->value }}" @selected(($filters['phase'] ?? '') === $phase->value)>
                        {{ $phase->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="block text-xs font-semibold text-slate-700">Estado</label>
            <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                <option value="">Todos los estados</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        @if (auth()->user()->isSuperadmin())
            <div>
                <label for="manager_id" class="block text-xs font-semibold text-slate-700">Gerente</label>
                <select id="manager_id" name="manager_id" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                    <option value="">Todos los gerentes</option>
                    @foreach ($managers as $manager)
                        <option value="{{ $manager->getKey() }}" @selected(($filters['manager_id'] ?? '') === (string) $manager->getKey())>
                            {{ $manager->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="flex items-end gap-2">
            <button type="submit"
                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Filtrar
            </button>
            <a href="{{ route('projects.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Limpiar
            </a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm" aria-label="Portafolio de proyectos">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Código</th>
                    <th scope="col" class="px-4 py-3">Proyecto</th>
                    <th scope="col" class="px-4 py-3">Gerente</th>
                    <th scope="col" class="px-4 py-3">Fase actual</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($projects as $project)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $project->code }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $project->name }}</div>
                            <div class="text-xs text-slate-600">Sponsor: {{ $project->sponsor }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $project->manager_name }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-900">
                                {{ $project->phaseEnum()->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->isClosed() ? 'bg-slate-200 text-slate-800' : 'bg-emerald-100 text-emerald-900' }}">
                                {{ $project->statusEnum()->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('projects.cmi', $project) }}"
                                   class="rounded-md border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-900 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                    CMI <span class="sr-only">de {{ $project->name }}</span>
                                </a>
                                <a href="{{ route('projects.show', $project) }}"
                                   class="rounded-md bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                    Abrir
                                </a>
                                @can('update', $project)
                                    <a href="{{ route('projects.edit', $project) }}"
                                       class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Editar
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-600">
                            No hay proyectos para mostrar con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $projects->links() }}
    </div>
</section>
@endsection
