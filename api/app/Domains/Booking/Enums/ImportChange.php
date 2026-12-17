<?php

declare(strict_types=1);

namespace App\Domains\Booking\Enums;

enum ImportChange: string
{
    case Created = 'created';
    case Changed = 'changed';
    case Same = 'same';
    case Blocked = 'blocked';
}
