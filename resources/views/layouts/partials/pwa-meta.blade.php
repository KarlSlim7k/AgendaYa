{{--
    Partial: pwa-meta
    Incluye todos los tags PWA en <head>: manifest, theme-color,
    apple-touch-icons, y registra el service worker.
--}}
@once
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="#1B2030">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="AgendaYa">
<link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
<meta name="application-name" content="AgendaYa">
<meta name="mobile-web-app-capable" content="yes">
@endonce
@push('scripts')
@vite(['resources/js/pwa.js'])
@endpush
