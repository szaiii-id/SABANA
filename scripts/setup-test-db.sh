#!/usr/bin/env bash
set -euo pipefail

# Creates the isolated PostgreSQL database used by backend tests.
# Run this once after `docker compose up -d postgres`.
TEST_DB_NAME="${TEST_DB_NAME:-sabana_test}"

docker compose exec -T postgres sh -c "
  if ! psql -U \"\$POSTGRES_USER\" -d postgres -tAc \"SELECT 1 FROM pg_database WHERE datname='${TEST_DB_NAME}'\" | grep -q 1; then
    createdb -U \"\$POSTGRES_USER\" \"${TEST_DB_NAME}\"
    echo \"Created database ${TEST_DB_NAME}\"
  else
    echo \"Database ${TEST_DB_NAME} already exists\"
  fi
"
