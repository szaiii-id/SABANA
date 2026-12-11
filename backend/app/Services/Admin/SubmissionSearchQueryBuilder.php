<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\SubmissionSearchDTO;

/**
 * Pure builder for Elasticsearch submission queries.
 * No I/O: safe to unit test and reuse from any caller.
 */
final class SubmissionSearchQueryBuilder
{
    public function buildQuery(SubmissionSearchDTO $dto): array
    {
        $must = [];
        $filter = [];

        $filter[] = ['exists' => ['field' => 'citizen_id']];
        $filter[] = ['exists' => ['field' => 'program_id']];

        if ($dto->villageId) {
            $filter[] = ['term' => ['village_id' => $dto->villageId]];
        } elseif ($dto->districtId) {
            $filter[] = ['term' => ['district_id' => $dto->districtId]];
        } elseif ($dto->regencyId) {
            $filter[] = ['term' => ['regency_id' => $dto->regencyId]];
        }

        if ($dto->status) {
            $statuses = explode(',', $dto->status);
            if (count($statuses) > 1) {
                $filter[] = ['terms' => ['status' => $statuses]];
            } else {
                $filter[] = ['term' => ['status' => $dto->status]];
            }
        } else {
            $filter[] = [
                'bool' => [
                    'must_not' => [
                        'term' => ['status' => 'evaluation_pending'],
                    ],
                ],
            ];
        }

        if ($dto->programId) {
            $filter[] = ['term' => ['program_id' => $dto->programId]];
        }

        // Filter Rekomendasi (SMART Score range)
        $smartRange = $dto->getSmartRange();
        if ($dto->recommendation === 'unscored') {
            $must[] = [
                'bool' => [
                    'must_not' => [
                        ['exists' => ['field' => 'smart_score']],
                    ],
                ],
            ];
        } elseif ($smartRange !== null) {
            $rangeQuery = ['range' => ['smart_score' => []]];
            if (isset($smartRange['gte'])) {
                $rangeQuery['range']['smart_score']['gte'] = $smartRange['gte'];
            }
            if (isset($smartRange['lte'])) {
                $rangeQuery['range']['smart_score']['lte'] = $smartRange['lte'];
            }
            if (isset($smartRange['lt'])) {
                $rangeQuery['range']['smart_score']['lt'] = $smartRange['lt'];
            }
            $filter[] = $rangeQuery;
        }

        if ($dto->search) {
            $searchTerm = $dto->search;
            $lowerSearch = strtolower($searchTerm);

            $must[] = [
                'bool' => [
                    'should' => [
                        [
                            'match' => [
                                'citizen_name' => [
                                    'query' => $searchTerm,
                                    'fuzziness' => 'AUTO',
                                    'analyzer' => 'standard',
                                ],
                            ],
                        ],
                        [
                            'wildcard' => [
                                'citizen_name' => '*'.$lowerSearch.'*',
                            ],
                        ],
                        [
                            // No fuzziness here: AUTO matches NIKs that differ
                            // only in the last digits (edit distance <= 2),
                            // returning every near-identical citizen.
                            'match' => [
                                'citizen_nik' => [
                                    'query' => $searchTerm,
                                    'analyzer' => 'standard',
                                ],
                            ],
                        ],
                        [
                            'wildcard' => [
                                'citizen_nik' => '*'.$searchTerm.'*',
                            ],
                        ],
                        [
                            'match' => [
                                'registration_number' => [
                                    'query' => $searchTerm,
                                    'fuzziness' => 'AUTO',
                                    'analyzer' => 'standard',
                                ],
                            ],
                        ],
                    ],
                    'minimum_should_match' => 1,
                ],
            ];
        }

        return ['bool' => ['must' => $must, 'filter' => $filter]];
    }

    public function buildFilterQuery(array $filters): array
    {
        $query = ['bool' => ['must' => [], 'filter' => []]];

        if (! empty($filters['village_id'])) {
            $query['bool']['filter'][] = ['term' => ['village_id' => $filters['village_id']]];
        }
        if (! empty($filters['district_id'])) {
            $query['bool']['filter'][] = ['term' => ['district_id' => $filters['district_id']]];
        }
        if (! empty($filters['regency_id'])) {
            $query['bool']['filter'][] = ['term' => ['regency_id' => $filters['regency_id']]];
        }
        if (! empty($filters['status'])) {
            $query['bool']['filter'][] = ['term' => ['status' => $filters['status']]];
        }

        return $query;
    }

    public function buildSort(SubmissionSearchDTO $dto): array
    {
        $sort = [];

        if ($dto->smartSort === 'asc') {
            $sort[] = ['smart_score' => ['order' => 'asc']];
            $sort[] = ['created_at' => ['order' => 'asc']];
        } elseif ($dto->smartSort === 'desc') {
            $sort[] = ['smart_score' => ['order' => 'desc']];
            $sort[] = ['created_at' => ['order' => 'asc']];
        } else {
            if ($dto->sortBy) {
                $sort[] = [$dto->sortBy => ['order' => $dto->sortDirection ?? 'desc']];
            }
            $sort[] = ['smart_score' => ['order' => 'desc']];
            $sort[] = ['created_at' => ['order' => 'asc']];
        }

        return $sort;
    }

    public function buildAggregations(SubmissionSearchDTO $dto): array
    {
        if (! $dto->includeAggregations) {
            return [];
        }

        return [
            'status_counts' => [
                'terms' => ['field' => 'status', 'size' => 10],
            ],
            'program_counts' => [
                'terms' => ['field' => 'program_name.keyword', 'size' => 10],
            ],
        ];
    }

    /**
     * @param  string[]  $ids
     * @return array{0: string, 1: string[]} SQL fragment + bindings; ids are
     *                                       bound as parameters, never interpolated
     */
    public function buildArrayPositionOrder(array $ids): array
    {
        $ids = array_values(array_filter(
            array_map('strval', $ids),
            fn (string $id): bool => (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)
        ));

        if (empty($ids)) {
            return ['created_at ASC', []];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        return ["array_position(ARRAY[{$placeholders}]::uuid[], id::uuid)", $ids];
    }
}
