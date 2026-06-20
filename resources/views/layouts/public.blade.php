<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,300..900;1,300..900&family=Schibsted+Grotesk:wght@400..700&display=swap" rel="stylesheet">
    @include('partials.vite-assets')
    @livewireStyles
    @stack('head')
    @include('layouts.partials.pwa-meta')
    <style>
        .dot-grid {
            background-image: radial-gradient(circle, rgba(27, 32, 48, 0.14) 1px, transparent 1px);
            background-size: 22px 22px;
        }
        .dot-grid-dark {
            background-image: radial-gradient(circle, rgba(244, 238, 225, 0.12) 1px, transparent 1px);
            background-size: 22px 22px;
        }
    </style>
</head>
<body class="bg-paper font-body text-ink antialiased">
    <div class="min-h-screen">
        @livewire('PublicNav')

        {{-- Main Content --}}
        <main>
            @yield('content')
        </main>

        {{-- Footer --}}
        <footer class="border-t-2 border-dashed border-ink/20 bg-paper-dark py-6 text-center text-xs text-ink-soft">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }} — Hecho en México.</p>
            <p class="mt-2 flex items-center justify-center gap-4">
                <a href="{{ route('legal.privacy') }}" class="hover:text-terracotta-dark">Privacidad</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-terracotta-dark">Términos</a>
            </p>
        </footer>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
