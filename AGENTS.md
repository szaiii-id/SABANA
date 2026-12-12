# AGENTS.md

## Repository shape

- `backend/` — Laravel 13 REST API (PHP 8.3+), served with Octane/FrankenPHP. This is the real Composer app; the root `composer.json` only declares Pest dev dependencies.
- `frontend/` — Vue 3 + TypeScript SPA built with Vite and tested with Vitest. Separate `package.json`.
- `machine-learning/ocr/` — FastAPI + EasyOCR service on `:5001`.
- `machine-learning/nlp/` — FastAPI + RapidFuzz service on `:5002`.
- `docker-compose.yml` — canonical full stack: frontend nginx on `:80`, backend on `:8000`, PostgreSQL, Redis, Elasticsearch, queue worker, scheduler, OCR, and NLP.

## Commands

- Full stack: `docker compose up --build`. Requires a root `.env` (`DB_USER`, `DB_PASSWORD`, `DB_NAME`, `ES_PASSWORD`, `REDIS_PASSWORD`) and `backend/.env`.
- `backend_init` runs `php artisan migrate --force` and then `php artisan db:seed --force` on every compose startup. Set `SEED_ON_BOOT=false` in the root `.env` to skip seeding. Both seeders are idempotent and short-circuit when the data is already present (~0.3 s on a seeded database), so do not assume an empty database after `docker compose up`.
- Backend tests: `docker compose exec backend php artisan test`.
- Single backend test: `docker compose exec backend php artisan test --filter=SomeTest` or pass a path such as `tests/Feature/Api/Admin/ProgramControllerTest.php`.
- Backend formatting: `docker compose exec backend vendor/bin/pint`; check only with `vendor/bin/pint --test`.
- Frontend: `cd frontend && npm install`, then `npm run dev`, `npm run typecheck`, `npm run test:unit`, or `npm run build`.
- CI-style one-shot frontend tests: `cd frontend && npx vitest run` (`npm run test:unit` is watch mode).
- Frontend E2E (Playwright): `docker compose exec backend php artisan db:seed --class=E2eSeeder --force`, then `cd frontend && npm run test:e2e`. Requires the backend on `:8000`; Playwright starts Vite on `:5173`. See `frontend/e2e/README.md` for accounts and env vars.
- `npm run build` intentionally does NOT typecheck; the strict build script is disabled as `_build-strict`. Run `npm run typecheck` separately.
- ML services have no test runner. Verify with `GET /health` on `:5001` / `:5002`, or build individually with `docker compose build ocr_service nlp_service`.

## Git workflow

- Never commit directly to `main`. Every change gets its own short-lived branch:
  `feat/<scope>`, `fix/<scope>`, `refactor/<scope>`, `chore/<scope>`, `test/<scope>`, or `docs/<scope>`.
- Branch from an up-to-date `main`, keep the branch focused on one change, and open a pull request.
- `main` is updated only by merging a branch. Do not push commits straight to `main`.
- Run the relevant checks before opening a PR: backend tests and Pint inside the `backend` container, frontend `npm run typecheck` and `npx vitest run`.
- Never commit `.env` files, credentials, generated build output, or local tool caches.

## Architecture and routing

- All API routes are under `/api/v1` in `backend/routes/api.php`.
- There are two Sanctum guards: `api` authenticates `Citizen`, and `admin-api` authenticates `Admin`.
- Admin API routes are nested under `config('sabana.portal_prefix')`, driven by env `PORTAL_INTERNAL_PREFIX` (local value `sabana-center-63`). The frontend mirrors this with `VITE_ADMIN_PORTAL_PREFIX`. Keep both values in sync or admin login and every admin API call break.
- Frontend uses two separate tokens and axios clients: `sabana_token` for citizens (`src/api/axios.ts`, base `/api/v1/`) and `admin_token` for admins (`src/admin/api/axios.ts`, base `/api/v1/<portal>/`).
- The admin axios client requires `VITE_API_URL`; the citizen client falls back to `http://localhost:8000/api/v1/`.
- Backend layering is Controller → Service → Repository. Contracts are bound in `app/Providers/AppServiceProvider.php`; search goes through `SearchEngineInterface` (`ElasticsearchAdapter`) and file storage through `FileStorageInterface` (`CloudinaryStorageProvider`). Put domain logic in Services/Repositories, not controllers.
- OCR and NLP URLs come from `config/services.php` and default to `http://sabana_ocr:5001` and `http://sabana_nlp:5002`.

## Testing and environment gotchas

- `backend/phpunit.xml` pins PostgreSQL (`DB_HOST=postgres`, `DB_DATABASE=sabana_test`) and tests use `RefreshDatabase`. There is no SQLite fallback. Run backend tests inside the `backend` container with the Postgres service up; running `php artisan test` directly on the host will fail to resolve `postgres`.
- The test overrides are declared both as `<env force="true">` and `<server>`: the container exports `backend/.env`, and Laravel reads `$_SERVER` before `$_ENV`, so an `<env>`-only block silently points `RefreshDatabase` at `sabana_db`. `Tests\TestCase` additionally refuses to run unless the database name ends with `_test`.
- Test layout: `backend/tests/Unit`, `backend/tests/Feature`; frontend specs are colocated in `src/**/__test__/` and `src/**/__tests__/`.
- `chart.js` and `vue-chartjs` are declared in `frontend/package.json` and used by the dashboard charts. `date-fns` is declared only in the root `package.json` and is not imported anywhere — remove it in a cleanup change if no consumer appears.
- `DatabaseSeeder` seeds regions and admins only. The large `CitizenSeeder` and `AssistanceSubmissionSeeder` are not called by default.
- `AdminSeeder` defines the development admin password; do not use it in production or commit real credentials.
- `AdminSeeder` hashes the demo password once (bcrypt cost 12 is ~0.19 s per call) and derives stable NIPs/UUIDs from the region code, so re-running it updates the same rows instead of inserting duplicates. Keep it that way: hashing per row turned a boot-time seed into a 13-minute job.
- Generated/ignored paths: `backend/_ide_helper*.php`, `backend/public/build`, `frontend/dist`, `backend/storage/*`, and all `.env` files. Do not edit or commit them.
- Root `composer.json` is not the application manifest. Running `composer install` at the repository root does not install the Laravel app.
- `opencode.json` only configures the GitHub MCP server; it is not application configuration.
