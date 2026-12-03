<?php

declare(strict_types=1);

namespace Tests;

use App\Domains\Identity\Database\Seeders\RoleSeeder;
use App\Domains\Shared\Database\Seeders\CurrencySeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app(CurrencySeeder::class)->run();
        app(RoleSeeder::class)->run();
    }
}
