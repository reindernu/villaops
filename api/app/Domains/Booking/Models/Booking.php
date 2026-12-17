<?php

declare(strict_types=1);

namespace App\Domains\Booking\Models;

use App\Domains\Booking\Database\Factories\BookingFactory;
use App\Domains\Booking\Enums\BookingKind;
use App\Domains\Booking\Enums\BookingSource;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Support\BelongsToAccount;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $account_id
 * @property string $property_id
 * @property BookingKind $kind
 * @property BookingStatus $status
 * @property BookingSource $source
 * @property Carbon $check_in
 * @property Carbon $check_out
 * @property string|null $guest_name
 * @property string $ota_reservation_number
 */
#[UseFactory(BookingFactory::class)]
class Booking extends BaseModel
{
    /** @use HasFactory<BookingFactory> */
    use BelongsToAccount, HasFactory;

    protected $fillable = [
        'account_id',
        'property_id',
        'kind',
        'status',
        'source',
        'check_in',
        'check_out',
        'guest_name',
        'ota_reservation_number',
    ];

    protected $casts = [
        'kind' => BookingKind::class,
        'status' => BookingStatus::class,
        'source' => BookingSource::class,
        'check_in' => 'date',
        'check_out' => 'date',
    ];

    public function income(): HasOne
    {
        return $this->hasOne(BookingIncome::class);
    }
}
