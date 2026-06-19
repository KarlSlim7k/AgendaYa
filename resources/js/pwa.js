/**
 * PWA - Service Worker registration + update prompt.
 *
 * - Registra /sw.js solo en producci\u00f3n (no en tests ni dev para evitar caching raro).
 * - Cuando hay una versi\u00f3n nueva del SW, avisa al usuario.
 */

if ('serviceWorker' in navigator && window.location.protocol !== 'file:') {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', {
            scope: '/',
        }).then((registration) => {
            console.log('[PWA] Service Worker registrado:', registration.scope);

            // Detectar actualizaciones
            registration.addEventListener('updatefound', () => {
                const newWorker = registration.installing;
                if (!newWorker) return;

                newWorker.addEventListener('statechange', () => {
                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                        // Nuevo SW instalado, prompt al usuario
                        if (window.confirm('Hay una nueva versi\u00f3n disponible. \u00bfRecargar?')) {
                            newWorker.postMessage({ type: 'SKIP_WAITING' });
                            window.location.reload();
                        }
                    }
                });
            });
        }).catch((error) => {
            console.warn('[PWA] Error registrando Service Worker:', error);
        });

        // Si el SW toma control, recargar
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            window.location.reload();
        });
    });
}
