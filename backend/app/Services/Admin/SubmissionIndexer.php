<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AssistanceSubmission;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Illuminate\Support\Facades\Log;

/**
 * Owns all Elasticsearch write/index maintenance for submissions.
 */
final readonly class SubmissionIndexer
{
    private const INDEX = 'sabana_submissions';

    public function __construct(
        private Client $elasticsearch
    ) {}

    public function index(AssistanceSubmission $submission): void
    {
        try {
            $this->elasticsearch->index([
                'index' => self::INDEX,
                'id' => $submission->id,
                'body' => [
                    'id' => $submission->id,
                    'citizen_id' => $submission->citizen_id,
                    'citizen_nik' => $submission->citizen?->nik,
                    'citizen_name' => $submission->citizen?->full_name,
                    'citizen_whatsapp' => $submission->citizen?->whatsapp_number,
                    'program_id' => $submission->program_id,
                    'program_name' => $submission->program?->name,
                    'registration_number' => $submission->registration_number,
                    'status' => $submission->status,
                    'smart_score' => $submission->smart_score,
                    'village_id' => $submission->village_id,
                    'district_id' => $submission->district_id,
                    'regency_id' => $submission->regency_id,
                    'disbursement_method' => $submission->disbursement_method,
                    'created_at' => $submission->created_at?->toIso8601String(),
                    'updated_at' => $submission->updated_at?->toIso8601String(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Elasticsearch indexing error', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function delete(string $id): void
    {
        try {
            $this->elasticsearch->delete(['index' => self::INDEX, 'id' => $id]);
        } catch (ClientResponseException $e) {
            if ($e->getCode() !== 404) {
                Log::error('Elasticsearch delete error', ['id' => $id, 'error' => $e->getMessage()]);
            }
        }
    }

    public function bulkIndex(array $submissions): void
    {
        if (empty($submissions)) {
            return;
        }

        $body = [];
        foreach ($submissions as $submission) {
            $body[] = ['index' => ['_index' => self::INDEX, '_id' => $submission->id]];
            $body[] = [
                'id' => $submission->id,
                'citizen_id' => $submission->citizen_id,
                'citizen_nik' => $submission->citizen?->nik,
                'citizen_name' => $submission->citizen?->full_name,
                'program_id' => $submission->program_id,
                'program_name' => $submission->program?->name,
                'registration_number' => $submission->registration_number,
                'status' => $submission->status,
                'smart_score' => $submission->smart_score,
                'village_id' => $submission->village_id,
                'district_id' => $submission->district_id,
                'regency_id' => $submission->regency_id,
                'disbursement_method' => $submission->disbursement_method,
                'created_at' => $submission->created_at?->toIso8601String(),
                'updated_at' => $submission->updated_at?->toIso8601String(),
            ];
        }

        try {
            $this->elasticsearch->bulk(['body' => $body]);
        } catch (\Exception $e) {
            Log::error('Elasticsearch bulk index error', ['count' => count($submissions), 'error' => $e->getMessage()]);
        }
    }

    public function ensureIndexExists(): void
    {
        try {
            $exists = $this->elasticsearch->indices()->exists(['index' => self::INDEX]);

            if (! $exists) {
                $this->elasticsearch->indices()->create([
                    'index' => self::INDEX,
                    'body' => [
                        'settings' => [
                            'number_of_shards' => 1,
                            'number_of_replicas' => 0,
                            'analysis' => [
                                'analyzer' => [
                                    'nik_analyzer' => [
                                        'type' => 'custom',
                                        'tokenizer' => 'standard',
                                        'filter' => ['lowercase', 'asciifolding'],
                                    ],
                                ],
                            ],
                        ],
                        'mappings' => [
                            'properties' => [
                                'id' => ['type' => 'keyword'],
                                'citizen_id' => ['type' => 'keyword'],
                                'citizen_nik' => ['type' => 'text', 'analyzer' => 'nik_analyzer'],
                                'citizen_name' => ['type' => 'text', 'analyzer' => 'standard'],
                                'citizen_whatsapp' => ['type' => 'keyword'],
                                'program_id' => ['type' => 'keyword'],
                                'program_name' => ['type' => 'text'],
                                'registration_number' => ['type' => 'text'],
                                'status' => ['type' => 'keyword'],
                                'smart_score' => ['type' => 'float'],
                                'village_id' => ['type' => 'keyword'],
                                'district_id' => ['type' => 'keyword'],
                                'regency_id' => ['type' => 'keyword'],
                                'disbursement_method' => ['type' => 'keyword'],
                                'created_at' => ['type' => 'date'],
                                'updated_at' => ['type' => 'date'],
                            ],
                        ],
                    ],
                ]);

                Log::info('Elasticsearch index created: '.self::INDEX);
            }
        } catch (\Exception $e) {
            Log::error('Failed to create Elasticsearch index', ['index' => self::INDEX, 'error' => $e->getMessage()]);
        }
    }

    public function reindexAll(): int
    {
        $count = 0;

        AssistanceSubmission::with(['citizen', 'program'])
            ->chunk(500, function ($submissions) use (&$count) {
                $this->bulkIndex($submissions->all());
                $count += $submissions->count();
            });

        return $count;
    }
}
