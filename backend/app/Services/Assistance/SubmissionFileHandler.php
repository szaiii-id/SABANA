<?php

declare(strict_types=1);

namespace App\Services\Assistance;

use App\Contracts\Storage\FileStorageInterface;
use App\Exceptions\SubmissionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

final class SubmissionFileHandler
{
    public function __construct(
        private readonly FileStorageInterface $storage
    ) {}

    public function upload(UploadedFile $file, string $directory, string $key): array
    {
        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
        ];

        if (! in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            throw new SubmissionException("Format file {$key} tidak didukung. Gunakan JPG, PNG, atau PDF.");
        }

        if ($file->getSize() > 2048 * 1024) {
            throw new SubmissionException("Ukuran file {$key} melebihi batas 2MB.");
        }

        return $this->storage->upload($file, $directory);
    }

    public function cleanup(array $publicIds): void
    {
        foreach ($publicIds as $publicId) {
            try {
                $this->storage->delete($publicId);
            } catch (\Exception $e) {
                Log::warning('Gagal membersihkan: '.$publicId);
            }
        }
    }

    public function delete(string $publicId): void
    {
        try {
            $this->storage->delete($publicId);
        } catch (\Exception $e) {
            Log::warning('Gagal menghapus foto lama: '.$publicId);
        }
    }
}
