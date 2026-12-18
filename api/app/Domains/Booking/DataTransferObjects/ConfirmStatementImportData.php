<?php

declare(strict_types=1);

namespace App\Domains\Booking\DataTransferObjects;

use App\Domains\Booking\Enums\OutsideReceiver;
use App\Domains\Shared\DataTransferObjects\BaseData;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

final class ConfirmStatementImportData extends BaseData
{
    /** @param AnswerData[] $answers */
    public function __construct(
        public readonly UploadedFile $file,
        public readonly string $token,
        public readonly array $answers,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'token' => ['required', 'string'],
            'answers' => ['array'],
            'answers.*.booking_number' => ['required', 'string'],
            'answers.*.received_by' => ['required', 'string', 'in:manager,owner,nobody'],
            'answers.*.amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public static function fromRequest(Request $request): static
    {
        $data = Validator::make(
            array_merge($request->all(), $request->allFiles()),
            self::rules(),
        )->validate();

        $answers = array_map(
            fn (array $a) => new AnswerData(
                bookingNumber: $a['booking_number'],
                receivedBy: OutsideReceiver::from($a['received_by']),
                amount: isset($a['amount']) ? (int) $a['amount'] : null,
            ),
            $data['answers'] ?? [],
        );

        return new self(
            file: $data['file'],
            token: $data['token'],
            answers: $answers,
        );
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        return new self(
            file: $data['file'],
            token: $data['token'],
            answers: $data['answers'] ?? [],
        );
    }
}
