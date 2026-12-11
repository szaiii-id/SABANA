<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\ProgramStatusAutomationInterface;
use App\Jobs\BulkRejectionVerificationJob;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\OutboxEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class ProgramStatusAutomation implements ProgramStatusAutomationInterface
{
    public function __construct(
        private readonly ProgramCache $cache
    ) {}

    public function autoToggleStatuses(): array
    {
        $now = now();
        $logs = [];

        // 1. Aktifkan program draft
        AssistanceProgram::where('status', 'draft')
            ->where('start_date', '<=', $now)
            ->chunkById(100, function ($programs) use (&$logs) {
                foreach ($programs as $program) {
                    $program->update(['status' => 'active']);
                    $logs[] = "Program '{$program->name}' diaktifkan otomatis.";

                    OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);
                }
            });

        // 2. Tutup program expired
        AssistanceProgram::where('status', 'active')
            ->where('end_date', '<', $now)
            ->chunkById(100, function ($programs) use (&$logs) {
                foreach ($programs as $program) {
                    $program->update(['status' => 'closed']);
                    $logs[] = "Program '{$program->name}' ditutup otomatis (melewati end_date).";

                    OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);
                }
            });

        // 3. Tutup program kuota penuh (validated + completed >= quota)
        AssistanceProgram::where('status', 'active')
            ->whereNotNull('quota_total')
            ->chunkById(100, function ($programs) use (&$logs) {
                foreach ($programs as $program) {
                    $count = AssistanceSubmission::where('program_id', $program->id)
                        ->excludeEvaluation()
                        ->whereIn('status', ['validated', 'completed'])
                        ->count();

                    if ($count >= $program->quota_total) {
                        $program->update(['status' => 'closed']);
                        $logs[] = "Program '{$program->name}' ditutup otomatis (kuota penuh: {$count}/{$program->quota_total}).";

                        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);
                    }
                }
            });

        // 4. Auto-reject pending untuk program closed yang completed >= quota
        AssistanceProgram::where('status', 'closed')
            ->whereNotNull('quota_total')
            ->chunkById(100, function ($programs) use (&$logs) {
                foreach ($programs as $program) {
                    $completedCount = AssistanceSubmission::where('program_id', $program->id)
                        ->excludeEvaluation()
                        ->where('status', 'completed')
                        ->count();

                    if ($completedCount >= $program->quota_total) {
                        // Ambil ID submission pending yang akan ditolak
                        $pendingIds = AssistanceSubmission::where('program_id', $program->id)
                            ->excludeEvaluation()
                            ->where('status', 'pending')
                            ->pluck('id')
                            ->toArray();

                        if (empty($pendingIds)) {
                            continue;
                        }

                        // Update massal: pending → rejected
                        $rejectedCount = AssistanceSubmission::whereIn('id', $pendingIds)
                            ->update([
                                'status' => 'rejected',
                                'last_submission_date' => now(),
                            ]);

                        // Dispatch Job untuk catatan verifikasi (async)
                        BulkRejectionVerificationJob::dispatch(
                            $pendingIds,
                            "Kuota program '{$program->name}' sudah tersalurkan penuh ({$completedCount}/{$program->quota_total}). Pengajuan ditolak otomatis oleh sistem."
                        )->afterCommit();

                        $logs[] = "Program '{$program->name}': {$rejectedCount} pengajuan pending ditolak otomatis (kuota tersalurkan penuh: {$completedCount}/{$program->quota_total}).";
                    }
                }
            });

        if (! empty($logs)) {
            $this->cache->flush();
        }

        return $logs;
    }

    public function notifyQuotaThreshold(): array
    {
        $logs = [];

        AssistanceProgram::where('status', AssistanceProgram::STATUS_ACTIVE)
            ->whereNotNull('quota_total')
            ->chunkById(100, function ($programs) use (&$logs) {
                foreach ($programs as $program) {
                    $count = AssistanceSubmission::where('program_id', $program->id)
                        ->excludeEvaluation()
                        ->whereIn('status', ['validated', 'completed'])
                        ->count();

                    if ($program->quota_total == 0) {
                        continue;
                    }

                    $percentage = round(($count / $program->quota_total) * 100, 1);

                    if ($percentage >= 80) {
                        $cacheKey = "quota_warning_{$program->id}_".floor($percentage / 10) * 10;

                        if (! Cache::has($cacheKey)) {
                            Log::warning("SABANA: Kuota program '{$program->name}' sudah {$percentage}% ({$count}/{$program->quota_total}).");

                            Cache::put($cacheKey, true, now()->addHours(24));

                            $logs[] = "Peringatan kuota {$percentage}% untuk '{$program->name}' dicatat.";
                        }
                    }
                }
            });

        return $logs;
    }
}
