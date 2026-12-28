<?php

declare(strict_types=1);

use App\Domains\Booking\Providers\BookingServiceProvider;
use App\Domains\Finance\Providers\FinanceServiceProvider;
use App\Domains\Identity\Providers\IdentityServiceProvider;
use App\Domains\Property\Providers\PropertyServiceProvider;
use App\Domains\Shared\Providers\SharedServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    IdentityServiceProvider::class,
    PropertyServiceProvider::class,
    BookingServiceProvider::class,
    FinanceServiceProvider::class,
];
