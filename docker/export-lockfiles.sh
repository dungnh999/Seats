#!/bin/sh
set -eu
# Export Composer's resolved lock from the existing application image, ensuring
# that it belongs to the current manifest. No runtime volumes/credentials needed.
docker compose run --rm --no-deps --entrypoint sh -v "$PWD:/export" app -c 'cmp composer.json /export/composer.json && composer validate --strict --no-check-publish && composer check-platform-reqs && cp composer.lock /export/composer.lock'
# The assets stage holds its npm lock; reuse the existing build cache.
docker build --target assets -f docker/Dockerfile -t seats-assets-lock-export .
docker run --rm --entrypoint sh -v "$PWD:/export" seats-assets-lock-export -c 'cp /build/package-lock.json /export/package-lock.json'
echo 'Resolved lockfiles exported. Rebuild to use npm ci.'
