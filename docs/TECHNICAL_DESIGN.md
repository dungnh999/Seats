## Event editing enhancement

GET edit và PUT update nằm sau OrganizerGate. StoreEventRequest dùng chung validation; RegistrationService khóa event trước, kiểm tra event chưa bắt đầu và đếm confirmed sau lock, reject capacity thấp hơn confirmed, cập nhật event và lock/promote FIFO trong cùng transaction. Register/cancel/update cùng khóa event trước để serialize. Preview dùng snapshot và không quyết định mutation. Không thay schema, token hay URL.

## Phase09 status note

Current implemented design: approved Laravel/MySQL stack, explicit Organizer/public routes, event-first RegistrationService, minimal08HTTP Basic gate. Phase09 verification/documentation only. Early proposed-stack/setup statements below are historical; lockfiles/runtime/current acceptance are authoritative.

# Technical design — chưa implementation

## Approved07B adjustment — current implementation

New GET `/organizer/events/{event}` -> EventController@organizerShow, named organizer.events.show. Existing public GET `/events/{event}` remains events.show; POST registration/cancellation routes unchanged. Store event redirects organizer.events.show. Index cards point organizer route; share/preview/back-to-event from private pages use events.show.

EventController show/organizerShow call one private detail renderer with explicit boolean context and same read-transaction snapshot/counts/names-only projections. No new service/repository/schema. Blade detail selects layouts.organizer or layouts.attendee; common app shell yields header. Organizer context renders share/preview instead of registration action; public context never emits Organizer links. This flag controls rendering, not access authorization.

StoreEventRequest, RegistrationService/event-first locking, CSRF/rate limiters/private headers and unique(event_id,active_email) unchanged. Multi-event regression checks same-email success, per-event duplicate rejection, distinct tokens, isolated cancel/FIFO, re-registration tail and bearer links after session reset. No global email uniqueness or users table.

## Stack đề xuất

PHP 8.4 + Laravel 13: baseline tương thích, đang trong dòng hỗ trợ ở ngày planning 15/12/2026; MySQL 8.4 LTS; Composer 2; Blade; Alpine 3; Tailwind 4 + Vite theo dependency tương thích của skeleton; PHPUnit 12 (PHP 8.4). Chốt exact patch trong composer.lock/package-lock khi setup, không dùng floating latest trong bản nộp. Không cài plugin AI/SDK không phục vụ nghiệp vụ.

