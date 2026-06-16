<?php

declare(strict_types=1);

return [

    'provider' => env('ENGAGE_PROVIDER', 'brevo'),

    'environment' => env('ENGAGE_ENVIRONMENT'),

    'queue' => true,

    'track_events' => true,

    'sync_contacts' => true,

    'templates' => [

    ],

    'lists' => [

    ],

    'mautic' => [
        'base_url' => env('MAUTIC_BASE_URL'),
        'username' => env('MAUTIC_USERNAME'),
        'password' => env('MAUTIC_PASSWORD'),
    ],

];
