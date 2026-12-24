<?php

declare(strict_types=1);

namespace App\Domains\Booking\Database\Seeders;

use App\Domains\Booking\Enums\BookingKind;
use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Enums\OutsideReceiver;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingIncome;
use App\Domains\Booking\Models\StatementImport;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Property\Models\Property;
use Database\Seeders\AgapanthusSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DevSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new \RuntimeException('DevSeeder may only run in the local environment.');
        }

        $accountName = config('villaops.account_name');
        $accountSlug = Str::slug((string) $accountName);

        if (! Account::where('slug', $accountSlug)->exists()) {
            $this->call(AgapanthusSeeder::class);
        }

        $account = Account::where('slug', $accountSlug)->firstOrFail();

        $manager = User::withoutGlobalScopes()
            ->where('account_id', $account->id)
            ->whereHas('roles', fn ($q) => $q->where('name', Role::Manager->value))
            ->first();

        $owner = User::withoutGlobalScopes()
            ->where('account_id', $account->id)
            ->whereHas('roles', fn ($q) => $q->where('name', Role::Owner->value))
            ->first();

        $staff = User::withoutGlobalScopes()
            ->where('account_id', $account->id)
            ->whereHas('roles', fn ($q) => $q->where('name', Role::Staff->value))
            ->first();

        $villaB = Property::withoutGlobalScopes()->firstOrCreate(
            ['account_id' => $account->id, 'slug' => 'test-villa-b'],
            [
                'name' => 'Test Villa B',
                'base_currency' => 'IDR',
                'timezone' => 'Asia/Makassar',
                'booking_com_hotel_id' => null,
                'pb1_rate_bp' => 0,
                'float_minor' => 0,
            ],
        );

        $villaC = Property::withoutGlobalScopes()->firstOrCreate(
            ['account_id' => $account->id, 'slug' => 'test-villa-c'],
            [
                'name' => 'Test Villa C',
                'base_currency' => 'IDR',
                'timezone' => 'Asia/Makassar',
                'booking_com_hotel_id' => null,
                'pb1_rate_bp' => 0,
                'float_minor' => 0,
            ],
        );

        if ($manager !== null) {
            $villaB->users()->syncWithoutDetaching([$manager->id => ['access' => PropertyAccess::Manage->value]]);
            $villaC->users()->syncWithoutDetaching([$manager->id => ['access' => PropertyAccess::View->value]]);
        }

        if ($owner !== null) {
            $villaB->users()->syncWithoutDetaching([$owner->id => ['access' => PropertyAccess::View->value]]);
        }

        if ($staff !== null) {
            $villaB->users()->syncWithoutDetaching([$staff->id => ['access' => PropertyAccess::Work->value]]);
        }

        $uploaderId = ($manager ?? User::withoutGlobalScopes()->where('account_id', $account->id)->firstOrFail())->id;

        $this->seedVilla($account->id, $villaB, $uploaderId);
        $this->seedVilla($account->id, $villaC, $uploaderId);
    }

    private function seedVilla(string $accountId, Property $villa, string $uploaderId): void
    {
        $today = Carbon::today('Asia/Makassar');
        $propertyId = $villa->id;
        $slug = $villa->slug;

        // 1. Past invoiced booking (closed month)
        $b1 = Booking::withoutGlobalScopes()->firstOrCreate(
            [
                'property_id' => $propertyId,
                'source' => BookingSource::BookingCom->value,
                'ota_reservation_number' => "DEV-{$slug}-001",
            ],
            [
                'account_id' => $accountId,
                'kind' => BookingKind::ShortStay->value,
                'status' => BookingStatus::Ok->value,
                'check_in' => $today->copy()->subDays(30)->toDateString(),
                'check_out' => $today->copy()->subDays(23)->toDateString(),
                'guest_name' => 'Alice Test',
            ],
        );
        BookingIncome::withoutGlobalScopes()->firstOrCreate(
            ['booking_id' => $b1->id],
            [
                'account_id' => $accountId,
                'property_id' => $propertyId,
                'invoice_number' => "INV-{$slug}-001",
                'currency' => 'IDR',
                'final_minor' => 150_000_000,
                'commission_minor' => 15_000_000,
                'payment_fee_minor' => 500,
                'closed_month' => $today->copy()->subMonth()->format('Y-m'),
                'closed_net_minor' => 135_000_000,
            ],
        );

        // 2. Currently staying (not invoiced)
        $b2 = Booking::withoutGlobalScopes()->firstOrCreate(
            [
                'property_id' => $propertyId,
                'source' => BookingSource::BookingCom->value,
                'ota_reservation_number' => "DEV-{$slug}-002",
            ],
            [
                'account_id' => $accountId,
                'kind' => BookingKind::ShortStay->value,
                'status' => BookingStatus::Ok->value,
                'check_in' => $today->copy()->subDays(2)->toDateString(),
                'check_out' => $today->copy()->addDays(3)->toDateString(),
                'guest_name' => 'Bob Test',
            ],
        );
        BookingIncome::withoutGlobalScopes()->firstOrCreate(
            ['booking_id' => $b2->id],
            [
                'account_id' => $accountId,
                'property_id' => $propertyId,
                'invoice_number' => null,
                'currency' => 'IDR',
                'final_minor' => 80_000_000,
                'commission_minor' => 8_000_000,
                'payment_fee_minor' => 400,
            ],
        );

        // 3. Upcoming booking
        $b3 = Booking::withoutGlobalScopes()->firstOrCreate(
            [
                'property_id' => $propertyId,
                'source' => BookingSource::BookingCom->value,
                'ota_reservation_number' => "DEV-{$slug}-003",
            ],
            [
                'account_id' => $accountId,
                'kind' => BookingKind::ShortStay->value,
                'status' => BookingStatus::Ok->value,
                'check_in' => $today->copy()->addDays(10)->toDateString(),
                'check_out' => $today->copy()->addDays(15)->toDateString(),
                'guest_name' => 'Carol Test',
            ],
        );
        BookingIncome::withoutGlobalScopes()->firstOrCreate(
            ['booking_id' => $b3->id],
            [
                'account_id' => $accountId,
                'property_id' => $propertyId,
                'invoice_number' => null,
                'currency' => 'IDR',
                'final_minor' => 60_000_000,
                'commission_minor' => 6_000_000,
                'payment_fee_minor' => 300,
            ],
        );

        // 4. Cancelled booking
        $b4 = Booking::withoutGlobalScopes()->firstOrCreate(
            [
                'property_id' => $propertyId,
                'source' => BookingSource::BookingCom->value,
                'ota_reservation_number' => "DEV-{$slug}-004",
            ],
            [
                'account_id' => $accountId,
                'kind' => BookingKind::ShortStay->value,
                'status' => BookingStatus::Cancelled->value,
                'check_in' => $today->copy()->addDays(20)->toDateString(),
                'check_out' => $today->copy()->addDays(25)->toDateString(),
                'guest_name' => 'Dave Test',
            ],
        );
        BookingIncome::withoutGlobalScopes()->firstOrCreate(
            ['booking_id' => $b4->id],
            [
                'account_id' => $accountId,
                'property_id' => $propertyId,
                'invoice_number' => null,
                'currency' => 'IDR',
                'final_minor' => 0,
                'commission_minor' => 0,
                'payment_fee_minor' => 0,
            ],
        );

        // 5. Flagged payment fee: actual far above expected
        // expected = 100_000_000 * 230 / 10_000 = 2_300_000; tolerance default = 1_000
        $b5 = Booking::withoutGlobalScopes()->firstOrCreate(
            [
                'property_id' => $propertyId,
                'source' => BookingSource::BookingCom->value,
                'ota_reservation_number' => "DEV-{$slug}-005",
            ],
            [
                'account_id' => $accountId,
                'kind' => BookingKind::ShortStay->value,
                'status' => BookingStatus::Ok->value,
                'check_in' => $today->copy()->subDays(60)->toDateString(),
                'check_out' => $today->copy()->subDays(55)->toDateString(),
                'guest_name' => 'Eve Test',
            ],
        );
        BookingIncome::withoutGlobalScopes()->firstOrCreate(
            ['booking_id' => $b5->id],
            [
                'account_id' => $accountId,
                'property_id' => $propertyId,
                'invoice_number' => null,
                'currency' => 'IDR',
                'final_minor' => 100_000_000,
                'commission_minor' => 10_000_000,
                'payment_fee_minor' => 2_400_000,
            ],
        );

        // 6. Answered outside amount
        $b6 = Booking::withoutGlobalScopes()->firstOrCreate(
            [
                'property_id' => $propertyId,
                'source' => BookingSource::BookingCom->value,
                'ota_reservation_number' => "DEV-{$slug}-006",
            ],
            [
                'account_id' => $accountId,
                'kind' => BookingKind::ShortStay->value,
                'status' => BookingStatus::Ok->value,
                'check_in' => $today->copy()->subDays(45)->toDateString(),
                'check_out' => $today->copy()->subDays(40)->toDateString(),
                'guest_name' => 'Frank Test',
            ],
        );
        BookingIncome::withoutGlobalScopes()->firstOrCreate(
            ['booking_id' => $b6->id],
            [
                'account_id' => $accountId,
                'property_id' => $propertyId,
                'invoice_number' => null,
                'currency' => 'IDR',
                'final_minor' => 90_000_000,
                'commission_minor' => 9_000_000,
                'payment_fee_minor' => null,
                'outside_received_by' => OutsideReceiver::Manager->value,
                'outside_amount_minor' => 90_000_000,
            ],
        );

        // Statement import record
        $fileHash = str_pad("dev-{$slug}", 64, '0', STR_PAD_LEFT);
        StatementImport::withoutGlobalScopes()->firstOrCreate(
            ['property_id' => $propertyId, 'file_hash' => $fileHash],
            [
                'account_id' => $accountId,
                'user_id' => $uploaderId,
                'file_name' => "dev-{$slug}-statement.csv",
                'file_path' => "imports/dev/{$slug}-statement.csv",
                'created_count' => 6,
                'changed_count' => 0,
                'created_at' => $today->copy()->subDays(5),
            ],
        );
    }
}
