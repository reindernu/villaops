<?php

declare(strict_types=1);

namespace App\Domains\Booking\Models;

use App\Domains\Shared\Models\BaseModel;
use App\Domains\Shared\Support\BelongsToAccount;

/**
 * @property string $id
 * @property string $account_id
 * @property string $property_id
 * @property string $user_id
 * @property string $file_name
 * @property string $file_path
 * @property string $file_hash
 * @property int $created_count
 * @property int $changed_count
 */
class StatementImport extends BaseModel
{
    use BelongsToAccount;

    public $timestamps = false;

    protected $fillable = [
        'account_id',
        'property_id',
        'user_id',
        'file_name',
        'file_path',
        'file_hash',
        'created_count',
        'changed_count',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'created_count' => 'integer',
        'changed_count' => 'integer',
    ];
}
