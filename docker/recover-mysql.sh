#!/bin/sh
set -eu
# Run from the repository root in a terminal with Docker Engine access.
# The existing database/secrets/storage volumes are retained.
docker compose up -d mysql
attempt=0
until docker compose exec -T mysql sh -c 'MYSQL_PWD="$(cat /run/seats/db-password)" mysql --protocol=socket -useats -Dseats -e "SELECT 1" >/dev/null 2>&1'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo 'MySQL is not ready; inspect docker compose logs mysql.' >&2
        exit 1
    fi
    sleep 2
done
# Idempotent: CREATE DATABASE IF NOT EXISTS and GRANT, no dropping/reseeding.
docker compose exec -T mysql bash /docker-entrypoint-initdb.d/10-test-db.sh
docker compose exec -T mysql sh -c 'MYSQL_PWD="$(cat /run/seats/db-password)" mysql --protocol=socket -useats -Dseats_test -e "SELECT DATABASE() AS test_database, CURRENT_USER() AS application_user; SHOW GRANTS FOR CURRENT_USER;"'
echo 'Test database provisioned; existing application data retained.'
