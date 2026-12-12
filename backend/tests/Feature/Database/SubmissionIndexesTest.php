<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SubmissionIndexesTest extends TestCase
{
    use RefreshDatabase;

    private function indexNamesFor(string $table): array
    {
        return DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', $table)
            ->pluck('indexname')
            ->all();
    }

    public function test_submission_data_has_gin_index(): void
    {
        $index = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->where('tablename', 'assistance_submissions')
            ->where('indexname', 'idx_submissions_data_gin')
            ->first();

        $this->assertNotNull($index, 'GIN index on submission_data is missing');
        $this->assertStringContainsString('USING gin', $index->indexdef);
    }

    public function test_evidences_submission_id_is_indexed(): void
    {
        $this->assertContains(
            'idx_evidences_submission',
            $this->indexNamesFor('assistance_evidences')
        );
    }

    public function test_evaluation_logs_foreign_keys_are_indexed(): void
    {
        $indexes = $this->indexNamesFor('evaluation_logs');

        $this->assertContains('idx_evaluations_program', $indexes);
        $this->assertContains('idx_evaluations_new_submission', $indexes);
        $this->assertContains('idx_evaluations_decided_by', $indexes);
    }
}
