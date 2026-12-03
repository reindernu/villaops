<?php

declare(strict_types=1);

namespace App\Domains\Shared\Database\Seeders;

use App\Domains\Shared\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['code' => 'IDR', 'name' => 'Indonesian Rupiah', 'exponent' => 0],
            ['code' => 'USD', 'name' => 'United States Dollar', 'exponent' => 2],
        ];

        foreach ($currencies as $currency) {
            Currency::firstOrCreate(['code' => $currency['code']], $currency);
        }
    }
}
