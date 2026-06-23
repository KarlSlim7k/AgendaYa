<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'tenant.isolation' => \App\Http\Middleware\TenantIsolation::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Manejar errores de conexión a base de datos
        $exceptions->render(function (\PDOException $e, $request) {
            if (str_contains($e->getMessage(), 'Access denied') || str_contains($e->getMessage(), 'SQLSTATE[28000]')) {
                \Illuminate\Support\Facades\Log::error('Error de conexión a base de datos', [
                    'error_code' => $e->getCode(),
                    'sql_state' => $e->errorInfo[0] ?? 'unknown',
                    'request_uri' => $request->getRequestUri(),
                    'request_method' => $request->getMethod(),
                ]);
            }

            // Re-lanzar la excepción para que Laravel la maneje normalmente
            throw $e;
        });

        // Manejar error de Vite manifest no encontrado: error explícito, no
        // enmascarar con un manifest falso (assets rotos servidos como "ok").
        // El manifest real se genera con `npm run build` y se sube por FTP
        // (docs/NEUBOX_FTP_DEPLOY_GUIDE.md) — si falta, es un deploy incompleto.
        // Se deja que Laravel renderice su página de error normal (en producción,
        // con APP_DEBUG=false, ya es genérica) — el log de arriba tiene el detalle.
        $exceptions->render(function (\Illuminate\Foundation\ViteManifestNotFoundException $e, $request) {
            \Illuminate\Support\Facades\Log::error('Vite manifest no encontrado: ejecutar npm run build y subir public/build por FTP', [
                'manifest_path' => public_path('build/manifest.json'),
                'request_uri' => $request->getRequestUri(),
            ]);

            throw $e;
        });
    })->create();

// Resolver el public path segun el entorno real:
// - Neubox split deploy: /home/USER/public_html
// - Laravel convencional:  /ruta/proyecto/public
$configuredPublicPath = $_ENV['APP_PUBLIC_PATH']
    ?? $_SERVER['APP_PUBLIC_PATH']
    ?? getenv('APP_PUBLIC_PATH')
    ?: null;

$defaultPublicPath = dirname(__DIR__) . '/public';
$priorityPublicPathCandidates = [];
$publicPathCandidates = [];

if (is_string($configuredPublicPath) && trim($configuredPublicPath) !== '') {
    $configuredPublicPath = trim($configuredPublicPath);
    $priorityPublicPathCandidates[] = str_starts_with($configuredPublicPath, DIRECTORY_SEPARATOR)
        ? $configuredPublicPath
        : dirname(__DIR__) . '/' . ltrim($configuredPublicPath, '/');
}

$scriptFilename = $_SERVER['SCRIPT_FILENAME'] ?? null;
if (is_string($scriptFilename) && basename($scriptFilename) === 'index.php') {
    $priorityPublicPathCandidates[] = dirname($scriptFilename);
}

$documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
if (is_string($documentRoot) && trim($documentRoot) !== '') {
    $priorityPublicPathCandidates[] = rtrim($documentRoot, DIRECTORY_SEPARATOR);
}

$publicPathCandidates = array_values(array_unique(array_merge(
    $priorityPublicPathCandidates,
    $publicPathCandidates,
    [
        dirname(__DIR__, 2) . '/public_html',
        $defaultPublicPath,
    ]
)));

$resolvedPublicPath = null;

foreach ($priorityPublicPathCandidates as $candidate) {
    if (is_dir($candidate)) {
        $resolvedPublicPath = $candidate;
        break;
    }
}

if ($resolvedPublicPath === null) {
    foreach ($publicPathCandidates as $candidate) {
        if (is_file($candidate . '/build/manifest.json')) {
            $resolvedPublicPath = $candidate;
            break;
        }
    }
}

if ($resolvedPublicPath === null) {
    foreach ($publicPathCandidates as $candidate) {
        if (is_dir($candidate . '/build') && is_file($candidate . '/index.php')) {
            $resolvedPublicPath = $candidate;
            break;
        }
    }
}

if ($resolvedPublicPath === null) {
    foreach ($publicPathCandidates as $candidate) {
        if (is_dir($candidate)) {
            $resolvedPublicPath = $candidate;
            break;
        }
    }
}

$app->usePublicPath($resolvedPublicPath ?? $defaultPublicPath);

return $app;
