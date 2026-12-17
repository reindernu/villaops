<?php

declare(strict_types=1);

namespace App\Domains\Booking\Enums;

enum OutsideReceiver: string
{
    case Manager = 'manager';
    case Owner = 'owner';
    case Nobody = 'nobody';
}
