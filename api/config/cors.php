<?php

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'https://localhost', // the Android app: Capacitor serves it from here, on the phone itself
        'http://localhost:5173', // Vite, during development
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    // How long an app may remember the answer, so it doesn't have to ask before every request.
    'max_age' => 3600,

    // Logins use tokens, not cookies.
    'supports_credentials' => false,

];
