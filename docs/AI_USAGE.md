## Event editing enhancement

Developer yêu cầu edit event/capacity với FIFO và event-first lock. AI triển khai, thêm test và cập nhật tài liệu; lỗi helper test ép 1.5 thành integer được phát hiện trong lần chạy đầu và sửa trước full suite 55/475 PASS. Developer chưa được ghi nhận đã review hoặc chạy test cho thay đổi này. Thời gian bổ sung chưa được Developer xác nhận. Không bịa Developer action.

# AI Usage Notes - submission summary

AI assisted requirements/design, Laravel/Blade implementation and tests. Developer approval and actual execution supplied the runtime acceptance evidence. No personal experience, development time, production credentials or unexecuted result is invented. The chronological journal below preserves intermediate failures; the current acceptance state is in FINAL_ACCEPTANCE.md.

## 1. MySQL initialization environment handling

- **AI implementation:** a custom MySQL init script expected MYSQL_ROOT_PASSWORD_FILE to remain exported when it ran.
- **Problem / Developer discovery:** the Developer's real WSL startup failed with an unbound variable/ERROR1045. The official image entrypoint consumes the file variable, exports MYSQL_ROOT_PASSWORD and unsets the _FILE variable before custom init scripts.
- **Correction:** the Developer had corrected the variable to MYSQL_ROOT_PASSWORD by the next source review. AI preserved that correction and added the mounted-secret fallback for commands run later through compose exec. Application secrets/DB design were retained.
- **Evidence:** Developer's isolated fresh initialization verified application/test databases, app-user grants, migrations and seed data on real MySQL8.4.13. Current34/250suite also passes on MySQL; it is not used as a substitute for fresh-init evidence.

## 2. Proving actual MySQL lock contention

- **AI implementation:** an initial test signal only indicated that a competing query was about to execute.
- **Problem / review:** AI self-review identified that the signal did not prove MySQL was actually blocking the competing transaction. This was not presented as a Developer-discovered bug.
- **Correction:** independent PHP workers now coordinate through barriers. The second worker calls the real service with a short innodb_lock_wait_timeout and emits its blocked marker only after MySQL error1205. The parent verifies no second completion/no registration, then releases the first event lock and asserts exactly one confirmed/one waitlisted result.
- **Developer verification:** the Developer executed the MySQL suite, including this process-based test, on8.4.13/REPEATABLE-READ. Latest rebuilt source:34tests250assertionsPASS8.127s. SQLite/sequential calls are not claimed as row-locking evidence. Other simultaneous cancellation race combinations are not separately proven by this one test.

## 3. Trusted proxies and Laravel bootstrap timing

- **AI implementation:** trusted-proxy configuration was initially read through config() in ApplicationBuilder's early middleware callback.
- **Problem / Developer discovery:** a real Docker build failed during Composer package:discover because the config repository was not yet bound. Syntax checks had not caught this lifecycle error.
- **Correction:** the early callback retains only the forwarded-header mask; AppServiceProvider::boot loads the explicit validated proxy allowlist after config is available. Forwarded Host is excluded, arbitrary peers/wildcards are not trusted, and APP_URL controls canonical link origin. No Composer script was disabled to hide the failure.
- **Evidence:** subsequent Developer builds/Blade compilation passed; deployment tests verify accepted HTTPS/client IP only from configured peers and ignored forged forwarded hosts. Final34/250suite PASS includes these tests. Real Cloudflare Tunnel configuration/session/security remains a separate deployment check; final browser review first found old open Organizer UI, then after Developer rebuild found the new gate failing closed on unrecognized HTTPS. Actual Tunnel peer/session/security acceptance remains pending.

## Historical journal (chronological evidence)

The following entries describe the state at the time they were recorded. Older BLOCKED/PENDING statements and failed runs are retained for traceability and do not override the latest acceptance report.
# AI usage — nhật ký thực tế

