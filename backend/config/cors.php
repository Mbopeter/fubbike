<?php

/**
 * Cross-Origin Resource Sharing (CORS) configuration.
 * `supports_credentials` is enabled so the decoupled Next.js frontend
 * can exchange Sanctum HTTP-only session and CSRF cookies securely.
 */
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_unique(array_filter(array_map(
        static function (string $origin): string {
            $trimmed = rtrim(trim($origin), '/');
            if ($trimmed === '') {
                return '';
            }
            if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
                return $trimmed;
            }
            // Render `fromService.property: host` returns bare service slug (`apextrail-web`).
            if (! str_contains($trimmed, '.') && ! str_starts_with($trimmed, 'localhost')) {
                return 'https://'.$trimmed.'.onrender.com';
            }

            return 'https://'.$trimmed;
        },
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('FRONTEND_URL', 'http://localhost:3000,http://127.0.0.1:3000')))
    )))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Origin',
        'X-Cart-Token',
        'X-Requested-With',
        'X-XSRF-TOKEN',
        'X-Request-Id',
    ],

    'exposed_headers' => [
        'X-Request-Id',
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
    ],

    'max_age' => 3600,

    'supports_credentials' => true,
];
