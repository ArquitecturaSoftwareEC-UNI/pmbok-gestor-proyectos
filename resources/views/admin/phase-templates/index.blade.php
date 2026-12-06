@extends('layouts.app')

@section('title', 'Entregables obligatorios por fase · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-plantillas" class="space-y-6">
    <div>
        <h1 id="titulo-plantillas" class="text-2xl font-bold text-slate-900">Entregables obligatorios por fase</h1>
        <p class="mt-1 text-sm text-slate-600">
            Configura los entregables PMBOK 7 que heredarán los nuevos proyectos. Si no hay plantillas personalizadas, se aplican los predeterminados del PMBOK 7.
        </p>
    </div>

    <form method="POST" action="{{ route('admin.phase-templates.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:grid-cols-2" novalidate>
        @csrf

        <div>
            <label for="code" class="block text-sm font-medium text-slate-900">Código</label>
            <input id="code" name="code" type="text" value="{{ old('code') }}" required placeholder="INI-CASO"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            @error('code') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phase" class="block text-sm font-medium text-slate-900">Fase PMBOK</label>
            <select id="phase" name="phase" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                @foreach ($phases as $phase)
                    <option value="{{ $phase->value }}" @selected(old('phase') === $phase->value)>
                        {{ $phase->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-slate-900">Nombre del entregable</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            @error('name') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="pmbok_domains" class="block text-sm font-medium text-slate-900">Dominios PMBOK 7 (separados por coma)</label>
            <input id="pmbok_domains" name="pmbok_domains" type="text" value="{{ old('pmbok_domains') }}" required placeholder="Interesados, Planificación"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            @error('pmbok_domains') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center justify-between sm:col-span-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-800">
                <input type="checkbox" name="required" value="1" checked class="h-4 w-4 rounded border-slate-300 text-blue-700">
                Entregable obligatorio para avanzar de fase
            </label>
            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Agregar plantilla
            </button>
        </div>
    </form>

    <div tabindex="0" role="region" aria-labelledby="cap-plantillas" class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <caption id="cap-plantillas" class="sr-only">Plantillas personalizadas de entregables</caption>
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Código</th>
                    <th scope="col" class="px-4 py-3">Entregable</th>
                    <th scope="col" class="px-4 py-3">Fase</th>
                    <th scope="col" class="px-4 py-3">Obligatorio</th>
                    <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($storedTemplates as $tpl)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $tpl->code }}</td>
                        <td class="px-4 py-3 text-slate-900">{{ $tpl->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $tpl->phase }}</td>
                        <td class="px-4 py-3">{{ $tpl->required ? 'Sí' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST"
                                  action="{{ route('admin.phase-templates.destroy', $tpl) }}"
                                  data-confirm="¿Confirmas eliminar la plantilla de entregable {{ $tpl->code }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md bg-red-700 px-3 py-1 text-xs font-semibold text-white hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                    Eliminar <span class="sr-only">plantilla {{ $tpl->code }}</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-600">
                            No hay plantillas personalizadas. Se están usando las {{ count($defaultTemplates) }} plantillas predeterminadas del PMBOK 7.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
