<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\ProgramStatusAutomationInterface;
use App\Contracts\Storage\FileStorageInterface;
use App\Exceptions\DomainException;
use App\Exceptions\ProgramHasActiveSubmissionsException;
use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use App\Models\OutboxEvent;
use App\Repositories\Contracts\ProgramRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class ProgramService
{
    public function __construct(
        private readonly ProgramRepositoryInterface $programRepository,
        private readonly FileStorageInterface $storage,
        private readonly ProgramDataBuilder $dataBuilder,
        private readonly ProgramCache $cache,
        private readonly ProgramStatusAutomationInterface $automation
    ) {}

    public function getList(array $filters): LengthAwarePaginator
    {
        return $this->programRepository->getAll($filters);
    }

    public function createProgram(array $data, ?UploadedFile $banner = null): AssistanceProgram
    {
        // Cegah duplikasi nama (user klik 2x saat jaringan lambat)
        if (AssistanceProgram::where('name', $data['name'])->exists()) {
            throw new DomainException("Program dengan nama '{$data['name']}' sudah ada.");
        }

        $data['slug'] = $this->dataBuilder->generateUniqueSlug($data['name']);
        $data['status'] = $data['status'] ?? 'draft';

        if ($banner) {
            $upload = $this->storage->upload($banner, 'programs');
            $data['banner_url'] = $upload['url'];
            $data['banner_public_id'] = $upload['public_id'];
        }

        $aiConfig = $this->dataBuilder->buildAiConfig($data['criteria'] ?? []);
        if ($aiConfig !== null) {
            $data['ai_config'] = $aiConfig;
        }

        $program = $this->programRepository->create($data);

        $this->cache->flush();

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'index']);

        return $program;
    }

    public function updateProgram(string $id, array $data, ?UploadedFile $banner = null): AssistanceProgram
    {
        $program = $this->programRepository->findById($id);

        if (! $program) {
            throw new ModelNotFoundException("Program dengan ID {$id} tidak ditemukan.");
        }

        if (! empty($data['name'])) {
            if ($this->programRepository->existsByNameExcludingId($data['name'], $id)) {
                throw new DomainException("Nama program '{$data['name']}' sudah digunakan.");
            }

            $data['slug'] = $this->dataBuilder->generateUniqueSlug($data['name'], $id);
        }

        if ($banner) {
            if ($program->banner_public_id) {
                $this->storage->delete($program->banner_public_id);
            }
            $upload = $this->storage->upload($banner, 'programs');
            $data['banner_url'] = $upload['url'];
            $data['banner_public_id'] = $upload['public_id'];
        }

        // Simpan old values
        $oldAiConfig = $program->ai_config;
        $oldCriteria = $program->criteria['inputs'] ?? [];

        // Siapkan ai_config dari files
        $aiConfig = $this->dataBuilder->buildAiConfig($data['criteria'] ?? []);
        if ($aiConfig !== null) {
            $data['ai_config'] = $aiConfig;
        }

        $this->programRepository->update($program, $data);
        $program = $this->programRepository->findById($id);

        // New values after update
        $newAiConfig = $program->ai_config;
        $newCriteria = $program->criteria['inputs'] ?? [];

        // Hanya jalankan job jika benar-benar berubah
        $aiChanged = $oldAiConfig !== $newAiConfig;
        $criteriaChanged = $this->dataBuilder->isCriteriaChanged($oldCriteria, $newCriteria);

        if ($aiChanged) {
            \Log::info('Program update: AI config changed, dispatching AnalyzeEvidenceJob', ['program_id' => $id]);
            $program->submissions()
                ->whereIn('status', AssistanceSubmission::ACTIVE_STATUSES)
                ->with('evidences:id,submission_id')
                ->select('id')
                ->chunk(500, function ($submissions) {
                    foreach ($submissions as $submission) {
                        foreach ($submission->evidences as $evidence) {
                            OutboxEvent::record(OutboxEvent::TYPE_EVIDENCE_ANALYZE, [
                                'evidence_id' => $evidence->id,
                                'fields' => [],
                            ], $submission);
                        }
                    }
                });
        }

        if ($criteriaChanged) {
            \Log::info('Program update: Criteria changed, dispatching CalculateSmartScoreJob', ['program_id' => $id]);
            $program->submissions()
                ->whereIn('status', AssistanceSubmission::ACTIVE_STATUSES)
                ->select('id')
                ->chunk(500, function ($submissions) {
                    foreach ($submissions as $submission) {
                        OutboxEvent::record(OutboxEvent::TYPE_SUBMISSION_SMART_SCORE, [
                            'submission_id' => $submission->id,
                        ], $submission);
                    }
                });
        }

        $this->cache->flush();

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);

        return $program;
    }

    public function deleteProgram(string $id): void
    {
        $program = $this->programRepository->findById($id);

        if (! $program) {
            throw new ModelNotFoundException("Program dengan ID {$id} tidak ditemukan.");
        }

        $activeSubmissions = $program->submissions()
            ->whereIn('status', AssistanceSubmission::ACTIVE_STATUSES)
            ->count();

        if ($activeSubmissions > 0) {
            throw new ProgramHasActiveSubmissionsException($id, $activeSubmissions);
        }

        if ($program->banner_public_id) {
            $this->storage->delete($program->banner_public_id);
        }

        $this->programRepository->delete($program);

        $this->cache->flush();

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $id, 'action' => 'delete']);
    }

    public function uploadBanner(string $id, UploadedFile $file): AssistanceProgram
    {
        $program = $this->programRepository->findById($id);

        if (! $program) {
            throw new ModelNotFoundException("Program dengan ID {$id} tidak ditemukan.");
        }

        if ($program->banner_public_id) {
            $this->storage->delete($program->banner_public_id);
        }

        $upload = $this->storage->upload($file, 'programs');

        $this->programRepository->update($program, [
            'banner_url' => $upload['url'],
            'banner_public_id' => $upload['public_id'],
        ]);

        $program = $this->programRepository->findById($id);

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);

        return $program;
    }

    public function closeProgram(string $id): AssistanceProgram
    {
        $program = $this->programRepository->findById($id);

        if (! $program) {
            throw new ModelNotFoundException("Program dengan ID {$id} tidak ditemukan.");
        }

        if ($program->status !== 'active') {
            throw new DomainException('Hanya program aktif yang dapat ditutup.');
        }

        $this->programRepository->update($program, ['status' => 'closed']);
        $program = $this->programRepository->findById($id);

        $this->cache->flush();

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);

        return $program;
    }

    public function reopenProgram(string $id): AssistanceProgram
    {
        $program = $this->programRepository->findById($id);

        if (! $program) {
            throw new ModelNotFoundException("Program dengan ID {$id} tidak ditemukan.");
        }

        if ($program->status !== 'closed') {
            throw new DomainException('Hanya program tertutup yang dapat dibuka kembali.');
        }

        $this->programRepository->update($program, ['status' => 'active']);
        $program = $this->programRepository->findById($id);

        $this->cache->flush();

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $program->id, 'action' => 'update']);

        return $program;
    }

    public function autoToggleStatuses(): array
    {
        return $this->automation->autoToggleStatuses();
    }

    public function notifyQuotaThreshold(): array
    {
        return $this->automation->notifyQuotaThreshold();
    }

    public function duplicateProgram(string $id): AssistanceProgram
    {
        $original = $this->programRepository->findById($id);

        if (! $original) {
            throw new ModelNotFoundException("Program dengan ID {$id} tidak ditemukan.");
        }

        $baseName = $original->name;
        $newName = $baseName;
        $counter = 2;

        while (AssistanceProgram::where('name', $newName)->exists()) {
            $newName = $baseName.' '.$counter;
            $counter++;
        }

        $newProgram = $this->programRepository->create([
            'name' => $newName,
            'slug' => Str::slug($newName.'-'.now()->timestamp),
            'description' => $original->description,
            'criteria' => $original->criteria,
            'ai_config' => $original->ai_config,
            'start_date' => null,
            'end_date' => null,
            'quota_total' => null,
            'benefit_amount' => $original->benefit_amount,
            'status' => 'draft',
        ]);

        OutboxEvent::record(OutboxEvent::TYPE_PROGRAM_INDEX, ['program_id' => $newProgram->id, 'action' => 'index']);

        return $newProgram;
    }

    public function getActivePrograms(): Collection
    {
        $activeIds = $this->cache->activeIds();

        return AssistanceProgram::whereIn('id', $activeIds)->get();
    }

    public function getActiveProgramsWithSubmissionStatus(?string $citizenId): Collection
    {
        $programs = $this->getActivePrograms();

        if ($citizenId) {
            $submittedIds = AssistanceSubmission::where('citizen_id', $citizenId)
                ->whereIn('program_id', $programs->pluck('id'))
                ->whereIn('status', AssistanceSubmission::ACTIVE_STATUSES)
                ->pluck('program_id')
                ->unique()
                ->toArray();

            $programs->each(function ($program) use ($submittedIds) {
                $program->has_submitted = in_array($program->id, $submittedIds, true);
            });
        }

        return $programs;
    }
}
