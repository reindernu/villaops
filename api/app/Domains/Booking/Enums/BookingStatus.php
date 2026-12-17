<?php

declare(strict_types=1);

namespace App\Domains\Booking\Enums;

enum BookingStatus: string
{
    case Ok = 'ok';
    case Cancelled = 'cancelled';
}
