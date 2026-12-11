<?php

declare(strict_types=1);

namespace App\Domains\Shared\Models;

use App\Domains\Shared\Traits\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use HasUuids;
    use StoresDatesInUtc;

    public function getPath(): ?string
    {
        return null;
    }
}
