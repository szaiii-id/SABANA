<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'elasticsearch' => [
        'host' => env('ELASTICSEARCH_HOST', 'http://sabana_search:9200'),
        'username' => env('ELASTICSEARCH_USERNAME', 'elastic'),
        'password' => env('ELASTICSEARCH_PASSWORD'),
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'admin_number' => env('ADMIN_WA_NUMBER'),
        // Single allowlisted recipient for real sends outside production
        // (manual local OTP checks). Empty = suppress everything locally.
        'test_target' => env('FONNTE_TEST_TARGET'),
    ],

    'ocr' => [
        'url' => env('OCR_SERVICE_URL', 'http://sabana_ocr:5001'),
        'internal_token' => env('INTERNAL_API_TOKEN', 'sabana-local-token'),
    ],
    'nlp' => [
        'url' => env('NLP_SERVICE_URL', 'http://sabana_nlp:5002'),
        'internal_token' => env('INTERNAL_API_TOKEN', 'sabana-local-token'),
    ],
];
