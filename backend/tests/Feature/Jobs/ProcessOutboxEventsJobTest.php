<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\Storage\FileStorageInterface;
use App\Jobs\AnalyzeEvidenceJob;
use App\Jobs\CalculateSmartScoreJob;
use App\Jobs\IndexCitizenJob;
use App\Jobs\ProcessOutboxEventsJob;
use App\Jobs\SendWhatsAppJob;
use App\Jobs\SubmissionIndexingJob;
use App\Models\OutboxEvent;
use App\Services\Assistance\SubmissionFileHandler;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ProcessOutboxEventsJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        CarbonImmutable::setTestNow(now());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow(null);

        parent::tearDown();
    }

    public function test_processor_dispatches_jobs_and_marks_events_processed(): void
    {
        $suffix = uniqid();
        $submissionId = 'sub-'.$suffix;

        OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => '6281234567890',
            'message' => 'halo',
        ]);
        OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_INDEX, ['submission_id' => $submissionId]);
        OutboxEvent::record(OutboxEvent::TYPE_CITIZEN_INDEX, ['citizen_id' => 'cit-'.$suffix]);
        OutboxEvent::record(OutboxEvent::TYPE_EVIDENCE_ANALYZE, [
            'evidence_id' => 'ev-'.$suffix,
            'fields' => [['label' => 'NIK', 'key' => 'nik']],
        ]);
        OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_SMART_SCORE, ['submission_id' => $submissionId]);

        (new ProcessOutboxEventsJob)->handle(new SubmissionFileHandler(\Mockery::mock(FileStorageInterface::class)));

        Queue::assertPushed(SendWhatsAppJob::class);
        Queue::assertPushed(SubmissionIndexingJob::class);
        Queue::assertPushed(IndexCitizenJob::class);
        Queue::assertPushed(AnalyzeEvidenceJob::class);
        Queue::assertPushed(CalculateSmartScoreJob::class);

        $this->assertSame(
            0,
            OutboxEvent::query()->where('status', 'pending')->where('available_at', '<=', now())->count()
        );
        $this->assertSame(
            5,
            OutboxEvent::query()
                ->where('status', 'processed')
                ->where('created_at', '>=', now()->subMinutes(5))
                ->whereIn('event_type', [
                    OutboxEvent::TYPE_WHATSAPP_SEND,
                    OutboxEvent::TYPE_SUBMISSION_INDEX,
                    OutboxEvent::TYPE_CITIZEN_INDEX,
                    OutboxEvent::TYPE_EVIDENCE_ANALYZE,
                    OutboxEvent::TYPE_SUBMISSION_SMART_SCORE,
                ])
                ->count()
        );
    }

    public function test_processor_respects_available_at_and_retries_with_backoff(): void
    {
        $future = OutboxEvent::record(OutboxEvent::TYPE_WHATSAPP_SEND, [
            'target' => '6281234567890',
            'message' => 'nanti',
        ]);
        $future->update(['available_at' => now()->addHour()]);

        $broken = OutboxEvent::record('unknown.event_type', []);
        $broken->update(['available_at' => now()->subMinute()]);

        (new ProcessOutboxEventsJob)->handle(new SubmissionFileHandler(\Mockery::mock(FileStorageInterface::class)));

        $this->assertSame('pending', $future->fresh()->status);
        $this->assertSame('pending', $broken->fresh()->status);
        $this->assertSame(1, $broken->fresh()->attempts);
        $this->assertNotNull($broken->fresh()->last_error);
        $this->assertTrue($broken->fresh()->available_at->isFuture());
    }

    public function test_processor_marks_event_failed_after_max_attempts(): void
    {
        $event = OutboxEvent::record('unknown.event_type', []);
        $event->update(['attempts' => OutboxEvent::MAX_ATTEMPTS - 1]);

        (new ProcessOutboxEventsJob)->handle(new SubmissionFileHandler(\Mockery::mock(FileStorageInterface::class)));

        $fresh = $event->fresh();
        $this->assertSame(OutboxEvent::MAX_ATTEMPTS, $fresh->attempts);
        $this->assertSame('failed', $fresh->status);
    }
}
