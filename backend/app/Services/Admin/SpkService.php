<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AssistanceProgram;
use App\Models\AssistanceSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final readonly class SpkService
{
    public function getActivePrograms(?string $search = null): Collection 
    {
        $query = AssistanceProgram::query()
            ->withCount('submissions')
            ->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where(function ($q) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', now());
            })
            ->whereNull('deleted_at');

        if ($search) {
            $query->where('name', 'ilike', "%{$search}%");
        }

        return $query->get(['id', 'name', 'description', 'quota_total', 'criteria', 'status', 'banner_url']);
    }

    /**
     * Ambil summary + criteria (RINGAN - tidak load semua data).
     */
    public function getSpkSummary(string $programId, array $filters = []): array
    {
        $cacheKey = 'spk_summary:' . $programId . ':' . md5(serialize($filters));

        return Cache::tags(['spk'])->remember($cacheKey, now()->addMinutes(10), function () use ($programId, $filters) {
            $program = AssistanceProgram::withTrashed()->find($programId);

            if (!$program) {
                throw new \RuntimeException('Program tidak ditemukan.');
            }

            $criteriaInputs = $program->criteria['inputs'] ?? [];
            $smartInputs = $this->filterSmartInputs($criteriaInputs);

            if (empty($smartInputs)) {
                throw new \RuntimeException('Program tidak memiliki kriteria SMART.');
            }

            $baseQuery = AssistanceSubmission::query()
                ->where('program_id', $programId)
                ->whereNotNull('smart_score')
                ->whereNull('deleted_at');

            if (!empty($filters['village_id'])) {
                $baseQuery->where('village_id', $filters['village_id']);
            } elseif (!empty($filters['district_id'])) {
                $baseQuery->where('district_id', $filters['district_id']);
            } elseif (!empty($filters['regency_id'])) {
                $baseQuery->where('regency_id', $filters['regency_id']);
            }

            if (!empty($filters['status'])) {
                $baseQuery->where('status', $filters['status']);
            }

            $totalAlternatives = $baseQuery->count();

            return [
                'program' => [
                    'id'          => $program->id,
                    'name'        => $program->name,
                    'quota_total' => $program->quota_total,
                ],
                'criteria'          => $smartInputs,
                'summary'           => [
                    'total'    => $totalAlternatives,
                    'quota'    => $program->quota_total ?? 0,
                    'highest'  => round((float) ($baseQuery->max('smart_score') ?? 0), 4),
                    'lowest'   => round((float) ($baseQuery->min('smart_score') ?? 0), 4),
                    'average'  => round((float) ($baseQuery->avg('smart_score') ?? 0), 4),
                    'eligible' => $baseQuery->where('smart_score', '>=', 0.50)->count(),
                ],
                'total_alternatives' => $totalAlternatives,
            ];
        });
    }

    /**
     * Ambil ranking per halaman.
     */
    public function getSpkRankingPage(string $programId, int $page, int $perPage, array $filters = []): array
    {
        $cacheKey = "spk_ranking:{$programId}:{$page}:{$perPage}:" . md5(serialize($filters));

        return Cache::tags(['spk'])->remember($cacheKey, now()->addMinutes(10), function () use ($programId, $page, $perPage, $filters) {
            $query = AssistanceSubmission::query()
                ->select(['id', 'citizen_id', 'status', 'smart_score'])
                ->with(['citizen' => function ($q) {
                    $q->select(['id', 'full_name']);
                }])
                ->where('program_id', $programId)
                ->whereNotNull('smart_score')
                ->whereNull('deleted_at');

            if (!empty($filters['village_id'])) {
                $query->where('village_id', $filters['village_id']);
            } elseif (!empty($filters['district_id'])) {
                $query->where('district_id', $filters['district_id']);
            } elseif (!empty($filters['regency_id'])) {
                $query->where('regency_id', $filters['regency_id']);
            }

            if (!empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            $total = $query->count();
            $offset = ($page - 1) * $perPage;

            $submissions = $query->orderBy('smart_score', 'desc')
                ->offset($offset)
                ->limit($perPage)
                ->get();

            $thresholds = config('sabana.smart.thresholds', [
                'highly_recommended' => 0.70,
                'recommended'        => 0.50,
                'considered'         => 0.30,
            ]);

            $ranking = [];
            foreach ($submissions as $index => $sub) {
                $score = (float) ($sub->smart_score ?? 0);
                $ranking[] = [
                    'rank'           => $offset + $index + 1,
                    'id'             => $sub->id,
                    'name'           => $sub->citizen->full_name ?? '-',
                    'total'          => $score,
                    'status'         => $sub->status,
                    'recommendation' => $this->getRecommendation($score, $thresholds),
                ];
            }

            return [
                'data'        => $ranking,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ];
        });
    }

    /**
     * Ambil matrix per step per halaman.
     */
    public function getSpkMatrixPage(string $programId, string $step, int $page, int $perPage, array $filters = []): array
    {
        $cacheKey = "spk_matrix:{$programId}:{$step}:{$page}:{$perPage}:" . md5(serialize($filters));

        return Cache::tags(['spk'])->remember($cacheKey, now()->addMinutes(10), function () use ($programId, $step, $page, $perPage, $filters) {
            $program = AssistanceProgram::withTrashed()->find($programId);

            if (!$program) {
                throw new \RuntimeException('Program tidak ditemukan.');
            }

            $criteriaInputs = $program->criteria['inputs'] ?? [];
            $smartInputs = $this->filterSmartInputs($criteriaInputs);

            if (empty($smartInputs)) {
                throw new \RuntimeException('Program tidak memiliki kriteria SMART.');
            }


            $criteriaMap = [];
            foreach ($smartInputs as $c) {
                $criteriaMap[$c['key']] = [
                    'type'    => $c['type'] ?? 'number',
                    'sifat'   => $c['sifat'] ?? 'benefit',
                    'weight'  => ((float) ($c['weight'] ?? 0)) / 100,
                    'ideal'   => $this->getIdealValue($c),
                    'options' => $c['options'] ?? null,
                ];
            }

            $query = AssistanceSubmission::query()
                ->select(['id', 'citizen_id', 'submission_data', 'status'])
                ->with(['citizen' => function ($q) {
                    $q->select(['id', 'nik', 'full_name']);
                }])
                ->where('program_id', $programId)
                ->whereNull('deleted_at');

            if (!empty($filters['village_id'])) {
                $query->where('village_id', $filters['village_id']);
            } elseif (!empty($filters['district_id'])) {
                $query->where('district_id', $filters['district_id']);
            } elseif (!empty($filters['regency_id'])) {
                $query->where('regency_id', $filters['regency_id']);
            }

            if (!empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            $total = $query->count();
            $offset = ($page - 1) * $perPage;

            $submissions = (clone $query)
                ->orderBy('smart_score', 'desc')
                ->offset($offset)
                ->limit($perPage)
                ->get();
                
            $rows = [];

            foreach ($submissions as $submission) {
                $data = $submission->submission_data ?? [];
                break; // Cuma 1 aja
            }

            foreach ($submissions as $submission) {
                $data = $submission->submission_data ?? [];

                $row = [
                    'id'     => $submission->id,
                    'nik'    => $submission->citizen->nik ?? '-',
                    'name'   => $submission->citizen->full_name ?? '-',
                    'status' => $submission->status,
                ];

                $totalScore = 0.0;

                foreach ($smartInputs as $c) {
                    $key = $c['key'];
                    $raw = $data[$key] ?? 0;

                    if (($c['type'] ?? '') === 'select' && !empty($c['options'])) {
                        $option  = collect($c['options'])->firstWhere('value', $raw);
                        $value   = (float) ($option['score'] ?? 0);
                        $display = (string) $raw;
                    } else {
                        $value   = (float) $raw;
                        $display = $c['type'] === 'currency'
                            ? 'Rp ' . number_format($value, 0, ',', '.')
                            : (string) $raw;
                    }

                    $cm    = $criteriaMap[$key];
                    $norm  = $this->normalize($value, $cm['ideal'], $cm['sifat'], $cm['type']);
                    $score = $norm * $cm['weight'];

                    if ($step === 'decision') {
                        $row[$key] = [
                            'raw'     => $raw,
                            'value'   => $value,
                            'display' => $display,
                        ];
                    } elseif ($step === 'normalized') {
                        $row[$key] = $norm;
                        $row[$key . '_raw'] = $value;
                    } elseif ($step === 'weighted') {
                        $row[$key . '_weighted'] = round($score, 4);
                        $row[$key . '_norm'] = $norm;
                        $row[$key . '_weight'] = round($cm['weight'], 4);
                    }

                    $totalScore += $score;
                }

                if ($step === 'weighted') {
                    $row['total'] = round($totalScore, 4);
                }

                $rows[] = $row;
            }

            return [
                'data'        => $rows,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ];
        });
    }

    private function filterSmartInputs(array $inputs): array
    {
        return array_values(array_filter($inputs, function (array $input): bool {
            $sifat  = $input['sifat'] ?? 'none';
            $weight = (float) ($input['weight'] ?? 0);
            $type   = $input['type'] ?? '';

            if (!in_array($sifat, ['benefit', 'cost'], true)) return false;
            if ($weight <= 0) return false;
            if (!in_array($type, ['number', 'decimal', 'currency', 'select'], true)) return false;

            return true;
        }));
    }

    private function getIdealValue(array $criteria): float
    {
        if (($criteria['type'] ?? '') === 'select') {
            $options = $criteria['options'] ?? [];
            $max = !empty($options) ? collect($options)->max('score') : 100;
            return (float) ($max ?: 100);
        }

        return (float) ($criteria['ideal_value'] ?? 0);
    }

    private function normalize(float $value, float $ideal, string $sifat, string $type): float
    {
        if ($ideal <= 0) return 0.0;

        if ($type === 'select') {
            return round(min($value / $ideal, 1.0), 4);
        }

        if ($sifat === 'benefit') {
            return round(min($value / $ideal, 1.0), 4);
        }

        return round(max(($ideal - $value) / $ideal, 0.0), 4);
    }

    private function getRecommendation(float $score, array $thresholds): array
    {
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