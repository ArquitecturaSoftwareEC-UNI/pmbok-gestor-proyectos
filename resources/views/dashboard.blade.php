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

    <div class="grid gap-6 md:grid-cols-2">
        @if ($user->isSuperadmin())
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
        @else
            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs md:col-span-2">
                <h2 class="text-lg font-semibold text-slate-900">Tus proyectos asignados</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Gestiona el ciclo de vida PMBOK 7 de los proyectos asignados a tu cuenta con aislamiento estricto.
                </p>
                <a href="{{ route('projects.index') }}"
                   class="mt-4 inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Ir a mis proyectos
                </a>
            </article>
        @endif
    </div>
</section>
@endsection
