<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\SubmissionStatus;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\AssistanceSubmission;
use App\Models\OutboxEvent;
use App\Repositories\Contracts\VerificationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final readonly class VerificationService
{
    public function __construct(
        private VerificationRepositoryInterface $repository,
        private SmartCalculationService $smartService,
        private VerificationGuard $guards,
        private VerificationQuotaManager $quota,
        private VerificationNotifier $notifier,
        private AdminRegionScope $regionScope,
    ) {}

    /*
    |--------------------------------------------------------------------------
    | LIST & DETAIL
    |--------------------------------------------------------------------------
    */

    public function getList(Admin $admin, array $filters): LengthAwarePaginator
    {
        return $this->repository->getByWilayah($admin, $filters);
    }

    public function getDetail(string $id, Admin $admin): ?AssistanceSubmission
    {
        $submission = $this->repository->findById($id);

        if ($submission) {
            $this->regionScope->assertPermits($admin, $submission);
        }

        return $submission;
    }

    /*
    |--------------------------------------------------------------------------
    | AKSI VERIFIKASI
    |--------------------------------------------------------------------------
    */

    public function approve(string $id, Admin $actor): AssistanceSubmission
    {
        $submission = DB::transaction(function () use ($id, $actor) {
            $submission = $this->repository->findByIdWithLock($id);

            $this->regionScope->assertPermits($actor, $submission);

            $this->guards->validateStatus($submission, 'pending', 'disetujui');
            $submission->assertCanTransitionTo(SubmissionStatus::Validated);
            $this->guards->validateProgramActive($submission);
            $this->guards->validateQuotaAvailable($submission);

            $this->repository->updateStatus($submission, 'validated');

            $this->repository->createVerificationRecord([
                'submission_id' => $submission->id,
                'admin_id' => $actor->id,
                'admin_name' => $actor->name,
                'action_type' => 'approved',
            ]);

            // ✅ Jika kuota penuh setelah approve, tutup program
            $this->quota->closeIfQuotaFull($submission);

            $this->repository->clearVerificationListCache();

            $this->notifier->send($submission, 'DISETUJUI');
            OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_INDEX, [
                'submission_id' => $submission->id,
            ], $submission);

            return $submission;
        });

        return $submission->fresh();
    }

    public function reject(string $id, string $notes, Admin $actor): AssistanceSubmission
    {
        $submission = DB::transaction(function () use ($id, $notes, $actor) {
            $submission = $this->repository->findByIdWithLock($id);

            $this->regionScope->assertPermits($actor, $submission);

            $this->guards->validateStatus($submission, 'pending', 'ditolak');
            $submission->assertCanTransitionTo(SubmissionStatus::Rejected);

            if (empty(trim($notes))) {
                throw new DomainException('Alasan penolakan wajib diisi.');
            }

            $this->repository->updateStatus($submission, 'rejected');

            $this->repository->createVerificationRecord([
                'submission_id' => $submission->id,
                'admin_id' => $actor->id,
                'admin_name' => $actor->name,
                'action_type' => 'rejected',
                'notes' => trim($notes),
            ]);

            $this->repository->clearVerificationListCache();

            $this->notifier->send($submission, 'DITOLAK', $notes);
            OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_INDEX, [
                'submission_id' => $submission->id,
            ], $submission);

            return $submission;
        });

        return $submission->fresh();
    }

    public function requestRevision(
        string $id,
        string $notes,
        Admin $actor,
        array $revisionItems = []
    ): AssistanceSubmission {
        $submission = DB::transaction(function () use ($id, $notes, $actor, $revisionItems) {
            $submission = $this->repository->findByIdWithLock($id);

            $this->regionScope->assertPermits($actor, $submission);

            $this->guards->validateStatus($submission, 'pending', 'diminta revisi');
            $submission->assertCanTransitionTo(SubmissionStatus::NeedsRevision);

            if (empty(trim($notes))) {
                throw new DomainException('Catatan revisi wajib diisi.');
            }

            $this->repository->updateStatus($submission, 'needs_revision');

            $this->repository->createVerificationRecord([
                'submission_id' => $submission->id,
                'admin_id' => $actor->id,
                'admin_name' => $actor->name,
                'action_type' => 'revision_requested',
                'notes' => trim($notes),
                'revision_items' => $revisionItems,
            ]);

            $this->repository->clearVerificationListCache();

            $this->notifier->send($submission, 'DIMINTA PERBAIKAN', $notes);
            OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_INDEX, [
                'submission_id' => $submission->id,
            ], $submission);

            return $submission;
        });

        return $submission->fresh();
    }

    public function complete(string $id, Admin $actor): AssistanceSubmission
    {
        $submission = DB::transaction(function () use ($id, $actor) {
            $submission = $this->repository->findByIdWithLock($id);

            $this->regionScope->assertPermits($actor, $submission);

            $this->guards->validateStatus($submission, 'validated', 'diselesaikan');
            $submission->assertCanTransitionTo(SubmissionStatus::Completed);

            $submission->update([
                'status' => 'completed',
                'last_submission_date' => now(),
            ]);

            $this->repository->createVerificationRecord([
                'submission_id' => $submission->id,
                'admin_id' => $actor->id,
                'admin_name' => $actor->name,
                'action_type' => 'completed',
            ]);

            $this->repository->clearVerificationListCache();

            $this->notifier->send($submission, 'SELESAI DISALURKAN');
            OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_INDEX, [
                'submission_id' => $submission->id,
            ], $submission);

            return $submission;
        });

        return $submission->fresh();
    }

    public function unvalidate(string $id, string $notes, Admin $actor): AssistanceSubmission
    {
        $submission = DB::transaction(function () use ($id, $notes, $actor) {
            $submission = $this->repository->findByIdWithLock($id);

            $this->regionScope->assertPermits($actor, $submission);

            $this->guards->validateStatus($submission, 'validated', 'dibatalkan persetujuannya');
            $submission->assertCanTransitionTo(SubmissionStatus::Pending);

            if (empty(trim($notes))) {
                throw new DomainException('Alasan pembatalan wajib diisi.');
            }

            $this->repository->updateStatus($submission, 'pending');

            // ✅ Jika program tertutup karena kuota, cek apakah bisa dibuka kembali
            $this->quota->reopenIfQuotaAvailable($submission);

            $this->repository->createVerificationRecord([
                'submission_id' => $submission->id,
                'admin_id' => $actor->id,
                'admin_name' => $actor->name,
                'action_type' => 'unvalidated',
                'notes' => trim($notes),
            ]);

            $this->repository->clearVerificationListCache();

            $this->notifier->send($submission, 'DIBATALKAN PERSETUJUANNYA', $notes);
            OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_INDEX, [
                'submission_id' => $submission->id,
            ], $submission);

            return $submission;
        });

        return $submission->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | BULK COMPLETE
    |--------------------------------------------------------------------------
    */

    public function bulkComplete(array $ids, Admin $actor): int
    {
        return DB::transaction(function () use ($ids, $actor) {
            $submissions = [];
            foreach ($ids as $id) {
                $submission = $this->repository->findByIdWithLock($id);

                $this->regionScope->assertPermits($actor, $submission);

                if (! $submission) {
                    throw new DomainException("Pengajuan dengan ID {$id} tidak ditemukan.");
                }

                $submission->assertCanTransitionTo(SubmissionStatus::Completed);

                $submissions[] = $submission;
            }

            foreach ($submissions as $submission) {
                $submission->update([
                    'status' => 'completed',
                    'last_submission_date' => now(),
                ]);

                $this->repository->createVerificationRecord([
                    'submission_id' => $submission->id,
                    'admin_id' => $actor->id,
                    'admin_name' => $actor->name,
                    'action_type' => 'completed',
                ]);
            }

            $this->repository->clearVerificationListCache();

            return count($submissions);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | SMART
    |--------------------------------------------------------------------------
    */

    public function getRecommendation(?float $score, ?array $customThresholds = null): array
    {
        if ($score === null) {
            return ['label' => 'Belum Dinilai', 'color' => 'gray'];
        }

        $thresholds = $customThresholds ?? config('sabana.smart.thresholds', [
            'highly_recommended' => 0.70,
            'recommended' => 0.50,
            'considered' => 0.30,
        ]);

        if ($score >= $thresholds['highly_recommended']) {
            return ['label' => 'Sangat Direkomendasikan', 'color' => 'green'];
        }
        if ($score >= $thresholds['recommended']) {
            return ['label' => 'Direkomendasikan', 'color' => 'yellow'];
        }
        if ($score >= $thresholds['considered']) {
            return ['label' => 'Dipertimbangkan', 'color' => 'orange'];
        }

        return ['label' => 'Tidak Direkomendasikan', 'color' => 'red'];
    }
}
