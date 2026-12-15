# Seats

Event registration with limited seats, a FIFO waitlist and automatic promotion, built for the MOVIQ CONNECT Fullstack Developer Assessment.

**Live demo:** https://seats.dungnh.dev

**Repository:** https://github.com/dungnh999/Seats

Organizer access now uses a dedicated session login at `/login`, reusing the existing external credential file. Public attendees need no account. The live login page and guest redirects are reachable over HTTPS; authenticated production smoke tests remain pending. Organizer demo credentials are supplied separately, never committed. See [final acceptance](docs/FINAL_ACCEPTANCE.md) for the release gate.

## Features

- Create and edit an event with title, date/time and capacity before it starts; increasing capacity promotes the waitlist in FIFO order.
- Public event information, remaining seats, confirmed attendees and waitlist positions.
- Register by name/email; the server assigns confirmed or waitlisted status.
- Cancel through a private management link; the first waiting attendee is promoted automatically when a confirmed seat is released.
- Register the same email independently across events; active duplicates are rejected within one event.
- Separate Organizer/Attendee journeys, responsive Blade screens and registration/cancellation dialogs.
- Configurable Organizer session login/logout for public deployment; no attendee account required.

## Screenshots

![Organizer event detail](docs/screenshots/final-organizer-desktop.jpg)

[Desktop/mobile gallery](docs/UI_SCREENSHOTS.md) includes the actual final local UI and privacy-safe registration status captures. Screenshots are reviewer-mode examples, not proof of production protection.

## Stack

PHP8.4, Laravel13, MySQL8.4 LTS, Eloquent, Blade, Alpine3, Tailwind CSS4, Vite, PHPUnit12 and Docker Compose. Dependencies are pinned by committed composer.lock and package-lock.json.

## Quick start

With Docker and Docker Compose installed, clone the repository and run:

```sh
git clone https://github.com/dungnh999/Seats.git
cd Seats
docker compose up --build
```

Open http://localhost:8080 on the Docker host. No manual .env, key generation, migration or seed command is required. Startup initializes persistent random APP_KEY/database credentials, application/test databases, migrations and demo data. Reviewer mode leaves Organizer protection disabled. This default must not be exposed publicly.

Seeds include available, full/waitlisted and started events, plus confirmed, waitlisted and cancelled registrations. Normal restarts/rebuilds retain database, secrets, storage and the seed marker. Do not remove volumes or run migrate:fresh on the application database.

Localhost links work only on the machine running Docker. For Synology/Cloudflare Tunnel, port8180, HTTPS, Organizer credentials and safe updates, see [deployment](docs/DEPLOYMENT.md).

## Tests and verification

```sh
docker compose exec -T app sh docker/test.sh
# Optional, requires Node.js on the host:
node --test tests/ui-behavior.test.mjs
# Optional fresh project/volumes; choose an unused port:
SEATS_QA_HTTP_PORT=18082 sh docker/qa-clean-install.sh
```

Capacity, FIFO, rollback, event isolation and independent-process MySQL contention tests target the core correctness risks. Authorization and URL tests cover access and proxy boundaries. Tests refuse the application database and use MySQL seats_test with isolated cache. PHPUnit explicitly starts in reviewer mode; authorization tests enable the gate themselves. No SQLite substitutes for MySQL locking/constraints.

Before the event-edit enhancement, Developer reported the rebuilt image and Blade cache passed, with **45 MySQL tests, 404 assertions PASS in 8.874s** (PHP 8.4.28, PHPUnit 12.5.48, MySQL 8.4.13 REPEATABLE-READ). After the enhancement, AI ran **55 MySQL tests, 475 assertions PASS in 11.101s**, plus 4 JavaScript tests. The isolated MySQL run required a test-only image workaround for a Mac bind-mount script permission failure; the default clean install did not pass on that host. Earlier clean-install evidence predates session login. See [QA report](docs/QA_REPORT.md).

## Architecture and database

MVC with thin controllers, Form Requests, Eloquent relationships and one RegistrationService. Blade/Alpine manage presentation, modals, copy feedback and pending submissions; server validation and database state remain authoritative.

Two business tables: events and registrations. Registrations belong to events and store status plus a unique SHA-256 cancellation-token hash. MySQL generates active_email for confirmed/waitlisted rows; unique(event_id,active_email) prevents active duplicates while allowing re-registration after cancellation. Foreign keys/check constraints protect capacity, status and cancellation consistency. Remaining seats and waitlist positions are calculated, never stored. [Schema](docs/DATABASE_DESIGN.md) / [technical design](docs/TECHNICAL_DESIGN.md).

## Concurrency strategy

Every registration/cancellation transaction locks its event row before business reads or registration locks. Confirmed count and duplicate checks run after that lock. Event updates lock the event, recount confirmed registrations, reject capacity below that count and promote the oldest waiting registrations atomically when capacity increases. Cancellation and promotion of the lowest waitlisted ID commit together; repeated cancellation is a no-op. Tokens are returned only after commit.

The MySQL race test uses independent PHP processes and a real lock-wait timeout barrier before releasing the competing transaction; it checks exactly one confirmed/one waitlisted result for the last seat. Rollback is tested by injecting failure during promotion. This proves the tested race, not every possible concurrent workload.

## Assumptions, decisions and trade-offs

- Capacity1..10000; names up to120characters; event titles up to255. Registration and active cancellation close at event start.
- Input/display timezone is Asia/Ho_Chi_Minh (UTC+7); timestamps and the MySQL session use UTC.
- Email is trimmed/lowercased and unverified. Attendee names are public; emails and token hashes are private.
- Re-registration creates a new record/token at the queue tail. Each event registration has an independent bearer management link; lost links cannot be recovered.
- Blade/Alpine and a service layer keep the assessment small; no SPA, Repository Pattern or business users table.
- An event-level lock favors correctness over parallel writes to the same event. File-backed sessions/cache target a single app replica.
- Production Organizer access uses one shared credential with a bcrypt/Argon hash in an external read-only file and a Laravel server-side session. HTTPS is required; missing credentials fail closed. Login rotates the session ID; logout invalidates it. Changing the username/hash revokes existing sessions on the next Organizer request. This is not per-event ownership or a multi-user account system.

## Known limitations and improvements with more time

No email delivery/recovery, individual accounts, event deletion, payments or dashboard. Unverified emails can be used by someone else; anyone holding a private link can manage that registration. Browser history/clipboard and upstream logs need careful handling. Native clipboard-denial/network-delay and independent-browser-context verification remain incomplete; authenticated production workflows and log privacy acceptance are pending.

With more time: complete deployed security/independent-session acceptance first, then consider verified identity/link recovery, shared session/rate-limit storage for multiple replicas and broader concurrent-cancellation/accessibility coverage. These improvements are not implemented features.

## Selected extra feature

Event editing and capacity management was selected to let organizers correct event details and offer more seats without breaking the waitlist. Organizer session protection is retained to restrict public deployment access; reviewer mode leaves protection disabled by default. The shared credential has no individual accounts or per-event ownership.

## AI usage

AI assisted planning, implementation and tests; Developer review and real execution determined acceptance. [AI usage notes](docs/AI_USAGE.md) document3actual corrections: MySQL initialization environment handling, proving contention with a MySQL timeout barrier, and loading trusted-proxy configuration at the correct Laravel bootstrap stage. Failed/intermediate results are preserved; no production PASS is inferred from unit tests.

## Actual development time

**Not yet confirmed by the Developer, including the additional event-edit implementation time.** The project budget is180minutes, including planning, implementation, testing and documentation; Part1 answers are counted separately. Command/test durations above are evidence timings, not total development time.
