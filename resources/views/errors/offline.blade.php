@extends('layouts.public', ['title' => 'Sin conexi\u00f3n - AgendaYa'])

@section('content')
<div class="mx-auto flex max-w-md flex-col items-center px-4 py-20 text-center">
    <svg class="mb-6 h-16 w-16 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728M5.636 18.364a9 9 0 010-12.728M12 9v2m0 4h.01"/>
    </svg>
    <h1 class="text-2xl font-bold text-white">Sin conexi&oacute;n a internet</h1>
    <p class="mt-2 text-slate-400">
        No pudimos cargar esta p&aacute;gina. Verifica tu conexi&oacute;n e intenta nuevamente.
    </p>
    <button onclick="window.location.reload()" class="mt-6 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
        Reintentar
    </button>
    <a href="/" class="mt-3 text-sm text-slate-500 hover:text-slate-300">Volver al inicio</a>
</div>
@endsection
