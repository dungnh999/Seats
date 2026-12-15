## Approved event editing enhancement

Organizer có thể sửa title, date, time và capacity trước khi event bắt đầu. Capacity không thấp hơn số confirmed hiện tại; tăng capacity tự promote FIFO đến khi hết chỗ hoặc waitlist. Link public/private không đổi. Form preview chỉ tham khảo; server kiểm tra lại trong transaction. Route edit/update dùng Organizer gate, CSRF; reviewer mode giữ nguyên. Không đổi schema, credentials hoặc auth architecture.

## Phase09 status note

Current status: approved MVP requirements plus 07B journey and Organizer session authentication amendments are implemented; Phase09 acceptance is in FINAL_ACCEPTANCE.md. The earlier no-auth scope excludes accounts/ownership/recovery, while the explicitly approved shared Organizer gate is implemented. Only user-provided original-requirements extract is available; no invented recruiter questions or personal answers.

# Requirements — đề xuất chờ Checkpoint A

## Approved update — Phase07B (15/12/2026)

Developer yêu cầu tách Organizer và Attendee journeys. Phần này thay thế layout/navigation/redirect assumptions cũ; business rules và schema giữ nguyên.

| Journey | Routes / behavior |
|---|---|
|Organizer|`/`, `/events/create`, `/organizer/events/{event}`; tạo thành công redirect organizer detail; có danh sách, số liệu, attendee/waitlist, share public URL và preview|
|Attendee|`/events/{event}`, `/registrations/{token}`; không Create event, Organizer navigation/actions hoặc link về organizer listing; logo header không link tới root|

Copy Event Link và Preview luôn dùng public `/events/{event}`. Hai layout dùng chung design system; hai detail variants dùng chung snapshot/projection và Blade template. Có5page routes/2modals, không module mới.

Cùng normalized email được đăng ký nhiều events độc lập. Chỉ cấm trùng active trong cùng event bằng unique(event_id,active_email). Mỗi registration có token riêng; hủy/FIFO/đăng ký lại chỉ ảnh hưởng event tương ứng. Management page yêu cầu lưu link riêng với tên từng event; link dùng xem trạng thái/hủy, không phụ thuộc session đã đăng ký.

Historical 07B limitation before the Organizer gate: không auth/ownership check; ai biết Organizer URL vẫn mở được. Navigation/layout separation không phải authorization. My Registrations theo account, email recovery và account recovery là future improvements; không email lookup khi chưa xác minh identity.

## Nguồn và phạm vi

Nguồn: file đính kèm `Pasted text(20261215-063542).txt`, đọc đầy đủ 862 dòng ngày 15/12/2026. Chưa có nguyên văn assessment riêng hoặc câu hỏi Part 1 để đối chiếu độc lập.

Yêu cầu gốc theo file: tạo event (title, datetime, capacity); trang event có thông tin, chỗ còn lại, confirmed, waitlist; đăng ký bằng tên/email; tự xếp confirmed/waitlisted; xem vị trí chờ; tự hủy và tự promotion người đầu hàng.

Phạm vi bổ sung được yêu cầu trong bản brief: listing, private management link, copy links, responsive, validation, constraints, transactions, tests, seed, Docker và tài liệu. Đây không được coi là chức năng gốc đã đối chiếu nhà tuyển dụng.

Không làm: login/accounts/auth/roles, dashboard, email/OTP/invitations/notifications, payment/check-in, event editing/deletion, search/filter/analytics, WebSocket, đa ngôn ngữ, microservices. Không cần xác nhận tham dự qua email. Confirmed là được cấp chỗ.

## Business rules và acceptance criteria

| ID | Loại | Quy tắc / bằng chứng nghiệm thu cần có |
|---|---|---|
| BR-01 | Gốc + validation | Capacity integer 1..10000; title 1..255; start tương lai. Giới hạn 10000 là đề xuất. |
| BR-02 | Gốc | confirmed <= capacity, kể cả nhiều request đồng thời. |
| BR-03 | Gốc | Còn chỗ thì confirmed, dữ liệu reload vẫn đúng. |
| BR-04 | Gốc | Hết chỗ thì waitlisted, hiển thị vị trí. |
| BR-05 | Giả định | FIFO theo id tăng dần; id được tạo khi đã khóa event. Không dùng timestamp đơn lẻ. |
| BR-06 | Gốc | Hủy confirmed tự promote đúng một người đầu waitlist trong cùng transaction. |
| BR-07 | Giả định | Hủy waitlisted chỉ bỏ người đó, không promote người khác. |
| BR-08 | Giả định + kỹ thuật | Một email chuẩn hóa chỉ có một active registration/event. DB unique bảo vệ. |
| BR-09 | Giả định cần duyệt | Cho đăng ký lại bằng record mới, token mới, id mới và đứng cuối hàng; giữ lịch sử đã hủy. |
| BR-10 | Giả định cần duyệt | now >= starts_at: chặn đăng ký và hủy active; vẫn xem trang và repeated cancel không thay đổi gì. |
| BR-11 | Kỹ thuật | Chỉ holder private token hợp lệ mới quản lý/hủy được registration tương ứng. |
| BR-12 | Kỹ thuật | MySQL transactions + event lock serialize registrations cùng event. |
| BR-13 | Kỹ thuật | Cancel và promotion cùng commit hoặc cùng rollback. |
| BR-14 | Kỹ thuật | Hủy lại trả cancelled, không promotion lần nữa. |
| BR-15 | Gốc + kỹ thuật | Position = số waitlisted có id nhỏ hơn + 1, tính lại khi đọc. |
| BR-16 | Kỹ thuật | remaining = capacity - confirmed count; invariant âm là lỗi cần điều tra. |
| BR-17 | Kỹ thuật | Server tự quyết status/capacity, bỏ qua status do client gửi. |

Email: trim, lowercase toàn chuỗi (quy ước MVP), giới hạn 254, chỉ email ASCII, không gộp dấu chấm hoặc plus aliases. Tên công khai; email không xác thực nên có thể bị người khác dùng để giữ đăng ký trước. Token là bearer credential; mất link chưa khôi phục được. Cần duyệt giới hạn này.

Timezone đề xuất: nhập/hiển thị Asia/Ho_Chi_Minh có nhãn UTC+7, lưu UTC. Không browser timezone tự động. Mốc đóng xét thời gian server sau khi lấy khóa event, là thời điểm quyết định nghiệp vụ.

## Final acceptance

4 screens/2 modals hoạt động desktop/mobile; không public email/token; tất cả BR có test phù hợp; MySQL race test có bằng chứng; seed có available/full/past và đủ trạng thái; fresh `docker compose up --build` chạy được; không seed đè dữ liệu; build assets thành công; README English và ANSWERS.md dựa trên câu hỏi/input thật; ghi actual time và AI usage thật. Chưa đạt bất kỳ mục nào chỉ nhờ tài liệu này.
