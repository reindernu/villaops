<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Finance\Database\Seeders\FinanceSeeder;
use App\Domains\Identity\Database\Seeders\RoleSeeder;
use App\Domains\Shared\Database\Seeders\CurrencySeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CurrencySeeder::class,
            RoleSeeder::class,
            AgapanthusSeeder::class,
            FinanceSeeder::class,
        ]);
    }
}
