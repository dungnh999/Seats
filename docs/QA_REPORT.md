# Phase08 QA & deployment readiness — 15/12/2026

**IN PROGRESS / NOT READY.** Phase07B approved. Baseline accepted:21tests/177assertions PASS,6.638s. Current source adds3deployment tests (24total); Developer final rebuilt-image24/191PASS6.698s, isolated24/191PASS6.691s/HTTP200; image/source/locks and restart persistence PASS. Browser and real NAS proxy acceptance remain pending. No Final MVP claim. Finalization requires `APPROVED — START PHASE 09 FINALIZATION`.

## Evidence classification and environment

Developer supplied actual WSL runtime: PHP8.4.28, Laravel13.46.0, MySQL8.4.13, PHPUnit12.5.48, REPEATABLE-READ. AI shell can validate Compose but cannot access Docker Engine; `docker compose exec -T app sh docker/test.sh` returned permission denied at the Docker named pipe. Host PHP syntax checks emit an existing missing-bcmath warning; they do not substitute for PHP8.4 container execution. AI Compose parser version5.4.0 is not the NAS v2.20.1 runtime.

| Item | Status | Owner / actual evidence |
|---|---|---|
|Accepted07B baseline|PASS historical|Developer21/177,6.638s/50.50MB; includes original17 and4journey/isolation tests|
|Current isolated installation|PASS Developer|seatsqa-20261215154110-55709,port18081,fresh3volumes/init checks PASS; final retained-project rebuild37.2s and24/191PASS6.691s/52.50MB,HTTP200. Test/navbar-only corrections used same isolated volumes|
|Final image build|PASS Developer|Main build36.6s (image37.1s); Blade cached. Running current seats-app image and backend/views/manifests/lockfiles match repository|
|Current24MySQL tests|PASS Developer final rebuilt images|Main24/1916.698s; isolated24/1916.691s;52.50MB,PHP8.4.28/PHPUnit12.5.48/MySQL8.4.13 REPEATABLE-READ. Original21 retained; no weakened assertions|
|Blade/assets|PASS Developer|Final Blade cache succeeded; locked npm ci/build asset layers reused in final images|
|Image/source/persistence|PASS Developer|finalize-persistence: image equality, source/locks equality, APP_KEY/DB credentials/records/seeds/migrations unchanged after restart;UTC/+00:00/display Asia_Ho_Chi_Minh/debug false|
|Compose defaults|PASS AI config|127.0.0.1:8080; APP_URL localhost8080; MySQL has no published ports|
|Compose NAS interpolation|PASS AI config|8180/external HTTPS/secure cookie/explicit proxy peer rendered correctly, no environment values containing secrets printed|
|Proxy allowlist config|PASS AI config execution|IPv4/IPv6/narrow CIDR accepted; wildcard,REMOTE_ADDR,/0,invalid entries rejected|
|PHP syntax|PASS AI|bootstrap/provider/config/deployment test; host missing-bcmath warning recorded|
|Production Alpine controller tests|PASS AI|4tests,0fail/skip,210.4201ms; permission denied/unavailable fallback and pending duplicate/modal close behavior|
|Current independent browser context|INCOMPLETE|Created Chrome Incognito window, but browser automation stopped by physical Escape before attendee registration; not a PASS|
|Real NAS HTTPS/session/CSRF/logging|NOT RUN|No deployed domain/SSH verification supplied|

## Requirements traceability

Assessment wording is represented by approved REQUIREMENTS.md; no separate original assessment document was read in this QA pass. Evidence below distinguishes accepted baseline from outstanding current regression.

