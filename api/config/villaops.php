<?php

declare(strict_types=1);

return [
    'account_name' => env('VILLAOPS_ACCOUNT_NAME'),
    'property_name' => env('VILLAOPS_PROPERTY_NAME'),

    'superuser' => [
        'name' => env('VILLAOPS_SUPERUSER_NAME'),
        'email' => env('VILLAOPS_SUPERUSER_EMAIL'),
        'password' => env('VILLAOPS_SUPERUSER_PASSWORD'),
    ],

    'manager' => [
        'name' => env('VILLAOPS_MANAGER_NAME'),
        'email' => env('VILLAOPS_MANAGER_EMAIL'),
        'password' => env('VILLAOPS_MANAGER_PASSWORD'),
    ],

    'staff' => [
        'name' => env('VILLAOPS_STAFF_NAME'),
        'email' => env('VILLAOPS_STAFF_EMAIL'),
        'password' => env('VILLAOPS_STAFF_PASSWORD'),
    ],

    'owner' => [
        'name' => env('VILLAOPS_OWNER_NAME'),
        'email' => env('VILLAOPS_OWNER_EMAIL'),
        'password' => env('VILLAOPS_OWNER_PASSWORD'),
    ],
];