Tài liệu chính thức đã tham khảo: [Laravel releases](https://laravel.com/php/docs/13.x/releases), [Laravel deployment](https://laravel.com/php/docs/13.x/deployment), [MySQL LTS](https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html). Laravel 13 cần PHP >=8.3; chọn PHP 8.4 để có baseline chung với PHPUnit 12. Chưa chạy dependency resolution nên tương thích toàn bộ toolchain vẫn phải kiểm chứng Phase 05.

## Routes và trách nhiệm

| Method / route | Controller action | Request / result |
|---|---|---|
| GET / | EventController@index | Paginated events + counts |
| GET /events/create | EventController@create | Blade create |
| POST /events | EventController@store | StoreEventRequest; redirect detail |
| GET /events/{event} | EventController@show | Public projection; 404 nếu thiếu |
| POST /events/{event}/registrations | RegistrationController@store | StoreRegistrationRequest; service; redirect raw token URL |
| GET /registrations/{token} | RegistrationController@show | Validate 64 hex, hash lookup; 404 chung; private page |
| POST /registrations/{token}/cancel | RegistrationController@cancel | CSRF; service; redirect manage |

Đăng ký route /events/create trước route dynamic; event numeric binding. HTML form errors dùng redirect-back + session error bag, preserve name/email và mở lại modal. Token malformed/not found trả 404 không phân biệt. Duplicate trả lỗi validation chung; không tiết lộ link cũ. Event started trả lỗi business rõ ràng, refresh trạng thái UI. Không GET mutation.

StoreEventRequest: title required string trim max255; date/time strict; timezone cố định; combined start > now; capacity integer 1..10000. StoreRegistrationRequest: name required trim max120; email required ASCII valid max254 sau trim/lowercase. Không nhận status, event_id hoặc hash qua mass assignment. Event start kiểm lại bên trong service vì có thể chờ lock.

RegistrationService có register(eventId, validatedName, normalizedEmail) trả raw token + registration committed; cancel(rawToken) trả trạng thái. Controllers không điều phối transaction. Domain errors được map ra validation/404/503; lỗi SQL không lộ chi tiết. Database unique là lớp bảo vệ cuối, không thay thế lock.

## Registration transaction

1. Validate/normalize input; generate secure raw token, không log.
2. Begin transaction mới, lock events row bằng SELECT FOR UPDATE; không đọc counts trước khóa.
3. Lấy server now sau lock; nếu now >= starts_at thì reject.
4. Query duplicate active bằng locking read trong event; reject nếu có.
5. Count confirmed sau khóa. Event mutex đảm bảo không có writer hợp lệ cùng event thay đổi count; không reuse snapshot từ trước khóa.
6. Chọn confirmed nếu count < capacity, ngược lại waitlisted; insert mới, generated active_email tự tính.
7. Commit trước khi redirect raw management URL. Nếu rollback, không trả link thành công.

## Cancellation transaction

1. Validate token format, hash lookup chỉ lấy registration id và event_id để xác định parent. Lookup này ngoài transaction, không khóa registration trước event.
2. Begin transaction mới; lock event bằng FOR UPDATE, sau đó re-read registration bằng FOR UPDATE và xác minh hash/event. Record không bị xóa trong MVP.
3. Nếu cancelled: trả no-op thành công, kể cả event đã bắt đầu. Nếu active và now >= starts_at: reject.
4. Ghi cancelled + cancelled_at. Nếu trước đó confirmed, lấy waitlisted đầu tiên ORDER BY id LIMIT 1 FOR UPDATE, đổi confirmed; nếu trước đó waitlisted không promote.
5. Commit cả hai thay đổi. Bất kỳ exception nào rollback toàn bộ; không nuốt exception bên trong transaction.

Mọi write path (bao gồm script/seed nếu chạy khi app phục vụ) phải theo event -> registration -> waitlist lock order. Seed chỉ dữ liệu demo khi database mới; không chạy lại tự động vào DB có dữ liệu. Các transaction chỉ làm DB, không HTTP/email/filesystem trong critical section. Dùng DB::transaction với tối đa 3 retry deadlock; token không phát ra cho đến commit. Hết retry/lock timeout trả thông báo retry, không báo success giả.

| Race / lỗi | Kết quả thiết kế |
|---|---|
| Hai đăng ký, còn 1 ghế | Request 2 chờ event lock, rồi thấy count mới: 1 confirmed, 1 waitlisted. |
| Hai confirmed khác nhau hủy | Serialize; mỗi lần giải phóng promote đúng một FIFO. |
| Đăng ký trong lúc hủy | Chờ cùng event mutex; waitlist cũ được promote trước khi cancel commit. Không có ghế trống thoáng qua để chen hàng. |
| Hai request hủy cùng record | Request sau re-read cancelled và no-op; không double promotion. |
| Hủy waitlisted | Bỏ khỏi hàng; các vị trí sau tự tính lại, không promotion. |
| Lỗi sau update cancelled trước promotion | Rollback cả cancelled và promotion; capacity/hàng chờ không đổi. |
| Sự kiện bắt đầu khi request chờ lock | Kiểm now sau khi có lock, reject active mutation. |

Không dùng lockForUpdate ngoài transaction. Row locking chỉ có ý nghĩa khi tất cả writers tuân thủ. Không dùng SKIP LOCKED vì có thể bỏ người FIFO. Mặc định MySQL REPEATABLE READ: transaction mutation không được có consistent read trước event lock; dùng locking read cho bản ghi cần current state. Read-only detail dùng snapshot riêng. Nếu implementation thêm query trước lock phải review lại isolation, không dựa may mắn của timing.

## Security

CSRF mọi POST qua web middleware; Blade escaped output, không {!! !!} với user input; Eloquent parameter binding; validated whitelist, assignment explicit. Random 256-bit token hash indexed; bearer link không chứng minh danh tính/email. HTTPS ở deployment; local HTTP chỉ demo. Không expose email/raw token/hash tại public HTML/JSON. Manage page không cần hiển thị email.

Private pages/redirects đặt Cache-Control: no-store, Referrer-Policy: no-referrer và X-Robots-Tag: noindex,nofollow; public pages không chứa private links. Không third-party fonts, tracking, scripts. Access logs phải redaction/disable path cho `/registrations/*`; exception logs/APM không ghi request URL, token, payload/email hoặc Location header. APP_DEBUG=false trong compose nộp bài; lỗi route token không dump context. Browser history và clipboard vẫn có thể giữ bearer URL: chỉ dẫn giữ kín link.

Rate limit đề xuất: create event 10/min/IP, registration 20/min/IP và 5/min/event+hashed email, cancel 10/min/IP+hashed token, private lookup 30/min/IP. Không dùng raw token/email làm cache key. File cache dùng volume cho một app container; production nhiều replica cần shared limiter (ngoài MVP). Limiter không được chặn nghiệp vụ bằng frontend hoặc thay thế DB constraints. CSRF/session file dùng volume, SameSite=Lax, HttpOnly; Secure cookie bật khi HTTPS.

Secrets chỉ .env bị gitignore; .env.example placeholders. Startup tạo APP_KEY nếu thiếu trong persistent local env, không xoay key mỗi restart. DB không expose public port mặc định; non-root application DB account, root chỉ bootstrap. Không ghi credentials vào docs/Git.

## Compose và cấu trúc dự kiến

Một lệnh `docker compose up --build`: MySQL healthcheck -> app entrypoint đợi DB -> migrate --force -> seed demo chỉ nếu lần đầu (marker ghi cùng transaction) -> serve trên localhost:8080. Build multi-stage Composer + Node assets, PHP runtime. Không dùng dev Vite server runtime hoặc bind mount che vendor/assets. DB và runtime key/session/cache persistent volumes. Restart không duplicate seed hoặc đổi APP_KEY. Đây là thiết kế, chưa kiểm chứng startup. Test chạy explicit với DB seats_test riêng, không RefreshDatabase trên DB phục vụ demo.

```text
app/Enums/RegistrationStatus.php
app/Models/{Event,Registration}.php
app/Http/Controllers/{EventController,RegistrationController}.php
app/Http/Requests/{StoreEventRequest,StoreRegistrationRequest}.php
app/Services/RegistrationService.php
app/Http/Middleware/PrivateRegistrationHeaders.php
database/migrations/ (events, registrations; chỉ tạo sau A)
database/seeders/DatabaseSeeder.php
resources/views/layouts/app.blade.php
resources/views/events/{index,create,show}.blade.php
resources/views/registrations/show.blade.php
resources/views/components/ (status, modal, field errors)
resources/{css/app.css,js/app.js}
routes/web.php
tests/Feature/ (events, registration, cancellation, privacy)
tests/Integration/ (MySQL concurrency, rollback)
docker/ (Dockerfile, entrypoint)
compose.yaml
.env.example
README.md (English, Final phase)
ANSWERS.md (khi có Part 1 thật và Developer input)
docs/ (planning)
```

## Phase08 deployment verification adjustment

Canonical URLs are configured by APP_URL in AppServiceProvider (forced root/scheme). Compose binds SEATS_BIND_ADDRESS/SEATS_HTTP_PORT, defaults127.0.0.1:8080; NAS8180. SESSION_SECURE_COOKIE is configurable. TRUSTED_PROXIES defaults empty, allows only explicit IP/narrow CIDR values; only forwarded For/Proto/Port from allowed peers, no forwarded Host trust. Proxy peer configuration is installed in provider boot after config loading, not early ApplicationBuilder middleware callback (actual Developer build failure established this lifecycle requirement). Configuration alone does not prove real NAS TLS/session/CSRF/logging. See DEPLOYMENT.md and QA_REPORT.md. No registration-service/schema/init/secrets changes or Organizer authentication implemented.


## Approved Phase08 Organizer gate

OrganizerGate middleware group covers events.index/events.create/events.store/organizer.events.show only, before StartSession/CSRF priority. Reviewer disabled by default; public deployment explicitly enabled, requires canonical+request HTTPS from allowed proxy. External read-only JSON stores username+bcrypt/Argon hash; missing/invalid config503, invalid auth401, insecure403, failed auth10/min/IP then429. No-store responses; no auth logging. Public routes and token authorization unchanged; no users/accounts/schema/RegistrationService modification. Credentials setup via hidden stdin helper; no actual production secret created by AI.
