<?php

declare(strict_types=1);

namespace App\Domains\Booking\Services\Readers;

use App\Domains\Booking\DataTransferObjects\StatementRow;
use App\Domains\Booking\Enums\BookingStatus;
use Illuminate\Support\Carbon;
use League\Csv\Reader;
use League\Csv\UnavailableStream;

class BookingComStatementReader implements StatementReader
{
    private const NOT_INVOICED = '(not invoiced)';

    private const REQUIRED_COLUMNS = [
        'Booking number',
        'Invoice number',
        'Booked on',
        'Check-in',
        'Check-out',
        'Status',
        'Currency',
        'Hotel id',
        'Final amount',
        'Commission amount',
        'Payment fee',
    ];

    /**
     * @return StatementRow[]
     *
     * @throws UnavailableStream|\InvalidArgumentException
     */
    public function read(string $path): array
    {
        $csv = Reader::from($path);
        $csv->setHeaderOffset(0);

        $headers = $csv->getHeader();
        foreach (self::REQUIRED_COLUMNS as $required) {
            if (! in_array($required, $headers, true)) {
                throw new \InvalidArgumentException("Missing required column: {$required}");
            }
        }

        $hasGuestName = in_array('Guest name', $headers, true);

        $rows = [];
        foreach ($csv->getRecords() as $record) {
            try {
                $rows[] = $this->parseRecord($record, $hasGuestName);
            } catch (\Exception $e) {
                $rows[] = $this->buildBlockedRow($record, $e->getMessage());
            }
        }

        return $rows;
    }

    /** @param array<string, string> $record */
    private function parseRecord(array $record, bool $hasGuestName): StatementRow
    {
        $invoiceRaw = trim($record['Invoice number']);
        $invoiceNumber = ($invoiceRaw === '' || $invoiceRaw === self::NOT_INVOICED) ? null : $invoiceRaw;

        $feeRaw = trim($record['Payment fee']);
        $paymentFeeMinor = ($feeRaw === '') ? null : $this->parseMinor($feeRaw);

        $statusRaw = strtolower(trim($record['Status']));
        $status = match ($statusRaw) {
            'ok' => BookingStatus::Ok,
            'cancelled' => BookingStatus::Cancelled,
            default => throw new \InvalidArgumentException("Unknown status: {$record['Status']}"),
        };

        return new StatementRow(
            bookingNumber: trim($record['Booking number']),
            invoiceNumber: $invoiceNumber,
            bookedOn: Carbon::parse(trim($record['Booked on'])),
            checkIn: Carbon::parse(trim($record['Check-in'])),
            checkOut: Carbon::parse(trim($record['Check-out'])),
            status: $status,
            currency: trim($record['Currency']),
            hotelId: trim($record['Hotel id']),
            originalMinor: $this->parseMinor($record['Original amount'] ?? '0'),
            finalMinor: $this->parseMinor($record['Final amount']),
            commissionMinor: $this->parseMinor($record['Commission amount']),
            paymentFeeMinor: $paymentFeeMinor,
            guestName: $hasGuestName ? (trim($record['Guest name']) ?: null) : null,
        );
    }

    /** @param array<string, string> $record */
    private function buildBlockedRow(array $record, string $reason): StatementRow
    {
        return new StatementRow(
            bookingNumber: trim($record['Booking number'] ?? ''),
            invoiceNumber: null,
            bookedOn: now(),
            checkIn: now(),
            checkOut: now(),
            status: BookingStatus::Ok,
            currency: trim($record['Currency'] ?? ''),
            hotelId: trim($record['Hotel id'] ?? ''),
            originalMinor: 0,
            finalMinor: 0,
            commissionMinor: 0,
            paymentFeeMinor: null,
            guestName: null,
            blockReason: $reason,
        );
    }

    private function parseMinor(string $value): int
    {
        $cleaned = trim($value);
        if ($cleaned === '') {
            return 0;
        }

        return (int) round((float) $cleaned);
    }
}
