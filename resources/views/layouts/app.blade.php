<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Gestor de Proyectos PMBOK'))</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <a href="#contenido-principal"
       class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-slate-900 focus:px-4 focus:py-2 focus:text-white focus:outline-2 focus:outline-offset-2 focus:outline-blue-600">
        Saltar al contenido principal
    </a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ auth()->check() ? route('dashboard') : route('status') }}"
               class="flex items-center gap-3 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-blue-700 text-sm font-bold text-white" aria-hidden="true">
                    PM
                </span>
                <span>
                    <span class="block text-base font-semibold text-slate-900">{{ config('app.name', 'Gestor de Proyectos PMBOK') }}</span>
                    <span class="block text-xs text-slate-600">Marco de referencia PMBOK 7.ª edición</span>
                </span>
            </a>

            <nav aria-label="Navegación principal" class="flex flex-wrap items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}"
                       @if (request()->routeIs('dashboard')) aria-current="page" @endif
                       class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Panel
                    </a>
                    <a href="{{ route('projects.index') }}"
                       @if (request()->routeIs('projects.*')) aria-current="page" @endif
                       class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('projects.*') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Proyectos
                    </a>

                    @if (auth()->user()->isSuperadmin())
                        <a href="{{ route('cmi.portfolio') }}"
                           @if (request()->routeIs('cmi.portfolio')) aria-current="page" @endif
                           class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('cmi.portfolio') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                            CMI Portafolio
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                           @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
                           class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.users.*') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                            Usuarios
                        </a>
                        <a href="{{ route('admin.phase-templates.index') }}"
                           @if (request()->routeIs('admin.phase-templates.*')) aria-current="page" @endif
                           class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.phase-templates.*') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                            Plantillas
                        </a>
                        <a href="{{ route('admin.audit-logs.index') }}"
                           @if (request()->routeIs('admin.audit-logs.*')) aria-current="page" @endif
                           class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.audit-logs.*') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                            Auditoría
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                            Cerrar sesión
                        </button>
                    </form>
                @else
                    <a href="{{ route('status') }}"
                       @if (request()->routeIs('status')) aria-current="page" @endif
                       class="rounded-md px-3 py-2 text-sm font-medium {{ request()->routeIs('status') ? 'bg-slate-100 text-slate-950 font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Estado
                    </a>
                    <a href="{{ route('login') }}"
                       class="rounded-md bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Iniciar sesión
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="contenido-principal" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8 focus:outline-none">
        @if (session('status'))
            <div role="status"
                 aria-live="polite"
                 class="mb-6 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Diálogo modal nativo accesible (sin role="dialog" ni aria-modal redundantes) --}}
    <dialog id="confirm-dialog"
            aria-labelledby="confirm-dialog-title"
            class="m-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-lg">
        <h1 id="confirm-dialog-title" class="text-lg font-bold text-slate-900">
            Confirmar acción
        </h1>
        <p id="confirm-dialog-message" class="mt-2 text-sm text-slate-700"></p>
        <form method="dialog" class="mt-6 flex items-center justify-end gap-3">
            <button value="cancel"
                    autofocus
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Cancelar
            </button>
            <button value="confirm"
                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Confirmar
            </button>
        </form>
    </dialog>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-4 text-sm text-slate-600 sm:px-6 lg:px-8">
            ArquitecturaSoftwareEC-UNI · Gestor de Proyectos de Software (PMBOK 7.ª edición)
        </div>
    </footer>
</body>
</html>
