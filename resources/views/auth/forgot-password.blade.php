@extends('layouts.auth-marketing')

@section('auth_title', 'Recuperar contraseña | AgendaYa')
@section('tag', 'Recuperación de acceso')
@section('title', '¿Olvidaste tu contraseña?')
@section('subtitle', 'Ingresa tu correo y te enviaremos un enlace para crear una nueva contraseña.')

@section('nav_action')
    <a href="{{ route('login') }}" class="btn-ghost">Iniciar sesión</a>
@endsection

@section('aside_title', 'Tu cuenta, siempre segura')
@section('aside_text', 'Verificamos cada solicitud de cambio de contraseña para proteger tu negocio y tus datos.')
@section('aside_points')
    <li>Enlace de recuperación válido por tiempo limitado.</li>
    <li>Notificación inmediata a tu correo registrado.</li>
    <li>Tus datos de negocio permanecen protegidos.</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
        @csrf

        <div class="field">
            <label for="email">Correo electrónico</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="tu@negocio.com"
            >
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary">Enviar enlace de recuperación</button>
    </form>

    <p class="foot-note">
        ¿Recordaste tu contraseña?
        <a href="{{ route('login') }}">Inicia sesión aquí</a>
    </p>
@endsection
