# Split AuthService — Design

**Date:** 2026-12-08

## Intent

`AuthService` is 402 lines and mixes authentication flows with two reusable
concerns: rate-limit enforcement and OTP generation/message delivery. This
phase separates those concerns while keeping the original public API intact.

## Goals

- Rate-limit check/hit/clear becomes a focused collaborator with its own tests.
- OTP generation, message templates, and WhatsApp delivery live in one place.
- `AuthService` keeps all public methods and their security semantics.
- Existing callers and tests keep working without behaviour changes.

## Non-goals

- Changing login/OTP/reset flows, keys, limits, decay times, or error messages.
- Adding new authentication paths or weakening verification checks.
- Touching controllers, requests, or `CitizenRepositoryInterface`.

## Constraints

- All public methods of `AuthService` keep their signatures.
- Five unit tests construct the service directly; their setups must be updated.
- `vendor/bin/pint --test` and the backend suite must stay green.

## Approaches

1. **Facade + two collaborators (chosen).** Security behaviour moves verbatim; each collaborator is independently testable.
2. **Split each flow into its own service.** Would turn `AuthService` into a pure router and scatter shared constants.
3. **Leave as-is.** No modularity gain.

## Design

- `AuthRateLimiter` — `check(string $key, int $maxAttempts, string $messageTemplate): void`, `hit(string $key, int $decaySeconds): void`, `clear(string ...$keys): void`. Keeps the `nik` error field and `:minutes` replacement.
- `OtpManager` — `generate(): string`, `sendRegistrationOtp(Citizen $citizen): void`, `sendResetPinOtp(Citizen $citizen, string $otp): void`; owns OTP bounds, expiry minutes, message templates, and `afterCommit` dispatch.
- `AuthService` — keeps all public methods; delegates rate-limit operations and OTP delivery.

## Review focus

- Rate-limit keys (`login:`, `login-ip:`, `verify-otp:`, `resend-otp:`, `otp-request:`) and attempt/decay values must not change.
- Failed login/verify must still hit both NIK and IP limiters; success must clear both.
- Resend cooldown calculation and 30/60-second wait message must stay identical.
- OTP messages must keep exact text, 6-digit range, and `afterCommit` dispatch.
- Reset PIN must still revoke all Sanctum tokens before updating the PIN.
