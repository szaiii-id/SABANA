<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Storage;

use App\Infrastructure\Storage\LocalStorageProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class LocalStorageProviderTest extends TestCase
{
    public function test_upload_stores_file_on_public_disk_and_returns_url(): void
    {
        Storage::fake('public');
        $provider = new LocalStorageProvider;
        $file = UploadedFile::fake()->image('evidence.jpg');

        $result = $provider->upload($file, 'bukti');

        $this->assertArrayHasKey('url', $result);
        $this->assertNotEmpty($result['public_id']);
        Storage::disk('public')->assertExists($result['public_id']);
    }

    public function test_delete_removes_stored_file(): void
    {
        Storage::fake('public');
        $provider = new LocalStorageProvider;
        $result = $provider->upload(UploadedFile::fake()->image('to-delete.jpg'), 'bukti');

        $this->assertTrue($provider->delete($result['public_id']));
        Storage::disk('public')->assertMissing($result['public_id']);
    }
}
