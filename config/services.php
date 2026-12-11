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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'revenue_integrations' => [
        'payment_management' => [
            'secret' => env('PAYMENT_INTEGRATION_SECRET'),
        ],
        'alumni_donation' => [
            'secret' => env('ALUMNI_DONATION_INTEGRATION_SECRET'),
        ],
    ],

    'school_event_integration' => [
        'secret' => env('SCHOOL_EVENT_INTEGRATION_SECRET'),
        'token' => env('SCHOOL_EVENT_INTEGRATION_TOKEN'),
        'webhook_url' => env('SCHOOL_EVENT_WEBHOOK_URL'),
        'max_attempts' => (int) env('SCHOOL_EVENT_WEBHOOK_MAX_ATTEMPTS', 5),
    ],

];


