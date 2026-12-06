<?php

declare(strict_types=1);

namespace App\Contracts;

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
     * @return void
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
     * @return \Elastic\Elasticsearch\Response\Elasticsearch|array
     */
    public function search(array $params): \Elastic\Elasticsearch\Response\Elasticsearch|array;

    /**
     * Get the indices management client.
     *
     * @return object
     */
    public function indices(): object;
}