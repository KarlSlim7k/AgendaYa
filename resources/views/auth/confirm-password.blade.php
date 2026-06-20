@extends('layouts.auth-marketing')

@section('auth_title', 'Confirmar contraseña | AgendaYa')
@section('tag', 'Área segura')
@section('title', 'Confirma tu contraseña')
@section('subtitle', 'Esta es un área protegida de AgendaYa. Confirma tu contraseña antes de continuar.')

@section('aside_title', 'Doble verificación, mayor seguridad')
@section('aside_text', 'Protegemos las acciones sensibles de tu cuenta con una confirmación adicional.')
@section('aside_points')
    <li>Protección extra para cambios de cuenta.</li>
    <li>Tus datos de negocio permanecen seguros.</li>
    <li>Solo te lo pedimos en momentos clave.</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form" novalidate>
        @csrf

        <div class="field">
            <label for="password">Contraseña</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autofocus
                autocomplete="current-password"
                placeholder="Tu contraseña"
            >
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary">Confirmar</button>
    </form>
@endsection