| Requirement | Evidence | Current status |
|---|---|---|
|Organizer creates event|AI07B events8/9; current organizer event10 created capacity2 and correct redirect; RegistrationTest create/event validation|Baseline verified; latest browser create observed|
|Title/date/time/capacity|RegistrationTest validation/UTC input conversion; prior long-title browser cases|Baseline verified; current24suite PASS Developer|
|Public event details|07B attendee layout/no Organizer links; JourneySeparationTest|Baseline verified; independent incognito pending|
|Remaining seats|RegistrationTest capacity2 lifecycle/counts; prior browser A/B then C/D queue|Baseline verified; current24suite PASS Developer|
|Confirmed attendee list|Name-only projection; public privacy test and07B UI|Baseline verified; static review unchanged|
|Waitlist and positions|FIFO/position tests;07B A re-registration#1; prior C#1/D#2 then promotion|Baseline verified; current24suite PASS Developer|
|Registration by name/email|Form Requests/service normalization and duplicate tests|Baseline verified; current24suite PASS Developer|
|Automatic assignment|Server-owned status, forged-client-input test; prior stale-modal browser test|Baseline verified; current24suite PASS Developer|
|Cancellation|POST+token+CSRF; lifecycle/invalid-token tests|Baseline verified; proxy cookies/CSRF pending|
|FIFO promotion|MySQL concurrency/rollback tests;07B browser A promotion/B unchanged|Baseline verified; current24suite PASS Developer|
|Multi-event independence|MultiEventRegistrationTest: same email, distinct links, duplicateA rejection, cancel/FIFO isolated, re-registration/session flush;07B shared-session browser|Developer21suite and AI07B PASS; independent browser context incomplete|
|One-command startup|Prior isolated install; unchanged init/secrets/data service; new locked-build enforcement|Current isolated initialization/final suite/HTTP PASS|
|Seed data|Prior clean3events/5registrations/allstates; persistent seed marker|Current isolated initialization/final suite/HTTP PASS|
|Automated tests|21/177 accepted;4Node current PASS;3new deployment methods|24MySQL methods PASS Developer|

## Browser and UX matrix

AI07B actual browser: organizer create/listing/public clipboard URL, no Organizer navigation on attendee/public management pages, same fake email in events8/9 with distinct links, cancelA promotes onlyA; B remains confirmed and B waiter remains waiting; re-registerA has new token/tail; duplicateA rejected; reload consistent. Six screenshots: `screenshots/07b-{organizer,attendee,management}-{desktop,mobile}.jpg`; tokens masked. These are actual07B screenshots, not new Phase08 proxy screenshots.

Current pass created event10, `Phase08 Independent Session QA`, capacity2, organizer redirect and copied public `/events/10` verified. This is intentional synthetic QA data retained in the development DB; no user records/volumes were removed. Native Chrome Incognito was opened as a separate session. Physical Escape stopped automation before incognito attendee flow; no subsequent computer/browser input was attempted. Merely opening an incognito window is not evidence of successful cross-session registration.

| Browser scenario | Evidence / result |
|---|---|
|Organizer → copied public URL|PASS AI current; event10|
|Public has no Organizer navigation|PASS AI07B and JourneySeparationTest baseline|
|Separate cookie context registration/private links|NOT COMPLETE; incognito window only; session-reset PHPUnit remains separate evidence|
|Capacity2 A/B/C/D → cancel/promote/reload|Prior AI browser baseline + Developer lifecycle tests; current independent-context replay pending|
|Same email in A/B, isolated cancel/FIFO|PASS07B shared-cookie browser + Developer multi-event tests; independent context replay pending|
|Duplicate, re-register, waitlisted cancel, invalid/started, stale modal|Accepted baseline evidence; relevant business/UI source unchanged; current24suite PASS|
|Clipboard success|Prior actual public/private clipboard comparisons; current public clipboard matched event10|
|Clipboard denied/unavailable|Current4Node production-controller tests PASS; native denial/manual Ctrl+C browser path NOT RUN|
|Network-delay create/register/cancel|Controlled pending-controller tests PASS; real delayed HTTP loading/dismissal/duplicate-record check NOT RUN this pass|

No application mutation is automatically retried. Double-submit guards prevent repeated submit events within a pending page; they are not a server idempotency key. Duplicate active registration remains protected by DB/event lock; create-event cross-tab/manual resubmissions can create separate events by design. Prior browser double-click create produced one DB-backed listing record, not a raw SQL count proof for every write path.

## Responsive and accessibility

