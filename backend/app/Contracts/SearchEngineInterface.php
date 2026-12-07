<?php

declare(strict_types=1);

namespace App\Contracts;

use Elastic\Elasticsearch\Response\Elasticsearch;

interface SearchEngineInterface
{
    /**
     * Index a document into the search engine.
     *
     * @param array{
     *     index: string,
     *     id: string,
     *     body: array<string, mixed>,
     * } $params
     */
    public function index(array $params): void;

    /**
     * Search documents in the search engine.
     *
     * @param array{
     *     index: string,
     *     body: array<string, mixed>,
     *     from?: int,
     *     size?: int,
     * } $params
     */
    public function search(array $params): Elasticsearch|array;

    /**
     * Get the indices management client.
     */
    public function indices(): object;
}
