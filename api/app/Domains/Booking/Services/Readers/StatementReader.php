<?php

declare(strict_types=1);

namespace App\Domains\Booking\Services\Readers;

use App\Domains\Booking\DataTransferObjects\StatementRow;

interface StatementReader
{
    /** @return StatementRow[] */
    public function read(string $path): array;
}
