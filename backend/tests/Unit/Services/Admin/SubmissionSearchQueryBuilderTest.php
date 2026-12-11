<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\DTOs\SubmissionSearchDTO;
use App\Services\Admin\SubmissionSearchQueryBuilder;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('unit')]
#[Group('service')]
final class SubmissionSearchQueryBuilderTest extends TestCase
{
    private SubmissionSearchQueryBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new SubmissionSearchQueryBuilder;
    }

    public function test_build_query_applies_status_and_region_filters(): void
    {
        $dto = new SubmissionSearchDTO(
            status: 'pending,validated',
            villageId: '6301012001',
            programId: 'program-1',
        );

        $query = $this->builder->buildQuery($dto);
        $filters = $query['bool']['filter'];

        $this->assertContains(['terms' => ['status' => ['pending', 'validated']]], $filters);
        $this->assertContains(['term' => ['village_id' => '6301012001']], $filters);
        $this->assertContains(['term' => ['program_id' => 'program-1']], $filters);
    }

    public function test_build_query_excludes_evaluation_pending_by_default(): void
    {
        $query = $this->builder->buildQuery(new SubmissionSearchDTO);

        $this->assertContains([
            'bool' => ['must_not' => ['term' => ['status' => 'evaluation_pending']]],
        ], $query['bool']['filter']);
    }

    public function test_build_sort_respects_smart_sort(): void
    {
        $asc = $this->builder->buildSort(new SubmissionSearchDTO(smartSort: 'asc'));
        $this->assertSame(['smart_score' => ['order' => 'asc']], $asc[0]);

        $desc = $this->builder->buildSort(new SubmissionSearchDTO(smartSort: 'desc'));
        $this->assertSame(['smart_score' => ['order' => 'desc']], $desc[0]);
    }

    public function test_build_aggregations_is_empty_when_not_requested(): void
    {
        $this->assertSame([], $this->builder->buildAggregations(new SubmissionSearchDTO));
        $this->assertNotEmpty(
            $this->builder->buildAggregations(new SubmissionSearchDTO(includeAggregations: true))
        );
    }

    public function test_build_array_position_order_is_parameterized(): void
    {
        $validId = '123e4567-e89b-12d3-a456-426614174000';
        [$sql, $bindings] = $this->builder->buildArrayPositionOrder([
            $validId,
            "abc'; DROP TABLE users;--",
        ]);

        // Values travel as bindings, never interpolated into the SQL text.
        $this->assertStringContainsString('array_position', $sql);
        $this->assertStringContainsString('?', $sql);
        $this->assertStringNotContainsString('DROP', $sql);
        $this->assertStringNotContainsString($validId, $sql);
        $this->assertSame([$validId], $bindings);
    }

    public function test_nik_search_clause_is_exact_not_fuzzy(): void
    {
        $query = $this->builder->buildQuery(new SubmissionSearchDTO(search: '6301010101010012'));

        $found = null;
        $walk = function (array $node) use (&$walk, &$found): void {
            foreach ($node as $key => $value) {
                if ($key === 'citizen_nik' && is_array($value) && isset($value['query'])) {
                    $found = $value;
                }
                if (is_array($value)) {
                    $walk($value);
                }
            }
        };
        $walk($query);

        $this->assertNotNull($found, 'citizen_nik match clause not found');
        // Fuzzy AUTO matches NIKs differing in the last digits — exact only.
        $this->assertArrayNotHasKey('fuzziness', $found);
    }

    public function test_build_array_position_order_empty_falls_back(): void
    {
        [$sql, $bindings] = $this->builder->buildArrayPositionOrder([]);

        $this->assertSame('created_at ASC', $sql);
        $this->assertSame([], $bindings);
    }
}
