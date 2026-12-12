<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Http\UploadedFile;

trait ValidatesEvidenceFiles
{
    protected function validateEvidenceFiles($validator): void
    {
        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
        ];

        foreach ($this->allFiles() as $key => $file) {
            if (! $file instanceof UploadedFile) {
                $validator->errors()->add($key, 'Format unggahan '.$key.' tidak valid.');

                continue;
            }

            if ($file->getSize() > 2048 * 1024) {
                $validator->errors()->add($key, 'Ukuran file '.$key.' maksimal 2MB.');

                continue;
            }

            if (! in_array($file->getMimeType(), $allowedMimeTypes, true)) {
                $validator->errors()->add($key, 'File '.$key.' harus berupa JPG, PNG, atau PDF.');
            }
        }
    }
}
