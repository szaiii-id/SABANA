<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Single source of truth for assistance submission statuses.
 *
 * The string values are the persisted database representation and must
 * never change without a data migration.
 */
enum SubmissionStatus: string
{
    case Pending = 'pending';
    case Validated = 'validated';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case NeedsRevision = 'needs_revision';
    case EvaluationPending = 'evaluation_pending';
    case Revoked = 'revoked';

    /**
     * Statuses that keep a citizen tied to a program (one active submission).
     *
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::Pending->value,
            self::Validated->value,
            self::EvaluationPending->value,
            self::NeedsRevision->value,
            self::Revoked->value,
        ];
    }

    /**
     * Statuses that consume program quota. This is the one definition used
     * by both submission (submit) and approval (verify) so the two flows
     * can never disagree again.
     *
     * @return list<string>
     */
    public static function quotaValues(): array
    {
        return [
            self::Pending->value,
            self::Validated->value,
            self::NeedsRevision->value,
            self::Completed->value,
        ];
    }

    /**
     * Allowed forward transitions. Terminal states (rejected) have none.
     *
     * @return list<self>
     */
    public function allowedTargets(): array
    {
        return match ($this) {
            self::Pending => [self::Validated, self::Rejected, self::NeedsRevision, self::EvaluationPending],
            self::NeedsRevision => [self::Pending],
            self::EvaluationPending => [self::Validated, self::Revoked],
            self::Validated => [self::Completed, self::Pending],
            // Post-evaluation revocation retroactively revokes a completed aid.
            self::Completed => [self::Revoked],
            self::Rejected, self::Revoked => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTargets(), true);
    }
}
