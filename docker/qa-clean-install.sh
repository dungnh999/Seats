#!/bin/sh
set -eu
export SEATS_HTTP_PORT=${SEATS_QA_HTTP_PORT:-18081}
export SEATS_BIND_ADDRESS=127.0.0.1
export APP_URL=http://localhost:$SEATS_HTTP_PORT
export SESSION_SECURE_COOKIE=false
export TRUSTED_PROXIES=
export ORGANIZER_PROTECTION_ENABLED=false
export ORGANIZER_CREDENTIALS_PATH=./docker/organizer-reviewer.json
project="seatsqa-$(date +%Y%m%d%H%M%S)-$$"
docker info >/dev/null
existing=$(docker volume ls --format '{{.Name}}')
if printf '%s\n' "$existing" | grep -q "^${project}_"; then
    echo 'FAIL: isolated project volumes already exist.' >&2; exit 1
fi
echo "Isolated clean-install project: $project; URL http://localhost:$SEATS_HTTP_PORT"
echo 'Existing Seats containers and volumes are retained.'
docker compose -p "$project" up --build -d --wait
docker compose -p "$project" exec -T app php < docker/clean-install-check.php
docker compose -p "$project" exec -T app php artisan view:cache
docker compose -p "$project" exec -T app composer validate --strict --no-check-publish
docker compose -p "$project" exec -T app composer check-platform-reqs
docker compose -p "$project" exec -T app sh docker/test.sh
code=$(curl --silent --show-error --max-time 10 -o /dev/null -w '%{http_code}' "http://localhost:$SEATS_HTTP_PORT")
test "$code" = 200
echo 'PASS: isolated one-command startup, fresh credentials/database/migrations/seeds/assets and HTTP 200.'
echo "Review with: SEATS_HTTP_PORT=$SEATS_HTTP_PORT docker compose -p $project ps -a"
echo 'Isolated resources retained for evidence; no volume cleanup performed.'
