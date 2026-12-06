<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\SearchEngineInterface;
use App\Models\Citizen;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Exception\ServerResponseException;
use Elastic\Elasticsearch\Response\Elasticsearch as ElasticsearchResponse;
use Illuminate\Support\Facades\Log;

final class CitizenSearchService
{
    private const INDEX = 'citizens';

    private const SEARCHABLE_COLUMNS = [
        'id',
        'nik',
        'full_name',
        'family_card_number',
        'whatsapp_number',
        'is_verified',
    ];

    public function __construct(
        private readonly SearchEngineInterface $searchEngine
    ) {}

    // =============================================
    // INDEXING
    // =============================================

    public function index(Citizen $citizen): void
    {
        $params = [
            'index' => self::INDEX,
            'id'    => $citizen->id,
            'body'  => [
                'id'                 => $citizen->id,
                'nik'                => $citizen->nik,
                'full_name'          => $citizen->full_name,
                'family_card_number' => $citizen->family_card_number,
                'whatsapp_number'    => $citizen->whatsapp_number,
                'is_verified'        => $citizen->is_verified,
            ],
        ];

        try {
            $this->searchEngine->index($params);
        } catch (\Exception $e) {
            Log::error('CitizenSearchService: Indexing failed', [
                'citizen_id' => $citizen->id,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    public function delete(string $citizenId): void
    {
        try {
            $this->searchEngine->delete([
                'index' => self::INDEX,
                'id'    => $citizenId,
            ]);
        } catch (ClientResponseException $e) {
            if ($e->getCode() === 404) {
                return;
            }
            Log::error('CitizenSearchService: Delete failed', [
                'citizen_id' => $citizenId,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    // =============================================
    // SEARCHING
    // =============================================

    public function search(string $query, int $size = 10, int $from = 0): ?array
    {
        try {
            $lowerQuery = strtolower($query);

            $params = [
                'index' => self::INDEX,
                'from'  => $from,
                'size'  => $size,
                'body'  => [
                    'query' => [
                        'bool' => [
                            'should' => [
                                [
                                    'match' => [
                                        'nik' => [
                                            'query'    => $query,
                                            'analyzer' => 'standard',
                                            'boost'    => 3.0,
                                        ],
                                    ],
                                ],
                                [
                                    'wildcard' => [
                                        'nik' => [
                                            'value'            => "*{$query}*",
                                            'boost'            => 3.0,
                                            'case_insensitive' => true,
                                        ],
                                    ],
                                ],
                                [
                                    'match_phrase_prefix' => [
                                        'full_name' => [
                                            'query' => $lowerQuery,
                                            'boost' => 2.5,
                                        ],
                                    ],
                                ],
                                [
                                    'match' => [
                                        'full_name' => [
                                            'query'    => $query,
                                            'analyzer' => 'standard',
                                            'boost'    => 2.0,
                                        ],
                                    ],
                                ],
                                [
                                    'wildcard' => [
                                        'full_name' => [
                                            'value'            => "*{$lowerQuery}*",
                                            'boost'            => 2.0,
                                            'case_insensitive' => true,
                                        ],
                                    ],
                                ],
                                [
                                    'match' => [
                                        'family_card_number' => [
                                            'query'    => $query,
                                            'analyzer' => 'standard',
                                            'boost'    => 1.0,
                                        ],
                                    ],
                                ],
                                [
                                    'wildcard' => [
                                        'family_card_number' => [
                                            'value'            => "*{$query}*",
                                            'boost'            => 1.0,
                                            'case_insensitive' => true,
                                        ],
                                    ],
                                ],
                            ],
                            'minimum_should_match' => 1,
                        ],
                    ],
                    '_source' => self::SEARCHABLE_COLUMNS,
                    'sort'    => [
                        '_score' => ['order' => 'desc'],
                    ],
                ],
            ];

            /** @var ElasticsearchResponse $response */
            $response = $this->searchEngine->search($params);
            $data = $response->asArray();

            return [
                'hits'  => array_map(
                    fn(array $hit): array => $hit['_source'],
                    $data['hits']['hits']
                ),
                'total' => $data['hits']['total']['value'] ?? 0,
            ];
        } catch (ClientResponseException $e) {
            Log::error('CitizenSearchService: Search error', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);
            return null;
        } catch (ServerResponseException $e) {
            Log::error('CitizenSearchService: Server error', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('CitizenSearchService: Unexpected error', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    // =============================================
    // INDEX MANAGEMENT
    // =============================================

    public function ensureIndexExists(): void
    {
        try {
            if (!$this->indexExists()) {
                $this->createIndex();
                Log::info('CitizenSearchService: Index created', ['index' => self::INDEX]);
            }
        } catch (\Exception $e) {
            Log::error('CitizenSearchService: Failed to ensure index exists', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function createIndex(): void
    {
        $params = [
            'index' => self::INDEX,
            'body'  => [
                'settings' => [
                    'number_of_shards'   => 1,
                    'number_of_replicas' => 0,
                ],
                'mappings' => [
                    'properties' => [
                        'id'                 => ['type' => 'keyword'],
                        'nik'                => ['type' => 'text'],
                        'full_name'          => ['type' => 'text'],
                        'family_card_number' => ['type' => 'text'],
                        'whatsapp_number'    => ['type' => 'keyword'],
                        'is_verified'        => ['type' => 'boolean'],
                    ],
                ],
            ],
        ];

        $this->searchEngine->indices()->create($params);
    }

    public function indexExists(): bool
    {
        try {
            /** @var ElasticsearchResponse $response */
            $response = $this->searchEngine->indices()->exists(['index' => self::INDEX]);
            return $response->asBool();
        } catch (\Throwable) {
            return false;
        }
    }
}