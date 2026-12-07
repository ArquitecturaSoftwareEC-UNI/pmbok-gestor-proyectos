@extends('layouts.app')

@section('title', 'Editar proyecto · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-editar-proyecto" class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-8 shadow-xs">
    <h1 id="titulo-editar-proyecto" class="text-2xl font-bold text-slate-900">Editar proyecto</h1>
    <p class="mt-1 text-sm text-slate-600">Actualiza los datos generales del proyecto {{ $project->code }}.</p>

    <form method="POST" action="{{ route('projects.update', $project) }}" class="mt-6 space-y-5" novalidate>
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="code" class="block text-sm font-medium text-slate-900">Código</label>
                <input id="code"
                       name="code"
                       type="text"
                       value="{{ old('code', $project->code) }}"
                       required
                       aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                       @if ($errors->has('code')) aria-describedby="code-error" @endif
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('code') <p id="code-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sponsor" class="block text-sm font-medium text-slate-900">Sponsor</label>
                <input id="sponsor"
                       name="sponsor"
                       type="text"
                       value="{{ old('sponsor', $project->sponsor) }}"
                       required
                       aria-invalid="{{ $errors->has('sponsor') ? 'true' : 'false' }}"
                       @if ($errors->has('sponsor')) aria-describedby="sponsor-error" @endif
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('sponsor') <p id="sponsor-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-slate-900">Nombre del proyecto</label>
            <input id="name"
                   name="name"
                   type="text"
                   value="{{ old('name', $project->name) }}"
                   required
                   aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                   @if ($errors->has('name')) aria-describedby="name-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('name') <p id="name-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-900">Descripción</label>
            <textarea id="description"
                      name="description"
                      rows="3"
                      required
                      aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                      @if ($errors->has('description')) aria-describedby="description-error" @endif
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">{{ old('description', $project->description) }}</textarea>
            @error('description') <p id="description-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="manager_id" class="block text-sm font-medium text-slate-900">Gerente</label>
                <select id="manager_id"
                        name="manager_id"
                        required
                        aria-invalid="{{ $errors->has('manager_id') ? 'true' : 'false' }}"
                        @if ($errors->has('manager_id')) aria-describedby="manager-error" @endif
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                    @foreach ($managers as $manager)
                        <option value="{{ $manager->getKey() }}" @selected(old('manager_id', $project->manager_id) === (string) $manager->getKey())>
                            {{ $manager->name }}
                        </option>
                    @endforeach
                </select>
                @error('manager_id') <p id="manager-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-900">Estado</label>
                <select id="status"
                        name="status"
                        required
                        aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"
                        @if ($errors->has('status')) aria-describedby="status-error" @endif
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $project->status) === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
                @error('status') <p id="status-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="preliminary_budget" class="block text-sm font-medium text-slate-900">Presupuesto (USD)</label>
                <input id="preliminary_budget"
                       name="preliminary_budget"
                       type="number"
                       step="0.01"
                       min="0"
                       value="{{ old('preliminary_budget', (string) $project->preliminary_budget) }}"
                       required
                       aria-invalid="{{ $errors->has('preliminary_budget') ? 'true' : 'false' }}"
                       @if ($errors->has('preliminary_budget')) aria-describedby="budget-error" @endif
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('preliminary_budget') <p id="budget-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="start_date" class="block text-sm font-medium text-slate-900">Fecha preliminar de inicio</label>
                <input id="start_date"
                       name="start_date"
                       type="date"
                       value="{{ old('start_date', $project->start_date) }}"
                       aria-invalid="{{ $errors->has('start_date') ? 'true' : 'false' }}"
                       @if ($errors->has('start_date')) aria-describedby="start-date-error" @endif
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('start_date') <p id="start-date-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="end_date" class="block text-sm font-medium text-slate-900">Fecha preliminar de fin</label>
                <input id="end_date"
                       name="end_date"
                       type="date"
                       value="{{ old('end_date', $project->end_date) }}"
                       aria-invalid="{{ $errors->has('end_date') ? 'true' : 'false' }}"
                       @if ($errors->has('end_date')) aria-describedby="end-date-error" @endif
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @error('end_date') <p id="end-date-error" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('projects.show', $project) }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Cancelar
            </a>
            <button type="submit"
                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Guardar cambios
            </button>
        </div>
    </form>
</section>
@endsection
