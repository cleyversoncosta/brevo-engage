<?php

declare(strict_types=1);

return [

    'provider' => env('ENGAGE_PROVIDER', 'brevo'),

    'project' => env('ENGAGE_PROJECT'),

    'environment' => env('APP_ENV'),

    'queue' => true,

    'track_events' => true,

    'sync_contacts' => true,

    'templates' => [

    ],

    'lists' => [

    ],

];