| Ngày | Hoạt động AI thực tế | Rủi ro / đề xuất | Quyết định Developer | Bằng chứng |
|---|---|---|---|---|
| 15/12/2026 | Đọc brief 862 dòng, kiểm workspace, soạn Phase 01–04 | Đề xuất generated active_email, FIFO theo id, event lock và token hash; các trade-off trong docs | Đang chờ Checkpoint A | Bộ tài liệu planning; chưa có implementation |

Chưa có trường hợp Developer từ chối/sửa đáng kể một đề xuất AI được xác nhận trong lượt này. Không ghi đề xuất như một quyết định đã duyệt. Không bịa 2–3 tình huống để đáp ứng assessment. Khi có quyết định thật, bổ sung suggestion, issue, Developer decision, corrected implementation và verification evidence.

Chưa có actual time được Developer xác nhận; chưa có kinh nghiệm cá nhân hoặc câu trả lời Part 1 được cung cấp.

## Phase 05–06 — 15/12/2026

- Developer phê duyệt toàn bộ Checkpoint A và yêu cầu implementation backend, giữ nguyên stack/schema.
- Composer create-project thất bại vì DNS; AI tạo bootstrap tối thiểu thay vì coi skeleton đã tải thành công. Dependency resolution và framework API compatibility vẫn BLOCKED, không tự đổi framework.
- Review tĩnh phát hiện private error responses có thể thoát middleware response headers; bổ sung exception response hook để no-store/no-referrer áp dụng cả lỗi. Chưa có runtime evidence.
- Test script ban đầu gọi artisan test trong khi không cài Collision; sửa sang vendor/bin/phpunit trực tiếp. Đây là chỉnh sửa thật của AI trong lượt này, chưa phải Developer rejection.
- Không có commit thành công vì quyền ghi .git bị từ chối. Không tạo tình huống AI bị Developer từ chối giả.

## Real case: MySQL initialization — 15/12/2026

- Original AI suggestion: init script đọc MYSQL_ROOT_PASSWORD_FILE để truyền password root vào mysql client.
- Developer discovery: chạy docker compose up --build -d trong WSL; image build thành công nhưng MySQL báo MYSQL_ROOT_PASSWORD_FILE unbound variable, ERROR 1045; app chưa start.
- Source verification: official docker-library/mysql 8.4 entrypoint file_env export MYSQL_ROOT_PASSWORD rồi unset _FILE; custom scripts chạy sau docker_setup_db. Source: https://github.com/docker-library/mysql/blob/master/8.4/docker-entrypoint.sh . Chưa đọc được bản bên trong image local vì Docker permission denied.
- Khi đọc workspace lượt recovery, Developer đã sửa script sang MYSQL_ROOT_PASSWORD. AI giữ sửa này, thêm fallback đọc cùng mounted secret cho docker compose exec, và helper provision seats_test không mất dữ liệu khi init scripts không chạy lại.
- Additional review: marker giả trong migrations có thể gây cảnh báo Migration not found khi rollback. Chuyển seed marker sang persistent storage với flock, cleanup chỉ dòng marker giả, giữ real migrations và business data. Chưa xác nhận restart/rollback runtime.
- Additional review: process docker compose exec không nhận exports từ entrypoint. Config app/database đọc secret fallback để Artisan exec dùng đúng key/password. Cache của tests được tách khỏi cache demo.
- Actual verification: PHP syntax và Composer manifest PASS; MySQL recovery, grants, HTTP, concurrency và rollback vẫn NOT RUN/BLOCKED. Không ghi sửa MySQL đã PASS.

## Concurrency evidence correction — lượt tiếp tục 14:16 UTC+7

Review test phát hiện tín hiệu beforeExecuting chỉ chứng minh sắp gửi truy vấn, chưa chứng minh MySQL đã block worker. Sửa worker thứ hai đặt innodb_lock_wait_timeout=1 và gọi service thật; chỉ phát blocked marker khi nhận MySQL errno 1205. Parent chờ marker, xác nhận chưa có registration và worker chưa hoàn tất rồi nhả lock; hai workers hoàn tất registration, assert 1 confirmed/1 waitlisted. Không thay nghiệp vụ hoặc locking strategy. PHP syntax đã kiểm; MySQL test vẫn BLOCKED vì permission denied. Đây là self-review thật của AI, không ghi như Developer rejection hoặc runtime PASS.

