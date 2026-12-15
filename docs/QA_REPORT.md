## Event editing enhancement — current review

AI: MySQL 8.4.13 / REPEATABLE-READ, PHP 8.4.28: 55 tests, 475 assertions PASS in 11.101s; Blade cache, Vite build, PHP syntax, 4 JS tests và git diff --check PASS. Desktop 1440 và mobile 390: không overflow; mobile save/promotion và preview thực hiện trên seed data. Default clean install thất bại trên Mac do quyền thực thi bind-mounted MySQL init script; suite chạy trên isolated project với test-only image workaround, không tuyên bố clean install mặc định PASS. Chi tiết và failure đầu tiên tại PROGRESS. Thời gian bổ sung chưa được Developer xác nhận.

## Latest Phase 09 review

Developer reports rebuilt image/Blade PASS and 45 MySQL tests, 404 assertions PASS in 8.874s. AI ran 4 JS tests PASS; Docker daemon unavailable for independent MySQL/build rerun. AI curl observed HTTPS `/up` 200, guest Organizer redirects to `/login`, login and public event 200, and Secure session cookie with HttpOnly and SameSite=Lax. Python default client received 403 on the same URLs; investigate the discrepancy. Authenticated flows, current deployment identity, persistence and log privacy remain unverified. See [FINAL_ACCEPTANCE.md](FINAL_ACCEPTANCE.md); the previous summary below is historical.

# Phase09 final verification - current summary

**CheckpointC PARTIAL / NOT READY FOR SUBMISSION.** Phase09 authorized. No application/source refactor or optional feature added. Full acceptance and blockers: [FINAL_ACCEPTANCE.md](FINAL_ACCEPTANCE.md).

| Check | Result | Actual owner/evidence |
|---|---|---|
|Final main build/Blade/MySQL suite|PASS|Developer image35.3s;34tests250assertions8.127s/52.50MB; PHP8.4.28/PHPUnit12.5.48/MySQL8.4.13 REPEATABLE-READ|
|Current JS controller tests|PASS|AI4tests196.4533ms; clipboard success/rejection/absence and pending duplicate/modal-close guards|
|Final local browser core|VERIFIED|AI event10 synthetic register/confirmed/cancel/re-register/new link/cancel; two final fixtures left cancelled, no production write|
|Current responsive matrix|PASS scoped|AI35normal-data cases:5page types+2modals at320/390/768/1024/1440;0overflow/width mismatch/unnamed open dialog|
|Keyboard/clipboard success|PASS scoped|AI registration Tab/ShiftTab wrap, Escape/focus return; cancellation focus return; actual public clipboard matches event URL|
|Final screenshots|VERIFIED|9actual local screenshots; management status cropped before token field; cancellation dialog cropped; no raw tokens|
|Production health/public details|VERIFIED|AI HTTPS/up Application up; public event1 and share link use seats.dungnh.dev; no Organizer navigation on public page|
|Production Organizer gate|PARTIAL / blocking|Initially old open view. After Developer reported build, new gate returns Organizer access requires HTTPS. Gate present/fail closed, valid Organizer access not yet working|
|Production request headers/status/logs|NOT RUN current|CLI DNS resolution blocked; browser verified content only. No HTTP header/status numbers inferred from failed curl; private/session/CSRF/Cloudflare logs still require smoke evidence|
|Image/source/persistence|PARTIAL current|Earlier Developer24baseline helperPASS; final34buildPASS. Current helper output requested, not supplied|
|Fresh setup|PASS historical / PARTIAL final freshness|Isolated24suite/init/HTTP200 evidence retained, no init/schema/secret changes; fresh34gate project not rerun|
|Independent cookie context/native clipboard denial/network delay|NOT RUN final browser|Earlier native sessions interrupted. Shared-session browser and4Node tests not relabelled as independent/native proof|
|Git tracked-file/lock review|VERIFIED scoped|HEAD72f8fd0 and origin/master matched locally; lockfiles committed, no tracked runtime/env/credential files or known secret-pattern matches; not full entropy/history audit|

The API response produced by the gate is a fail-closed deployment issue, not a reason to remove TLS checks or use wildcard proxy trust. Safe NAS config diagnostics were requested. Developer reported commands run but no gateway/config/network-mode output was received. No production credential was entered by AI; valid authenticated production mutations were not run. Actual development time remains awaiting Developer confirmation. Part1 is separate and no personal answers were invented.

See [UI_SCREENSHOTS.md](UI_SCREENSHOTS.md) and [final-ui-matrix.json](final-ui-matrix.json) for fresh UI evidence. The old30-case long-data matrix and Phase07/08 checks below remain historical. A textContent measurement initially included hidden Cancelling text; checking active element identity confirmed the focus trap, with no UI code change.

# Historical Phase08 QA record

The following chronological entries describe earlier states and do not override the Phase09 summary above.
# Phase08 QA & deployment readiness — 15/12/2026

**IN PROGRESS / NOT READY.** Developer final rebuilt image35.3s, Blade cache and34tests250assertionsPASS8.127s/52.50MB. Organizer action placement and gate priority regressions resolved. Outstanding browser/native and actual NAS production smoke remain unverified; no Phase09 or production PASS.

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

