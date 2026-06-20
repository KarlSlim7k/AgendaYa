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
        // Forzar respuestas JSON para toda la API, sin importar el header Accept del cliente
        $exceptions->shouldRenderJsonWhen(
            fn ($request, \Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // Modelo no encontrado (route-model binding o findOrFail) → 404 JSON limpio,
        // nunca un stack trace
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Recurso no encontrado',
                    'code' => 'NOT_FOUND',
                ], 404);
            }
        });

        // #region agent log
        // Manejar errores de conexión a base de datos
        $exceptions->render(function (\PDOException $e, $request) {
            // Logging detallado para errores de BD
            if (str_contains($e->getMessage(), 'Access denied') || str_contains($e->getMessage(), 'SQLSTATE[28000]')) {
                \Illuminate\Support\Facades\Log::error('Database Connection Error', [
                    'sessionId' => 'debug-session',
                    'runId' => 'exception-handler',
                    'hypothesisId' => 'E',
                    'location' => 'bootstrap/app.php::withExceptions',
                    'message' => 'Error de conexión a base de datos',
                    'data' => [
                        'exception_message' => $e->getMessage(),
                        'error_code' => $e->getCode(),
                        'sql_state' => $e->errorInfo[0] ?? 'unknown',
                        'driver_code' => $e->errorInfo[1] ?? 'unknown',
                        'driver_message' => $e->errorInfo[2] ?? 'unknown',
                        'db_config' => [
                            'host' => config('database.connections.mysql.host'),
                            'port' => config('database.connections.mysql.port'),
                            'database' => config('database.connections.mysql.database'),
                            'username' => config('database.connections.mysql.username'),
                            'password_set' => !empty(config('database.connections.mysql.password')),
                        ],
                        'request_uri' => $request->getRequestUri(),
                        'request_method' => $request->getMethod(),
                    ],
                    'timestamp' => now()->timestamp * 1000,
                ]);
            }
            
            // Re-lanzar la excepción para que Laravel la maneje normalmente
            throw $e;
        });

        // Manejar error de Vite manifest no encontrado
        $exceptions->render(function (\Illuminate\Foundation\ViteManifestNotFoundException $e, $request) {
            // Logging detallado para debug
            \Illuminate\Support\Facades\Log::error('Vite Manifest Not Found', [
                'sessionId' => 'debug-session',
                'runId' => 'exception-handler',
                'hypothesisId' => 'B',
                'location' => 'bootstrap/app.php::withExceptions',
                'message' => 'ViteManifestNotFoundException capturada',
                'data' => [
                    'exception_message' => $e->getMessage(),
                    'public_path' => public_path(),
                    'build_dir' => 'build',
                    'manifest_path' => public_path('build/manifest.json'),
                    'manifest_exists' => file_exists(public_path('build/manifest.json')),
                    'public_dir_exists' => is_dir(public_path()),
                    'build_dir_exists' => is_dir(public_path('build')),
                    'public_dir_writable' => is_writable(public_path()),
                    'build_dir_writable' => is_writable(public_path('build')),
                    'request_uri' => $request->getRequestUri(),
                    'request_method' => $request->getMethod(),
                ],
                'timestamp' => now()->timestamp * 1000,
            ]);

            // En producción, retornar una respuesta más amigable
            if (app()->environment('production')) {
                // Crear un manifest.json mínimo si no existe
                $manifestPath = public_path('build/manifest.json');
                $buildDir = public_path('build');
                
                if (!is_dir($buildDir)) {
                    @mkdir($buildDir, 0755, true);
                }
                
                if (!file_exists($manifestPath)) {
                    // Crear manifest mínimo temporal
                    $minimalManifest = json_encode([
                        'resources/css/app.css' => [
                            'file' => 'assets/app.css',
                            'src' => 'resources/css/app.css',
                            'isEntry' => true,
                        ],
                        'resources/js/app.js' => [
                            'file' => 'assets/app.js',
                            'src' => 'resources/js/app.js',
                            'isEntry' => true,
                        ],
                    ], JSON_PRETTY_PRINT);
                    
                    @file_put_contents($manifestPath, $minimalManifest);
                    
                    \Illuminate\Support\Facades\Log::info('Vite Debug - Manifest temporal creado', [
                        'sessionId' => 'debug-session',
                        'runId' => 'exception-handler',
                        'hypothesisId' => 'B',
                        'location' => 'bootstrap/app.php::withExceptions',
                        'message' => 'Manifest temporal creado',
                        'data' => [
                            'manifest_path' => $manifestPath,
                            'manifest_created' => file_exists($manifestPath),
                        ],
                        'timestamp' => now()->timestamp * 1000,
                    ]);
                    
                    // Reintentar renderizar la vista
                    try {
                        return redirect()->back();
                    } catch (\Exception $retryException) {
                        // Si falla el redirect, mostrar página de error
                        return response()->view('errors.500', [
                            'message' => 'Error al cargar recursos. Por favor, ejecute "npm run build" en el servidor.',
                        ], 500);
                    }
                }
            }
            
            // Re-lanzar la excepción para que Laravel la maneje normalmente
            throw $e;
        });
        // #endregion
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
