<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\Jobs\BulkRejectionVerificationJob;
use App\Jobs\IndexProgramJob;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Services\Admin\ProgramCache;
use App\Services\Admin\ProgramStatusAutomation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;
use ReflectionProperty;
use Tests\Concerns\DrainsOutbox;
use Tests\TestCase;

final class ProgramStatusAutomationTest extends TestCase
{
    use DrainsOutbox;
    use RefreshDatabase;

    private ProgramStatusAutomation $automation;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();

        $this->automation = new ProgramStatusAutomation(new ProgramCache);
    }

    public function test_auto_toggle_activates_draft_program_and_dispatches_index_job(): void
    {
        $program = $this->createProgram([
            'name' => 'Draft Siap',
            'status' => 'draft',
            'start_date' => now()->subDay(),
        ]);

        $logs = $this->automation->autoToggleStatuses();

        $this->assertSame('active', $program->fresh()->status);
        $this->assertContains("Program 'Draft Siap' diaktifkan otomatis.", $logs);
        $this->drainOutbox();

        Bus::assertDispatched(IndexProgramJob::class, 1);
    }

    public function test_auto_toggle_closes_expired_program(): void
    {
        $program = $this->createProgram([
            'name' => 'Program Kedaluwarsa',
            'status' => 'active',
            'end_date' => now()->subDay(),
        ]);

        $logs = $this->automation->autoToggleStatuses();

        $this->assertSame('closed', $program->fresh()->status);
        $this->assertContains("Program 'Program Kedaluwarsa' ditutup otomatis (melewati end_date).", $logs);
    }

    public function test_auto_toggle_closes_full_quota_and_rejects_pending_submissions(): void
    {
        $program = $this->createProgram([
            'name' => 'Kuota Penuh',
            'status' => 'active',
            'quota_total' => 2,
        ]);
        AssistanceSubmission::factory()->count(2)->create([
            'program_id' => $program->id,
            'status' => 'completed',
        ]);
        $pending = AssistanceSubmission::factory()->create([
            'program_id' => $program->id,
            'status' => 'pending',
        ]);

        $logs = $this->automation->autoToggleStatuses();

        $this->assertSame('closed', $program->fresh()->status);
        $this->assertSame('rejected', $pending->fresh()->status);

        Bus::assertDispatched(BulkRejectionVerificationJob::class, function (BulkRejectionVerificationJob $job) use ($pending): bool {
            $ids = (new ReflectionProperty($job, 'submissionIds'))->getValue($job);
            $notes = (new ReflectionProperty($job, 'notes'))->getValue($job);

            return $ids === [$pending->id]
                && str_contains($notes, "Kuota program 'Kuota Penuh' sudah tersalurkan penuh (2/2). Pengajuan ditolak otomatis oleh sistem.");
        });
        $this->assertContains("Program 'Kuota Penuh': 1 pengajuan pending ditolak otomatis (kuota tersalurkan penuh: 2/2).", $logs);
    }

    public function test_notify_quota_threshold_logs_once_per_bucket(): void
    {
        Cache::shouldReceive('has')->andReturn(false, true);
        Cache::shouldReceive('put')->once();
        Log::shouldReceive('warning')->once();

        $program = $this->createProgram(['name' => 'Kuota 80', 'status' => 'active', 'quota_total' => 10]);
        AssistanceSubmission::factory()->count(8)->create([
            'program_id' => $program->id,
            'status' => 'validated',
        ]);

        $first = $this->automation->notifyQuotaThreshold();
        $second = $this->automation->notifyQuotaThreshold();

        $this->assertCount(1, $first);
        $this->assertStringContainsString('80%', $first[0]);
        $this->assertSame([], $second);
    }

    public function test_notify_quota_threshold_skips_zero_quota(): void
    {
        Cache::shouldReceive('has')->never();

        $this->createProgram(['name' => 'Kuota Nol', 'status' => 'active', 'quota_total' => 0]);

        $this->assertSame([], $this->automation->notifyQuotaThreshold());
    }

    private function createProgram(array $overrides = []): AssistanceProgram
    {
        return AssistanceProgram::query()->create(array_merge([
            'name' => 'Program Test '.uniqid(),
            'description' => 'Deskripsi',
            'status' => 'active',
            'is_active' => true,
        ], $overrides));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        Cache::clearResolvedInstance('cache');
        Log::clearResolvedInstance('log');
        parent::tearDown();
    }
}
