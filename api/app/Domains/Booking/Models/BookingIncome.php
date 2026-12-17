<?php

declare(strict_types=1);

namespace App\Domains\Booking\Models;

use App\Domains\Booking\Database\Factories\BookingIncomeFactory;
use App\Domains\Booking\Enums\OutsideReceiver;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Support\BelongsToAccount;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $account_id
 * @property string $property_id
 * @property string $booking_id
 * @property string|null $invoice_number
 * @property string $currency
 * @property int $final_minor
 * @property int $commission_minor
 * @property int|null $payment_fee_minor
 * @property OutsideReceiver|null $outside_received_by
 * @property int|null $outside_amount_minor
 * @property string|null $closed_month
 * @property int|null $closed_net_minor
 */
#[UseFactory(BookingIncomeFactory::class)]
class BookingIncome extends BaseModel
{
    /** @use HasFactory<BookingIncomeFactory> */
    use BelongsToAccount, HasFactory;

    protected $fillable = [
        'account_id',
        'property_id',
        'booking_id',
        'invoice_number',
        'currency',
        'final_minor',
        'commission_minor',
        'payment_fee_minor',
        'outside_received_by',
        'outside_amount_minor',
        'closed_month',
        'closed_net_minor',
    ];

    protected $casts = [
        'outside_received_by' => OutsideReceiver::class,
        'final_minor' => 'integer',
        'commission_minor' => 'integer',
        'payment_fee_minor' => 'integer',
        'outside_amount_minor' => 'integer',
        'closed_net_minor' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
