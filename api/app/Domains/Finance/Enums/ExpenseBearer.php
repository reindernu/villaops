<?php

declare(strict_types=1);

namespace App\Domains\Finance\Enums;

enum ExpenseBearer: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Guest = 'guest';
}
