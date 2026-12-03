<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Policy', '../app/Domains/Identity/Tests', '../app/Domains/Property/Tests');

pest()->extend(TestCase::class)
    ->in('Arch');
