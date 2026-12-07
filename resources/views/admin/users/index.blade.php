@extends('layouts.app')

@section('title', 'Gestión de usuarios · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-usuarios" class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="titulo-usuarios" class="text-2xl font-bold text-slate-900">Gestión de usuarios</h1>
            <p class="mt-1 text-sm text-slate-600">
                Administra las cuentas de Superadmin (PMO) y Administradores (Gerentes de proyecto).
            </p>
        </div>

        <a href="{{ route('admin.users.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Nuevo usuario
        </a>
    </div>

    <div tabindex="0" role="region" aria-labelledby="cap-usuarios" class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <caption id="cap-usuarios" class="sr-only">Listado de usuarios del sistema</caption>
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Nombre</th>
                    <th scope="col" class="px-4 py-3">Correo electrónico</th>
                    <th scope="col" class="px-4 py-3">Rol</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($users as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $item->email }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $item->roleLabel() }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-800' }}">
                                {{ $item->is_active ? 'Activo' : 'Desactivado' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.users.edit', $item) }}"
                                   class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                    Editar
                                </a>

                                @can('toggleActive', $item)
                                    <form method="POST"
                                          action="{{ route('admin.users.toggle-active', $item) }}"
                                          data-confirm="¿Confirmas {{ $item->is_active ? 'desactivar' : 'activar' }} la cuenta de {{ $item->name }}?">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-md px-3 py-1.5 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 {{ $item->is_active ? 'bg-red-700 text-white hover:bg-red-800' : 'bg-emerald-700 text-white hover:bg-emerald-800' }}">
                                            {{ $item->is_active ? 'Desactivar' : 'Activar' }}
                                            <span class="sr-only">a {{ $item->name }}</span>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-600">
                            No hay usuarios registrados todavía. Crea el primero usando el botón «Nuevo usuario».
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $users->links() }}
    </div>
</section>
@endsection