Current approved correction: OrganizerGate HTTP Basic protects GET/,GET/events/create,POST/events,GET/organizer/events/{event} as one route group. Default reviewer mode leaves it disabled; public deployment must explicitly enable it, mount the external hash file and use trusted HTTPS. Missing/invalid config503, invalid auth401, insecure request403,10failed attempts/min/IP then429. Gate priority before StartSession is required so direct unauthenticated POST is rejected before CSRF; valid credentials do not bypass CSRF. Public attendee/token routes remain outside the group. No users/accounts/ownership/recovery system was added. Shared Organizer credentials grant access to all events; browser credential caching and deliberate flag configuration remain limitations.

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

## Current minimal Organizer protection verification

Developer explicitly approved the gate. Files: OrganizerGate.php, config/organizer.php, routes/web.php group, bootstrap priority, Compose optional credential file bind/env, reviewer empty JSON, hidden-input credential helper, Apache Authorization passthrough and10new feature methods. Existing24methods/assertions, schema and RegistrationService retained. PHPUnit defaults to reviewer mode even if NAS runtime gate is enabled; new tests explicitly enable it. This does not skip or weaken gate assertions.

| Gate scenario | Current evidence |
|---|---|
|Unauthenticated listing/create/detail|Included in new feature test; initial34suite reported no failure in these methods|
|Direct unauthenticated POST/events|FAIL401expected/419actual; initial image priority targeted CSRF, absent from default priority list. Source corrected to StartSession anchor; Developer copied-bootstrap34/250PASS7.493s|
|Invalid credentials / valid credentials GET+POST|Covered by new feature methods; no failures reported in initial34run|
|Missing/malformed/plaintext credentials|Fail-closed503 test; public detail remains accessible|
|HTTP / forged forwarded HTTPS|Reject403 without Basic challenge; trusted proxy behavior retained|
|Public registration/private cancellation|No Organizer credentials; committed link valid after session flush; feature method included|
|Reviewer mode|No mandatory credential; original24baseline preserved|
|Valid auth without CSRF|419assertion retained with actual CSRF stack enabled|
|Gate brute-force limiter|10failed attempts then429; public detail remains accessible|

Initial Developer new-gate build39.0s/BladePASS;34tests249assertions,1failure,7.800s/52.50MB,PHP8.4.28/MySQL8.4.13 REPEATABLE-READ. This is FAIL, not34PASS. AI syntax/Compose/4Node testsPASS206.9018ms; synthetic stdin credential helper produced username+bcrypt cost12 only, no raw password output. Git check-ignore confirms hash file directory excluded; Docker build ignores that directory too. Host bash syntax invocation was denied by Windows/MSYS sandbox; not a shell-syntax PASS. AI Docker execution still permission denied.

Current browser attempt resumed per new instruction, opened public event10 and attempted separate Incognito; physical Escape stopped native automation again before completing independent attendee flow. No further CUA actions this turn. No new browser context, clipboard denial/loading, screenshots or responsive35-case PASS claimed. Existing07B evidence remains historical. External HTTPS health/root probes for seats.xomcoding.me were inaccessible through the web tool; no production HTTP status was obtained and this does not establish that the site is down. Actual production mode/domain/proxy acceptance still needs Developer evidence.

Credential setup is manual: sudo sh docker/setup-organizer.sh, then local untracked.env enables gate and mounts .seats-bootstrap/organizer.json read-only. Raw input hidden, helper bcrypt cost12,0700parent/0644file for container read; no real credential created by AI. Existing DB/secrets/storage volumes/init unchanged. NAS requirements and smoke steps are in DEPLOYMENT.md. Corrected bootstrap is runtime verified34/250PASS after copy. Final image rebuild/34suite and actual Apache/HTTPS Basic auth verification remain pending. No recovery/volume deletion/Phase09.

## Latest gate regression evidence

Developer executed docker compose cp bootstrap/app.php into app, then docker/test.sh:34/34methods,250assertionsPASS,7.493s,52.50MB,PHP8.4.28/PHPUnit12.5.48/MySQL8.4.13 REPEATABLE-READ. This verifies unauthenticated Organizer POST401 before CSRF while valid Basic without CSRF still419, and retains all24baseline methods/assertions. The earlier34/249FAIL remains historical. This result uses a copied bootstrap, not an immutable final rebuilt image. No production credentials, raw private links or new browser PASS recorded.

## Latest approved Organizer action placement

Developer attachment Pasted text(2).txt: new image built34.1s, Blade cached;34tests246assertions,1failure7.246s/52.50MB. Failure: Organizer Detail no longer contained Create event after navbar removal; prior copied-bootstrap34/250PASS remains historical. Developer explicitly chose minimal navbar plus Create event in Organizer Detail action card. Added shared button only inside organizer conditional; existing assertions unchanged. Corrected view requires rebuild/Blade/34suite; NOT RUN after this change. No browser/production PASS inferred.


## Final rebuilt-image evidence - Developer execution

Developer supplied actual output after rebuilding final source: seats-app image built35.3s, MySQLhealthy,appstarted,secrets exit0; Blade templates cached; PHPUnit12.5.48/PHP8.4.28/MySQL8.4.13 REPEATABLE-READ:34tests250assertionsPASS,8.127s,52.50MB. This supersedes pending rebuilt-image status and confirms Organizer Detail Create event placement plus gate priority fixes without removing assertions. Earlier failed runs and copied-bootstrap-only PASS remain historical. AI did not run these Docker commands. No source changes after this verification except documentation. Browser/native clipboard/delay/responsive/independent-context checks and actual NAS HTTPS/Basic/session/CSRF/proxy logging smoke still require evidence. No total time or productionPASS/Phase08READY/Phase09 claim.
