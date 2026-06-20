<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Configura CORS para la API consumida por la app móvil (Flutter) y, en
    | desarrollo, por el frontend web. Los orígenes permitidos se controlan vía
    | la variable de entorno CORS_ALLOWED_ORIGINS (lista separada por comas).
    | En producción NO usar '*': lista los dominios reales.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(
        explode(',', env('CORS_ALLOWED_ORIGINS', '*'))
    ),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // La app móvil usa tokens Bearer (Sanctum personal access tokens), no cookies,
    // por lo que no se requieren credenciales por defecto. Activar solo si el
    // frontend web pasa a usar sesiones Sanctum SPA con cookies.
    'supports_credentials' => env('CORS_SUPPORTS_CREDENTIALS', false),

];
