<?php

return [
    /*
    | Web Push (VAPID). Generate once with `php artisan workspace:vapid-keys` and put the
    | three values in .env. Never commit them.
    */
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@deltainitiatives.com'),
        'public' => env('VAPID_PUBLIC_KEY'),
        'private' => env('VAPID_PRIVATE_KEY'),
    ],

    'attachment_max_kb' => 10240,
];
