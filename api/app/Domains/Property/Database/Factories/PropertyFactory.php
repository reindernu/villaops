<?php

declare(strict_types=1);

namespace App\Domains\Property\Database\Factories;

use App\Domains\Identity\Models\Account;
use App\Domains\Property\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $name = fake()->company().' Villa';

        return [
            'account_id' => Account::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'timezone' => 'Asia/Makassar',
            'base_currency' => 'IDR',
            'pb1_rate_bp' => 0,
            'float_minor' => 0,
            'income_vat_bp' => 1100,
            'payment_fee_bp' => 230,
            'payment_fee_tolerance_minor' => 1000,
            'booking_com_hotel_id' => null,
        ];
    }
}
