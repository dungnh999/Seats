# Seats

A Laravel event registration assessment application with limited seats, a FIFO waitlist and automatic promotion. No accounts, email delivery, payments or dashboard.

## Run

```sh
docker compose up --build
```

Open http://localhost:8080 on the machine running Docker. No manual environment/key/database initialization is needed. Docker builds locked Composer/npm dependencies and frontend assets, initializes MySQL and the separate test database, migrates and seeds demo data. APP_KEY/credentials, database and storage persist across normal rebuild/recreate. Never delete volumes or run migrate:fresh on the application database.

Stack: PHP8.4, Laravel13, MySQL8.4 LTS, Blade, Alpine3, Tailwind4, Vite and PHPUnit12. MVC with RegistrationService; no Repository Pattern or business users table.

## Organizer and attendee journeys

Organizer: `/`, `/events/create`, `/organizer/events/{event}`. Creation redirects to Organizer detail; copy/preview always share public `/events/{event}`. Public event and private `/registrations/{token}` pages use an attendee header without Organizer navigation. Detail variants share the same design/components.

**Reviewer mode is open by default; public deployment must enable Organizer HTTP Basic protection.** The approved middleware covers listing/create GET, POST `/events` and Organizer detail. Credentials are stored as a password hash in an external read-only file, never Git. Enabled but misconfigured protection fails closed; HTTPS is required. Public attendee registration/private cancellation remain accessible without Organizer credentials. This shared gate is not accounts, ownership, password recovery or a complete authentication system.

Public lists expose attendee names, never emails/token hashes/private links. Email is unverified and normalized by trim/lowercase. Each registration has its own private bearer link; only a SHA-256 token hash is stored. Save each link with its event name to check status or cancel; no recovery/email lookup exists. Same email can register independently in multiple events. Cancel/promotion affects only that event; re-registration creates a new record/token at the queue tail. My Registrations/account and verified recovery are future improvements only.

Event capacity and status are server-owned. All registration writes lock the event first; cancellation and FIFO promotion commit atomically. Remaining seats and queue position are calculated rather than stored. Active registration/cancellation close at event start. Storage is UTC; input/display is Asia/Ho_Chi_Minh (UTC+7).

## Tests and current evidence

```sh
docker compose up --build -d app
docker compose exec -T app php artisan view:cache
docker compose exec -T app sh docker/test.sh
node --test tests/ui-behavior.test.mjs
sh docker/qa-clean-install.sh
```

The MySQL suite refuses any database except seats_test; keep user data out of it. Concurrency uses independent PHP workers on actual MySQL. The clean-install helper creates a new Compose project with separate volumes on unused port18081 (override with SEATS_QA_HTTP_PORT), retains evidence and never resets existing Seats volumes. Subsequent runs need a different unused port if the previous QA app is still running.

Developer accepted the21-test/177-assertion07B baseline in6.638s on PHP8.4.28/MySQL8.4.13 REPEATABLE-READ/PHPUnit12.5.48. AI verified07B desktop/mobile journey separation and event isolation. Current deployment configuration adds3focused regression methods (24total). The first new build failed due to an early config() call; corrected source defers proxy configuration to provider boot. Developer final main build36.6s/Blade cache and24tests191assertionsPASS6.698s; image/source/lockfiles match repository, restart persistence/timezone/debug checks PASS. The fresh isolated project initialized credentials/databases/grants/migrations/seeds/assets successfully, then final rebuilt app passed24/1916.691s and HTTP200 with the same isolated volumes. Intermediate failed runs/corrections remain in QA_REPORT. Real NAS proxy and outstanding browser acceptance are not marked PASS.

AI current4Node controller tests PASS, covering clipboard success/denied/unavailable fallback and pending duplicate/modal close behavior. Full Phase08 status/evidence and browser/tool limitations are in [docs/QA_REPORT.md](docs/QA_REPORT.md). The AI shell cannot access Docker Engine; Developer runtime output is attributed separately. Original21tests/assertions are retained. No Final MVP declaration; Phase09 requires explicit Developer approval.

## NAS deployment

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for Synology Nasdev at `/volume1/docker/seats`, Docker Compose v2.20.1, port8180, HTTPS reverse proxy, persistent volumes, health checks and backup/rollback.

Run `sudo sh docker/setup-organizer.sh` interactively on NAS to create the external bcrypt hash file, then configure local untracked `.env`: SEATS_BIND_ADDRESS=127.0.0.1, SEATS_HTTP_PORT=8180, APP_URL=https://your-domain, SESSION_SECURE_COOKIE=true, ORGANIZER_PROTECTION_ENABLED=true, ORGANIZER_CREDENTIALS_PATH=./.seats-bootstrap/organizer.json and an explicit TRUSTED_PROXIES peer allowlist after confirming the actual connection peer. Default reviewer startup stays localhost8080. SEATS_PORT was replaced by SEATS_HTTP_PORT. Wildcard proxy trust is rejected. APP_URL controls canonical links; real proxy/cookie/CSRF/TLS checks are still necessary.

After reviewed source has been pushed, normal NAS updates are:

```sh
cd /volume1/docker/seats
git pull --ff-only
sudo docker compose config --quiet
sudo docker compose up --build -d
sudo docker compose ps -a
```

These are instructions, not a claim of an executed Git push/NAS deployment. Keep production .env, credentials and backups out of Git. Disable request/access logging at DSM/upstream proxies because private token paths are credentials. MySQL is not published. Localhost URLs are not reachable by outside attendees; use the deployed HTTPS domain. Historical recovery helpers should not be rerun on a healthy deployment.

Current gate regression:10new methods (34total),24existing retained. Developer initial34run had1middleware-order failure; corrected StartSession priority anchor verified34tests250assertionsPASS7.493s after bootstrap copy. Final image rebuild and actual production smoke remain pending. Credential setup must be done privately; no credentials in URLs, command arguments or Git.

## Latest approved Organizer action placement

Organizer navbar is intentionally minimal. Create event is available on the listing and Organizer Detail action card; public attendee pages omit it. Final rebuilt-image verification PASS Developer: image35.3s, Blade cache,34tests250assertions8.127s/52.50MB on MySQL8.4.13 REPEATABLE-READ. Browser/native and actual NAS smoke remain separate pending checks.
