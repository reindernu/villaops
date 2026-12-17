<?php

declare(strict_types=1);

namespace App\Domains\Booking\Database\Factories;

use App\Domains\Booking\Enums\BookingKind;
use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Identity\Models\Account;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $checkIn = fake()->dateTimeBetween('-6 months', '-1 month');
        $checkOut = (clone $checkIn)->modify('+'.fake()->numberBetween(1, 14).' days');

        return [
            'account_id' => Account::factory(),
            'property_id' => Property::factory(),
            'kind' => BookingKind::ShortStay,
            'status' => BookingStatus::Ok,
            'source' => BookingSource::BookingCom,
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkOut->format('Y-m-d'),
            'guest_name' => null,
            'ota_reservation_number' => (string) fake()->unique()->numberBetween(1000000000, 9999999999),
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['status' => BookingStatus::Cancelled]);
    }
}