## Checkpoint B runtime evidence supplied by Developer

Developer reported successful WSL recovery, exported lockfiles, rebuild and backend verification: PHP8.4.28, Laravel13.46.0, MySQL8.4.13, PHPUnit12.5.48; 17/17 tests, 126 assertions, 6.447s, 50.50MB, REPEATABLE-READ. MySQL init correction, database provisioning, migrations, Blade and platform requirements now PASS per Developer; previous BLOCKED statements describe historical AI access, not the current Developer runtime. Full terminal output is pending.

AI independently validated repository lockfiles and performed real browser E2E on event4: A/B confirmed, C/D#1/#2; cancel A promotes C and moves D to#1; reload consistent; public page no sample email/private path, invalid token displays404. Private URLs are not recorded in source or docs. Browser repeat POST is still distinct from the Developer PHPUnit idempotence PASS.

No backend refactor in this finalization. Added only source/persistence verification helpers; PHP syntax checked, Docker execution pending. Image/source equality, restart persistence, actual HTTP security headers/CSRF and log privacy remain PENDING. Git init still denied. No invented READY, commits or total assessment duration.

## Latest Developer evidence and conditional Phase07 approval

File Pasted text(1).txt (479 dòng) xác nhận recreate app và persistence helper PASS: current image/source/locks, APP_KEY/credentials, event/registration/seed/migrations giữ nguyên; UTC/+00:00/display timezone/debug đúng. Hai suite sau recreate đều PASS, latest 17 tests/126 assertions/5.751s/50.50MB. Đây là Developer execution, supersedes các PENDING persistence trước đó.

Private-header command trước lỗi vì Bash read syntax được chạy trong Zsh, không phải lỗi Laravel. Thay bằng một standalone sh script với hidden input, tự kiểm headers/real419/404 và log scanner không in secrets. PHP helper syntax PASS; runtime vẫn chờ Developer vì Docker AI permission denied. Không coi approval Phase07 có điều kiện là quyền bỏ qua security gate. Không sửa business rules, không tạo frontend hoặc mockup/screenshot giả.

## Checkpoint B approved / Phase07 implementation

Developer supplied final runtime security PASS: private200 no-store/no-referrer; invalid404 headers; real419; log scan clean and runtime access logs disabled. CheckpointB explicitly APPROVED; no further approval requested to write frontend. Evidence remains attributed to Developer.

AI implemented 4 Blade screens/2 native-dialog Alpine modals and shared components. No backend/schema/dependency change. Review caught a real shared-title risk: raw Blade section yield could render an event title into the title element without escaping. Layout now escapes yieldContent; existing privacy/XSS test includes malicious event title as well as attendee name. Assertions were retained; suite still17 methods, pending rerun after UI edits. Review also corrected modal calc width and SVG default sizing.

AI checks: JS syntax and PHP test syntax PASS; Composer manifest valid. npm dependency fetch failed ENOTFOUND; Docker Blade/test commands permission denied. No new UI build, responsive/browser or screenshots claimed PASS. Awaiting Developer rebuild to inspect actual rendered UI. No generated mockup substituted for screenshots; no invented time spent.

## Phase07 actual render verification

Developer supplied Docker build36.2s/Blade cache PASS/regression17tests126assertions PASS in6.050s. AI then used real browser on the rebuilt UI: all4screens,2modals, duplicate validation+input preserve+invalid field focus, Escape/return focus/ShiftTab trap, copy success, available/full/closed, confirmed/waitlisted/cancelled and promotion/reload.14screenshots saved under docs/screenshots, private links visually masked.

