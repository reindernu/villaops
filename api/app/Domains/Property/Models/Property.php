<?php

declare(strict_types=1);

namespace App\Domains\Property\Models;

use App\Domains\Identity\Models\Account;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Database\Factories\PropertyFactory;
use App\Domains\Property\Enums\PropertyAccess;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Models\Currency;
use App\Domains\Shared\Support\BelongsToAccount;
use App\Domains\Shared\Support\CurrentAccount;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/**
 * @property string $id
 * @property string $account_id
 * @property string $name
 * @property string $slug
 * @property string $timezone
 * @property string $base_currency
 * @property int $pb1_rate_bp
 * @property int $float_minor
 * @property int $income_vat_bp
 * @property int $payment_fee_bp
 * @property int $payment_fee_tolerance_minor
 * @property string|null $booking_com_hotel_id
 * @property PropertyAccess|null $access
 * @property string|null $raw_access
 */
#[UseFactory(PropertyFactory::class)]
class Property extends BaseModel
{
    /** @use HasFactory<PropertyFactory> */
    use BelongsToAccount, HasFactory;

    protected $fillable = [
        'account_id',
        'name',
        'slug',
        'timezone',
        'base_currency',
        'pb1_rate_bp',
        'float_minor',
        'income_vat_bp',
        'payment_fee_bp',
        'payment_fee_tolerance_minor',
        'booking_com_hotel_id',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('property_user', function (Builder $query) {
            if (CurrentAccount::seesAllVillas()) {
                return;
            }

            $userId = CurrentAccount::userId();

            if ($userId === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->whereExists(function (\Illuminate\Database\Query\Builder $sub) use ($userId) {
                $sub->select(DB::raw(1))
                    ->from('property_user')
                    ->whereColumn('property_user.property_id', 'properties.id')
                    ->where('property_user.user_id', $userId);
            });
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency', 'code');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_user')
            ->withPivot('access');
    }
}
