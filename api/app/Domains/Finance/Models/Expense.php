<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Domains\Finance\Database\Factories\ExpenseFactory;
use App\Domains\Finance\Enums\ExpenseBearer;
use App\Domains\Finance\Enums\ExpensePaidBy;
use App\Domains\Finance\Enums\ExpenseSource;
use App\Domains\Finance\Enums\ExpenseStatus;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Support\BelongsToAccount;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property string $account_id
 * @property string $property_id
 * @property string|null $category_id
 * @property string|null $expense_preset_id
 * @property string|null $merchant_name
 * @property string|null $description
 * @property Carbon $incurred_on
 * @property int|null $amount_minor
 * @property string $currency
 * @property string $fx_rate
 * @property int|null $amount_base_minor
 * @property ExpensePaidBy $paid_by
 * @property ExpenseBearer $bearer
 * @property ExpenseStatus $status
 * @property ExpenseSource $source
 * @property Carbon|null $confirmed_at
 * @property string|null $confirmed_by
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[UseFactory(ExpenseFactory::class)]
class Expense extends BaseModel
{
    /** @use HasFactory<ExpenseFactory> */
    use BelongsToAccount, HasFactory, LogsActivity, SoftDeletes;

    protected $fillable = [
        'id',
        'account_id',
        'property_id',
        'category_id',
        'expense_preset_id',
        'merchant_name',
        'description',
        'incurred_on',
        'amount_minor',
        'currency',
        'fx_rate',
        'amount_base_minor',
        'paid_by',
        'bearer',
        'status',
        'source',
        'confirmed_at',
        'confirmed_by',
        'created_by',
    ];

    protected $casts = [
        'incurred_on' => 'date',
        'paid_by' => ExpensePaidBy::class,
        'bearer' => ExpenseBearer::class,
        'status' => ExpenseStatus::class,
        'source' => ExpenseSource::class,
        'confirmed_at' => 'datetime',
        'amount_minor' => 'integer',
        'amount_base_minor' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'amount_minor', 'category_id', 'expense_preset_id', 'incurred_on', 'paid_by', 'bearer', 'description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function preset(): BelongsTo
    {
        return $this->belongsTo(ExpensePreset::class, 'expense_preset_id');
    }
}
