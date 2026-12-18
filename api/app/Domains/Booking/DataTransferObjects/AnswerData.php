<?php

declare(strict_types=1);

namespace App\Domains\Booking\DataTransferObjects;

use App\Domains\Booking\Enums\OutsideReceiver;

final readonly class AnswerData
{
    public function __construct(
        public string $bookingNumber,
        public OutsideReceiver $receivedBy,
        public ?int $amount,
    ) {}
}
