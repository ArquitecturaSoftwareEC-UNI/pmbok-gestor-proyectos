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
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-blue-700 text-sm font-bold text-white" aria-hidden="true">
                    PM
                </span>
                <div>
                    <p class="text-base font-semibold text-slate-900">{{ config('app.name', 'Gestor de Proyectos PMBOK') }}</p>
                    <p class="text-xs text-slate-600">Marco de referencia PMBOK 7.ª edición</p>
                </div>
            </div>
            <nav aria-label="Navegación principal" class="flex items-center gap-4">
                <a href="{{ route('status') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    Estado
                </a>
                <a href="{{ route('health') }}"
                   class="rounded-md px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    API /health
                </a>
            </nav>
        </div>
    </header>

    <main id="contenido-principal" class="mx-auto w-full max-w-5xl flex-1 px-4 py-10 sm:px-6 lg:px-8">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-5xl px-4 py-4 text-sm text-slate-600 sm:px-6 lg:px-8">
            ArquitecturaSoftwareEC-UNI · Gestor de Proyectos de Software (PMBOK 7.ª edición)
        </div>
    </footer>
</body>
</html>
