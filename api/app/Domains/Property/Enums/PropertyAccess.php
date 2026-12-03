<?php

declare(strict_types=1);

namespace App\Domains\Property\Enums;

enum PropertyAccess: string
{
    case Manage = 'manage';
    case Work = 'work';
    case View = 'view';
}
