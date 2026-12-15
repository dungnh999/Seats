#!/bin/sh
set -eu
umask 077
work=$(mktemp -d)
trap 'rm -f "$work/before" "$work/after" "$work/running-source" "$work/repository-source"; rmdir "$work"' EXIT
container=$(docker compose ps -q app)
test -n "$container"
running=$(docker inspect --format '{{.Image}}' "$container")
current=$(docker image inspect seats-app --format '{{.Id}}')
if [ "$running" != "$current" ]; then
    echo 'BLOCKED: running app image differs from seats-app; review then recreate only app.' >&2
    exit 1
fi
echo 'PASS: running container uses current seats-app image.'
docker compose exec -T app php < docker/source-fingerprint.php > "$work/running-source"
docker compose run -T --rm --no-deps --entrypoint php -v "$PWD:/source:ro" -w /source app < docker/source-fingerprint.php > "$work/repository-source"
if ! cmp -s "$work/running-source" "$work/repository-source"; then
    echo 'BLOCKED: running source differs from repository; review and rebuild/recreate only app.' >&2
    exit 1
fi
echo 'PASS: running backend, views, manifests and lockfiles match repository.'
docker compose exec -T app php < docker/persistence-snapshot.php > "$work/before"
docker compose restart app
attempt=0
until docker compose exec -T app php -r 'exit(@file_get_contents("http://localhost/up") === false ? 1 : 0);'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 15 ]; then echo 'FAIL: app did not become ready.' >&2; exit 1; fi
    sleep 2
done
docker compose exec -T app php < docker/persistence-snapshot.php > "$work/after"
if ! cmp -s "$work/before" "$work/after"; then
    echo 'FAIL: persistence state changed across restart; investigate without deleting volumes.' >&2
    exit 1
fi
echo 'PASS: APP_KEY, credentials, event/registration records, seed and migration history unchanged.'
echo 'PASS: Laravel UTC, connection +00:00, display Asia/Ho_Chi_Minh; APP_DEBUG=false.'
