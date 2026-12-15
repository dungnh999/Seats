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

SEATS_PORT has been replaced by SEATS_HTTP_PORT. APP_URL is independent of the port variable: when changing the external origin, set APP_URL explicitly. Use an origin without a path or trailing slash. Never set TRUSTED_PROXIES to *, **, REMOTE_ADDR or a /0 network: these values are rejected. Do not trust an entire Docker/LAN network just to avoid identifying the actual proxy peer.

## First NAS deployment

In `/volume1/docker/seats`, create a local, untracked `.env` with the non-secret deployment values below. Replace the example domain and configure TRUSTED_PROXIES only after identifying the actual proxy connection peer. Do not copy placeholders for DB passwords or APP_KEY; Compose manages those through the existing persistent secrets volume.

```dotenv
SEATS_BIND_ADDRESS=127.0.0.1
SEATS_HTTP_PORT=8180
APP_URL=https://seats.example.com
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=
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

1. Organizer create redirects to HTTPS organizer detail; copy/preview links are the external HTTPS public URL.
2. Open the public URL in a separate browser/session; no Organizer navigation. Register and retain the private URL locally.
3. Public/private form actions, redirects and assets use HTTPS on the external domain, with no localhost/internal host leakage or mixed content.
4. Session cookie is Secure/HttpOnly/SameSite=Lax; valid form POST works and missing CSRF returns419. Cancel succeeds through the HTTPS proxy with the private token. Do not put tokens in shell history or screenshots.
5. Private responses include Cache-Control no-store and Referrer-Policy no-referrer; invalid token returns generic404 with private headers.
6. Proxy client IP is accurate only for configured peers; forged forwarded headers from an untrusted peer do not change it. DSM/upstream logs retain no token paths.
7. Recreate app and confirm the same key/credentials/data/seed marker without printing secret values.

PHPUnit deployment URL tests do not prove actual NAS networking, certificate, proxy headers, cookies, logging or restart persistence. Those require this deployed acceptance. No production domain or SSH session was supplied to the AI; NAS runtime is NOT RUN.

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

This MVP has no Organizer authentication/ownership authorization. Anyone reaching `/`, `/events/create`, `/organizer/events/{event}` or POST `/events` can inspect Organizer data/create events subject to throttling. Hiding navigation and CSRF are not access control. Email is unverified: another person can use an email first. Private links are bearer credentials; no recovery, account or email delivery exists. File session/cache rate limits target a single app replica.

Minimum proposal requiring Developer approval: one HTTP Basic gate (or a tightly scoped VPN/IP gate) applied to all four Organizer route entries, including POST `/events`; leave public event GET, registration POST and token management/cancellation routes available to attendees. A gate protecting only the create page is insufficient. A small route-scoped middleware avoids relying on DSM path rules that may not express every required method. Store any approved credential hash outside Git and require HTTPS. No such gate/authentication has been implemented in this phase. Until this risk is accepted or a gate approved, the deployment is suitable for a controlled assessment/demo, not an unrestricted Organizer service.

## References

- [Laravel13 trusted proxies](https://laravel.com/php/docs/13.x/requests#configuring-trusted-proxies)
- [Laravel13 TrustProxies API](https://api.laravel.com/docs/13.x/Illuminate/Http/Middleware/TrustProxies.html)
