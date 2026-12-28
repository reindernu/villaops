<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Http\Resources\V1\ExpensePresetResource;
use App\Domains\Finance\Queries\ExpensePresetsQuery;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

class ExpensePresetController extends Controller
{
    public function __construct(private readonly ExpensePresetsQuery $query) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $propertyId = $request->query('property_id');
        if (! is_string($propertyId)) {
            abort(422, 'property_id is required.');
        }

        $property = Property::findOrFail($propertyId);

        return ExpensePresetResource::collection($this->query->run($user, $property));
    }
}
