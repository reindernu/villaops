<?php

declare(strict_types=1);

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Actions\ConfirmExpenseAction;
use App\Domains\Finance\Actions\CreateExpenseAction;
use App\Domains\Finance\Actions\DeleteExpenseAction;
use App\Domains\Finance\Actions\RejectExpenseAction;
use App\Domains\Finance\Actions\UpdateExpenseAction;
use App\Domains\Finance\DataTransferObjects\ConfirmExpenseData;
use App\Domains\Finance\DataTransferObjects\CreateExpenseData;
use App\Domains\Finance\DataTransferObjects\DeleteExpenseData;
use App\Domains\Finance\DataTransferObjects\UpdateExpenseData;
use App\Domains\Finance\Http\Resources\V1\ExpenseResource;
use App\Domains\Finance\Models\Expense;
use App\Domains\Finance\Queries\ExpensesQuery;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpensesQuery $query,
        private readonly CreateExpenseAction $createAction,
        private readonly UpdateExpenseAction $updateAction,
        private readonly ConfirmExpenseAction $confirmAction,
        private readonly RejectExpenseAction $rejectAction,
        private readonly DeleteExpenseAction $deleteAction,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $month = $request->query('month', now()->format('Y-m'));
        if (! is_string($month) || ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            abort(422, 'month must be in YYYY-MM format.');
        }

        $propertyId = $request->query('property_id');
        $property = null;
        if (is_string($propertyId)) {
            $property = Property::findOrFail($propertyId);
        }

        $result = $this->query->run($user, $property, $month);

        return ExpenseResource::collection($result->rows)
            ->additional(['meta' => ['totals' => $result->totals]]);
    }

    public function store(Request $request): ExpenseResource
    {
        /** @var User $user */
        $user = $request->user();

        $data = CreateExpenseData::fromRequest($request);
        $property = Property::findOrFail($data->property_id);
        $expense = $this->createAction->handle($data, $property, $user);

        return new ExpenseResource($expense);
    }

    public function update(Request $request, Expense $expense): ExpenseResource
    {
        /** @var User $user */
        $user = $request->user();

        $data = UpdateExpenseData::validateSubset($request);
        $updateData = UpdateExpenseData::fromArray($data);
        $property = Property::findOrFail($expense->property_id);
        $expense = $this->updateAction->handle($updateData, $expense, $property, $user);

        return new ExpenseResource($expense);
    }

    public function confirm(Request $request, Expense $expense): ExpenseResource
    {
        /** @var User $user */
        $user = $request->user();

        $data = ConfirmExpenseData::fromRequest($request);
        $property = Property::findOrFail($expense->property_id);
        $expense = $this->confirmAction->handle($data, $expense, $property, $user);

        return new ExpenseResource($expense);
    }

    public function reject(Request $request, Expense $expense): ExpenseResource
    {
        /** @var User $user */
        $user = $request->user();

        $expense = $this->rejectAction->handle($expense, $user);

        return new ExpenseResource($expense);
    }

    public function destroy(Request $request, Expense $expense): Response
    {
        /** @var User $user */
        $user = $request->user();

        $data = DeleteExpenseData::fromRequest($request);
        $this->deleteAction->handle($data, $expense, $user);

        return response()->noContent();
    }
}
