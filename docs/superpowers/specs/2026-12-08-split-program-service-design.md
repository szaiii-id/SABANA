# Split ProgramService — Design

**Date:** 2026-12-08

## Intent

`ProgramService` is 524 lines and mixes four responsibilities: CRUD/lifecycle
orchestration, scheduled status automation, small data-shaping helpers, and
program cache management. This phase separates the latter three while keeping
the original public API intact.

## Goals

- `ProgramService` becomes a thin facade over three focused collaborators.
- Scheduled automation no longer lives in the request-facing service.
- Slug, AI-config, and criteria-diff helpers become independently testable.
- Cache keys and invalidation rules move to one place.
- Existing callers and tests keep working without behaviour changes.

## Non-goals

- Changing status transition rules, quota thresholds, or job payloads.
- Touching `ProgramSearchService`, `SubmissionSearchService`, or controllers.
- Reworking the repository layer.

## Constraints

- All public methods of `ProgramService` keep their signatures.
- `ProgramServiceTest` constructs the service directly; its setup must be updated for the new constructor.
- `ProgramController` and `AutoUpdateProgramStatus` use container resolution and need no changes.
- `vendor/bin/pint --test` and the full backend suite must stay green.

## Approaches

1. **Facade + three collaborators (chosen).** Lowest risk; code moves verbatim and each collaborator gets its own tests.
2. **Move automation into the console command.** Rejected: domain logic would leak into the CLI layer and become untestable from the service API.
3. **Leave as-is.** No modularity gain.

## Design

- `ProgramDataBuilder` — `generateUniqueSlug(string $name, ?string $excludeId = null): string`, `buildAiConfig(array $criteria): ?array`, `isCriteriaChanged(array $oldInputs, array $newInputs): bool`.
- `ProgramCache` — `flush(): void`, `activeIds(): array`. Keeps `active_program_ids`, `citizen_active_programs`, and the `programs`/`spk` tags.
- `ProgramStatusAutomation` — `autoToggleStatuses(): array`, `notifyQuotaThreshold(): array`, moved verbatim; uses `ProgramCache::flush()` instead of its private copy.
- `ProgramService` — keeps all current public methods; delegates the two automation methods and uses the builder/cache collaborators.

## Review focus

- Slug collisions must still include soft-deleted rows (`withTrashed`) and exclude the current program id on update.
- `isCriteriaChanged` must keep counting first, keying by `key`, and using the same defaults (`benefit`, `number`, `0`).
- `autoToggleStatuses` must keep the four passes and dispatch `IndexProgramJob(..., 'update')` after commit per changed program.
- Auto-rejection must keep the exact log/message text, `BulkRejectionVerificationJob` payload, and pending-id filter.
- Quota warnings must stay one per 10% bucket per 24h and skip `quota_total == 0`.