Actual UI bug: an escaped Blade section was escaped again in the title element, displaying &amp; for an ampersand. Corrected by decoding the section once before normal Blade escaping. This supersedes the initial assumption that startSection always returned raw input. Source still escapes malicious title; final rebuild/regression requested. Corrected singular1seat label. No backend refactor. Clipboard failure/loading throttling remain unverified; no fake PASS or screenshots. No final assessment time invented.

Final source confirmation: Developer rebuild36.4s, Blade cached,17/126 MySQL regression PASS6.398s/50.50MB. AI reloaded final image and confirmed normal ampersand title and1seat remaining; refreshed affected screenshot captures. Phase07 implemented and core browser verified, ready for UI review. Clipboard failure/loading throttling remain explicit Phase08 follow-ups. No further source changes after this final build, only documentation/screenshot updates.

## Phase08 actual QA

AI ran4Node tests against production Alpine controllers (clipboard resolved/denied/unavailable, fallback focus/select, pending duplicate submits and modal dismissal), allPASS. Browser actual clipboard contents matched public/private links. Stale modal test proved backend chose waitlisted after capacity changed. Re-registration produced a new private link/queue tail, waitlisted cancellation adjusted positions without promotion. No mutation retried after a navigation interruption.

Real Medium bug QA01:105-character unbroken attendee name clipped inside Manage card. Minimal fix min-w-0/max-w-full/wrap-anywhere on dd; no redesign/backend/schema change. Developer final rebuild/Blade/17tests126assertions PASS6.117s; AI post-fix30responsive cases at5widths PASS, modal scrolling/focus checks PASS. Actual results and limitations are in QA_REPORT.

Developer isolated fresh-install evidence: seatsqa-20261215150753-48759, port18080, new3volumes/network; fresh key/creds/databases/migrations/seeds/assets/platform andHTTP200PASS;17/126 clean suite6.679s. Main volumes untouched. Compose SEATS_PORT added for isolated port, default unchanged. No fake clean-install PASS from existing dev database or cache alone. Git read access now works; scoped tracked env/history checks did not reveal runtime env files. No actual total time invented.

Native clipboard permission overrides/network throttling/independent cookie context were not exposed by browser APIs; controlled controller tests and shared-tab browser tests are labelled honestly. QA readiness is not Final MVP or finalization approval.

## Approved Phase07B UX correction

Developer identified public pages exposing organizer Create/Events navigation. This is a real UX gap in the earlier shared-layout implementation. Added organizer/attendee wrapper layouts over the shared shell; explicit organizer detail route with correct create redirect and public share/preview links. Public/private attendee pages no longer link to organizer listing/actions. No claim that routes/layouts enforce authorization; Organizer access remains open in this no-auth MVP.

Added4feature regression methods for journey separation and independent same-email registrations/tokens/cancellation/FIFO/re-registration across events. Original17tests/assertions kept unchanged; no schema/global-email-unique/users/accounts or RegistrationService change. Controller/test PHP syntax PASS. Developer supplied WSL rebuild, Blade cache and MySQL21tests/177assertions PASS (6.638s,50.50MB; PHP8.4.28/PHPUnit12.5.48/MySQL8.4.13 REPEATABLE-READ). AI did not execute those Docker commands.

AI actual browser verified create redirect/public clipboard URL, attendee navigation separation, same-email registration in events8/9, distinct links, cancellation/promotion confined to A, B state preserved, new-link re-registration and duplicate rejection. Six actual screenshots saved with private fields masked. Desktop1440/mobile390 rendering verified; mobile3page types no overflow. Viewport control initially targeted the most recently opened tab; measured widths exposed this and screenshots were recaptured on the correctly targeted tab. No incorrect viewport result retained as evidence. Independent cookie context is not available in browser tooling; only shared-cookie tabs were exercised, while framework tests flush sessions. Organizer URLs are not authorization. Prior Phase08 evidence belongs to earlier baseline; broad QA remains paused for07B review. No total time invented.


