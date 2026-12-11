<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\OutboxEvent;
use App\Services\Assistance\SubmissionFileHandler;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Drains the transactional outbox: claims due events, dispatches the
 * existing queue jobs for each one, and records retry/backoff state.
 * Scheduled every minute (see routes/console.php); safe to overlap via
 * the unique lock and withoutOverlapping on the schedule.
 */
final class ProcessOutboxEventsJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $uniqueFor = 120;

    private const BATCH_SIZE = 100;

    public function handle(SubmissionFileHandler $files): void
    {
        $events = $this->claimDueEvents();

        foreach ($events as $event) {
            try {
                $this->deliver($event, $files);
                $event->markProcessed();
            } catch (Throwable $e) {
                Log::error('Outbox delivery failed', [
                    'outbox_id' => $event->id,
                    'event_type' => $event->event_type,
                    'error' => $e->getMessage(),
                ]);
                $event->markFailed($e);
            }
        }
    }

    /**
     * @return Collection<int, OutboxEvent>
     */
    private function claimDueEvents(): Collection
    {
        return DB::transaction(static function (): Collection {
            $events = OutboxEvent::query()
                ->where('status', OutboxEvent::STATUS_PENDING)
                ->where('available_at', '<=', now())
                ->orderBy('created_at')
                ->limit(self::BATCH_SIZE)
                ->lockForUpdate()
                ->get();

            foreach ($events as $event) {
                $event->update(['status' => OutboxEvent::STATUS_PROCESSING]);
            }

            return $events;
        });
    }

    private function deliver(OutboxEvent $event, SubmissionFileHandler $files): void
    {
        $payload = $event->payload ?? [];

        match ($event->event_type) {
            OutboxEvent::TYPE_WHATSAPP_SEND => SendWhatsAppJob::dispatch(
                (string) ($payload['target'] ?? ''),
                (string) ($payload['message'] ?? '')
            ),
            OutboxEvent::TYPE_SUBMISSION_INDEX => SubmissionIndexingJob::dispatch(
                (string) ($payload['submission_id'] ?? $event->aggregate_id),
                'index'
            ),
            OutboxEvent::TYPE_CITIZEN_INDEX => IndexCitizenJob::dispatch(
                (string) ($payload['citizen_id'] ?? $event->aggregate_id)
            ),
            OutboxEvent::TYPE_EVIDENCE_ANALYZE => AnalyzeEvidenceJob::dispatch(
                (string) ($payload['evidence_id'] ?? ''),
                (array) ($payload['fields'] ?? [])
            ),
            OutboxEvent::TYPE_SUBMISSION_SMART_SCORE => CalculateSmartScoreJob::dispatch(
                (string) ($payload['submission_id'] ?? $event->aggregate_id)
            ),
            OutboxEvent::TYPE_STORAGE_DELETE => $files->cleanup((array) ($payload['public_ids'] ?? [])),
            OutboxEvent::TYPE_PROGRAM_INDEX => dispatch(new IndexProgramJob(
                (string) ($payload['program_id'] ?? $event->aggregate_id),
                (string) ($payload['action'] ?? 'index')
            )),
            default => throw new \InvalidArgumentException("Unknown outbox event type: {$event->event_type}"),
        };
    }
}
