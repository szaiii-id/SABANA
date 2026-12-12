# Split AssistanceSubmissionService Implementation Plan

> **For agentic workers:** For this session, implement natively task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reduce a 490-line service to a facade with three focused collaborators, without changing behaviour.

**Architecture:** Facade over a history/timeline builder, a file handler, and an AI-field builder.

**Tech Stack:** PHP 8.4, Laravel 13, Pest/PHPUnit, Mockery, Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-split-assistance-submission-service-design.md`

## Global Constraints

- Public methods of `AssistanceSubmissionService` keep their signatures.
- Controllers and `AssistanceSubmissionServiceIntegrationTest` are not modified.
- `AssistanceSubmissionServiceTest` and `AssistanceSubmissionServiceSubmitTest` setups must be updated for the new constructor.
- All tests and Pint must stay green.

## Review Focus

- Timeline ordering, extra evaluation nodes, labels and colours.
- Oversized file error text and cleanup on failed submit.
- Silent warning on deletion failure.
- AI field `''` default for missing values.
- Rate-limit keys and job dispatch order.

---

### Task 1: Extract history/timeline builder

**Files:**
- Create: `backend/app/Services/Assistance/SubmissionHistoryBuilder.php`
- Test: `backend/tests/Unit/Services/Assistance/SubmissionHistoryBuilderTest.php`

**Interfaces:**
- Produces: `build(Collection $submissions): Collection`.

- [ ] **Step 1: Write failing tests with RefreshDatabase and factories** — grouping by `program_id`, chronological timeline, label/colour map, extra `evaluation_approved` node when latest is `validated`, extra `evaluation_revoked` node when latest is `rejected`, and no extra node for a single submission. Run `docker compose run --rm --no-deps backend php artisan test tests/Unit/Services/Assistance/SubmissionHistoryBuilderTest.php`; expect fail (class missing).
- [ ] **Step 2: Implement `SubmissionHistoryBuilder`** — move `groupAndBuildTimeline`, `getTimelineLabel`, `getTimelineColor` verbatim. Run test; expect pass. Commit.

### Task 2: Extract file handler

**Files:**
- Create: `backend/app/Services/Assistance/SubmissionFileHandler.php`
- Test: `backend/tests/Unit/Services/Assistance/SubmissionFileHandlerTest.php`

**Interfaces:**
- Consumes: `FileStorageInterface`.
- Produces: `upload(UploadedFile $file, string $directory, string $key): array`, `cleanup(array $publicIds): void`, `delete(string $publicId): void`.

- [ ] **Step 1: Write failing tests** — upload delegates to storage with the given directory and returns `url`/`public_id`; a >2MB file throws `SubmissionException` with the exact message and no storage call; `cleanup` deletes each id and swallows exceptions; `delete(null)` does nothing and a failed delete is swallowed. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `SubmissionFileHandler`** — move the 2MB check, upload, cleanup and warning swallow verbatim. Run test; expect pass. Commit.

### Task 3: Extract AI-field builder

**Files:**
- Create: `backend/app/Services/Assistance/SubmissionAiFieldBuilder.php`
- Test: `backend/tests/Unit/Services/Assistance/SubmissionAiFieldBuilderTest.php`

**Interfaces:**
- Produces: `build($submission): array`.

- [ ] **Step 1: Write failing test** — inputs become `['label', 'key', 'value']` entries and a missing submission value becomes `''`. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `SubmissionAiFieldBuilder`** — move `buildAiFields` verbatim. Run test; expect pass. Commit.

### Task 4: Reduce service to facade

**Files:**
- Modify: `backend/app/Services/Assistance/AssistanceSubmissionService.php`
- Modify: `backend/tests/Unit/Services/Assistance/AssistanceSubmissionServiceTest.php`
- Modify: `backend/tests/Unit/Services/Assistance/AssistanceSubmissionServiceSubmitTest.php`
- Modify: `backend/tests/Unit/Services/Assistance/GetCitizenHistoryTest.php`

- [ ] **Step 1: Update all three unit-test setups** — inject real `SubmissionHistoryBuilder`, `SubmissionFileHandler`, and `SubmissionAiFieldBuilder`; keep the existing storage/repository mocks. Run tests; expect fail (constructor mismatch).
- [ ] **Step 2: Rewrite `AssistanceSubmissionService` as facade** — inject the three collaborators; call `$this->files->upload(...)` / `cleanup(...)` / `delete(...)` in submit, update, and cancel; call `$this->history->build(...)` in `getCitizenHistory`; call `$this->aiFields->build(...)` in both job dispatches; keep every other line unchanged. Run unit + integration tests; expect pass.
- [ ] **Step 3: Run Pint and the backend suite subset** — `docker compose run --rm --no-deps backend vendor/bin/pint` then `docker compose run --rm --no-deps -e CACHE_STORE=array backend php artisan test tests/Unit tests/Feature/Integration tests/Feature/Api`. Expect green apart from pre-existing infra-only failures. Commit.

### Task 5: Verify and merge

- [ ] **Step 1: Re-run Pint check and the test subset on the branch.** Expect green.
- [ ] **Step 2: Push branch and merge to `main` with a fast-forward merge.**
