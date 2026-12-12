# Split VerificationService Implementation Plan

> **For agentic workers:** For this session, implement natively task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reduce a 428-line service to a facade with three focused collaborators, without changing behaviour.

**Architecture:** Facade over precondition guards, a quota side-effect manager, and a notification sender.

**Tech Stack:** PHP 8.4, Laravel 13, Pest/PHPUnit, Mockery, Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-split-verification-service-design.md`

## Global Constraints

- Public methods of `VerificationService` keep their signatures.
- Controllers and resources are not modified.
- `VerificationServiceTest` setup must be updated for the new constructor.
- All tests and Pint must stay green.

## Review Focus

- Exact exception messages for missing/wrong status, program dates, and full quota.
- Quota counting filters and 0/null quota no-op.
- Program close/reopen log payload and status conditions.
- WhatsApp message text and dispatch without `afterCommit`.

---

### Task 1: Extract precondition guards

**Files:**
- Create: `backend/app/Services/Admin/VerificationGuard.php`
- Test: `backend/tests/Unit/Services/Admin/VerificationGuardTest.php`

**Interfaces:**
- Produces: `validateStatus(?AssistanceSubmission $s, string $expected, string $actionLabel): void`, `validateProgramActive(AssistanceSubmission $s): void`, `validateQuotaAvailable(AssistanceSubmission $s): void`.

- [ ] **Step 1: Write failing tests with RefreshDatabase** — null submission and wrong status throw the exact messages; program not started / ended throw the exact messages; quota full throws the exact message; null/0 quota passes. Run `docker compose run --rm --no-deps backend php artisan test tests/Unit/Services/Admin/VerificationGuardTest.php`; expect fail (class missing).
- [ ] **Step 2: Implement `VerificationGuard`** — move the three methods verbatim. Run test; expect pass. Commit.

### Task 2: Extract quota side effects

**Files:**
- Create: `backend/app/Services/Admin/VerificationQuotaManager.php`
- Test: `backend/tests/Unit/Services/Admin/VerificationQuotaManagerTest.php`

**Interfaces:**
- Produces: `closeIfQuotaFull(AssistanceSubmission $s): void`, `reopenIfQuotaAvailable(AssistanceSubmission $s): void`.

- [ ] **Step 1: Write failing tests with RefreshDatabase** — close an active program when validated+completed reaches quota; leave it active below quota; reopen a closed program below quota; skip null/zero quota and wrong status. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `VerificationQuotaManager`** — move both methods verbatim, including `Log::info` payloads. Run test; expect pass. Commit.

### Task 3: Extract notification sender

**Files:**
- Create: `backend/app/Services/Admin/VerificationNotifier.php`
- Test: `backend/tests/Unit/Services/Admin/VerificationNotifierTest.php`

**Interfaces:**
- Produces: `send(AssistanceSubmission $s, string $statusLabel, ?string $notes = null): void`.

- [ ] **Step 1: Write failing tests with `Bus::fake()`** — message without notes and with notes match the exact text; job dispatched to the citizen's WhatsApp number. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `VerificationNotifier`** — move `sendNotification` verbatim, no `afterCommit`. Run test; expect pass. Commit.

### Task 4: Reduce service to facade

**Files:**
- Modify: `backend/app/Services/Admin/VerificationService.php`
- Modify: `backend/tests/Unit/Services/Admin/VerificationServiceTest.php`

- [ ] **Step 1: Update the unit-test setup** — inject real `VerificationGuard`, `VerificationQuotaManager`, and `VerificationNotifier`; keep repository mock and real `SmartCalculationService`. Run test; expect fail (constructor mismatch).
- [ ] **Step 2: Rewrite `VerificationService` as facade** — inject the three collaborators; replace guard/quota/notification calls in `approve`, `reject`, `requestRevision`, `complete`, `unvalidate`, and `bulkComplete`; remove the six private helper methods; keep `getRecommendation` in place. Run unit + integration tests; expect pass.
- [ ] **Step 3: Run Pint and the backend test subset** — `docker compose run --rm --no-deps backend vendor/bin/pint` then `docker compose run --rm --no-deps -e CACHE_STORE=array backend php artisan test tests/Unit tests/Feature/Integration tests/Feature/Api`. Expect green. Commit.

### Task 5: Verify and merge

- [ ] **Step 1: Re-run Pint check and the test subset on the branch.** Expect green.
- [ ] **Step 2: Push branch and merge to `main` with a fast-forward merge.**
