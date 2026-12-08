<?php

declare(strict_types=1);

namespace App\Services\Assistance;

use Illuminate\Support\Collection;

final class SubmissionHistoryBuilder
{
    public function build(Collection $submissions): Collection
    {
        return $submissions
            ->groupBy('program_id')
            ->map(function (Collection $submissions) {

                $sorted = $submissions->sortBy('created_at');
                $first = $sorted->first();
                $latest = $sorted->last();

                // Build timeline dari semua status
                $timeline = $sorted->map(function ($sub) {
                    return [
                        'id' => $sub->id,
                        'status' => $sub->status,
                        'label' => $this->getTimelineLabel($sub->status),
                        'date' => $sub->created_at->format('Y-m-d'),
                        'color' => $this->getTimelineColor($sub->status),
                    ];
                })->values()->toArray();

                // Tambahkan node akhir jika hasil evaluasi
                if ($latest->id !== $first->id) {
                    if ($latest->status === 'validated') {
                        $timeline[] = [
                            'id' => $latest->id,
                            'status' => 'evaluation_approved',
                            'label' => 'Dilanjutkan',
                            'date' => $latest->created_at->format('Y-m-d'),
                            'color' => 'green',
                        ];
                    } elseif (in_array($latest->status, ['rejected', 'revoked'])) {
                        $timeline[] = [
                            'id' => $latest->id,
                            'status' => 'evaluation_revoked',
                            'label' => 'Dihentikan',
                            'date' => $latest->created_at->format('Y-m-d'),
                            'color' => 'red',
                        ];
                    }
                }

                return [
                    'program_id' => $first->program_id,
                    'program_name' => $first->program->name ?? null,
                    'registration_number' => $first->registration_number,
                    'current_status' => $latest->status,
                    'current_status_label' => $this->getTimelineLabel($latest->status),
                    'is_evaluation' => $first->status === 'evaluation_pending',
                    'timeline' => $timeline,
                    'latest_submission_id' => $latest->id,
                    'latest_submission' => $latest,
                    'program' => $first->program,
                    'revision_items' => $latest->revision_items ?? [],
                    'admin_note' => $latest->verifications()
                        ->whereIn('action_type', ['revision_requested', 'rejected'])
                        ->latest()
                        ->value('notes'),
                ];
            })
            ->sortByDesc(fn ($item) => $item['latest_submission']->created_at ?? '0')
            ->values();
    }

    private function getTimelineLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Diajukan',
            'needs_revision' => 'Perlu Revisi',
            'validated' => 'Disetujui',
            'completed' => 'Disalurkan',
            'rejected' => 'Ditolak',
            'evaluation_pending' => 'Evaluasi 6 Bulan',
            'revoked' => 'Dihentikan',
            'evaluation_approved' => 'Dilanjutkan',
            'evaluation_revoked' => 'Dihentikan',
            default => $status,
        };
    }

    private function getTimelineColor(string $status): string
    {
        return match ($status) {
            'pending' => 'blue',
            'needs_revision' => 'yellow',
            'validated' => 'green',
            'completed' => 'green',
            'rejected' => 'red',
            'evaluation_pending' => 'orange',
            'revoked' => 'red',
            'evaluation_approved' => 'green',
            'evaluation_revoked' => 'red',
            default => 'gray',
        };
    }
}
