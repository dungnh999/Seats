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
