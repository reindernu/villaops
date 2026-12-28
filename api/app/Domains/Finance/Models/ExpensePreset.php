<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Domains\Finance\Database\Factories\ExpensePresetFactory;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Support\BelongsToAccount;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $account_id
 * @property string $property_id
 * @property string $category_id
 * @property string $name
 * @property int $sort_order
 * @property Carbon|null $archived_at
 * @property ExpenseCategory $category
 */
#[UseFactory(ExpensePresetFactory::class)]
class ExpensePreset extends BaseModel
{
    /** @use HasFactory<ExpensePresetFactory> */
    use BelongsToAccount, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'account_id',
        'property_id',
        'category_id',
        'name',
        'sort_order',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }
}
