<?php

declare(strict_types=1);

namespace App\Domains\Booking\Http\Resources\V1;

use App\Domains\Booking\Actions\ConfirmResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ConfirmResult */
class StatementImportResultResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'summary' => [
                'created' => $this->plan->createdCount,
                'changed' => $this->plan->changedCount,
                'same' => $this->plan->sameCount,
                'blocked' => $this->plan->blockedCount,
            ],
            'months' => array_map(
                fn (string $month, array $data) => [
                    'month' => $month,
                    'booking_count' => $data['count'],
                    'net_minor' => $data['net'],
                    'closed' => $data['closed'],
                ],
                array_keys($this->months),
                array_values($this->months),
            ),
        ];
    }
}
