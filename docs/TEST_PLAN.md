# Test plan — PHPUnit, chưa chạy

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
