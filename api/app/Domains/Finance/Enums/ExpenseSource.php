<?php

declare(strict_types=1);

namespace App\Domains\Finance\Enums;

enum ExpenseSource: string
{
    case Manual = 'manual';
    case Preset = 'preset';
    case Recurring = 'recurring';
    case ReceiptAi = 'receipt_ai';
}
