<?php

declare(strict_types=1);

namespace App\Domains\Finance\Models;

use App\Domains\Finance\Database\Factories\ExpenseCategoryFactory;
use App\Domains\Finance\Enums\ExpenseBearer;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Support\BelongsToAccount;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $account_id
 * @property string $name
 * @property string $code
 * @property string $kind
 * @property ExpenseBearer $default_bearer
 * @property int $sort_order
 * @property Carbon|null $archived_at
 */
#[UseFactory(ExpenseCategoryFactory::class)]
class ExpenseCategory extends BaseModel
{
    /** @use HasFactory<ExpenseCategoryFactory> */
    use BelongsToAccount, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'account_id',
        'name',
        'code',
        'kind',
        'default_bearer',
        'sort_order',
        'archived_at',
    ];

    protected $casts = [
        'default_bearer' => ExpenseBearer::class,
        'archived_at' => 'datetime',
    ];
}
