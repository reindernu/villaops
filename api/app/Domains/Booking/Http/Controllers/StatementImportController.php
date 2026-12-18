<?php

declare(strict_types=1);

namespace App\Domains\Booking\Http\Controllers;

use App\Domains\Booking\Actions\ConfirmStatementImportAction;
use App\Domains\Booking\DataTransferObjects\ConfirmStatementImportData;
use App\Domains\Booking\DataTransferObjects\PreviewStatementImportData;
use App\Domains\Booking\Http\Resources\V1\StatementImportPreviewResource;
use App\Domains\Booking\Http\Resources\V1\StatementImportResultResource;
use App\Domains\Booking\Queries\StatementImportPreviewQuery;
use App\Domains\Identity\Models\User;
use App\Domains\Property\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StatementImportController extends Controller
{
    public function __construct(
        private readonly StatementImportPreviewQuery $previewQuery,
        private readonly ConfirmStatementImportAction $confirmAction,
    ) {}

    public function preview(Request $request, Property $property): StatementImportPreviewResource
    {
        /** @var User $user */
        $user = $request->user();
        $data = PreviewStatementImportData::fromRequest($request);
        $result = $this->previewQuery->run($data, $property, $user);

        return new StatementImportPreviewResource($result);
    }

    public function confirm(Request $request, Property $property): StatementImportResultResource
    {
        /** @var User $user */
        $user = $request->user();
        $data = ConfirmStatementImportData::fromRequest($request);
        $result = $this->confirmAction->handle($data, $property, $user);

        return new StatementImportResultResource($result);
    }
}
