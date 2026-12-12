<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Assistance;

use App\Contracts\Storage\FileStorageInterface;
use App\Exceptions\SubmissionException;
use App\Services\Assistance\SubmissionFileHandler;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

final class SubmissionFileHandlerTest extends TestCase
{
    private FileStorageInterface $storage;

    private SubmissionFileHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = Mockery::mock(FileStorageInterface::class);
        $this->handler = new SubmissionFileHandler($this->storage);
    }

    public function test_upload_delegates_to_storage_with_given_directory(): void
    {
        $file = UploadedFile::fake()->image('ktp.jpg');

        $this->storage
            ->shouldReceive('upload')
            ->with($file, 'submissions/SBN-ABC12345')
            ->once()
            ->andReturn(['url' => 'https://example.com/ktp.jpg', 'public_id' => 'ktp_123']);

        $this->assertSame(
            ['url' => 'https://example.com/ktp.jpg', 'public_id' => 'ktp_123'],
            $this->handler->upload($file, 'submissions/SBN-ABC12345', 'ktp')
        );
    }

    public function test_upload_rejects_file_larger_than_2mb(): void
    {
        $file = UploadedFile::fake()->create('ktp.jpg', 2049);

        $this->storage->shouldNotReceive('upload');

        $this->expectException(SubmissionException::class);
        $this->expectExceptionMessage('Ukuran file ktp melebihi batas 2MB.');

        $this->handler->upload($file, 'submissions/SBN-ABC12345', 'ktp');
    }

    public function test_cleanup_deletes_each_public_id_and_swallows_failures(): void
    {
        $this->storage->shouldReceive('delete')->with('first')->once();
        $this->storage->shouldReceive('delete')->with('second')->once()->andThrow(new \RuntimeException('boom'));

        $this->handler->cleanup(['first', 'second']);

        $this->assertTrue(true);
    }

    public function test_delete_swallows_storage_failure(): void
    {
        $this->storage
            ->shouldReceive('delete')
            ->with('old_public_id')
            ->once()
            ->andThrow(new \RuntimeException('boom'));

        $this->handler->delete('old_public_id');

        $this->assertTrue(true);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
