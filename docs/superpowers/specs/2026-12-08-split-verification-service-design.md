# Split VerificationService — Design

**Date:** 2026-12-08

## Intent

`VerificationService` is 428 lines and mixes four responsibilities: verification
actions, precondition guards, program quota side effects, and WhatsApp
notification formatting. This phase separates the latter three while keeping
the original public API intact.

## Goals

- Precondition checks become a focused, independently testable collaborator.
- Program close/reopen on quota changes lives outside the action service.
- Notification message construction and dispatch live in one place.
- `VerificationService` becomes a facade over these collaborators.
- Existing callers and tests keep working without behaviour changes.

## Non-goals

- Changing status transition rules, exception messages, or job dispatch order.
- Consolidating quota logic with `ProgramService` (separate, riskier change).
- Touching controllers, resources, or `SmartCalculationService`.

## Constraints

- All public methods of `VerificationService` keep their signatures.
- `VerificationServiceTest` constructs the service directly; its setup must be updated.
- `VerificationController` and resources use container resolution and stay unchanged.
- `vendor/bin/pint --test` and the backend suite must stay green.

## Approaches

1. **Facade + three collaborators (chosen).** Lowest risk; behaviour moves verbatim and each collaborator gets its own tests.
2. **Move guards into the repository.** Rejected: would mix domain validation with persistence.
3. **Leave as-is.** No modularity gain.

## Design

- `VerificationGuard` — `validateStatus(?AssistanceSubmission $s, string $expected, string $actionLabel): void`, `validateProgramActive(AssistanceSubmission $s): void`, `validateQuotaAvailable(AssistanceSubmission $s): void`.
- `VerificationQuotaManager` — `closeIfQuotaFull(AssistanceSubmission $s): void`, `reopenIfQuotaAvailable(AssistanceSubmission $s): void`.
- `VerificationNotifier` — `send(AssistanceSubmission $s, string $statusLabel, ?string $notes = null): void`.
- `VerificationService` — keeps all current public methods; delegates the three helpers.

## Review focus

- Exact exception text for missing submission, wrong status, program dates, and full quota.
- Quota counting must keep `excludeEvaluation()`, `QUOTA_STATUSES`, and `whereNull('deleted_at')`.
- Program close/reopen must keep the `Log::info` payload keys and only act on `active`/`closed` programs.
- WhatsApp message text, note inclusion, and dispatch without `afterCommit` must stay identical.
- `getRecommendation` thresholds and labels stay unchanged.
