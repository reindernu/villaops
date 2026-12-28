<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Http\Resources\V1\ExpenseCategoryResource;
use App\Domains\Finance\Queries\ExpenseCategoriesQuery;
use App\Domains\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

class ExpenseCategoryController extends Controller
{
    public function __construct(private readonly ExpenseCategoriesQuery $query) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return ExpenseCategoryResource::collection($this->query->run($user));
    }
}
