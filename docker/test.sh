#!/bin/sh
set -eu
export DB_PASSWORD="$(cat /run/seats/db-password)"
export APP_KEY="$(cat /run/seats/app-key)"
export APP_ENV=testing DB_DATABASE=seats_test
export CACHE_PATH=/tmp/seats-test-cache
mkdir -p "$CACHE_PATH"
exec vendor/bin/phpunit "$@"
