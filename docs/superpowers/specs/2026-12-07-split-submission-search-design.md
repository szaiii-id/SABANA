# Split SubmissionSearchService — Design

**Date:** 2026-12-07

## Intent

`SubmissionSearchService` was 535 lines and mixed three responsibilities: building Elasticsearch queries, maintaining the index, and orchestrating search with a DB fallback. This phase separates them while keeping the original public API intact.

## Goals

- Query construction becomes a pure, dependency-free class.
- Index writes/maintenance live in their own class.
- `SubmissionSearchService` becomes a thin facade delegating to both.
- Existing callers and tests keep working without changes.

## Non-goals

- Changing search semantics, filters, sorting, or aggregation output.
- Touching `ProgramService` or other god services in this change.

## Constraints

- Constructor of `SubmissionSearchService` may gain dependencies, but no callers instantiate it directly (`app()` resolves it).
- `Elastic\Elasticsearch\Client` remains a singleton bound in `AppServiceProvider`.
- `vendor/bin/pint --test` and the full backend suite must stay green.

## Approaches

1. **Facade + two collaborators (chosen).** Lowest risk; behaviour is moved verbatim and covered by new unit tests for the pure builder.
2. **Move logic into repository layer.** Would blur repository responsibility and break existing contracts.
3. **Leave as-is.** No modularity gain.

## Design

- `SubmissionSearchQueryBuilder` — `buildQuery`, `buildFilterQuery`, `buildSort`, `buildAggregations`, `buildArrayPositionOrder`.
- `SubmissionIndexer` — `index`, `delete`, `bulkIndex`, `ensureIndexExists`, `reindexAll`.
- `SubmissionSearchService` — keeps `search`, `getStatusCounts`, `getAverageSmartScore`, private `fallbackDbQuery`; delegates the rest.
- New unit test `SubmissionSearchQueryBuilderTest` pins the extracted behaviour.

## Review focus

- Filter/sort output must be byte-for-byte identical to before.
- 404 deletes must remain silent.
- SQL-injection sanitization in `buildArrayPositionOrder` must remain.
