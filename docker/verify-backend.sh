#!/bin/sh
set -eu
# Safe diagnostics: no env dumps, SQL bindings, registration lists or private URLs.
docker compose ps -a
docker compose exec -T app php -v
docker compose exec -T app php artisan --version
docker compose exec -T app php artisan route:list
docker compose exec -T app php artisan migrate:status
docker compose exec -T app php artisan view:cache
docker compose exec -T mysql sh -c 'MYSQL_PWD="$(cat /run/seats/db-password)" mysql -useats -Dseats -e "SELECT VERSION() AS mysql_version, DATABASE() AS application_database, @@session.time_zone AS timezone; SHOW CREATE TABLE events; SHOW CREATE TABLE registrations;"'
docker compose exec -T mysql sh -c 'MYSQL_PWD="$(cat /run/seats/db-password)" mysql -useats -Dseats_test -e "SELECT DATABASE() AS test_database, CURRENT_USER() AS test_user;"'
docker compose exec -T app composer validate --strict --no-check-publish
docker compose exec -T app composer check-platform-reqs
docker compose exec -T app sh docker/test.sh
echo 'Backend checks above completed. Restart, log privacy and browser verification still require separate evidence.'
