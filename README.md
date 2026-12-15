# Seats

A Laravel event registration MVP with limited seats, a FIFO waitlist and automatic promotion when a confirmed attendee cancels. No login, email delivery or payment.

## Run

```sh
docker compose up --build
```

Open http://localhost:8080. Compose handles MySQL credentials/APP_KEY in persistent secrets storage. Database, sessions and seed completion persist. Startup migrates and seeds demo data without dropping existing records. No manual .env setup is needed for Compose.

Stack: PHP8.4, Laravel13, MySQL8.4 LTS, Blade, Alpine3, Tailwind4, Vite, PHPUnit12. Composer/npm lockfiles are present. Docker installs from Composer lock and uses npm ci.

## Verification

Checkpoint B was approved by the Developer after MySQL business/concurrency/rollback/security tests, real HTTP private headers/404/CSRF419, runtime log privacy, current image/source consistency, restart persistence and timezone checks passed.

For Phase07 the Developer rebuilt the final image (36.4s), cached Blade templates and ran the regression suite: **17 tests,126 assertions, all passed**,6.398s/50.50MB on PHP8.4.28/MySQL8.4.13 REPEATABLE-READ. AI independently verified actual desktop1440/mobile390 UI, registration/cancellation dialogs, duplicate-email validation, copy feedback, promotion and all registration/event states.14 real screenshots are indexed in docs/UI_SCREENSHOTS.md.

Two final Blade polish fixes were made after this run (tab-title ampersand rendering and singular1seat). Final rebuild, Blade cache and17/126 regression passed according to Developer; AI browser verified both fixes on the final image. The assistant cannot access Docker Engine from its shell; it used the browser for UI review. Clipboard failure fallback and loading under network throttling remain unexecuted QA paths.

```sh
docker compose up --build -d app
docker compose exec -T app php artisan view:cache
docker compose exec -T app sh docker/test.sh
```

Tests require the dedicated MySQL seats_test database and a separate cache; they refuse the application database. Never place user data in seats_test. No migrate:fresh or volume reset is needed. Historical diagnostic/recovery helpers remain in docker/; do not rerun recovery on a healthy environment.

## UI and assumptions

4 responsive screens and2 modals; light/indigo design, local SVGs/system fonts, native accessible dialogs, server validation/loading states and link copy feedback. Management links are visually masked by default. Public attendee names; private unverified emails normalized by trim/lowercase. Private management links are bearer credentials, only SHA-256 hashes are stored. No lost-link recovery.

Re-registration creates a new record/token at the queue tail. Active registration/cancellation close at event start. UTC storage with Asia/Ho_Chi_Minh input/display. All capacity mutations lock the event first; cancellation and FIFO promotion commit atomically. Minimal MVC+RegistrationService; no Repository Pattern or extra business tables.

Phase07 is being prepared for UI review; Phase08 broader QA and Phase09 submission finalization remain. No Final MVP or invented actual total time/personal assessment answers.

