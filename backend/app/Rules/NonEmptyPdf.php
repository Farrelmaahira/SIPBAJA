<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class NonEmptyPdf implements ValidationRule
{
    public const ERROR_MESSAGE = 'Berkas dokumen yang diungggan rusak atau tidak memiliki konten (0 bytes)';

    /**
     * Memastikan berkas PDF yang diunggah tidak berukuran 0 bytes.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $isPdf = strtolower($value->getClientOriginalExtension()) === 'pdf'
            || strtolower((string) $value->getClientMimeType()) === 'application/pdf';

        if ($isPdf && ($value->getSize() === false || $value->getSize() <= 0)) {
            $fail(self::ERROR_MESSAGE);
        }
    }
}
