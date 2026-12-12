<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AssistanceSubmission;
use Illuminate\Support\Facades\Log;

final class VerificationQuotaManager
{
    /**
     * Tutup program jika kuota validated + completed sudah penuh.
     */
    public function closeIfQuotaFull(AssistanceSubmission $submission): void
    {
        $program = $submission->program;

        if (! $program || ! $program->quota_total || $program->quota_total <= 0) {
            return;
        }

        $count = AssistanceSubmission::where('program_id', $program->id)
            ->excludeEvaluation()
            ->whereIn('status', ['validated', 'completed'])
            ->count();

        if ($count >= $program->quota_total && $program->status === 'active') {
            $program->update(['status' => 'closed']);

            Log::info('Program closed after approve', [
                'program_id' => $program->id,
                'program_name' => $program->name,
                'count' => $count,
                'quota' => $program->quota_total,
            ]);
        }
    }

    /**
     * Buka kembali program jika kuota validated + completed masih tersedia.
     */
    public function reopenIfQuotaAvailable(AssistanceSubmission $submission): void
    {
        $program = $submission->program;

        if (! $program || ! $program->quota_total || $program->quota_total <= 0) {
            return;
        }

        if ($program->status !== 'closed') {
            return;
        }

        $count = AssistanceSubmission::where('program_id', $program->id)
            ->excludeEvaluation()
            ->whereIn('status', ['validated', 'completed'])
            ->count();

        if ($count < $program->quota_total) {
            $program->update(['status' => 'active']);

            Log::info('Program reopened after unvalidate', [
                'program_id' => $program->id,
                'program_name' => $program->name,
                'count' => $count,
                'quota' => $program->quota_total,
            ]);
        }
    }
}
