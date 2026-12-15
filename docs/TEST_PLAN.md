## Event editing enhancement tests

EventUpdateTest bao phủ update, FIFO promotion, tăng vượt waitlist, giảm capacity bằng/dưới confirmed, validation, started event, rollback, link, event isolation, guest authorization và CSRF. EventUpdateConcurrencyTest dùng process MySQL độc lập và timeout 1205 khi event bị khóa trước khi chạy update cùng register/cancel. Cần chạy full suite MySQL, build, Blade và UI desktop/mobile; các test mới không phải bằng chứng PASS khi chưa chạy.

## Phase09 status note

Latest accepted rebuilt suite:34methods250assertionsPASS8.127s Developer;4JS testsPASS196.4533ms AI. Phase09 local core/35responsive/keyboard/public-copy verification passed. No application/test assertion change in finalization. Production Tunnel/gate/session/logging and independent/native checks remain separately classified in FINAL_ACCEPTANCE.md.

# Test plan - Phase08 QA / MySQL / deployment

## 07B targeted regression additions

Keep existing17 methods/assertions unchanged. Add4methods (21total):

- JourneySeparationTest: create redirect/listing organizer links; organizer share value/preview public; no registration trigger in organizer view.
- JourneySeparationTest: public/manage pages contain no Create/Organizer/root navigation, public has no private token/hash/email; management explains per-event links.
- MultiEventRegistrationTest: same normalized email confirmed inA/B with distinct raw tokens/hash, duplicateA rejected, bearer links valid after session flush.
- MultiEventRegistrationTest: cancellingA promotes onlyA FIFO, B serialized snapshot unchanged; re-registerA gets new token/end-of-Aqueue, oldA token remains cancelled and B link remains confirmed.

Run MySQL suite after rebuild, Blade compile and frontend build. Targeted browser: organizer create/share, public opened separately, attendee header/link isolation, same-email across2events, independent cancellation/promotion, desktop/mobile screenshots. Separate browser-session proof via framework session reset is distinct from UI tabs sharing cookies. Phase07B approved; Phase08 QA/deployment readiness is now authorized. Preserve this21-method baseline and all assertions.

Chọn PHPUnit 12 để giảm DSL bổ sung. Chạy MySQL 8.4 với database test tách biệt. Các command cụ thể sẽ chốt sau setup; chưa có test source hoặc kết quả runtime.

| Ưu tiên | Test | Kỳ vọng / lý do |
|---|---|---|
| P0 | Tạo event hợp lệ; title rỗng/quá dài, capacity 0/âm/thập phân/quá giới hạn, start quá khứ | Bảo đảm input nền tảng và redirect detail. |
| P0 | Registration còn ghế/hết ghế | Confirmed/waitlisted đúng; count và remaining đúng qua GET mới. |
| P0 | Trùng active email, kể cả hoa/thường/khoảng trắng | Chỉ một active, không cấp token cũ. |
| P0 | Waitlist 3 người, đọc position; hủy người giữa | Position 1,2,3 rồi 1,2; dữ liệu tính hiện tại. |
| P0 | Hủy confirmed có/không waitlist | Cancelled và promote đúng một người FIFO hoặc tăng remaining. |
| P0 | Hủy waitlisted | Không promote; confirmed count không thay đổi. |
| P0 | Hủy lặp với nhiều waitlisted | Không promote lần thứ hai. |
| P0 | Hai requests cạnh tranh ghế cuối trên MySQL | Exactly 1 confirmed, 1 waitlisted; không overbook. |
| P0 | Inject exception giữa cancel và promotion | Cả hai rollback, không trạng thái một nửa. |
| P1 | Token giả/sai định dạng/token của record khác | 404 hoặc chỉ tác động record sở hữu token, không lookup bằng email. |
| P1 | Đăng ký/hủy tại now == starts_at và sau đó | Active mutation bị chặn; repeated cancelled vẫn no-op. Freeze clock. |
| P1 | Đăng ký lại sau hủy | Record/token mới, cuối hàng; token cũ không tác động record mới. |
| P1 | Race hai cancel cùng record; cancel hai confirmed; cancel + register | Idempotence, đúng FIFO, count ổn định sau cả hai commit. |
| P1 | DB constraints trực tiếp | Unique active, nhiều cancelled cùng email được phép; invalid status/cancelled_at/capacity và orphan FK bị reject. |
| P1 | Public privacy, XSS, mass assignment | Không email/hash/token trong HTML; name/title được escape; client status bị bỏ qua. |
| P1 | CSRF, rate limit, no-store/no-referrer, logs | 419 thiếu CSRF khi bật middleware thật; 429 vượt ngưỡng; token không vào logs; GET không mutation. |
| P1 | Double submit và stale UI capacity | Duplicate có lỗi phù hợp; status dựa server lúc submit. |
| P2 | Nhiều event song song, query count và large list | Khóa event không khóa toàn bảng; không N+1, position global đúng. |
| P2 | Tinh chỉnh accessibility/copy fallback tự động | Giảm regression UX nếu còn budget; manual accessibility cơ bản vẫn cần. |

