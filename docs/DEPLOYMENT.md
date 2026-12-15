# Deployment

## Modes and requirements

Docker Compose v2.20.1 or later, Git and a Docker-capable host supported by PHP8.4, Node24 and MySQL8.4 images. Both dependency lockfiles are required. No newer Compose merge/override tags are used. AI Compose interpolation validation passed; NAS execution must be checked on the NAS.

- **Local reviewer:** `docker compose up --build`, then http://localhost:8080. No credentials or manual initialization required. Organizer protection defaults to false; never expose this mode publicly.
- **Public deployment:** explicitly enable protection, configure HTTPS and the exact trusted proxy peer, and reuse the external credential file. Organizer signs in at `/login`; attendees need no login. There is one shared Organizer, not accounts or event ownership.

Startup initializes persistent APP_KEY/database credentials, MySQL application/test databases, migrations, seed data and built assets. Database ports are not published. Localhost URLs work only on the Docker host; external users need a deployed domain.

## Synology / Cloudflare Tunnel configuration

Source: `/volume1/docker/seats`. Compose v2.20.1. Cloudflare Tunnel public origin: https://seats.dungnh.dev. Origin port8180; port8080 is occupied. Keep the existing project name and volumes.

Local untracked `.env`:

```dotenv
SEATS_BIND_ADDRESS=127.0.0.1
SEATS_HTTP_PORT=8180
APP_URL=https://seats.dungnh.dev
SESSION_SECURE_COOKIE=true
ORGANIZER_PROTECTION_ENABLED=true
ORGANIZER_CREDENTIALS_PATH=./.seats-bootstrap/organizer.json
# Retain the already validated immediate proxy peer; do not copy a guessed IP:
TRUSTED_PROXIES=<actual-immediate-proxy-peer>
```

The application receives `ORGANIZER_CREDENTIALS_FILE=/run/seats-organizer.json` through Compose's existing read-only bind mount. The host file contains the existing `username` and securely hashed `password_hash`. Production username is `admin`; use the existing password. **Do not rerun credential setup or regenerate APP_KEY/database credentials to adopt session login.** Never commit the production `.env`, credentials, cookies or bearer links. The ignored `.seats-bootstrap` directory must remain protected from host users and HTTP serving.

For a genuinely new installation without a credential file, `sudo sh docker/setup-organizer.sh` securely prompts and writes a bcrypt hash without printing the password/hash; it refuses overwrite. Existing deployments skip this step. Do not enable shell tracing or put passwords in command arguments, URLs or environment variables.

Default interpolation remains:

```yaml
ports:
  - "${SEATS_BIND_ADDRESS:-127.0.0.1}:${SEATS_HTTP_PORT:-8080}:80"
```

APP_URL defaults to http://localhost:8080 independently of port selection. Use an origin without a path. SESSION_SECURE_COOKIE defaults false for reviewer HTTP; enabled Organizer protection forces Secure cookies even if the cookie setting was accidentally false. Cookies are HttpOnly, SameSite=Lax, host-only; server-side file sessions have a120minute idle lifetime.

## HTTPS and trusted proxies

Keep the existing validated trusted-peer configuration. Trust only the immediate peer visible to Laravel, never `*`, REMOTE_ADDR, a /0 range or an entire network to avoid identifying it. Forwarded Proto/Port/For are accepted only from that allowlist; Forwarded Host is excluded. APP_URL supplies canonical links but does not prove request security, cookies or CSRF. Enabled Organizer requests require both an HTTPS canonical origin and `Request::isSecure()`. A403 HTTPS-required response means investigate the tunnel/peer headers; do not disable the guard.

Host/host-network cloudflared can reach127.0.0.1:8180. A separate tunnel container needs an explicitly reachable private origin/binding and firewall restrictions; its own loopback is not the NAS host. Avoid public origin port exposure. DSM Reverse Proxy, if used instead, must apply the same HTTPS/peer restrictions. Do not assume it is part of the current Tunnel deployment.

## Updating the existing NAS deployment

After the reviewed source is committed and pushed:

```sh
cd /volume1/docker/seats
git pull --ff-only
sudo docker compose config --quiet
sudo docker compose up --build -d
sudo docker compose ps -a
sudo docker compose exec -T app php artisan view:cache
sudo docker compose exec -T app sh docker/test.sh
```

These are Developer instructions, not a claimed NAS execution. No credential or volume recreation is needed. Source changes require rebuild; env-only changes require app recreation with Compose up, not restart. A failed build may leave the previous image serving. Compare running image ID/source fingerprint before accepting the deployment. Do not reset uncommitted NAS edits to force a pull. Basic credentials cached by a browser no longer authenticate; open `/login` and sign in normally.

## Session login security and credential rotation

