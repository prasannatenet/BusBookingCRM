<?php

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL', env('SUPER_ADMIN_EMAIL', 'admin@busbooking.com')),
        'password' => env('ADMIN_PASSWORD', env('SUPER_ADMIN_PASSWORD')),
    ],
];
