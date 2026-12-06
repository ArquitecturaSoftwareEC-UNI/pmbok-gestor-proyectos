@extends('layouts.app')

@section('title', 'Fase Inicio · '.$project->name.' · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-fase-inicio" class="space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="font-mono text-xs font-semibold text-blue-700">{{ $project->code }} · Fase 1 PMBOK 7</p>
            <h1 id="titulo-fase-inicio" class="text-2xl font-bold text-slate-900">
                Fase de Inicio: {{ $project->name }}
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Acta de Constitución del Proyecto y Registro de Interesados (Matriz Poder / Interés).
            </p>
        </div>

        <a href="{{ route('projects.show', $project) }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Volver al proyecto
        </a>
    </div>

    @cannot('managePhase', $project)
        <div role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm font-medium text-slate-800">
            Proyecto en modo de solo lectura. Los artefactos de Inicio pueden consultarse pero no admiten modificaciones.
        </div>
    @endcannot

    @error('charter')
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
            {{ $message }}
        </div>
    @enderror

    @error('stakeholder')
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
            {{ $message }}
        </div>
    @enderror

    {{-- Sección 1: Acta de Constitución --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Acta de Constitución del Proyecto (INI-ACTA)</h2>
                <p class="text-xs text-slate-600">
                    Autoriza formalmente el proyecto y define su enfoque de desarrollo PMBOK 7.ª edición.
                </p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $charter?->isApproved() ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                {{ $charter?->statusEnum()->label() ?? 'Sin redactar' }}
            </span>
        </div>

        @php
            $canEditPhase = auth()->user()->can('managePhase', $project);
        @endphp

        <form method="POST" action="{{ route('projects.initiation.charter.save', $project) }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            <fieldset @disabled(! $canEditPhase) class="space-y-5">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="development_approach" class="block text-sm font-medium text-slate-900">Enfoque de desarrollo PMBOK 7</label>
                    <select id="development_approach" name="development_approach" required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        @foreach ($approaches as $approach)
                            <option value="{{ $approach->value }}"
                                @selected(old('development_approach', $charter?->development_approach ?? 'hibrido') === $approach->value)>
                                {{ $approach->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('development_approach') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="approved_budget" class="block text-sm font-medium text-slate-900">Presupuesto aprobado preliminar (USD)</label>
                    <input id="approved_budget" name="approved_budget" type="number" step="0.01" min="0" required
                           value="{{ old('approved_budget', $charter?->approved_budget ?? $project->preliminary_budget) }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    @error('approved_budget') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="justification" class="block text-sm font-medium text-slate-900">Propósito y justificación del negocio</label>
                <textarea id="justification" name="justification" rows="3" required
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">{{ old('justification', $charter?->justification) }}</textarea>
                @error('justification') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="objectives" class="block text-sm font-medium text-slate-900">Objetivos medibles y criterios de éxito</label>
                <textarea id="objectives" name="objectives" rows="3" required
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">{{ old('objectives', $charter?->objectives) }}</textarea>
                @error('objectives') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="high_level_scope" class="block text-sm font-medium text-slate-900">Alcance de alto nivel</label>
                <textarea id="high_level_scope" name="high_level_scope" rows="3" required
                          class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">{{ old('high_level_scope', $charter?->high_level_scope) }}</textarea>
                @error('high_level_scope') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label for="milestones_summary" class="block text-sm font-medium text-slate-900">Hitos principales</label>
                    <textarea id="milestones_summary" name="milestones_summary" rows="2"
                              class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">{{ old('milestones_summary', $charter?->milestones_summary) }}</textarea>
                </div>
                <div>
                    <label for="assumptions" class="block text-sm font-medium text-slate-900">Supuestos clave</label>
                    <textarea id="assumptions" name="assumptions" rows="2"
                              class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">{{ old('assumptions', $charter?->assumptions) }}</textarea>
                </div>
                <div>
                    <label for="constraints" class="block text-sm font-medium text-slate-900">Restricciones</label>
                    <textarea id="constraints" name="constraints" rows="2"
                              class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">{{ old('constraints', $charter?->constraints) }}</textarea>
                </div>
            </div>
            </fieldset>

            @can('managePhase', $project)
                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Guardar Acta de Constitución
                    </button>
                </div>
            @endcan
        </form>

        <div class="mt-6 border-t border-slate-200 pt-6">
            <h3 class="text-base font-semibold text-slate-900">Aprobación formal del Sponsor</h3>
            @if ($charter?->isApproved())
                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
                    <p class="font-semibold">Aprobada por {{ $charter->sponsor_name }}</p>
                    <p class="mt-1">{{ $charter->approval_notes }}</p>
                    <p class="mt-1 text-xs text-emerald-800">
                        Registrado por {{ $charter->approved_by_name }} · {{ $charter->approved_at?->format('Y-m-d H:i') }}
                    </p>
                </div>
            @elseif ($charter !== null)
                @can('managePhase', $project)
                    <form method="POST"
                          action="{{ route('projects.initiation.charter.approve', $project) }}"
                          data-confirm="¿Confirmas registrar la aprobación formal del Sponsor sobre el Acta de Constitución?"
                          class="mt-4 grid gap-4 md:grid-cols-3">
                        @csrf
                        <div>
                            <label for="sponsor_name" class="block text-sm font-medium text-slate-900">Nombre del Sponsor</label>
                            <input id="sponsor_name" name="sponsor_name" type="text" required
                                   value="{{ old('sponsor_name', $project->sponsor) }}"
                                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            @error('sponsor_name') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label for="approval_notes" class="block text-sm font-medium text-slate-900">Notas de aprobación</label>
                            <input id="approval_notes" name="approval_notes" type="text" required
                                   value="{{ old('approval_notes') }}"
                                   placeholder="Ej. Aprobada en comité directivo con presupuesto asignado."
                                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            @error('approval_notes') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <button type="submit"
                                    class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                                Aprobar Acta y completar INI-ACTA
                            </button>
                        </div>
                    </form>
                @endcan
            @else
                <p class="mt-2 text-sm text-slate-600">
                    Guarda primero el borrador del Acta de Constitución para habilitar la aprobación del Sponsor.
                </p>
            @endif
        </div>
    </div>

    {{-- Sección 2: Matriz Poder / Interés --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-lg font-semibold text-slate-900">Matriz Poder / Interés (PMBOK 7)</h2>
        <p class="mt-1 text-xs text-slate-600">
            Clasificación automática de interesados para definir la estrategia de involucramiento.
        </p>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @foreach ($matrix as $quadrant)
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">{{ $quadrant['title'] }}</h3>
                        <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-900">
                            {{ $quadrant['strategy'] }}
                        </span>
                    </div>
                    @if (empty($quadrant['items']))
                        <p class="mt-2 text-xs text-slate-600">Sin interesados en este cuadrante.</p>
                    @else
                        <ul class="mt-2 space-y-1 text-sm text-slate-800">
                            @foreach ($quadrant['items'] as $person)
                                <li>
                                    <strong>{{ $person->name }}</strong>
                                    <span class="text-xs text-slate-600">· {{ $person->role }} ({{ $person->organization }})</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Sección 3: Registro de Interesados --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-lg font-semibold text-slate-900">Registro de Interesados (INI-INTERESADOS)</h2>

        @can('managePhase', $project)
            <form method="POST" action="{{ route('projects.initiation.stakeholders.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-3">
                @csrf
                <div>
                    <label for="st_name" class="block text-sm font-medium text-slate-900">Nombre</label>
                    <input id="st_name" name="name" type="text" required value="{{ old('name') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    @error('name') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="st_role" class="block text-sm font-medium text-slate-900">Rol / Cargo</label>
                    <input id="st_role" name="role" type="text" required value="{{ old('role') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    @error('role') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="st_organization" class="block text-sm font-medium text-slate-900">Organización / Área</label>
                    <input id="st_organization" name="organization" type="text" required value="{{ old('organization') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    @error('organization') <p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="st_email" class="block text-sm font-medium text-slate-900">Correo (opcional)</label>
                    <input id="st_email" name="email" type="email" value="{{ old('email') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="st_power" class="block text-sm font-medium text-slate-900">Poder</label>
                    <select id="st_power" name="power" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        @foreach ($levels as $level)
                            <option value="{{ $level->value }}" @selected(old('power') === $level->value)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="st_interest" class="block text-sm font-medium text-slate-900">Interés</label>
                    <select id="st_interest" name="interest" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        @foreach ($levels as $level)
                            <option value="{{ $level->value }}" @selected(old('interest') === $level->value)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="st_expectations" class="block text-sm font-medium text-slate-900">Expectativas clave</label>
                    <input id="st_expectations" name="expectations" type="text" value="{{ old('expectations') }}"
                           class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                </div>
                <div class="flex items-end justify-end">
                    <button type="submit"
                            class="w-full rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                        Agregar interesado
                    </button>
                </div>
            </form>
        @endcan

        <div tabindex="0" role="region" aria-labelledby="cap-interesados" class="mt-6 overflow-x-auto rounded-lg border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption id="cap-interesados" class="sr-only">Registro de interesados del proyecto {{ $project->name }}</caption>
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3">Interesado</th>
                        <th scope="col" class="px-4 py-3">Rol y organización</th>
                        <th scope="col" class="px-4 py-3">Poder / Interés</th>
                        <th scope="col" class="px-4 py-3">Estrategia PMBOK</th>
                        <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($stakeholders as $stakeholder)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $stakeholder->name }}
                                @if ($stakeholder->email)
                                    <span class="block text-xs font-normal text-slate-600">{{ $stakeholder->email }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $stakeholder->role }} · {{ $stakeholder->organization }}
                            </td>
                            <td class="px-4 py-3 capitalize text-slate-700">
                                {{ $stakeholder->power }} / {{ $stakeholder->interest }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                    {{ $stakeholder->engagement_strategy }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('managePhase', $project)
                                    <form method="POST"
                                          action="{{ route('projects.initiation.stakeholders.destroy', [$project, $stakeholder]) }}"
                                          data-confirm="¿Confirmas eliminar al interesado {{ $stakeholder->name }} del registro?"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded px-2 py-1 text-xs font-semibold text-red-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                                            Eliminar <span class="sr-only">a {{ $stakeholder->name }}</span>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-600">
                                Aún no se han registrado interesados para este proyecto.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
