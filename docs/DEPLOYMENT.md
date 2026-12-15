# Deployment

## Requirements and compatibility

Use a Docker-capable 64-bit Linux host supported by the upstream PHP8.4/Node24/MySQL8.4 images, adequate disk/RAM, Git and Docker Compose v2.20.1 or later. Check image architecture support for your NAS model; NAS execution is not yet verified. Source on Nasdev is `/volume1/docker/seats`. Port8080 is occupied; use8180. Both lockfiles must be present. The Compose file uses ordinary interpolation, healthchecks and depends_on conditions; no !override, !reset, include or newer merge feature is used. Compatibility with2.20.1 is source-reviewed; actual NAS validation is still required.

## Reviewer first run

```sh
docker compose up --build
```

Open http://localhost:8080. No environment file or extra initialization command is required. MySQL is private to the Compose network. Build requires composer.lock and package-lock.json; Composer install and npm ci build the locked dependencies/assets. Startup initializes persistent random credentials/APP_KEY, application/test databases, migrations and demo seed data. Tests use seats_test only. No migration reset or destructive volume operation is required.

Localhost URLs work only on the machine running the application. External attendees need a reachable deployed domain, valid HTTPS certificate and network/proxy configuration.

## Environment variables

| Variable | Default | NAS HTTPS setting |
|---|---|---|
|SEATS_BIND_ADDRESS|127.0.0.1|127.0.0.1 for the DSM host proxy|
|SEATS_HTTP_PORT|8080|8180|
|APP_URL|http://localhost:8080|https://your-production-domain|
|SESSION_SECURE_COOKIE|false|true|
|TRUSTED_PROXIES|empty; trusts none|Exact proxy peer IPs as seen by the app, comma-separated; narrow CIDRs only if needed|
|ORGANIZER_PROTECTION_ENABLED|false (reviewer)|true (explicitly required for public deployment)|
|ORGANIZER_CREDENTIALS_PATH|./docker/organizer-reviewer.json (empty fixture)|./.seats-bootstrap/organizer.json (host hash file)|

SEATS_PORT has been replaced by SEATS_HTTP_PORT. APP_URL is independent of the port variable: when changing the external origin, set APP_URL explicitly. Use an origin without a path or trailing slash. Never set TRUSTED_PROXIES to *, **, REMOTE_ADDR or a /0 network: these values are rejected. Do not trust an entire Docker/LAN network just to avoid identifying the actual proxy peer.

## Organizer credential setup (run manually on the NAS)

```sh
cd /volume1/docker/seats
sudo sh docker/setup-organizer.sh
```

The helper asks for an ASCII username and a16..72byte password twice with echo disabled. Use a unique strong password. It generates a bcrypt cost12 hash using the official PHP8.4 CLI image, network disabled for the helper container, and writes `.seats-bootstrap/organizer.json`. No password/hash is printed; the raw password is sent through stdin, never a command argument or environment value. Do not run with shell tracing (`sh -x`/`set -x`). The parent directory is0700 and excluded from both Git and Docker build context; the hash file is0644 so container www-data can read the file bind mount. The parent directory prevents ordinary host users from opening it. The helper refuses to overwrite an existing credential file. No production credential is supplied or created by the AI.

Keep this file outside the public web root and out of Git/backups served over HTTP. Compose mounts it read-only at `/run/seats-organizer.json`; it does not alter database/secrets initialization. An empty/missing/unreadable/malformed file or plaintext password causes503 when protection is enabled. A missing bind source may instead prevent container startup; neither case opens Organizer access. When rotating, prepare a new protected hash file and recreate app so the file bind mount picks up its inode. Never share password/hash/Authorization headers. Basic credentials must be entered in the HTTPS browser challenge, never in a URL.

## First NAS deployment

In `/volume1/docker/seats`, create a local, untracked `.env` with the deployment values below. Replace the example domain and configure TRUSTED_PROXIES only after identifying the actual proxy connection peer. Do not copy placeholders for DB passwords or APP_KEY; Compose manages those through the existing persistent secrets volume.

