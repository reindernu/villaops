<?php

declare(strict_types=1);

namespace App\Domains\Booking\DataTransferObjects;

use App\Domains\Shared\DataTransferObjects\BaseData;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

final class PreviewStatementImportData extends BaseData
{
    public function __construct(
        public readonly UploadedFile $file,
    ) {}

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public static function fromRequest(Request $request): static
    {
        $data = Validator::make(
            array_merge($request->all(), $request->allFiles()),
            self::rules(),
        )->validate();

        return new self(file: $data['file']);
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        return new self(file: $data['file']);
    }
}
