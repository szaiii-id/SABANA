<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\DTOs\SubmissionSearchDTO;
use App\Models\AssistanceSubmission;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Exception\ServerResponseException;
use Elastic\Transport\Exception\TransportException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Facade for submission search. Query construction and index maintenance
 * live in SubmissionSearchQueryBuilder and SubmissionIndexer respectively.
 */
final readonly class SubmissionSearchService
{
    private const INDEX = 'sabana_submissions';

    private const PER_PAGE = 15;

    public function __construct(
        private Client $elasticsearch,
        private SubmissionSearchQueryBuilder $queryBuilder,
        private SubmissionIndexer $indexer
    ) {}

    public function search(SubmissionSearchDTO $dto): LengthAwarePaginator
    {
        $page = $dto->page ?? 1;
        $perPage = $dto->perPage ?? self::PER_PAGE;
        $from = ($page - 1) * $perPage;

        try {
            $aggs = $this->queryBuilder->buildAggregations($dto);

            $body = [
                'query' => $this->queryBuilder->buildQuery($dto),
                'sort' => $this->queryBuilder->buildSort($dto),
            ];

            if (! empty($aggs)) {
                $body['aggs'] = $aggs;
            }

            $params = [
                'index' => self::INDEX,
                'from' => $from,
                'size' => $perPage,
                'body' => $body,
            ];

            $response = $this->elasticsearch->search($params);

            $total = $response['hits']['total']['value'] ?? 0;
            $hits = $response['hits']['hits'] ?? [];
            $ids = array_column($hits, '_id');

            if (empty($ids)) {
                return new LengthAwarePaginator(
                    collect(),
                    0,
                    $perPage,
                    $page,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            }

            [$orderSql, $orderBindings] = $this->queryBuilder->buildArrayPositionOrder($ids);

            $submissions = AssistanceSubmission::whereIn('id', $ids)
                ->with(['citizen', 'program', 'village', 'district', 'regency'])
                ->orderByRaw($orderSql, $orderBindings)
                ->get();

            return new LengthAwarePaginator(
                $submissions,
                $total,
                $perPage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );
        } catch (ClientResponseException $e) {
            Log::error('Elasticsearch search error', [
                'error' => $e->getMessage(),
                'dto' => $dto->toArray(),
            ]);

            return $this->fallbackDbQuery($dto);
        } catch (ServerResponseException $e) {
            Log::error('Elasticsearch server error', ['error' => $e->getMessage()]);

            return $this->fallbackDbQuery($dto);
        } catch (TransportException $e) {
            // Node unavailable / connection failure (e.g. ES still booting):
            // degrade to the DB fallback instead of failing the request.
            Log::warning('Elasticsearch unavailable, falling back to DB', ['error' => $e->getMessage()]);

            return $this->fallbackDbQuery($dto);
        }
    }

    public function index(AssistanceSubmission $submission): void
    {
        $this->indexer->index($submission);
    }

    public function delete(string $id): void
    {
        $this->indexer->delete($id);
    }

    public function bulkIndex(array $submissions): void
    {
        $this->indexer->bulkIndex($submissions);
    }

    public function getStatusCounts(array $filters = []): array
    {
        try {
            $response = $this->elasticsearch->search([
                'index' => self::INDEX,
                'body' => [
                    'size' => 0,
                    'query' => $this->queryBuilder->buildFilterQuery($filters),
                    'aggs' => ['by_status' => ['terms' => ['field' => 'status', 'size' => 20]]],
                ],
            ]);

            $buckets = $response['aggregations']['by_status']['buckets'] ?? [];
            $counts = [];
            foreach ($buckets as $bucket) {
                $counts[$bucket['key']] = $bucket['doc_count'];
            }

            return $counts;
        } catch (\Exception $e) {
            Log::error('ES aggregation error', ['error' => $e->getMessage()]);

            return [];
        }
    }

    public function getAverageSmartScore(string $programId): ?float
    {
        try {
            $response = $this->elasticsearch->search([
                'index' => self::INDEX,
                'body' => [
                    'size' => 0,
                    'query' => [
                        'bool' => [
                            'must' => [
                                ['term' => ['program_id' => $programId]],
                                ['exists' => ['field' => 'smart_score']],
                            ],
                        ],
                    ],
                    'aggs' => ['avg_score' => ['avg' => ['field' => 'smart_score']]],
                ],
            ]);

            $avg = $response['aggregations']['avg_score']['value'] ?? null;

            return $avg !== null ? round((float) $avg, 2) : null;
        } catch (\Exception $e) {
            Log::error('ES avg SMART error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function ensureIndexExists(): void
    {
        $this->indexer->ensureIndexExists();
    }

    public function reindexAll(): int
    {
        return $this->indexer->reindexAll();
    }

    private function fallbackDbQuery(SubmissionSearchDTO $dto): LengthAwarePaginator
    {
        Log::warning('Using DB fallback for submission search');

        $query = AssistanceSubmission::query()
            ->with(['citizen', 'program', 'village', 'district', 'regency'])
            ->whereHas('program', fn ($q) => $q->whereNull('deleted_at'))
            ->whereHas('citizen');

        if ($dto->villageId) {
            $query->where('village_id', $dto->villageId);
        } elseif ($dto->districtId) {
            $query->where('district_id', $dto->districtId);
        } elseif ($dto->regencyId) {
            $query->where('regency_id', $dto->regencyId);
        }

        if ($dto->status) {
            $statuses = explode(',', $dto->status);
            if (count($statuses) > 1) {
                $query->whereIn('status', $statuses);
            } else {
                $query->where('status', $dto->status);
            }
        } else {
            $query->where('status', '!=', 'evaluation_pending');
        }

        if ($dto->programId) {
            $query->where('program_id', $dto->programId);
        }

        $smartRange = $dto->getSmartRange();
        if ($dto->recommendation === 'unscored') {
            $query->whereNull('smart_score');
        } elseif ($smartRange !== null) {
            if (isset($smartRange['gte'])) {
                $query->where('smart_score', '>=', $smartRange['gte']);
            }
            if (isset($smartRange['lte'])) {
                $query->where('smart_score', '<=', $smartRange['lte']);
            }
            if (isset($smartRange['lt'])) {
                $query->where('smart_score', '<', $smartRange['lt']);
            }
        }

        if ($dto->search) {
            $query->where(function ($q) use ($dto) {
                $q->where('registration_number', 'like', "%{$dto->search}%")
                    ->orWhereHas('citizen', function ($cq) use ($dto) {
                        $cq->where('full_name', 'like', "%{$dto->search}%")
                            ->orWhere('nik', 'like', "%{$dto->search}%");
                    });
            });
        }

        if ($dto->smartSort === 'asc') {
            return $query->orderBy('smart_score', 'asc')
                ->orderBy('created_at', 'asc')
                ->paginate($dto->perPage ?? self::PER_PAGE);
        }

        return $query->orderBy('smart_score', 'desc')
            ->orderBy('created_at', 'asc')
            ->paginate($dto->perPage ?? self::PER_PAGE);
    }
}
