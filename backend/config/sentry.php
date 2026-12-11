<?php

return [
    // Only active when a DSN is configured; empty by default so local/CI
    // runs never phone home. SENTRY_LARABACK_DSN is the legacy (typo'd)
    // name kept as a fallback so existing deployments keep working.
    'dsn' => env('SENTRY_LARAVEL_DSN', env('SENTRY_LARABACK_DSN')),

    // Environment falls back to APP_ENV.
    'environment' => env('SENTRY_ENVIRONMENT', env('APP_ENV')),

    'release' => env('SENTRY_RELEASE'),

    // Performance monitoring stays opt-in and sampled low.
    'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0.0),

    'profiles_sample_rate' => (float) env('SENTRY_PROFILES_SAMPLE_RATE', 0.0),

    // Do not ship request bodies, cookies, or user PII to Sentry.
    'send_default_pii' => false,

    'integrations' => [],
];
