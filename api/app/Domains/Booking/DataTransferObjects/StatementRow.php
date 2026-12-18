<?php

declare(strict_types=1);

namespace App\Domains\Booking\DataTransferObjects;

use App\Domains\Booking\Enums\BookingStatus;
use Illuminate\Support\Carbon;

final readonly class StatementRow
{
    public function __construct(
        public string $bookingNumber,
        public ?string $invoiceNumber,
        public Carbon $bookedOn,
        public Carbon $checkIn,
        public Carbon $checkOut,
        public BookingStatus $status,
        public string $currency,
        public string $hotelId,
        public int $originalMinor,
        public int $finalMinor,
        public int $commissionMinor,
        public ?int $paymentFeeMinor,
        public ?string $guestName,
        public ?string $blockReason = null,
    ) {}
}