GET `/login` renders the login form; POST `/login` validates credentials with password_verify. Successful login regenerates session ID and CSRF token and redirects only to the fixed local Organizer listing. User-supplied return URLs, Referer and intended-session URLs are ignored. Invalid credentials receive the same generic error and only username is flashed; no password is stored in old input. Failed logins are limited to10/minute/client IP, then429 with Retry-After. Public attendee access remains independent.

GET `/`, GET `/events/create`, POST `/events`, GET `/organizer/events/{event}` use the session gate. Guest HTML GET redirects to `/login`; guest JSON/unsafe requests return401 before mutation. Missing/malformed credentials return503, insecure enabled routes403. No Basic challenge is issued. Authenticated writes still require CSRF. POST `/logout` requires CSRF, invalidates session and generates a new token; GET logout is not supported. Login, Organizer and private management responses/errors use no-store/no-referrer.

The server-side session stores an HMAC credential-version proof, not the raw password/hash. Each protected request compares it with the current credential file. Username or password-hash changes revoke old sessions on their next protected request, including after a hash-only rotation. A missing file also revokes access. For atomic file replacement, recreate app so the existing read-only bind mount sees the new inode. Keep APP_KEY unchanged. Revocation is checked per request; it does not interrupt an already executing request. Sessions/storage and rate limits currently target one app replica.

## Deployed smoke checks

Anonymous commands (never include credentials/tokens):

```sh
curl --fail --silent --show-error --output /dev/null --write-out 'health %{http_code}\n' https://seats.dungnh.dev/up
curl --silent --show-error --output /dev/null --write-out 'login %{http_code}\n' https://seats.dungnh.dev/login
curl --silent --show-error --output /dev/null --write-out 'organizer %{http_code}\n' https://seats.dungnh.dev/
curl --silent --show-error --request POST --output /dev/null --write-out 'direct POST %{http_code}\n' https://seats.dungnh.dev/events
```

Expected200/200/302/401 respectively when enabled and HTTPS is recognized.503 indicates invalid credential configuration;403 indicates HTTPS/proxy configuration. Never bypass certificate validation. Anonymous probes do not verify successful login.

In a real HTTPS browser:

1. Login with existing admin credentials; verify generic wrong-password error, success, session rotation, Organizer creation, and Logout. After Logout, root redirects to login; missing-CSRF login/logout/authenticated writes return419. Do not share passwords, cookies or request bodies.
2. Check Secure/HttpOnly/SameSite=Lax cookie; public and private links/actions/assets use the external HTTPS domain, without localhost or mixed content.
3. Open a public event in an independent browser profile/private context with no Organizer session. Register, manage and cancel without login. Test same email across events; cancellation/promotion remains event-local.
4. Check no-store/no-referrer on login/private pages/errors and generic invalid-token404. Verify actual trusted-peer handling; an untrusted forwarded header must not enable HTTPS/client-IP spoofing.
5. Verify privacy settings/logs and persistence after app recreation without printing keys/credentials/tokens.

The45-test development suite is not proof of NAS TLS, live login, upstream logs or independent real-browser behavior. Current production session smoke is **NOT RUN** until sanitized Developer evidence is supplied.

## Logs, caches and persistent data

Apache access logging is disabled and exception reporting uses class names without request bodies/SQL bindings. Do not enable Cloudflare/Tunnel/DSM debug/access/request/header/body logging that records private token paths, credentials, cookies or Location headers. Review Logpush/APM/log shipping and edge retention. Bypass custom caching for login/Organizer/private management responses; no-store does not configure upstream logs. Do not expose management links in screenshots or reports.

Database, secrets and storage volumes persist across rebuild/recreate. Never run down -v, volume prune, migrate:fresh or delete existing volumes. APP_DEBUG=false is fixed in Compose. Preserve APP_KEY and matching DB credentials; normal seed marker prevents duplicate demo data.

## Clean installation, backup and rollback

For a fresh isolated project with its own retained volumes and an unused port:

```sh
SEATS_QA_HTTP_PORT=18082 sh docker/qa-clean-install.sh
```

The helper validates initialization, seeds, MySQL/test grants, assets, HTTP, platform requirements and tests without touching Seats volumes. Historical24-test clean installation passed; session login changes no initialization/schema/volume configuration. No fresh45-test run is claimed yet.

Before deployment, record Git/image revision and take a consistent protected database/secrets/storage backup using a transactional MySQL dump or validated NAS backup process. Preserve the APP_KEY and credentials with matching data. Test restore in isolation. Application rollback uses a compatible known image/revision and the same volumes; no blind migration rollback or overwriting newer registrations. This change has no schema migration.

## Current evidence

Developer rebuilt image44.8s, Blade cache PASS, MySQL45tests404assertionsPASS8.874s/52.50MB (PHP8.4.28, PHPUnit12.5.48, MySQL8.4.13 REPEATABLE-READ). AI Compose config validation and4JS tests PASS. Production deployment/session/log/privacy smoke remains NOT RUN for this change. No environment recovery is required.
