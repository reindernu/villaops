<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Domains', 'Feature', 'Policy', 'Golden');

pest()->extend(TestCase::class)
    ->in('Arch');
