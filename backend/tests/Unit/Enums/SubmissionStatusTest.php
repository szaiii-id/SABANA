<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\AdminRole;
use App\Enums\SubmissionStatus;
use App\Models\AssistanceSubmission;
use PHPUnit\Framework\TestCase;

final class SubmissionStatusTest extends TestCase
{
    public function test_quota_values_match_model_constants(): void
    {
        $this->assertSame(
            AssistanceSubmission::QUOTA_STATUSES,
            SubmissionStatus::quotaValues()
        );
        $this->assertSame(
            ['pending', 'validated', 'needs_revision', 'completed'],
            SubmissionStatus::quotaValues()
        );
    }

    public function test_active_values_exclude_terminal_rejected_and_completed(): void
    {
        $this->assertContains('pending', SubmissionStatus::activeValues());
        $this->assertNotContains('rejected', SubmissionStatus::activeValues());
        $this->assertNotContains('completed', SubmissionStatus::activeValues());
    }

    public function test_allowed_transitions_follow_the_lifecycle(): void
    {
        $this->assertTrue(SubmissionStatus::Pending->canTransitionTo(SubmissionStatus::Validated));
        $this->assertTrue(SubmissionStatus::Pending->canTransitionTo(SubmissionStatus::Rejected));
        $this->assertTrue(SubmissionStatus::NeedsRevision->canTransitionTo(SubmissionStatus::Pending));
        $this->assertTrue(SubmissionStatus::Validated->canTransitionTo(SubmissionStatus::Completed));
        $this->assertTrue(SubmissionStatus::EvaluationPending->canTransitionTo(SubmissionStatus::Revoked));
        $this->assertFalse(SubmissionStatus::Rejected->canTransitionTo(SubmissionStatus::Pending));
        $this->assertFalse(SubmissionStatus::Completed->canTransitionTo(SubmissionStatus::Validated));
        $this->assertTrue(SubmissionStatus::Completed->canTransitionTo(SubmissionStatus::Revoked));
    }

    public function test_admin_role_values_match_persisted_strings(): void
    {
        $this->assertSame(
            ['super_admin', 'regency_admin', 'district_admin', 'village_officer'],
            array_column(AdminRole::cases(), 'value')
        );
    }
}
