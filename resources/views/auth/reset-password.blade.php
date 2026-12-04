@extends('layouts.app')

@section('title', 'Restablecer contraseña · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-reset" class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-8 shadow-xs">
    <h1 id="titulo-reset" class="text-2xl font-bold text-slate-900">Nueva contraseña</h1>
    <p class="mt-1 text-sm text-slate-600">
        Define una contraseña segura de al menos 8 caracteres.
    </p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-medium text-slate-900">
                Correo electrónico
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email', $email) }}"
                   required
                   autocomplete="email"
                   aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                   @if ($errors->has('email')) aria-describedby="email-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-900">
                Nueva contraseña
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="new-password"
                   aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                   @if ($errors->has('password')) aria-describedby="password-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-900">
                Confirmar nueva contraseña
            </label>
            <input id="password_confirmation"
                   name="password_confirmation"
                   type="password"
                   required
                   autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Guardar nueva contraseña
        </button>
    </form>
</section>
@endsection
