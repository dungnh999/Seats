#!/bin/bash
set -euo pipefail

# The official entrypoint exports MYSQL_ROOT_PASSWORD and unsets its _FILE input.
# A later `docker compose exec` does not inherit that export: read the same
# existing secret in that case. Never put credentials on the mysql command line.
MYSQL_PWD="${MYSQL_ROOT_PASSWORD:-$(cat /run/seats/root-password)}" \
mysql --protocol=socket -u root <<'SQL'
CREATE DATABASE IF NOT EXISTS seats_test
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

GRANT ALL PRIVILEGES ON seats_test.*
    TO 'seats'@'%';
SQL
