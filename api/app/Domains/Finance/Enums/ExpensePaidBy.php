<?php

declare(strict_types=1);

namespace App\Domains\Finance\Enums;

enum ExpensePaidBy: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case CashFloat = 'cash_float';
    case Staff = 'staff';
}
