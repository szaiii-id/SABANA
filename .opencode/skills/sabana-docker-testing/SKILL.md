---
name: sabana-docker-testing
description: Use when running tests, linters, builds, or container debugging in SABANA. Enforces container-based PHPUnit/Pint execution (no SQLite), correct frontend commands, and safe log access across the 10 compose services.
---

# SABANA test and container rules

## Backend (PHPUnit-style tests via `php artisan test`) — always inside the container

```bash
docker compose exec backend php artisan test
docker compose exec backend php artisan test --filter=SomeTest
docker compose exec backend php artisan test tests/Feature/Api/Admin/ProgramControllerTest.php
docker compose exec backend vendor/bin/pint
docker compose exec backend vendor/bin/pint --test
```

- Never run `php artisan test` on the host. `backend/phpunit.xml` pins `DB_HOST=postgres`, `DB_DATABASE=sabana_test`, and `RefreshDatabase`; there is no SQLite fallback, so host runs fail to resolve `postgres`.
- The test env values are declared twice in `backend/phpunit.xml` (`<env force="true">` and `<server>`) because the container already exports `backend/.env`, and Laravel reads `$_SERVER` before `$_ENV`. Drop the `<server>` block and `RefreshDatabase` will run `migrate:fresh` against the dev database.
- `Tests\TestCase::setUpTraits()` refuses to run when the resolved database does not end with `_test`, so a wrong `DB_DATABASE` fails fast instead of wiping `sabana_db`.
- Postgres must be running: `docker compose up -d postgres`, or bring up the full stack.
- `backend_init` runs `migrate --force` and `db:seed --force` on every compose start. Do not assume an empty database outside tests.
- Tests reset the schema with `RefreshDatabase`. Never point tests at the dev database.

## Frontend (Vue 3 + Vitest 4 + vue-tsc)

```bash
cd frontend && npm run typecheck
cd frontend && npx vitest run        # CI one-shot
cd frontend && npm run test:unit     # watch mode, not for CI
cd frontend && npm run build         # does NOT typecheck
```

- `npm run build` intentionally skips typecheck. Run `npm run typecheck` separately; the strict variant is disabled as `_build-strict`.
- `chart.js` and `vue-chartjs` are declared in `frontend/package.json`. `date-fns` is declared only in the root `package.json` and is currently unused.

## ML services

- No test runner. Verify with `GET /health` on `:5001` / `:5002`, or build individually:
  `docker compose build ocr_service nlp_service`.
- Use `curl http://sabana_ocr:5001/health` from another container; ports are `expose`d, not published.

## Logs and status

```bash
docker compose ps
docker compose logs -f --tail=100 backend queue_worker scheduler sabana_ocr sabana_nlp
```

## Do not edit or commit

`backend/_ide_helper*.php`, `backend/public/build`, `frontend/dist`, `backend/storage/*`, any `.env` file, or the root `composer.json` (it only declares Pest dev dependencies; the real app is in `backend/`).
