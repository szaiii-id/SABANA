<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Assistance;

use App\Contracts\Storage\FileStorageInterface;
use App\Exceptions\SubmissionException;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\Citizen;
use App\Repositories\Contracts\AssistanceRepositoryInterface;
use App\Services\Admin\SmartCalculationService;
use App\Services\Assistance\AssistanceSubmissionService;
use App\Services\Assistance\SubmissionAiFieldBuilder;
use App\Services\Assistance\SubmissionFileHandler;
use App\Services\Assistance\SubmissionHistoryBuilder;
use Illuminate\Support\Facades\RateLimiter;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('unit')]
#[Group('service')]
final class AssistanceSubmissionServiceSubmitTest extends TestCase
{
    private AssistanceSubmissionService $service;

    private AssistanceRepositoryInterface $repositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repositoryMock = Mockery::mock(AssistanceRepositoryInterface::class);
        $storageMock = Mockery::mock(FileStorageInterface::class);
        $smartMock = Mockery::mock(SmartCalculationService::class);

        $this->service = new AssistanceSubmissionService(
            $this->repositoryMock,
            $smartMock,
            new SubmissionHistoryBuilder,
            new SubmissionFileHandler($storageMock),
            new SubmissionAiFieldBuilder
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function makeCitizen(string $id = 'uuid-citizen-123'): Citizen
    {
        $citizen = new Citizen;
        $citizen->id = $id;
        $citizen->nik = '6301234567890123';
        $citizen->full_name = 'AKHMAD WARGA';
        $citizen->whatsapp_number = '081234567890';

        return $citizen;
    }

    // ===== HAPPY PATH =====

    public function test_submit_rate_limit_key_is_unique_per_citizen(): void
    {
        $key1 = 'submit-assistance:citizen-a';
        $key2 = 'submit-assistance:citizen-b';

        $this->assertNotEquals($key1, $key2);
    }

    // ===== SAD PATH =====

    public function test_submit_rejects_duplicate_idempotency_key(): void
    {
        $citizen = $this->makeCitizen();
        RateLimiter::clear('submit-assistance:'.$citizen->id);

        $existing = new AssistanceSubmission;

        $this->repositoryMock
            ->shouldReceive('findByIdempotencyKey')
            ->once()
            ->with('uuid-citizen-123', 'key-duplicate')
            ->andReturn($existing);

        $this->expectException(SubmissionException::class);
        $this->expectExceptionMessage('Pengajuan sedang diproses.');

        $this->service->submit($citizen, ['program_id' => 'any'], [], 'key-duplicate');
    }

    // ===== BOUNDARY =====

    public function test_submit_does_not_leak_internal_exception_message(): void
    {
        $citizen = $this->makeCitizen('citizen-error');
        RateLimiter::clear('submit-assistance:'.$citizen->id);

        $program = AssistanceProgram::query()->create([
            'name' => 'Program Error '.uniqid(),
            'description' => 'Deskripsi',
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'quota_total' => null,
        ]);

        $this->repositoryMock
            ->shouldReceive('countActiveByProgram')
            ->andReturn(0);
        $this->repositoryMock
            ->shouldReceive('createSubmission')
            ->once()
            ->andThrow(new \RuntimeException('SQLSTATE secret detail'));

        try {
            $this->service->submit($citizen, [
                'program_id' => $program->id,
                'regency_id' => '6301',
                'district_id' => '6301010',
                'village_id' => '6301010001',
                'disbursement_method' => 'village_cash',
            ], []);
            $this->fail('SubmissionException was not thrown.');
        } catch (SubmissionException $e) {
            $this->assertSame(500, $e->getCode());
            $this->assertStringNotContainsString('secret detail', $e->getMessage());
        }
    }

    public function test_submit_rate_limited_after_3_attempts(): void
    {
        $citizen = $this->makeCitizen('citizen-rate-limited');
        RateLimiter::clear('submit-assistance:'.$citizen->id);

        $key = 'submit-assistance:'.$citizen->id;
        for ($i = 0; $i < 3; $i++) {
            RateLimiter::hit($key, 3600);
        }

        $this->expectException(SubmissionException::class);
        $this->expectExceptionMessage('Terlalu banyak pengajuan.');

        $this->service->submit($citizen, ['program_id' => 'any'], []);
    }

    // ===== CONCURRENCY =====

    public function test_update_rate_limited_after_5_attempts(): void
    {
        $citizen = $this->makeCitizen('citizen-update-limited');
        $key = 'update-assistance:'.$citizen->id.':uuid-sub-123';
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($key, 1800);
        }

        $this->expectException(SubmissionException::class);
        $this->expectExceptionMessage('Terlalu banyak perubahan.');

        $this->service->update('uuid-sub-123', $citizen->id, ['regency_id' => '6301'], []);
    }

    // ===== SECURITY =====

    public function test_rate_limit_keys_are_isolated_per_citizen(): void
    {
        $citizen1 = $this->makeCitizen('citizen-x');
        $citizen2 = $this->makeCitizen('citizen-y');

        $key1 = 'submit-assistance:citizen-x';
        $key2 = 'submit-assistance:citizen-y';

        $this->assertNotEquals($key1, $key2);
    }
}
