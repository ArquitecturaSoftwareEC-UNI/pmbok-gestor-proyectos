@extends('layouts.app')

@section('title', 'Recuperar contraseña · Gestor de Proyectos PMBOK')

@section('content')
<section aria-labelledby="titulo-recuperar" class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-8 shadow-xs">
    <h1 id="titulo-recuperar" class="text-2xl font-bold text-slate-900">Recuperar contraseña</h1>
    <p class="mt-1 text-sm text-slate-600">
        Ingresa tu correo electrónico y te enviaremos un enlace para definir una nueva contraseña.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" novalidate>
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

        <button type="submit"
                class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            Enviar enlace de recuperación
        </button>

        <p class="text-center text-sm text-slate-600">
            <a href="{{ route('login') }}" class="font-medium text-blue-700 hover:underline">
                Volver a iniciar sesión
            </a>
        </p>
    </form>
</section>
@endsection
