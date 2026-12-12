# Split AssistanceSubmissionService — Design

**Date:** 2026-12-08

## Intent

`AssistanceSubmissionService` is 490 lines and mixes three responsibilities:
transactional submit/update orchestration, presentation of citizen submission
history as a timeline, and low-level file/AI-field shaping. This phase separates
the latter two while keeping the original public API intact.

## Goals

- History/timeline rendering becomes a pure, independently testable collaborator.
- File upload, size validation, and cleanup live in one place.
- AI field construction becomes a dependency-free helper.
- `AssistanceSubmissionService` becomes a facade over these collaborators.
- Existing callers and tests keep working without behaviour changes.

## Non-goals

- Changing submit/update validation, rate limits, job payloads, or transaction boundaries.
- Changing the shape of history/timeline items returned to the frontend.
- Touching `ProgramService`, `SubmissionSearchService`, or controllers.

## Constraints

- All public methods of `AssistanceSubmissionService` keep their signatures.
- Two unit tests construct the service directly; their setups must be updated.
- `AssistanceSubmissionServiceIntegrationTest` resolves it via the container and stays unchanged.
- `vendor/bin/pint --test` and the backend suite must stay green.

## Approaches

1. **Facade + three collaborators (chosen).** Behaviour moves verbatim; helpers get their own tests.
2. **Move presentation into a resource/transformer.** Would split history from the service API and require controller changes.
3. **Leave as-is.** No modularity gain.

## Design

- `SubmissionHistoryBuilder` — `build(Collection $submissions): Collection`; moves `groupAndBuildTimeline`, `getTimelineLabel`, `getTimelineColor`.
- `SubmissionFileHandler` — `upload(UploadedFile $file, string $directory): array`, `cleanup(array $publicIds): void`, `delete(?string $publicId): void`; owns the 2MB check and warning-level swallow.
- `SubmissionAiFieldBuilder` — `build($submission): array`; maps program `criteria.inputs` to `{label, key, value}`.
- `AssistanceSubmissionService` — keeps all current public methods; delegates the three helpers.

## Review focus

- Timeline ordering, extra `evaluation_approved`/`evaluation_revoked` nodes, labels and colours must stay byte-for-byte identical.
- Oversized files must still throw `SubmissionException` with the exact `Ukuran file ... melebihi batas 2MB.` message.
- Failed uploads must still be cleaned up; deletion failures must stay silent warnings.
- AI fields must keep `''` for missing submission values.
- Rate-limit keys (`submit-assistance:`, `update-assistance:`) and job dispatch order must not change.
