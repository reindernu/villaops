<?php

declare(strict_types=1);

namespace App\Domains\Identity\Enums;

enum Role: string
{
    case Superuser = 'superuser';
    case Manager = 'manager';
    case Staff = 'staff';
    case Owner = 'owner';
}
