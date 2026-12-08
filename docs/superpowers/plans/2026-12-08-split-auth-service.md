# Split AuthService Implementation Plan

> **For agentic workers:** For this session, implement natively task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reduce a 402-line service to a facade with two focused collaborators, without changing security behaviour.

**Architecture:** Facade over a rate-limit wrapper and an OTP manager.

**Tech Stack:** PHP 8.4, Laravel 13, PHPUnit, Mockery, Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-split-auth-service-design.md`

## Global Constraints

- Public methods of `AuthService` keep their signatures.
- Controllers and requests are not modified.
- Five unit tests construct the service directly; setups must be updated.
- All tests and Pint must stay green.

## Review Focus

- Rate-limit keys, attempts, decay, and error message text.
- Failed attempt hits both NIK/IP; success clears both.
- Resend cooldown and OTP message text.
- Token revocation before PIN update.

---

### Task 1: Extract rate-limit wrapper

**Files:**
- Create: `backend/app/Services/AuthRateLimiter.php`
- Test: `backend/tests/Unit/Services/AuthRateLimiterTest.php`

**Interfaces:**
- Produces: `check(string $key, int $maxAttempts, string $messageTemplate): void`, `hit(string $key, int $decaySeconds): void`, `clear(string ...$keys): void`.

- [ ] **Step 1: Write failing tests** — `check` throws `ValidationException` with `:minutes` replaced when over the limit; `check` passes under the limit; `hit` increments attempts; `clear` resets them. Use unique keys and `CACHE_STORE=array`. Run `docker compose run --rm --no-deps -e CACHE_STORE=array backend php artisan test tests/Unit/Services/AuthRateLimiterTest.php`; expect fail (class missing).
- [ ] **Step 2: Implement `AuthRateLimiter`** — move `checkRateLimit` verbatim and add thin `hit`/`clear` wrappers. Run test; expect pass. Commit.

### Task 2: Extract OTP manager

**Files:**
- Create: `backend/app/Services/OtpManager.php`
- Test: `backend/tests/Unit/Services/OtpManagerTest.php`

**Interfaces:**
- Consumes: `CitizenRepositoryInterface`.
- Produces: `public const EXPIRY_MINUTES = 10`, `generate(): string`, `sendRegistrationOtp(Citizen $citizen): void`, `sendResetPinOtp(Citizen $citizen, string $otp): void`.

- [ ] **Step 1: Write failing tests with `Bus::fake()` and a repository mock** — `generate` returns a 6-digit value in `[100000, 999999]`; `sendRegistrationOtp` stores a hash of the generated OTP with a 10-minute expiry and dispatches the exact registration message; `sendResetPinOtp` dispatches the exact reset message. Recover the generated OTP from the repository argument with `Hash::check`. Run test; expect fail (class missing).
- [ ] **Step 2: Implement `OtpManager`** — move generation, message templates, repository update, and `afterCommit` dispatch verbatim. Run test; expect pass. Commit.

### Task 3: Reduce service to facade

**Files:**
- Modify: `backend/app/Services/AuthService.php`
- Modify: all five unit-test setups that call `new AuthService(...)`:
  - `backend/tests/Unit/Services/AuthServiceTest.php`
  - `backend/tests/Unit/Services/AuthForgotPinTest.php`
  - `backend/tests/Unit/Services/AuthServiceLoginTest.php`
  - `backend/tests/Unit/Services/AuthServiceForgotResetTest.php`
  - `backend/tests/Unit/Services/AccountVerificationTest.php`

- [ ] **Step 1: Update all five setups** — inject real `AuthRateLimiter` and `OtpManager` (with the mocked repository). Run tests; expect fail (constructor mismatch).
- [ ] **Step 2: Rewrite `AuthService` as facade** — route all `RateLimiter::check/hit/clear` calls through `$this->rateLimiter`, replace `sendOtpToCitizen` with `$this->otp->sendRegistrationOtp`, use `$this->otp->generate()` / `sendResetPinOtp` in `requestOtp`, and use `OtpManager::EXPIRY_MINUTES` where the expiry constant was used. Remove the five private helpers and OTP constants. Run unit tests; expect pass.
- [ ] **Step 3: Run Pint and the backend test subset** — `docker compose run --rm --no-deps backend vendor/bin/pint` then `docker compose run --rm --no-deps -e CACHE_STORE=array backend php artisan test tests/Unit tests/Feature/Integration tests/Feature/Api`. Expect green. Commit.

### Task 4: Verify and merge

- [ ] **Step 1: Re-run Pint check and the test subset on the branch.** Expect green.
- [ ] **Step 2: Push branch and merge to `main` with a fast-forward merge.**
