# Split ProgramService Implementation Plan

> **For agentic workers:** For this session, implement natively task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reduce a 524-line service to a facade with three focused collaborators, without changing behaviour.

**Architecture:** Facade over a data-shaping helper, a cache helper, and a scheduled-status automation service.

**Tech Stack:** PHP 8.4, Laravel 13, Pest/PHPUnit, Mockery, Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-split-program-service-design.md`

## Global Constraints

- Public methods of `ProgramService` keep their signatures.
- `ProgramController` and `AutoUpdateProgramStatus` are not modified.
- `ProgramServiceTest` must be updated for the new constructor.
- All tests and Pint must stay green.

## Review Focus

- Slug collision with a trashed row and with `excludeId` set.
- Criteria diff with reordered inputs, changed `sifat`, and identical inputs.
- Auto-toggle keeps four passes and dispatches `IndexProgramJob(..., 'update')` after commit.
- Auto-reject keeps exact message text and `BulkRejectionVerificationJob` payload.
- Quota warning at 80% is logged once per bucket and `quota_total == 0` is skipped.

---

### Task 1: Extract data builder

**Files:**
- Create: `backend/app/Services/Admin/ProgramDataBuilder.php`
- Test: `backend/tests/Unit/Services/Admin/ProgramDataBuilderTest.php`

**Interfaces:**
- Produces: `generateUniqueSlug(string $name, ?string $excludeId = null): string`, `buildAiConfig(array $criteria): ?array`, `isCriteriaChanged(array $oldInputs, array $newInputs): bool`.

- [ ] **Step 1: Write failing tests for `buildAiConfig` and `isCriteriaChanged`** — files with `ocr`/`nlp_match` map to booleans; no files gives `null`; differing count/key/`sifat`/`type`/`weight`/`ideal_value` gives `true`; identical inputs give `false`. Run `docker compose exec backend php artisan test tests/Unit/Services/Admin/ProgramDataBuilderTest.php`; expect fail (class missing).
- [ ] **Step 2: Implement `ProgramDataBuilder`** — move the loops and `isCriteriaChanged` body verbatim from `ProgramService`. Run test; expect pass. Commit.
- [ ] **Step 3: Add slug tests with RefreshDatabase** — a taken slug gets a `base-hex` suffix; a trashed row still counts; `excludeId` ignores the given id. Run test; expect pass. Commit.

### Task 2: Extract cache helper

**Files:**
- Create: `backend/app/Services/Admin/ProgramCache.php`
- Test: `backend/tests/Unit/Services/Admin/ProgramCacheTest.php`

**Interfaces:**
- Produces: `flush(): void`, `activeIds(): array`.

- [ ] **Step 1: Write failing tests** — `flush()` flushes tags `programs` and `spk` and forgets `citizen_active_programs`; `activeIds()` returns only active, in-date programs and reuses the cached value on a second call. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `ProgramCache`** — move `clearActiveProgramsCache` and the `Cache::tags(['programs'])->remember(...)` call verbatim, keeping key `active_program_ids`, 30-minute TTL, and `AssistanceProgram::active()` conditions. Run test; expect pass. Commit.

### Task 3: Extract status automation

**Files:**
- Create: `backend/app/Services/Admin/ProgramStatusAutomation.php`
- Test: `backend/tests/Unit/Services/Admin/ProgramStatusAutomationTest.php`

**Interfaces:**
- Consumes: `ProgramCache::flush()`.
- Produces: `autoToggleStatuses(): array`, `notifyQuotaThreshold(): array`.

- [ ] **Step 1: Write failing feature-style unit tests with RefreshDatabase and `Bus::fake()`** — draft past `start_date` becomes `active`; active past `end_date` becomes `closed`; full quota closes the program and rejects pending submissions with the exact message and a `BulkRejectionVerificationJob`; a warning is logged once at 80% and a zero quota is skipped. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `ProgramStatusAutomation`** — move `autoToggleStatuses` and `notifyQuotaThreshold` verbatim; replace `$this->clearActiveProgramsCache()` with `$this->cache->flush()`. Run test; expect pass. Commit.

### Task 4: Reduce service to facade

**Files:**
- Modify: `backend/app/Services/Admin/ProgramService.php`
- Modify: `backend/tests/Unit/Services/Admin/ProgramServiceTest.php`

- [ ] **Step 1: Update `ProgramServiceTest` setup** — inject real `ProgramDataBuilder`/`ProgramCache` and a Mockery mock of `ProgramStatusAutomation`; add delegation tests for `autoToggleStatuses` and `notifyQuotaThreshold`. Run test; expect fail (constructor mismatch).
- [ ] **Step 2: Rewrite `ProgramService` as facade** — inject the three collaborators; replace the four private helpers with builder/cache calls; delegate the two automation methods; keep `createProgram`, `updateProgram`, `deleteProgram`, `uploadBanner`, `closeProgram`, `reopenProgram`, `duplicateProgram`, `getList`, `getActivePrograms`, `getActiveProgramsWithSubmissionStatus` in place with identical bodies apart from helper calls. Run test; expect pass.
- [ ] **Step 3: Run Pint and the full backend suite** — `docker compose exec backend vendor/bin/pint` then `docker compose exec backend php artisan test`. Expect green. Commit.

### Task 5: Verify and merge

- [ ] **Step 1: Re-run Pint check and full suite on the branch.** Expect green.
- [ ] **Step 2: Push branch and merge to `main` with a fast-forward merge.** Verify `main` points at the merge commit.
