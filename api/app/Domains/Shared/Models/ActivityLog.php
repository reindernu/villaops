<?php

declare(strict_types=1);

namespace App\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Activitylog\Models\Activity;

class ActivityLog extends Activity
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';
}
