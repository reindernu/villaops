<?php

declare(strict_types=1);

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

$fixture = __DIR__.'/fixtures/booking-com-statement.csv';

function makeManagerToken(Property $property): string
{
    $user = User::factory()->create(['account_id' => $property->account_id]);
    $user->assignRole(Role::Manager->value);
    $property->users()->attach($user->id, ['access' => PropertyAccess::Manage->value]);

    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

function makeViewToken(Property $property): string
{
    $user = User::factory()->create(['account_id' => $property->account_id]);
    $user->assignRole(Role::Staff->value);
    $property->users()->attach($user->id, ['access' => PropertyAccess::View->value]);

    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

function makeSuperuserToken(Property $property): string
{
    $user = User::factory()->create(['account_id' => $property->account_id]);
    $user->assignRole(Role::Superuser->value);

    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

function makeUnlinkedToken(Property $property): string
{
    $user = User::factory()->create(['account_id' => $property->account_id]);
    $user->assignRole(Role::Manager->value);

    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

function makeOtherAccountToken(): string
{
    $user = User::factory()->create();
    $user->assignRole(Role::Manager->value);

    return $user->createToken('test', ['*'], now()->addDays(90))->plainTextToken;
}

it('preview: superuser is allowed', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $token = makeSuperuserToken($property);

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertOk();
});

it('preview: manager with Manage access is allowed', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $token = makeManagerToken($property);

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertOk();
});

it('preview: linked with View access returns 403', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $token = makeViewToken($property);

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertForbidden();
});

it('preview: same account not linked returns 404', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $token = makeUnlinkedToken($property);

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertNotFound();
});

it('preview: different account returns 404', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $token = makeOtherAccountToken();

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertNotFound();
});

it('confirm: manager with Manage access is allowed', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $token = makeManagerToken($property);

    $previewResponse = $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertOk();

    $importToken = $previewResponse->json('data.token');

    $this->withToken($token)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
            'token' => $importToken,
        ])
        ->assertOk();
});

it('confirm: linked with View access returns 403', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $previewToken = makeManagerToken($property);

    $previewResponse = $this->withToken($previewToken)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertOk();

    $importToken = $previewResponse->json('data.token');
    $viewToken = makeViewToken($property);
    Auth::forgetGuards();

    $this->withToken($viewToken)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
            'token' => $importToken,
        ])
        ->assertForbidden();
});

it('confirm: same account not linked returns 404', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $previewToken = makeManagerToken($property);

    $previewResponse = $this->withToken($previewToken)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertOk();

    $importToken = $previewResponse->json('data.token');
    $unlinkedToken = makeUnlinkedToken($property);
    Auth::forgetGuards();

    $this->withToken($unlinkedToken)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
            'token' => $importToken,
        ])
        ->assertNotFound();
});

it('confirm: different account returns 404', function () use ($fixture) {
    $property = Property::factory()->create(['base_currency' => 'IDR']);
    $previewToken = makeManagerToken($property);

    $previewResponse = $this->withToken($previewToken)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports/preview", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
        ])
        ->assertOk();

    $importToken = $previewResponse->json('data.token');
    $otherToken = makeOtherAccountToken();
    Auth::forgetGuards();

    $this->withToken($otherToken)
        ->postJson("/api/v1/properties/{$property->id}/statement-imports", [
            'file' => new UploadedFile($fixture, 'statement.csv', 'text/csv', null, true),
            'token' => $importToken,
        ])
        ->assertNotFound();
});