```dotenv
SEATS_BIND_ADDRESS=127.0.0.1
SEATS_HTTP_PORT=8180
APP_URL=https://seats.example.com
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=
ORGANIZER_PROTECTION_ENABLED=true
ORGANIZER_CREDENTIALS_PATH=./.seats-bootstrap/organizer.json
```

For illustration only, if the app's actual immediate proxy peer is192.0.2.10, use `TRUSTED_PROXIES=192.0.2.10`; do not copy that example as a real NAS address. Docker NAT may present a bridge gateway instead of127.0.0.1. Identify the peer from NAS/container network diagnostics or a controlled, path-free request diagnostic. Do not enable general request/access logging to discover it, because private paths contain credentials. Until the peer is configured, forwarded headers are ignored and IP rate limits can be shared by clients behind the proxy.

```sh
cd /volume1/docker/seats
sudo docker compose config --quiet
sudo docker compose up --build -d
sudo docker compose ps -a
```

Changing .env requires recreating the app with compose up, not just restart. Keep project name `seats` and the same deployment directory. A new Compose project name selects different volumes and can look like data loss even though the original volumes still exist. Do not commit .env or credentials.

## Synology HTTPS reverse proxy

In DSM Login Portal / Advanced / Reverse Proxy, configure source HTTPS, the real domain, port443, with a valid certificate assigned to that domain. Destination: HTTP,127.0.0.1,8180. Preserve original path/query, methods and request body. Redirect external HTTP to HTTPS. Configure DNS/router/firewall for the HTTPS endpoint as needed. Do not expose MySQL or8180 to the Internet.

Configure the proxy to overwrite X-Forwarded-Proto with https, X-Forwarded-Port with443 and X-Forwarded-For with the actual client address, rather than passing arbitrary client-supplied values. If other proxies are in front, review the full trusted chain separately. X-Forwarded-Host and Forwarded are not trusted by the application. The app trusts the allowed forwarded headers only when REMOTE_ADDR matches an explicitly configured peer. The service provider installs proxy trust after Laravel config loads; the early middleware callback must not read config().

Laravel generates absolute links and redirects from APP_URL's canonical root/scheme. Trusted proxy settings additionally make request security/client-IP handling accurate; setting APP_URL alone does not prove cookies, CSRF or TLS work. Set SESSION_SECURE_COOKIE=true for HTTPS. Vite serves local built assets; there is no runtime Vite server or third-party font/script dependency. Confirm there are no HTTP asset/form URLs or mixed-content warnings on the deployed domain.

A reverse proxy inside a separate container cannot reach the NAS host through its own127.0.0.1. Point it at the NAS address and bind only the required reachable NAS address with firewall restrictions. For direct LAN HTTP testing, use that LAN binding, APP_URL=http://NAS_LAN_IP:8180 and SESSION_SECURE_COOKIE=false. This exposes the no-auth app to the permitted LAN.

## Logging, secrets and persistence

Disable request/access logging for this host at DSM and every upstream proxy, including log shipping/APM which captures URLs or Location headers. Management tokens are credentials in request paths. Application Apache access logging is disabled; that does not configure DSM logging. Do not publish private URLs, APP_KEY, credentials, cookies or request bodies in screenshots/reports. Private pages/errors retain no-store/no-referrer. Production APP_DEBUG is fixed false in Compose.

Database, secrets and storage are separate persistent volumes. Credentials and APP_KEY are generated only when missing. Rebuild/recreate retains all three volumes, user records, sessions and seed marker. Never run down -v, volume prune, migrate:fresh or delete these volumes on the running deployment.

## Updating through Git

After reviewed source has been committed and pushed, the normal NAS update is:

```sh
cd /volume1/docker/seats
git pull --ff-only
sudo docker compose config --quiet
sudo docker compose up --build -d
sudo docker compose ps -a
```

These are instructions, not evidence of an executed NAS deploy or Git push. First configure the local .env and reverse proxy once. Keep a record of the deployed Git revision and image ID. If an uncommitted NAS edit blocks fast-forward, inspect it; do not reset/clean user changes. Startup migration/seed remains unchanged.

