@extends('layouts.app')

@section('title', 'Nuevo proyecto · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-nuevo-proyecto" class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-8 shadow-xs">
    <h1 id="titulo-nuevo-proyecto" class="text-2xl font-bold text-slate-900">Nuevo proyecto</h1>
    <p class="mt-1 text-sm text-slate-600">El proyecto iniciará automáticamente en la fase de Inicio con los entregables PMBOK 7 configurados.</p>

    <form method="POST" action="{{ route('projects.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="code" class="block text-sm font-medium text-slate-900">Código</label>
                <input id="code" name="code" type="text" value="{{ old('code') }}" required placeholder="PRJ-001"
                       aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('code') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sponsor" class="block text-sm font-medium text-slate-900">Sponsor</label>
                <input id="sponsor" name="sponsor" type="text" value="{{ old('sponsor') }}" required
                       aria-invalid="{{ $errors->has('sponsor') ? 'true' : 'false' }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('sponsor') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-slate-900">Nombre del proyecto</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required
                   aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('name') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-900">Descripción</label>
            <textarea id="description" name="description" rows="3" required
                      aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">{{ old('description') }}</textarea>
            @error('description') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="manager_id" class="block text-sm font-medium text-slate-900">Gerente responsable</label>
                <select id="manager_id" name="manager_id" required
                        aria-invalid="{{ $errors->has('manager_id') ? 'true' : 'false' }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                    <option value="">Selecciona un gerente</option>
                    @foreach ($managers as $manager)
                        <option value="{{ $manager->getKey() }}" @selected(old('manager_id') === (string) $manager->getKey())>
                            {{ $manager->name }} ({{ $manager->email }})
                        </option>
                    @endforeach
                </select>
                @error('manager_id') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="preliminary_budget" class="block text-sm font-medium text-slate-900">Presupuesto preliminar (USD)</label>
                <input id="preliminary_budget" name="preliminary_budget" type="number" step="0.01" min="0" value="{{ old('preliminary_budget', '0') }}" required
                       aria-invalid="{{ $errors->has('preliminary_budget') ? 'true' : 'false' }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('preliminary_budget') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="start_date" class="block text-sm font-medium text-slate-900">Fecha preliminar de inicio</label>
                <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            </div>

            <div>
                <label for="end_date" class="block text-sm font-medium text-slate-900">Fecha preliminar de fin</label>
                <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('end_date') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('projects.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Cancelar
            </a>
            <button type="submit" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Crear proyecto
            </button>
        </div>
    </form>
</section>
@endsection