Historical baseline:30actual cases across320/390/768/1024/1440 for listing/create/public detail/registration modal/manage/cancellation modal, stored in qa-responsive-matrix.json.07B changes were verified on desktop1440 and mobile390 for organizer/public/manage; mobile all3 had no overflow. Do not relabel the old30cases as a full current07B seven-surface matrix.

| Viewport | Current07B organizer/public/manage | Full latest listing/create/details/manage/2modals |
|---|---|---|
|320|NOT RUN|Historical baseline only|
|390|PASS AI07B|Historical baseline plus07B3page checks|
|768|NOT RUN|Historical baseline only|
|1024|NOT RUN|Historical baseline only|
|1440|PASS AI07B|Historical baseline plus07B3page checks|

Historical keyboard: labels/errors, dialog title, Tab/ShiftTab trap, Escape, focus restoration, modal scroll, validation autofocus and status text verified. Static current shared components preserve those bindings. Full refreshed viewport/keyboard verification, empty whole listing and screen-reader audit are NOT RUN. Existing demo empty confirmed/waitlist lists were observed. No data deletion to fake an empty installation.

## Security regression and deployment review

| Control | Evidence / current limit |
|---|---|
|CSRF|Developer real HTTP419 accepted; RegistrationTest bypass-disabled419; actual proxy valid/invalid POST NOT RUN|
|Rate limiting|Baseline test30invalid lookups then429; same limiter source. Trusted peer now configurable; reject spoofed forwarded IP outside allowlist. Current24suite rate/proxy HTTP tests PASS; real NAS client-IP check pending|
|Private token authorization|Existing invalid/forged token/no GET mutation + independent-registration tests; no email lookup|
|Public projection/XSS|Static name-only Eloquent selections; Blade escaping; baseline test hostile title/name and no email/raw/hash in public output|
|Shared layout dynamic text|html_entity_decode once then normal escaped Blade output; no raw output directives for user text|
|Private headers|Baseline real200/404 no-store/no-referrer and feature tests; actual proxy verification pending|
|APP_DEBUG / database port|Compose false/no published MySQL port PASS config|
|Secrets in Git|AI scoped git ls-files found only.env.example; env path history query empty. Not a complete entropy/history audit|
|Persistence|Developer final image/source/persistence helper PASS: key/credentials/data/seed/migrations unchanged across app restart;UTC/+00:00/debug false|
|Application logs|Developer final accepted scanner PASS and Apache logging disabled; current image/proxy scan NOT RUN|
|Proxy logs|DSM/upstream logging must be disabled for token-bearing host/paths; NOT VERIFIED on NAS|
|Canonical URLs|APP_URL forced root/scheme;3new tests cover links and trusted/untrusted headers; Developer24/191PASS; real NAS pending|

Trusted proxy configuration uses explicit IP/CIDR values, default none. Wildcards and unbounded /0 are rejected. Only X-Forwarded-For/Proto/Port from an allowed peer are used; X-Forwarded-Host is excluded. The proxy must overwrite client-supplied headers. Source reference: official Laravel13 request/TrustProxies API, linked in DEPLOYMENT.md. APP_URL alone is not proof of deployed HTTPS behavior.

Organizer risk: no auth/ownership gate on GET `/`, GET `/events/create`, GET `/organizer/events/{event}` or POST `/events`. Any Internet client can create events subject to throttling and inspect Organizer views. Navigation separation and CSRF do not grant authorization. Proposed minimum, approval required: one route-scoped HTTP Basic or narrowly controlled network gate covering all four entries, particularly POST `/events`; retain public event/registration/token routes. No authentication/gate was added. A general public Organizer service is not deployment-approved by this QA.

## Clean installation / image consistency

Prior Developer isolated install passed with fresh DB/secrets/storage and cached image layers; that is valid historical evidence but predates new canonical URLs/proxy configuration. Current script requires a new project, new volumes and unused port (default18081, configurable SEATS_QA_HTTP_PORT), and resets its own origin/secure-cookie/proxy env. It retains resources and does not remove the prior18080 project or current Seats data.

