# Stabilize Test & CI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make every SABANA CI job green with honest tests before the modularization refactor.

**Architecture:** Group infra-dependent backend tests out of the daily run, fix genuinely broken tests, consolidate duplicated frontend specs into one canonical location without dropping coverage, then verify the whole pipeline.

**Tech Stack:** PHP 8.3 / Laravel 13 / PHPUnit 11, Node 22 / Vue 3.5 / Vitest 4 / @vue/test-utils, Playwright 1.65, GitHub Actions.

**Spec:** `docs/superpowers/specs/2026-12-07-stabilize-test-ci-design.md`

## Global Constraints

- Backend tests: `docker compose exec backend php artisan test --exclude-group=infrastructure` (host run needs DB_HOST override).
- Frontend: `cd frontend && npx vitest run` (one-shot), `npm run typecheck`, `npm run build`.
- E2E: `cd frontend && npm run test:e2e` with seeded `E2eSeeder`.
- Branch: `test/stabilize-ci` from `chore/e2e-ci`; no direct commits to `main`.
- No test deleted without porting its unique cases.

## Review Focus

- Infra tests must be explicitly grouped, not silently skipped.
- Text-expectation fixes must match real UI copy.
- `downloadPdf` must use the current 1-argument signature.
- E2E must stay green across repeated runs.

---

### Task 1: Group backend infrastructure tests

**Files:**
- Modify: `backend/tests/Feature/Infrastructure/**/*Test.php`
- Modify: `backend/tests/Feature/Integration/Search/*Test.php` (if ES-dependent)

**Interfaces:**
- Consumes: PHPUnit `#[Group]` attribute support.
- Produces: `php artisan test --exclude-group=infrastructure` excludes all ES/FrankenPHP/docker-hostname tests.

- [ ] **Step 1: Add `#[Group('infrastructure')]` to every test class under `tests/Feature/Infrastructure/` that calls ES or `http://backend`.**
- [ ] **Step 2: Run `docker compose exec backend php artisan test --exclude-group=infrastructure --list-tests` and confirm none of those classes appear.**
- [ ] **Step 3: Run the filtered suite; record remaining failures.**
- [ ] **Step 4: Commit.**

### Task 2: Fix genuinely broken backend tests

**Files:**
- Modify: `backend/tests/Unit/Http/Requests/Admin/StoreProgramRequestTest.php`
- Modify: `backend/tests/Feature/Repositories/AssistanceRepositoryTest.php`
- Possibly modify: `backend/app/Http/Requests/Admin/StoreProgramRequest.php`

- [ ] **Step 1: Reproduce the 4 failures with `--filter`.**
- [ ] **Step 2: Decide per failure whether the test or the validator is wrong; fix the side that is wrong.**
- [ ] **Step 3: Re-run the filtered tests until green.**
- [ ] **Step 4: Commit.**

### Task 3: Fix frontend `__test__` failures (quick wins)

**Files:**
- `frontend/src/admin/composables/__test__/useProgramForm.spec.ts`
- `frontend/src/pages/dashboard/__test__/Report.spec.ts`
- `frontend/src/pages/dashboard/__test__/Security.spec.ts`

- [ ] **Step 1: Fix `validateForm` fixture (7 fields required by `ProgramData`).**
- [ ] **Step 2: Align email error text with component copy.**
- [ ] **Step 3: Fix exposed-state access (`vm.errors`) by asserting rendered DOM instead.**
- [ ] **Step 4: Run `npx vitest run <three files>` until green; commit.**

### Task 4: Consolidate duplicated frontend specs

**Files:**
- 13 pairs under `frontend/src/**/{__test__,__tests__}`.

- [ ] **Step 1: For each pair, diff cases and list unique tests from `__tests__` that `__test__` lacks.**
- [ ] **Step 2: Port unique cases into the canonical `__test__` file, or fix the `__tests__` file in place when it is the richer suite.**
- [ ] **Step 3: Remove the redundant duplicate only after its unique cases are ported.**
- [ ] **Step 4: Run `npx vitest run`; commit per component group.**

### Task 5: Fix remaining frontend `__tests__` failures

**Files:**
- `frontend/src/pages/dashboard/__tests__/{Assistance,AssistanceDetail,Profile,Report,Security}.spec.ts`

- [ ] **Step 1: Add missing mocks/providers/injections (router, `updateFirstName`, localStorage).**
- [ ] **Step 2: Align status-label expectations with localized UI copy.**
- [ ] **Step 3: Use current `downloadPdf(id)` signature in assertions.**
- [ ] **Step 4: Run `npx vitest run` until 0 failures; commit.**

### Task 6: CI verification and documentation

**Files:**
- Modify: `.github/workflows/ci.yml`
- Modify: `AGENTS.md`
- Modify: `.opencode/skills/sabana-docker-testing/SKILL.md`

- [ ] **Step 1: Add `vendor/bin/pint --test` to backend job.**
- [ ] **Step 2: Run all four local commands (typecheck, vitest, backend filtered, E2E) and record results.**
- [ ] **Step 3: Correct stale docs (Pest→PHPUnit, chart.js location).**
- [ ] **Step 4: Final commit; push branch.**
