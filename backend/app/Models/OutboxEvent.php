<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transactional outbox row. Domain code records events inside the same
 * database transaction as the state change; ProcessOutboxEventsJob then
 * delivers them (dispatching the existing queue jobs) with retry/backoff.
 */
final class OutboxEvent extends Model
{
    public const TYPE_WHATSAPP_SEND = 'whatsapp.send';

    public const TYPE_SUBMISSION_INDEX = 'submission.index';

    public const TYPE_CITIZEN_INDEX = 'citizen.index';

    public const TYPE_EVIDENCE_ANALYZE = 'evidence.analyze';

    public const TYPE_SUBMISSION_SMART_SCORE = 'submission.smart_score';

    public const TYPE_STORAGE_DELETE = 'storage.delete';

    public const TYPE_PROGRAM_INDEX = 'program.index';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    public const MAX_ATTEMPTS = 5;

    protected $fillable = [
        'aggregate_type',
        'aggregate_id',
        'event_type',
        'payload',
        'status',
        'attempts',
        'available_at',
        'processed_at',
        'last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'available_at' => 'datetime',
        'processed_at' => 'datetime',
        'attempts' => 'integer',
    ];

    use HasUuids;

    public static function record(string $eventType, array $payload, ?Model $aggregate = null): self
    {
        return self::query()->create([
            'aggregate_type' => $aggregate?->getMorphClass(),
            'aggregate_id' => $aggregate?->getKey() !== null ? (string) $aggregate->getKey() : null,
            'event_type' => $eventType,
            'payload' => $payload,
            'status' => self::STATUS_PENDING,
            'available_at' => now(),
        ]);
    }

    public function aggregate(): BelongsTo
    {
        return $this->belongsTo(AssistanceSubmission::class, 'aggregate_id');
    }

    public function markProcessed(): void
    {
        $this->update([
            'status' => self::STATUS_PROCESSED,
            'processed_at' => now(),
            'last_error' => null,
        ]);
    }

    public function markFailed(\Throwable $e): void
    {
        $attempts = $this->attempts + 1;

        $this->update([
            'status' => $attempts >= self::MAX_ATTEMPTS ? self::STATUS_FAILED : self::STATUS_PENDING,
            'attempts' => $attempts,
            'available_at' => now()->addSeconds(min(300, 15 * (2 ** $attempts))),
            'last_error' => mb_strimwidth($e->getMessage(), 0, 1000, '…'),
        ]);
    }
}