Build now fails if lockfiles are missing: Composer lock presence checked; npm ci has no npm install fallback. Composer validate/platform and fresh health/DB/test DB/migrations/seeds/assets/timezone/HTTP checks are in the helper. Existing tests use only seats_test. Current isolated project seatsqa-20261215154110-55709 initialized fresh data/config successfully. Its24-test suite failed with3provider-construction errors and1missing Organizer button. Final HTTP curl probe follows the suite and was not reached; app healthcheck passed separately. Final Developer main rebuild36.6s/Blade/24tests191assertionsPASS6.698s; image-ID and source/lock fingerprint equality PASS; app restart persistence PASS. Retained isolated project rebuilt37.2s and24/191PASS6.691s, final curlHTTP200. No extra volumes or reset. Initial fresh initialization preceded test/navbar corrections; final rebuild verified those corrections using the same isolated database, separate from current development data.

## Bugs and corrections

| ID | Severity | Actual finding | Correction / status |
|---|---|---|---|
|QA-01 historical|Medium|Long unbroken name clipped on management card|min-width/wrapping fix; prior Developer build17/126 and AI30cases PASS|
|QA-02 current|High|AI called config() in early withMiddleware callback; Developer package:discover build failed with class config not bound|Removed config read from callback; provider boot calls TrustProxies::at after config loads. PHP syntax PASS; Developer subsequent build/clean init PASS|
|QA-03 current|High reproducibility gap|Docker allowed npm install fallback/missing Composer lock resolution|Require both lockfiles and always npm ci; Developer isolated build/Composer platform PASS|
|QA-05 current|High test harness|Three tests resolved AppServiceProvider as an unbound dependency requiring $app|Construct provider explicitly with $this->app; existing assertions preserved; final24/191PASS|
|QA-07 current|Test harness|Relative test URI normalized Host to localhost; forwarded HTTPS/IP already correct|Use absolute fictional HTTP URI, retain expected host; Developer copied-test24/191PASS6.712s|
|QA-06 current|Medium UI regression|Organizer navbar Create event was commented out; existing assertion failed|Restored approved button only in Organizer navbar; attendee layout remains separate; final24/191PASS|
|QA-04 tooling|Execution limitation|Retained prior QA app uses18080; repeat clean helper would collide|Default new QA port18081; configurable override; no deletion/reset|

## Commands: instructions versus execution

AI executed syntax, Node tests, config-only Compose interpolation and scoped Git/static review. Docker test attempt was denied. Developer's failed build output above is actual evidence. Developer executed the final main build/Blade/suite and persistence helper, rebuilt/retested the retained isolated project and obtained HTTP200. Standard future verification commands (not a request to repeat completed recovery) are:

```sh
docker compose up --build -d app
docker compose exec -T app php artisan view:cache
docker compose exec -T app sh docker/test.sh
sh docker/qa-clean-install.sh
```

NAS instructions (after reviewed source is committed/pushed and local.env configured):

```sh
cd /volume1/docker/seats
git pull --ff-only
sudo docker compose config --quiet
sudo docker compose up --build -d
sudo docker compose ps -a
```

No Git push or NAS deployment was executed by the AI. See DEPLOYMENT.md for backup/rollback, proxy/cookie/logging acceptance and persistence instructions.

## Remaining acceptance and stop condition

Completed: final Docker build/Blade/24MySQL tests, isolated initialization+final suite+HTTP200, image/source/lock consistency and restart persistence. Remaining required evidence: real NAS HTTPS/cookie/CSRF/log acceptance; current runtime log scan; independent browser-context flow; full latest responsive/accessibility matrix and delayed-network browser checks. Native clipboard denial/manual copy remains a separately recorded browser limitation, despite passing controlled production-function tests.

Phase08 cannot be marked READY until required evidence is complete; High build/test harness fixes are verified by the final24/191 runs. Work remains in Phase08; no optional features/auth/email/schema changes. Total actual assessment time is not confirmed. The180-minute cap applies to project work per Developer; Part1 answers are separate. Individual build/test durations are not total time spent. Await `APPROVED — START PHASE 09 FINALIZATION` only after Developer QA acceptance.
