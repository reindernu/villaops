<?php

declare(strict_types=1);
use Illuminate\Foundation\Http\FormRequest;

arch('Shared domain has no outbound domain dependencies')
    ->expect('App\Domains\Shared')
    ->not->toUse(['App\Domains\Identity', 'App\Domains\Property']);

arch('Identity domain does not use Property domain')
    ->expect('App\Domains\Identity')
    ->not->toUse('App\Domains\Property');

arch('Domain Actions do not use Illuminate\Http or Illuminate\Auth')
    ->expect(['App\Domains\Shared\Actions', 'App\Domains\Identity\Actions'])
    ->not->toUse(['Illuminate\Http', 'Illuminate\Auth']);

arch('Controllers in Identity do not use DB facade')
    ->expect('App\Domains\Identity\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('Controllers in Property do not use DB facade')
    ->expect('App\Domains\Property\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('No FormRequest in any domain')
    ->expect('App\Domains')
    ->not->toExtend(FormRequest::class);

arch('No laravel-actions (D28)')
    ->expect('App')
    ->not->toUse('Lorisleiva\Actions');

arch('Strict types everywhere')
    ->expect('App')
    ->toUseStrictTypes();

arch('Queries never see HTTP')
    ->expect(['App\Domains\Identity\Queries', 'App\Domains\Property\Queries'])
    ->not->toUse(['Illuminate\Http', 'Illuminate\Support\Facades\Auth']);

arch('Booking domain never imports Finance domain')
    ->expect('App\Domains\Booking')
    ->not->toUse('App\Domains\Finance');
