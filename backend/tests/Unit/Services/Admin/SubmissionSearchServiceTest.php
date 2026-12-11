<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Admin;

use App\DTOs\SubmissionSearchDTO;
use App\Services\Admin\SubmissionIndexer;
use App\Services\Admin\SubmissionSearchQueryBuilder;
use App\Services\Admin\SubmissionSearchService;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SubmissionSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_falls_back_to_db_when_elasticsearch_node_unavailable(): void
    {
        // Real client pointed at a dead port: search() throws the transport
        // exception a booting/unreachable cluster produces in production.
        $client = ClientBuilder::create()
            ->setHosts(['http://127.0.0.1:59999'])
            ->setRetries(0)
            ->build();

        $service = new SubmissionSearchService(
            $client,
            new SubmissionSearchQueryBuilder,
            new SubmissionIndexer($client),
        );

        $result = $service->search(new SubmissionSearchDTO(search: 'budi'));

        // DB fallback (empty table) instead of an unhandled transport exception.
        $this->assertSame(0, $result->total());
    }
}