## Health and deployed acceptance

App and MySQL should become healthy; the one-shot secrets service should exit0. A build failure leaves the old container serving old code; do not treat an old successful test as a new-image PASS. Compare the running app's `.Image` ID with the current image ID named by its `.Config.Image` (docker inspect/docker image inspect). Do not dump the container's full environment because it may contain deployment details.

Run the following using the same local .env:

```sh
sudo docker compose exec -T app php artisan view:cache
sudo docker compose exec -T app sh docker/test.sh
```

Use fictional data through the real HTTPS domain and verify:

1. Without credentials, Organizer listing/create/detail and direct POST/events return401 over HTTPS. Missing config returns503; HTTP does not issue a challenge. Incorrect credentials fail. Enter valid credentials through the browser Basic challenge and verify Organizer creation redirects to HTTPS organizer detail; copy/preview links use the external HTTPS public URL.
2. Open the public URL in a separate browser/session with no Organizer Authorization header; no Organizer challenge/navigation. Register and retain the private URL locally. Private management and cancellation must work without Organizer credentials.
3. Public/private form actions, redirects and assets use HTTPS on the external domain, with no localhost/internal host leakage or mixed content.
4. Session cookie is Secure/HttpOnly/SameSite=Lax; valid form POST works and missing CSRF returns419. Cancel succeeds through the HTTPS proxy with the private token. Do not put tokens in shell history or screenshots.
5. Private responses include Cache-Control no-store and Referrer-Policy no-referrer; invalid token returns generic404 with private headers.
6. Proxy client IP is accurate only for configured peers; forged forwarded headers from an untrusted peer do not change it. DSM/upstream logs retain no token paths.
7. Recreate app and confirm the same key/credentials/data/seed marker without printing secret values.

PHPUnit deployment URL tests do not prove actual NAS networking, certificate, proxy headers, cookies, logging or restart persistence. Those require this deployed acceptance. No verified current NAS deployment or SSH session is available to the AI; external HTTPS probes were inaccessible through its tool. NAS production runtime remains NOT VERIFIED.

## Isolated clean installation

```sh
sh docker/qa-clean-install.sh
# If its default18081 is occupied, choose another unused port:
SEATS_QA_HTTP_PORT=18082 sh docker/qa-clean-install.sh
```

The helper uses a unique project and fresh database/secrets/storage volumes, overrides its origin to localhost on the selected port and does not reuse or remove Seats volumes. It validates fresh DB/grants/migrations/seed states/assets/debug/timezone/HTTP, Blade, Composer/platform and all MySQL tests. It retains resources as evidence; future runs need an unused port. The earlier successful18080 run predates the current URL/proxy changes and is historical evidence only.

## Backup and rollback

Before updates, record the Git/image revision and take a protected, consistent backup of the application database together with secrets and storage (including seed marker). Pause writes/app as needed while making consistent backups; use a transactional MySQL dump or validated NAS backup workflow. Keep the original APP_KEY with encrypted sessions and preserve matching DB credentials. Do not print secret contents or place backups in Git or public directories. Test restoration in an isolated project before relying on it.

For an application-only rollback, deploy the known previous image/revision with the same project/volumes. Check schema compatibility first; restoring old code does not undo a migration. Never blindly run migration rollback or restore an old DB over newer registrations. A data restore requires an explicit maintenance/recovery plan and Developer authorization. This phase changes no database schema.

## Public deployment limitations and Organizer access

Organizer HTTP Basic protection is now implemented and explicitly enabled for public deployments. It covers GET `/`, GET `/events/create`, POST `/events` and GET `/organizer/events/{event}` through one middleware group; any future Organizer-only route belongs in that group. Public event details, attendee registration, private management/cancellation and `/up` remain outside the gate. Invalid/missing Basic credentials return401 with a challenge; missing/invalid credential configuration returns503; insecure Organizer requests return403 without a challenge. Failed auth attempts are limited to10/minute/client IP, then429; configure trusted peer/client IP correctly. Responses are no-store. The gate runs before session/CSRF middleware; valid Basic credentials still require CSRF on writes.

