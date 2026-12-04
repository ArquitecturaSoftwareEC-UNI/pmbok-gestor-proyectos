@extends('layouts.app')

@section('title', 'Editar usuario · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-editar-usuario" class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-8 shadow-xs">
    <h1 id="titulo-editar-usuario" class="text-2xl font-bold text-slate-900">Editar usuario</h1>
    <p class="mt-1 text-sm text-slate-600">Actualiza los datos y el rol de {{ $targetUser->name }}.</p>

    <form method="POST" action="{{ route('admin.users.update', $targetUser) }}" class="mt-6 space-y-5" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-slate-900">Nombre completo</label>
            <input id="name"
                   name="name"
                   type="text"
                   value="{{ old('name', $targetUser->name) }}"
                   required
                   aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                   @if ($errors->has('name')) aria-describedby="name-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('name')
                <p id="name-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-900">Correo electrónico</label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email', $targetUser->email) }}"
                   required
                   aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                   @if ($errors->has('email')) aria-describedby="email-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="role" class="block text-sm font-medium text-slate-900">Rol</label>
            <select id="role"
                    name="role"
                    required
                    aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}"
                    @if ($errors->has('role')) aria-describedby="role-error" @endif
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $targetUser->role) === $role->value)>
                        {{ $role->label() }}
                    </option>
                @endforeach
            </select>
            @error('role')
                <p id="role-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-900">Nueva contraseña (opcional)</label>
            <input id="password"
                   name="password"
                   type="password"
                   aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                   @if ($errors->has('password')) aria-describedby="password-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-900">Confirmar nueva contraseña</label>
            <input id="password_confirmation"
                   name="password_confirmation"
                   type="password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.users.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                Cancelar
            </a>
            <button type="submit"
                    class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                Actualizar usuario
            </button>
        </div>
    </form>
</section>
@endsection