## Phase07B NAS deployment support

User authorized configurable NAS binding/port8180 and HTTPS reverse proxy support. AI replaced SEATS_PORT with SEATS_HTTP_PORT, exposed APP_URL/secure-cookie configuration, forced canonical URL root/scheme from APP_URL, and updated isolated QA script and deployment documentation. Database/secrets/business services unchanged; no proxy wildcard trust or production secrets introduced. Two focused URL regression tests added without weakening existing21tests. AI Compose config validation, PHP syntax and4Node tests PASS. Docker test command failed with Engine permission denied;23-test runtime and actual Synology TLS/proxy behavior NOT RUN. Earlier Developer21/177 result remains historical for this change. No actual total time invented.

## Phase08 QA/deployment readiness — actual findings

Developer approved Phase08 with21/177 baseline and project-only180minute cap (Part1 separate). AI reviewed docs/source, added allowlisted forwarded For/Proto/Port support (Host excluded), rejected wildcard/REMOTE_ADDR/unbounded proxy trust and required both lockfiles in builds. No schema/RegistrationService/initialization change. Current4Node controller tests PASS210.4201ms; syntax/Compose defaults+NAS interpolation/proxy config validation PASS. Docker Engine test attempt permission denied; config parser is5.4.0, not NAS2.20.1 runtime proof.

Real AI error QA02: called config() in ApplicationBuilder middleware callback before config repository exists; Developer build package:discover failed twice. Fixed by moving TrustProxies::at(config(...)) into AppServiceProvider::boot, leaving only constant header mask in the early callback. Official Laravel13 API checked; Composer scripts not bypassed. Developer subsequent isolated build35.2s and fresh initialization/health/Blade/platform PASS, confirming bootstrap failure corrected.

Real AI test-harness error QA05: app(AppServiceProvider::class) attempted constructor injection of an untyped required $app. Developer main suite24/173,3errors+1failure (6.733s), same isolated suite failure (7.542s). Fixed new tests to instantiate provider with $this->app. Separate existing assertion caught commented-out Organizer Create event button; restored button in Organizer-only navbar, leaving attendee layout free of it. No assertion removed/weakened/skipped; corrected runtime rerun pending.

Current clean project seatsqa-20261215154110-55709 has new3volumes, healthy app/MySQL, secret init exit0, credentials/debug/test DB/grants/migrations/3events5registrations/allstates/past/marker/assets/UTC/Blade/Composer/platform PASS. Overall clean QA NOT PASS because suite failed and trailing HTTP probe did not execute. Reuse retained QA resources for final rebuild/retest; no volume deletion. Helper default moved to unused18081; override available.

AI browser created capacity2event10 and copied correct public URL; native Incognito opened, then physical Escape stopped computer use before attendee flow. No further browser/computer calls after interruption. Independent-context flow, refreshed viewport matrix, delayed network and native clipboard-denial manual copy are incomplete, despite historical and controlled-function evidence. No fake screenshots or independent-context PASS. Organizer authorization gap and proposed gate for all Organizer entries including POST/events documented; no gate/auth implemented. Actual NAS TLS/session/CSRF/proxy logs NOT RUN. No total time invented or Phase09 begun.

Follow-up actual runtime: Developer main rebuild37.5s/BladePASS fixed provider errors and restored Organizer assertion. One new proxy-test failure remained: relative request URI replaced Host with localhost, while trusted secure/IP matched expected. Corrected test to absolute fictional URI; did not relax expected hostname. Developer copied test only into app and ran all24methods:191assertionsPASS,6.712s/52.50MB. Final immutable-image/isolated verification requested separately. Failed intermediate24/173 and24/189 runs remain recorded; no hidden retries or false initial PASS.

