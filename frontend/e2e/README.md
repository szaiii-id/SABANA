# SABANA E2E tests

Playwright covers the journeys that would hurt most if they broke: public landing, citizen login, authorization boundaries, and admin login plus the program list.

## Prerequisites

1. Backend reachable at `http://localhost:8000` with a migrated database.
2. Deterministic test accounts:

   ```bash
   docker compose exec backend php artisan db:seed --class=E2eSeeder --force
   ```

   `E2eSeeder` is not part of `DatabaseSeeder` and refuses to run in `production`.

3. Playwright browser:

   ```bash
   cd frontend && npx playwright install chromium
   ```

## Run

```bash
cd frontend
npm run test:e2e        # headless
npm run test:e2e:ui     # interactive
npm run test:e2e:debug  # step through
```

Playwright starts the Vite dev server automatically on `http://localhost:5173`. The backend is not started for you; start it first (host `php artisan serve` or the compose stack).

## Accounts

| Role | Identifier | Secret |
| --- | --- | --- |
| Citizen | `E2E_CITIZEN_NIK` (default `6301010101010001`) | `E2E_CITIZEN_PIN` (default `123456`) |
| Admin | `E2E_ADMIN_NIP` (default `198001012026000001`) | `E2E_ADMIN_PASSWORD` (default `E2EPass123!`) |

These are disposable test credentials for a local/CI database. Override them with environment variables; never reuse them outside tests.

## Environment variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `E2E_BASE_URL` | `http://localhost:5173` | Frontend base URL |
| `E2E_WEB_SERVER` | unset | Set to `false` to skip Playwright's Vite web server |
| `E2E_ADMIN_PREFIX` | `VITE_ADMIN_PORTAL_PREFIX` or `sabana-center-63` | Admin portal prefix |
| `E2E_CITIZEN_NIK` / `E2E_CITIZEN_PIN` | see above | Citizen credentials |
| `E2E_ADMIN_NIP` / `E2E_ADMIN_PASSWORD` | see above | Admin credentials |

## Adding a test

- Add one spec per journey under `e2e/`.
- Use role-, label-, placeholder-, and text-based locators. Avoid CSS chains and `waitForTimeout`.
- Log in through `loginAsCitizen` / `loginAsAdmin` from `e2e/helpers.ts`.
- Create data that the test owns; do not rely on records created by another test.

## CI

`.github/workflows/ci.yml` runs this suite in the `e2e` job with PostgreSQL, a seeded backend on `:8000`, and Chromium. Reports and traces are uploaded when the job fails.
