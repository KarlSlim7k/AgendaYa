@extends('layouts.public', ['title' => 'Sin conexión - AgendaYa'])

@section('content')
<div class="dot-grid flex min-h-[70vh] flex-col items-center justify-center px-4 py-20 text-center">
    <div class="flex h-16 w-16 items-center justify-center rounded-full border-2 border-ink bg-paper">
        <svg class="h-8 w-8 text-terracotta" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" viewBox="0 0 24 24">
            <path d="M18.364 5.636a9 9 0 010 12.728M5.636 18.364a9 9 0 010-12.728M12 9v2m0 4h.01"/>
        </svg>
    </div>
    <h1 class="mt-6 font-display text-2xl text-ink">Sin conexión a internet</h1>
    <p class="mt-2 max-w-sm text-ink-soft">
        No pudimos cargar esta página. Verifica tu conexión e intenta nuevamente.
    </p>
    <button onclick="window.location.reload()" class="mt-6 rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-paper transition hover:bg-terracotta-dark">
        Reintentar
    </button>
    <a href="/" class="mt-3 text-sm text-ink-soft underline decoration-terracotta/40 underline-offset-4 hover:text-terracotta-dark">Volver al inicio</a>
</div>
@endsection
