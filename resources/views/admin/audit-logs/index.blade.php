@extends('layouts.app')

@section('title', 'Bitácora de auditoría · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-auditoria" class="space-y-6">
    <div>
        <h1 id="titulo-auditoria" class="text-2xl font-bold text-slate-900">Bitácora de auditoría</h1>
        <p class="mt-1 text-sm text-slate-600">
            Registro inmutable de acciones relevantes: quién, qué, cuándo y valores anteriores/nuevos.
        </p>
    </div>

    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
        <div>
            <label for="action" class="block text-xs font-semibold text-slate-700">Acción</label>
            <input id="action"
                   name="action"
                   type="text"
                   placeholder="ej. user.created"
                   value="{{ $filters['action'] ?? '' }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
        </div>

        <div>
            <label for="entity_type" class="block text-xs font-semibold text-slate-700">Entidad</label>
            <input id="entity_type"
                   name="entity_type"
                   type="text"
                   placeholder="ej. User, Auth"
                   value="{{ $filters['entity_type'] ?? '' }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
        </div>

        <div>
            <label for="actor_email" class="block text-xs font-semibold text-slate-700">Correo del actor</label>
            <input id="actor_email"
                   name="actor_email"
                   type="email"
                   placeholder="usuario@pmbok.local"
                   value="{{ $filters['actor_email'] ?? '' }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit"
                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Filtrar
            </button>
            <a href="{{ route('admin.audit-logs.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Limpiar
            </a>
        </div>
    </form>

    <div tabindex="0" role="region" aria-labelledby="cap-auditoria" class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <caption id="cap-auditoria" class="sr-only">Registros de la bitácora de auditoría</caption>
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Fecha y hora</th>
                    <th scope="col" class="px-4 py-3">Actor</th>
                    <th scope="col" class="px-4 py-3">Acción</th>
                    <th scope="col" class="px-4 py-3">Entidad</th>
                    <th scope="col" class="px-4 py-3">Anterior</th>
                    <th scope="col" class="px-4 py-3">Nuevo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($logs as $log)
                    <tr class="align-top hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-700">
                            {{ $log->created_at?->format('Y-m-d H:i:s') }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $log->actor_name }}</div>
                            @if ($log->actor_email)
                                <div class="text-xs text-slate-600">{{ $log->actor_email }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-900">{{ $log->action }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->entity_type }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">
                            {{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '—' }}
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-800">
                            {{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-600">
                            No se encontraron registros de auditoría para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $logs->links() }}
    </div>
</section>
@endsection
