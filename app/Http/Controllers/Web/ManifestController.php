<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Sirve los assets PWA est\u00e1ticos:
 *  - GET /manifest.json  (Web App Manifest)
 *  - GET /sw.js          (Service Worker)
 *
 * Se sirven desde el root (no /api/*) para que el browser los
 * reconozca con el scope correcto.
 */
class ManifestController extends Controller
{
    public function manifest(Request $request): \Illuminate\Http\JsonResponse
    {
        $manifest = [
            'name' => config('app.name', 'AgendaYa') . ' \u2014 Reservas en l\u00ednea',
            'short_name' => 'AgendaYa',
            'description' => 'Reserva citas en peluquer\u00edas, cl\u00ednicas, talleres, spas y m\u00e1s.',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'theme_color' => '#00E5A0',
            'background_color' => '#080E1C',
            'lang' => 'es-MX',
            'dir' => 'ltr',
            'categories' => ['business', 'lifestyle', 'productivity'],
            'icons' => [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Mis citas',
                    'url' => '/mis-citas',
                    'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Negocios',
                    'url' => '/negocios',
                    'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Mi cuenta',
                    'url' => '/mi-cuenta',
                    'icons' => [['src' => '/icons/icon-192.png', 'sizes' => '192x192']],
                ],
            ],
            'categories' => ['business', 'lifestyle'],
            'prefer_related_applications' => false,
        ];

        return response()
            ->json($manifest, 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Content-Type', 'application/manifest+json')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function serviceWorker(Request $request): Response
    {
        $sw = $this->buildServiceWorkerScript();

        return response($sw, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    private function buildServiceWorkerScript(): string
    {
        $cacheName = 'agendaya-v1';
        $precache = [
            '/',
            '/negocios',
            '/disponibilidad',
            '/manifest.json',
            '/offline',
        ];

        $precacheJson = json_encode($precache);

        return <<<JS
const CACHE_NAME = '{$cacheName}';
const PRECACHE_URLS = {$precacheJson};

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => Promise.all(
            cacheNames.filter((name) => name !== CACHE_NAME).map((name) => caches.delete(name))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') return;
    if (!request.url.startsWith(self.location.origin)) return;

    const url = new URL(request.url);

    // API: network-first con fallback a cache
    if (url.pathname.startsWith('/api/')) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    return response;
                })
                .catch(() => caches.match(request).then((cached) => cached || new Response(JSON.stringify({error: 'offline'}), { status: 503, headers: { 'Content-Type': 'application/json' } })))
        );
        return;
    }

    // Navegaci\u00f3n: network-first con fallback offline
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    return response;
                })
                .catch(() => caches.match(request).then((cached) => cached || caches.match('/offline')))
        );
        return;
    }

    // Assets est\u00e1ticos: cache-first
    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) return cached;
            return fetch(request).then((response) => {
                if (response.ok) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                }
                return response;
            });
        })
    );
});
JS;
    }
}
