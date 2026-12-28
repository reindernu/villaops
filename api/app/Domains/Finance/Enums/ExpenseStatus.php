<?php

declare(strict_types=1);

namespace App\Domains\Finance\Enums;

enum ExpenseStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
}
