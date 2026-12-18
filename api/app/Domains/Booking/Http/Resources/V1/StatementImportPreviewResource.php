<?php

declare(strict_types=1);

namespace App\Domains\Booking\Http\Resources\V1;

use App\Domains\Booking\Queries\PreviewResult;
use App\Domains\Booking\Services\PlannedRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PreviewResult */
class StatementImportPreviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->token,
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
            'rows' => array_map(
                fn (PlannedRow $pr) => $this->formatRow($pr),
                $this->plan->rows,
            ),
        ];
    }

    /** @return array<string, mixed> */
    private function formatRow(PlannedRow $pr): array
    {
        $row = $pr->row;

        $data = [
            'booking_number' => $row->bookingNumber,
            'guest_name' => $row->guestName,
            'check_in' => $row->checkIn->format('Y-m-d'),
            'check_out' => $row->checkOut->format('Y-m-d'),
            'status' => $row->status->value,
            'invoice_number' => $row->invoiceNumber,
            'final_minor' => $row->finalMinor,
            'commission_minor' => $row->commissionMinor,
            'payment_fee_minor' => $row->paymentFeeMinor,
            'net_minor' => $pr->net,
            'income_month' => $pr->incomeMonth,
            'counts' => $pr->counts,
            'change_type' => $pr->change->value,
            'block_reason' => $pr->blockReason,
            'old_values' => $pr->oldValues,
            'closed_month_issue' => $pr->closedMonthIssue,
            'flag' => null,
            'saved_answer' => null,
        ];

        if ($pr->isFlagged) {
            $data['flag'] = [
                'type' => $pr->flagType,
                'expected_fee_minor' => $pr->expectedFeeMinor,
                'actual_fee_minor' => $row->paymentFeeMinor,
                'suggested_outside_amount_minor' => $pr->suggestedOutsideAmount,
            ];
        }

        if ($pr->savedAnswer !== null) {
            $data['saved_answer'] = [
                'received_by' => $pr->savedAnswer->value,
                'amount_minor' => $pr->savedOutsideAmount,
            ];
        }

        return $data;
    }
}
