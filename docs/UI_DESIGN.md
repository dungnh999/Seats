## Event editing enhancement

Organizer detail có Edit event khi event chưa bắt đầu; attendee detail không có action. Form dùng chung trường và style create, hiện current capacity/confirmed/waitlist và preview promotion theo capacity; preview có thể cũ, server kiểm tra lại. Validation hiện trên form, thành công trở về organizer detail với thông báo.

## Phase09 status note

Current approved UI: minimal Organizer navbar, Create event on listing/detail action card; attendee layout has no Organizer navigation. Current source shows private link only on authorized management page; final screenshots exclude that token field. Phase09 added no UI behavior changes.35normal-data responsive checks and9actual final captures are indexed in UI_SCREENSHOTS.md; historical mocks/screenshots are not production proof.

# UI và user flow

## Current approved journey separation —07B

Giữ nguyên visual design. `layouts.organizer` chứa navbar Events/Create; `layouts.attendee` chỉ có Seats brand trung tính và Event registration, không root/Organizer links. Cả hai kế thừa common shell, dùng chung CSS/components.

Organizer listing cards mở `/organizer/events/{event}`. Tạo event redirect tới trang này; view có Back to events, snapshot/counts/lists, public copy link và Preview public registration page. Không registration modal/action trên organizer view. Public attendee `/events/{event}` giữ modal đăng ký nhưng bỏ Back to events/Organizer navbar. Manage dùng attendee layout và Back to event public.

Private management guidance: mỗi event có link khác nhau dù email giống nhau; lưu cùng tên event để xem trạng thái/hủy. Không đưa private links lên public/organizer lists. Layout không xác thực quyền Organizer; limitation được ghi tại organizer view/README.

Scope hiện hành5page routes,2modals; Organizer/Public detail reuse template `events.show` với explicit server-side context. Các mô tả header chung phía dưới là baseline trước07B.

```mermaid
flowchart TD
    L["Organizer listing"] --> C["Create event"]
    C --> O["Organizer detail"]
    L --> O
    O -->|"Copy public link / preview"| P["Public event detail"]
    P --> R["Registration modal"]
    R --> M["Private management per event"]
    M --> X["Cancellation modal"]
    M --> P
```

Đề xuất 4 screens + 2 modals, không dashboard/sidebar. UI English. Light: indigo #4F46E5, background #F8FAFC, surface #FFFFFF, text #0F172A/#64748B, border #E2E8F0, success #16A34A, warning #D97706, danger #DC2626; rounded-lg, system font, SVG inline. Assets phục vụ cùng origin.

Header: Seats (về /), Events, Create event. Container max-width khoảng 1120px, spacing 8/16/24/32; mobile 16px, desktop 24px; focus ring rõ, label gắn input, lỗi có text và aria-describedby, không chỉ dựa màu.

| Screen | Layout / dữ liệu | States và hành động |
|---|---|---|
| SCR-01 `/` | Events + Create event; cards title, date có timezone, capacity, remaining, badge, View details. Pagination đơn giản nếu nhiều event. | Empty với Create your first event; Available; Full; Registration closed ưu tiên khi đã bắt đầu. |
| SCR-02 `/events/create` | Form một cột max-width 640px: title, date, time, capacity; helper timezone; Cancel, Create event. | Preserve input khi lỗi; lỗi từng field; disable double submit; redirect detail khi thành công. |
| SCR-03 `/events/{event}` | Title + date + Copy event link; stats capacity/confirmed/remaining/waitlist; progress; desktop danh sách trái, action card phải; mobile xếp dọc. | Reserve a seat / Join waitlist / Registration closed; lists chỉ tên, waitlist position, empty state; 404 event không tồn tại. |
| SCR-04 `/registrations/{token}` | Event info, attendee name, status card, current position nếu chờ, readonly private URL, Copy management link; Back to event. | Confirmed xanh; Waitlisted vàng; Cancelled trung tính; Save this private link; không nút hủy nếu cancelled/started. Invalid token 404 chung. |
| MOD-01 | Full name, Email address; Cancel; Confirm registration / Join waitlist. | Backend quyết status thực tế dù trang cũ; duplicate lỗi chung không cung cấp management link cũ; validation mở lại modal; success redirect management. |
| MOD-02 | Confirmed: You will release your seat; Waitlisted: You will leave the waitlist. | Keep my spot; Yes, cancel registration. POST CSRF; redirect lại management; lỗi closed hiển thị rõ. |

Modals: role dialog, aria-modal, accessible title, focus trap và trả focus về trigger, Escape/overlay đóng khi chưa submit; nút disabled và Submitting… khi đang gửi; lỗi mạng cho retry an toàn. Copy dùng Clipboard API + fallback chọn text, toast Copied hoặc chỉ dẫn copy thủ công. Không tạo màn hình success riêng. Các danh sách cần đầy đủ thứ tự; khi lớn có thể paginate độc lập và số position phải tính toàn hàng.

```mermaid
flowchart TD
    L["Events"] --> C["Create event"]
    C --> D["Event detail"]
    L --> D
    D --> R["Registration modal"]
    R --> V{"Server validation"}
    V -->|Error| R
    V -->|Success| M["Manage registration"]
    M --> X["Cancellation modal"]
    X -->|Keep spot| M
    X -->|POST cancel| S["Cancelled state"]
    M --> D
    S --> D
```

Public event URL được organizer tự chia sẻ bên ngoài ứng dụng. Không gửi email. Management page lấy status/position mới mỗi lần GET/reload; không realtime/polling. Bản này là đặc tả layout, chưa phải mockup đã render hoặc UI đã kiểm thử.

## Latest approved Organizer action placement

Approved placement update: keep Organizer navbar minimal (Seats/Events); Create event remains on listing and is placed in the Organizer Detail action card below preview. Public attendee detail does not render this action. Shared visual system and existing journey assertions retained.