P0 bắt buộc cho correctness. P1 bảo vệ quyền hủy, privacy và biên thời gian; các kiểm tra bảo mật thiết yếu vẫn là acceptance, không được bỏ rồi tuyên bố hoàn tất. P2 thêm chiều sâu nếu còn thời gian, không chạy theo coverage percentage.

## Cách chứng minh MySQL race

- DB test riêng, fixture committed trước khi khởi động workers; không dùng transaction test bao ngoài khiến worker không thấy fixture.
- Hai PHP processes hoặc connections độc lập. Dùng barrier có timeout để worker 1 giữ event lock và worker 2 thử mutation; nhả worker 1 sau khi xác nhận worker 2 bắt đầu. Không dùng sleep đơn thuần làm bằng chứng concurrency.
- Assert worker 2 chưa hoàn tất khi lock được giữ, sau release kiểm exit codes, persisted statuses/counts/ids. Race cuối ghế: capacity=1, 2 email khác; assert exactly one confirmed + one waitlisted.
- Race cancel: fixture capacity=2, confirmed A/B và waitlist C/D/E; hai hủy đồng thời phải promote C/D, E vẫn chờ. Cùng một cancel lặp chỉ promote một.
- Cancel + register: fixture full và có waitlist; cancel phải promote head; đăng ký mới ở cuối hàng. Hai thứ tự lấy khóa đều giữ invariant.
- Fault injection qua callback/test seam tối thiểu hoặc DB failure có kiểm soát ngay sau cancel update, trước promotion; re-query bằng connection mới sau exception chứng minh rollback.
- Ghi MySQL version, isolation, commands, số process, timeout, output và kết quả. Cleanup workers và fixtures kể cả fail. Không tạo concurrency PASS từ sequential calls hoặc SQLite.

## Manual / build / clean install

Fresh Docker volumes riêng cho kiểm thử: startup một lệnh, healthcheck, seed available/full/past và confirmed/waitlisted/cancelled; restart giữ dữ liệu và key, không duplicate seed. Không xóa volumes dữ liệu sẵn có để test.

E2E hai browser sessions: tạo event -> copy public link -> register -> lưu private link -> full -> waitlist -> confirmed cancel -> reload private waiting link thấy promoted -> cancelled không còn nút hủy. Kiểm duplicate, invalid token, closed và validation modal. Không gửi mail.

Desktop khoảng 1440px và mobile 390px; keyboard modal focus/Escape, errors, clipboard fallback, không overflow. Build frontend, PHP formatting và test suites; clean installation cần kiểm thật, không chỉ đọc Compose. Mỗi bằng chứng ghi command, thời điểm, outcome trong PROGRESS; hiện chưa thực hiện.


## Phase07B deployment regression

