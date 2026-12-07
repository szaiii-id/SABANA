# Split SubmissionSearchService Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: subagent-driven-development or executing-plans. Steps use checkboxes.

**Goal:** Reduce a 535-line service to a thin facade with two focused collaborators, without changing behaviour.

**Architecture:** Facade over a pure query builder and an index maintenance service.

**Tech Stack:** PHP 8.4, Laravel 13, Pest/PHPUnit, Pint.

**Spec:** `docs/superpowers/specs/2026-12-07-split-submission-search-design.md`

## Global Constraints

- Public methods of `SubmissionSearchService` must keep their signatures.
- No direct `new SubmissionSearchService(...)` callers exist; container resolution is used.
- All tests and Pint must stay green.

## Review Focus

- Filter/sort/aggregation arrays unchanged.
- 404 delete stays silent.
- ID sanitization unchanged.

---

### Task 1: Extract pure query builder

**Files:** create `app/Services/Admin/SubmissionSearchQueryBuilder.php`

- [ ] Move `buildQuery`, `buildFilterQuery`, `buildSort`, `buildAggregations`, `buildArrayPositionOrder` verbatim, changing visibility to public.
- [ ] Add unit test `tests/Unit/Services/Admin/SubmissionSearchQueryBuilderTest.php`.
- [ ] Run test; commit.

### Task 2: Extract index maintenance

**Files:** create `app/Services/Admin/SubmissionIndexer.php`

- [ ] Move `index`, `delete`, `bulkIndex`, `ensureIndexExists`, `reindexAll` verbatim.
- [ ] Preserve `INDEX` constant and exception handling.
- [ ] Commit.

### Task 3: Reduce service to facade

**Files:** modify `app/Services/Admin/SubmissionSearchService.php`

- [ ] Inject builder and indexer; delegate index methods.
- [ ] Replace internal builder calls with `$this->queryBuilder->...`.
- [ ] Keep `search`, `getStatusCounts`, `getAverageSmartScore`, `fallbackDbQuery`.
- [ ] Run Pint + full backend suite; commit.

### Task 4: Verify and merge

- [ ] Verify full suite green, push branch, merge to main.
