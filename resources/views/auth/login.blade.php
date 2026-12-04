@extends('layouts.app')

@section('title', 'Iniciar sesión · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-login" class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-8 shadow-xs">
    <h1 id="titulo-login" class="text-2xl font-bold text-slate-900">Iniciar sesión</h1>
    <p class="mt-1 text-sm text-slate-600">
        Accede con tu correo institucional y contraseña.
    </p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-900">
                Correo electrónico
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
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
                Contraseña
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="current-password"
                   aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                   @if ($errors->has('password')) aria-describedby="password-error" @endif
                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:outline-2 focus:outline-offset-1 focus:outline-blue-700">
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700">
                Mantener sesión iniciada
            </label>

            <a href="{{ route('password.request') }}"
               class="text-sm font-medium text-blue-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Iniciar sesión
        </button>
    </form>
</section>
@endsection
