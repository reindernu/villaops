<?php

declare(strict_types=1);

namespace App\Domains\Booking\Database\Factories;

use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Identity\Models\Account;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookingIncome> */
class BookingIncomeFactory extends Factory
{
    protected $model = BookingIncome::class;

    public function definition(): array
    {
        $final = fake()->numberBetween(500000, 10000000);
        $commission = (int) round($final * 0.15);
        $fee = (int) round($final * 0.023);

        return [
            'account_id' => Account::factory(),
            'property_id' => Property::factory(),
            'booking_id' => Booking::factory(),
            'invoice_number' => (string) fake()->numberBetween(1000000000, 9999999999),
            'currency' => 'IDR',
            'final_minor' => $final,
            'commission_minor' => $commission,
            'payment_fee_minor' => $fee,
            'outside_received_by' => null,
            'outside_amount_minor' => null,
            'closed_month' => null,
            'closed_net_minor' => null,
        ];
    }

    public function frozen(string $month, int $netMinor): static
    {
        return $this->state([
            'closed_month' => $month,
            'closed_net_minor' => $netMinor,
        ]);
    }
}