DeploymentUrlTest has3methods: canonical HTTPS public links despite internal Host/forwarded headers; canonical HTTPS private management link with private response header; accepted forwarded HTTPS/client-IP only from configured peer, while forwarded Host is ignored. Use an absolute request URI in the proxy test so the test client does not replace its host with localhost. Total24methods;21baseline methods/assertions retained. Developer24/189 had1new-test host-fixture failure (6.594s); absolute-URI fixture correction retained assertions. Developer copied-test24/191PASS6.712s; final main rebuilt-image24/191PASS6.698s, isolated24/191PASS6.691s/HTTP200; image/source/persistence checksPASS. Initial provider-construction errors fixed without weakening assertions. Actual NAS proxy/session/CSRF/log validation remains separate.

## Current Phase08 acceptance checklist

- Run24MySQL methods, no failures/errors/skips; preserve original21baseline assertions (original17 included). Existing concurrency uses independent workers and actual lock-timeout evidence, rollback checks remain intact.
- Rebuild/copy only as explicitly recorded; a copied test is not proof of a newly rebuilt immutable image. Check running image ID and source/lock fingerprint after final build.
- Use two genuinely separate browser sessions (e.g. IAB organizer and Chrome Incognito attendee), not two tabs sharing cookies. Verify create/public link/no Organizer nav, A/B confirmed C/Dwaitlisted, cancel/FIFO/repeated cancel/reload, same-email multiple events and link/session independence.
- At320/390/768/1024/1440 check all5page variants plus2modals (35cases), long title/name and empty states. Keep old30-case JSON marked historical. Verify labels/errors/status text, focus rings, Tab/ShiftTab trap, Escape/focus return and modal scrolling.
- Clipboard: API success + denial + absence; native denial/manual selection and Ctrl+C must be distinguished from4passing production-controller tests. Do not claim Copied before success.
- Network delay: actual create/register/cancel pending buttons, repeated clicks, modal dismissal and validation recovery; inspect persisted counts for duplicates. Do not retry a mutation with unknown outcome.
- Rerun XSS/public privacy/CSRF/rate-limit/invalid-token/private-header tests; scan runtime logs safely and verify debug false/no published MySQL port/no committed env secrets.
- Fresh install uses unique project/volumes and unused configurable QA port (default18081). Do not delete retained18080/18081 or Seats volumes. Reuse retained fresh project's app rebuild/retest for test/view-only corrections; record which initialization preceded those corrections.
- NAS: configure exact trusted peer and overwritten forwarded headers, canonical external HTTPS links/forms/redirects/assets, Secure session cookie, valid POST and missing-CSRF419, private404/no-store/no-referrer, proxy log privacy, image consistency and persistence.
- Organizer access risk and proposed gate include POST/events; no gate/auth without approval. Stop at Phase08, require APPROVED — START PHASE 09 FINALIZATION. Actual total time unconfirmed;180minute project budget, Part1 separate.

## Approved minimal Organizer protection - current34-method suite

Preserve all24existing methods/assertions. OrganizerProtectionTest adds10methods: unauthenticated Organizer GET routes; direct unauthenticated POST/events before CSRF/no write; invalid creds; valid GET/create POST/detail; missing/unreadable/malformed/plaintext config fail closed while public works; reject HTTP/untrusted forwarded HTTPS; public registration/token cancellation without Basic; reviewer mode; Basic cannot bypass CSRF; failed auth limiter/public unaffected.

Use synthetic hash file in temp directory, explicit HTTPS request URI and explicit provider boot where needed. PHPUnit forces reviewer mode for baseline, each protection test enables config. Actual Apache header forwarding, real proxy TLS/client-IP, production hash mount, interactive Basic challenge/session/CSRF/logging remain smoke checks beyond HTTP feature tests. Initial34run1failure401vs419; bootstrap anchor corrected before StartSession, assertion retained. Developer copied-bootstrap34tests250assertionsPASS7.493s; final immutable-image rebuild remains pending.

## Latest approved Organizer action placement

Approved UI placement: minimal navbar; Create event on listing and Organizer Detail action card, absent on attendee detail. Existing JourneySeparationTest assertSee(Create event) remains unchanged. Historical rebuilt34/246FAIL7.246s corrected by approved placement. Developer final rebuilt-image34/250PASS8.127s; existing assertions retained.