Final Developer verification supersedes copied-test-only status: main final build36.6s/Blade/24tests191assertionsPASS6.698s; running image/source/locks match repository; restart key/credentials/data/seed/migrations/timezone/debug checksPASS. Retained isolated fresh project final build37.2s/24tests191assertionsPASS6.691s/HTTP200. These are Developer executions, not AI Docker runs. Historical FAIL runs kept for traceability. Final source has no production changes after this build; only docs updated. Browser interruption and real NAS checks remain incomplete; no false Phase08 READY or Final MVP/time-spent claim.

## Approved minimal Organizer gate - Phase08

User explicitly expanded scope only to configurable HTTP Basic gate, not accounts. AI implemented4route Organizer group, fail-closed hash-file middleware requiring HTTPS, failed-attempt limiting, read-only external credential bind, hidden-stdin bcrypt cost12 helper, Apache Authorization pass-through and10authorization methods (34total). Reviewer default disabled; public attendee/token routes unchanged. No production credential created/read by AI, no schema/service change or assertion removal.

Developer build39.0s/BladePASS; new34suite failed1assertion (249assertions7.800s): unauthenticated POST reached CSRF first (419). AI initial priority insertion used CSRF class as anchor, but official Laravel13 source shows it is absent from default priority list. Corrected to StartSession anchor; kept401 assertion and valid-auth-CSRF419 assertion. Copied-bootstrap runtime rerun requested, pending. AI4NodePASS206.9018ms, PHP syntax/Compose config/helper synthetic outputPASS; shellsyntax MSYS denied, Docker denied. Not hidden as a runtimePASS.

User Escape again interrupted native browser context attempt; no further CUA in this turn, no invented independent-context or current responsive/screenshots. Tool could not access HTTPS domain health/root; no real status obtained. Documentation retains production smoke as NOT RUN. Total actual time remains unconfirmed; no Phase09.

Developer confirmed actual priority-fix runtime: copied corrected bootstrap into app, full34tests250assertionsPASS7.493s/52.50MB on MySQL8.4.13 REPEATABLE-READ. Unauthorized direct POST401 and valid-auth/no-CSRF419 assertions both retained. AI did not execute Docker. Final immutable-image rebuild remains separate from copied-bootstrap verification; no production or browser PASS inferred.

## Latest approved Organizer action placement

Actual later regression: user removed navbar Create event; final rebuilt34suite failed existing journey assertion (246assertions7.246s). AI inspected source and asked placement preference rather than repeatedly overwriting user edit or weakening test. Developer chose minimal navbar and action on Organizer Detail; implemented that one button only in organizer branch. Runtime after this view fix pending; earlier34/250PASS is not current-source PASS.


## Final rebuilt-image evidence - Developer execution

Developer supplied actual output after rebuilding final source: seats-app image built35.3s, MySQLhealthy,appstarted,secrets exit0; Blade templates cached; PHPUnit12.5.48/PHP8.4.28/MySQL8.4.13 REPEATABLE-READ:34tests250assertionsPASS,8.127s,52.50MB. This supersedes pending rebuilt-image status and confirms Organizer Detail Create event placement plus gate priority fixes without removing assertions. Earlier failed runs and copied-bootstrap-only PASS remain historical. AI did not run these Docker commands. No source changes after this verification except documentation. Browser/native clipboard/delay/responsive/independent-context checks and actual NAS HTTPS/Basic/session/CSRF/proxy logging smoke still require evidence. No total time or productionPASS/Phase08READY/Phase09 claim.


## Phase09 finalization evidence

No application code changed. AI prepared README/submission/acceptance, curated3actual cases, reviewed Git and captured9privacy-safe local screenshots.35normal-data responsive casesPASS; local register/cancel/re-register and keyboard/public-copy checks verified.4Node testsPASS196.4533ms. Initial hidden loading text made exact textContent comparison misleading; active-element identity confirmed focus trapping without changing UI. Developer34/2508.127s is reused as real regression evidence, not rerun by AI. Production HTTPS health/public URL verified; after Developer reported rebuild, Organizer gate fail-closed HTTPS message persists. No production credentials or mutations. Independent/native checks and time confirmation remain missing; no false Final MVP Ready.