This is one shared Organizer credential, not accounts, event ownership, RBAC or a complete authentication system. All holders have access to all Organizer events. Browsers can cache Basic credentials for the origin; use a separate incognito browser for attendee QA. Reviewer mode explicitly leaves the gate disabled and must not be used for an Internet deployment. Hiding navigation and CSRF alone are not access control. Email remains unverified; private links are bearer credentials with no recovery/email delivery. File session/cache rate limits target one replica.

Developer approved this minimal gate in Phase08. No users table, registration/recovery/login UI or schema/service change was added. Do not expose the deployment before enabling the gate, configuring trusted proxy HTTPS and validating the smoke checklist.

## References

- [Laravel13 trusted proxies](https://laravel.com/php/docs/13.x/requests#configuring-trusted-proxies)
- [Laravel13 TrustProxies API](https://api.laravel.com/docs/13.x/Illuminate/Http/Middleware/TrustProxies.html)

## HTTPS tunnel alternative and final smoke commands

If the NAS actually uses Cloudflare Tunnel instead of DSM Reverse Proxy, keep the same app variables, credential setup and public HTTPS requirement. Set APP_URL to the real external HTTPS domain; the tunnel origin may remain HTTP on127.0.0.1:8180 when cloudflared runs on the host. For a containerized tunnel, configure a reachable private origin and firewall/binding accordingly. Trust only the immediate tunnel peer as seen by the app (often Docker gateway), not arbitrary clients or all Cloudflare IP ranges. Ensure the tunnel supplies the correct HTTPS/client headers. No wildcard trust. The same real HTTPS Basic/session/CSRF smoke tests still apply; neither deployment alternative is considered verified by configuration alone.

Do not enable cloudflared debug/request logging or upstream header/body capture. Review Cloudflare cache rules so private/Organizer responses and Authorization requests are never cached; bypass /registrations/* explicitly if custom caching is in use. Review HTTP Logpush/edge logs for private URL retention; no-store and application log settings do not control upstream provider logs. Verify actual responses/log settings rather than assuming them.

After the local.env and hash file are configured and source has been pulled/built, check public health and protected endpoints without printing cookies, tokens or Authorization headers. Replace example domain:

```sh
curl --silent --show-error --output /dev/null --write-out 'health %{http_code}\n' https://seats.example.com/up
curl --silent --show-error --output /dev/null --write-out 'organizer %{http_code}\n' https://seats.example.com/
curl --silent --show-error --output /dev/null --write-out 'create GET %{http_code}\n' https://seats.example.com/events/create
curl --silent --show-error --output /dev/null --write-out 'create POST %{http_code}\n' --request POST https://seats.example.com/events
```

Expected health200; Organizer GET/create/direct POST401 when protection and proxy HTTPS are correctly configured.403 means HTTPS is not recognized/canonical origin is wrong;503 means credential config is missing/invalid;429 means wait for the failed-auth limit. These codes are diagnostics, not directions to disable protection. Never use curl -k to bypass certificate validation. Then use the HTTPS browser challenge with correct credentials, create a fictional event, open its public link in a separate incognito browser, register/cancel and inspect secure cookie/CSRF/private headers without sharing the bearer URL. This interactive authenticated/private smoke is not replaced by the anonymous status probes. Report only sanitized PASS/FAIL results, never credentials or private URLs.

For env-only changes on an already built deployment, rebuilding is unnecessary; recreate app with the local.env. Source/Dockerfile changes still require build:

```sh
sudo docker compose up -d --no-deps --force-recreate --no-build app
```

If configuration was manually cached, clear it inside the recreated app without dumping config values. Normal reviewer startup does not require this extra command. Recreating app retains database/secrets/storage volumes.


## Latest development verification

Developer final development rebuild35.3s/Blade/34MySQLtests250assertionsPASS8.127s. This verifies the packaged gate/UI source in development, not real NAS HTTPS, credential mounting, Apache/proxy Basic challenge, secure sessions or upstream log privacy. Those remain production smoke checks above. No need to repeat completed environment recovery.
