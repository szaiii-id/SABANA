<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Exceptions\DomainException;
use App\Models\AssistanceSubmission;

final class VerificationGuard
{
    public function validateStatus(?AssistanceSubmission $submission, string $expected, string $actionLabel): void
    {
        if (! $submission) {
            throw new DomainException('Pengajuan tidak ditemukan.');
        }

        if ($submission->status !== $expected) {
            throw new DomainException("Hanya pengajuan dengan status '{$expected}' yang bisa {$actionLabel}.");
        }
    }

    public function validateProgramActive(AssistanceSubmission $submission): void
    {
        $program = $submission->program;

        if (! $program) {
            throw new DomainException('Program tidak ditemukan.');
        }

        $now = now();

        if ($program->start_date && $now->lt($program->start_date)) {
            throw new DomainException("Program '{$program->name}' belum dimulai. Mulai tanggal: {$program->start_date->format('d M Y')}.");
        }

        if ($program->end_date && $now->gt($program->end_date)) {
            throw new DomainException("Program '{$program->name}' sudah berakhir pada: {$program->end_date->format('d M Y')}.");
        }
    }

    public function validateQuotaAvailable(AssistanceSubmission $submission): void
    {
        $program = $submission->program;

        if (! $program || ! $program->quota_total || $program->quota_total <= 0) {
            return;
        }

        $approvedCount = AssistanceSubmission::where('program_id', $program->id)
            ->excludeEvaluation()
            ->where('id', '!=', $submission->id)
            ->whereIn('status', AssistanceSubmission::QUOTA_STATUSES)
            ->whereNull('deleted_at')
            ->count();

        if ($approvedCount >= $program->quota_total) {
            throw new DomainException("Kuota program '{$program->name}' sudah terpenuhi ({$program->quota_total}/{$program->quota_total}).");
        }
    }
}
