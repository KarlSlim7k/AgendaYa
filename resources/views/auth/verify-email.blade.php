@extends('layouts.auth-marketing')

@section('auth_title', 'Verifica tu correo | AgendaYa')
@section('tag', 'Un último paso')
@section('title', 'Verifica tu correo electrónico')
@section('subtitle', '¡Gracias por registrarte! Antes de continuar, confirma tu correo dando clic en el enlace que te enviamos.')

@section('aside_title', 'Ya casi estás dentro')
@section('aside_text', 'Verificar tu correo nos ayuda a mantener tu cuenta y tus reservas seguras.')
@section('aside_points')
    <li>Revisa también tu carpeta de spam.</li>
    <li>El enlace expira por seguridad.</li>
    <li>¿No te llegó? Reenvíalo en un clic.</li>
@endsection

@section('content')
    <div class="form-meta" style="margin-top: 0; justify-content: flex-start; gap: 16px;">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn-primary" style="margin-top: 0;">Reenviar enlace de verificación</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-link" style="background: none; border: none; cursor: pointer; padding: 0;">Cerrar sesión</button>
        </form>
    </div>
@endsection
