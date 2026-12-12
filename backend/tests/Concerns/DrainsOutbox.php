<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Contracts\Storage\FileStorageInterface;
use App\Jobs\ProcessOutboxEventsJob;
use App\Models\OutboxEvent;
use App\Services\Assistance\SubmissionFileHandler;
use Illuminate\Support\Facades\Schema;
use Mockery;

/**
 * Runs the outbox processor synchronously so tests can assert on the
 * jobs it dispatches (SendWhatsAppJob, indexing jobs, ...) instead of
 * on fire-and-forget dispatches.
 *
 * Events left pending by earlier tests (recorded outside a transaction)
 * are discarded first so each test only drains its own events. Stale
 * events are identified by the IDs present at setUp time, which is
 * immune to same-second timestamp ties.
 */
trait DrainsOutbox
{
    /**
     * @var array<int, string>
     */
    private array $staleOutboxIds = [];

    protected function setUpDrainsOutbox(): void
    {
        if (! Schema::hasTable('outbox_events')) {
            return;
        }

        $this->staleOutboxIds = OutboxEvent::query()
            ->where('status', OutboxEvent::STATUS_PENDING)
            ->pluck('id')
            ->all();
    }

    protected function drainOutbox(): void
    {
        if ($this->staleOutboxIds !== []) {
            OutboxEvent::query()->whereIn('id', $this->staleOutboxIds)->delete();
        }

        (new ProcessOutboxEventsJob)->handle(
            new SubmissionFileHandler(Mockery::mock(FileStorageInterface::class))
        );
    }
}
