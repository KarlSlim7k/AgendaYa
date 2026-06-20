@extends('layouts.auth-marketing')

@section('auth_title', 'Restablecer contraseña | AgendaYa')
@section('tag', 'Nueva contraseña')
@section('title', 'Crea tu nueva contraseña')
@section('subtitle', 'Elige una contraseña segura para volver a acceder a tu cuenta de AgendaYa.')

@section('aside_title', 'Último paso para recuperar tu acceso')
@section('aside_text', 'Una vez que confirmes tu nueva contraseña, podrás iniciar sesión de inmediato.')
@section('aside_points')
    <li>Usa al menos 8 caracteres.</li>
    <li>Combina letras, números y símbolos.</li>
    <li>Evita reutilizar contraseñas anteriores.</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('password.store') }}" class="auth-form" novalidate>
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="field">
            <label for="email">Correo electrónico</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $request->email) }}"
                required
                autofocus
                autocomplete="username"
                placeholder="tu@negocio.com"
            >
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Nueva contraseña</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Mínimo 8 caracteres"
            >
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmar contraseña</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Repite tu contraseña"
            >
            @error('password_confirmation')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary">Restablecer contraseña</button>
    </form>
@endsection
