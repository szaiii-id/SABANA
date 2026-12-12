<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sabana Center Configuration
    |--------------------------------------------------------------------------
    |
    | Prefix untuk rute internal pegawai. Menggunakan config() memungkinkan
    | aplikasi tetap berjalan normal saat menjalankan config:cache.
    |
    */
    'portal_prefix' => env('PORTAL_INTERNAL_PREFIX', 'sabana-center-default'),

    // Admin MFA (TOTP). When true (default), password login only issues a
    // short-lived mfa-challenge token; a full admin token requires the
    // second factor. Set ADMIN_MFA_REQUIRED=false only as a temporary
    // operational kill-switch during rollout.
    'admin_mfa_required' => filter_var(env('ADMIN_MFA_REQUIRED', true), FILTER_VALIDATE_BOOLEAN),
    'rate_limit' => [
        'max_attempts' => (int) env('ADMIN_RATE_LIMIT_MAX', 3),
        'decay_minutes' => (int) env('ADMIN_RATE_LIMIT_DECAY', 5),
    ],

    'smart' => [
        'thresholds' => [
            'highly_recommended' => 0.70,
            'recommended' => 0.50,
            'considered' => 0.30,
        ],
    ],
];
