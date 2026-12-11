<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Contracts\Storage\FileStorageInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Local-disk storage driver for environments without Cloudinary
 * credentials (CI/E2E). Selected via FILE_STORAGE_DRIVER=local; files go
 * to the public disk under sabana_<env>/<folder> (serve via storage:link).
 */
final class LocalStorageProvider implements FileStorageInterface
{
    public function upload(UploadedFile $file, string $folder): array
    {
        $environment = config('app.env');
        $path = $file->store('sabana_'.$environment.'/'.$folder, 'public');

        return [
            'url' => Storage::disk('public')->url($path),
            'public_id' => $path,
        ];
    }

    public function delete(string $publicId): bool
    {
        return Storage::disk('public')->delete($publicId);
    }
}
