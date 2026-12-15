## Phase09 status note

Approved implemented schema; MySQL8.4constraints verified in Developer suites. Phase09 makes no schema/model/service changes. See FINAL_ACCEPTANCE.md for current evidence and deployment limitations.

# Database và Eloquent — chờ duyệt

MySQL 8.4 LTS, InnoDB; utf8mb4 cho văn bản. Hai bảng nghiệp vụ; không users/waitlists. Hạ tầng session/cache/file rate-limit không phải bảng nghiệp vụ. Không lưu seats_left hoặc waitlist_position.

## Schema

| events column | MySQL type / length | Nullable | Default | Constraint / ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | No | auto increment | PK |
| title | VARCHAR(255) | No | none | Trim; không blank ở Form Request |
| starts_at | DATETIME(6) | No | none | UTC; index (starts_at,id) |
| capacity | INT UNSIGNED | No | none | CHECK capacity BETWEEN 1 AND 10000 |
| created_at | DATETIME(6) | No | none | Eloquent ghi UTC |
| updated_at | DATETIME(6) | No | none | Eloquent ghi UTC |

| registrations column | MySQL type / length | Nullable | Default | Constraint / ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | No | auto increment | PK; FIFO key |
| event_id | BIGINT UNSIGNED | No | none | FK events.id, ON DELETE RESTRICT, ON UPDATE RESTRICT |
| name | VARCHAR(120) | No | none | Trim, không blank |
| email | VARCHAR(254), ascii_bin | No | none | Email đã trim/lowercase; không public |
| status | VARCHAR(16), ascii_bin | No | none | CHECK IN ('confirmed','waitlisted','cancelled') |
| cancel_token_hash | CHAR(64), ascii_bin | No | none | UNIQUE; SHA-256 hex |
| active_email | VARCHAR(254), ascii_bin | Yes | GENERATED STORED | CASE WHEN status IN ('confirmed','waitlisted') THEN email ELSE NULL END |
| cancelled_at | DATETIME(6) | Yes | NULL | CHECK nhất quán status |
| created_at | DATETIME(6) | No | none | UTC |
| updated_at | DATETIME(6) | No | none | UTC |

CHECK cancellation: `(status = 'cancelled' AND cancelled_at IS NOT NULL) OR (status IN ('confirmed','waitlisted') AND cancelled_at IS NULL)`.

Unique `(event_id, active_email)` chặn trùng active ở DB nhưng cho nhiều lịch sử cancelled nhờ MySQL cho nhiều NULL. active_email là cột generated phục vụ constraint, không phải business state được cập nhật bằng application. Không unique (event_id,email) vì sẽ chặn đăng ký lại. Không unique (event_id,email,status) vì sẽ chặn lần hủy thứ hai.

Indexes: PK mỗi bảng; events `(starts_at,id)` phục vụ ordering; registrations unique token hash, unique active email, `(event_id,status,id)` phục vụ confirmed count, FIFO và position. Composite index có event_id đầu cũng phục vụ FK. Không tạo index email đơn lẻ hoặc index thừa trước khi có nhu cầu.

Cross-row invariant confirmed <= capacity không thể bảo đảm bằng CHECK thông thường. Event lock là ràng buộc ứng dụng bắt buộc; mọi writer phải qua service. Không có sửa capacity trong MVP. FK RESTRICT tránh mất lịch sử do xóa event ngoài luồng.

## Lifecycle và identity

```mermaid
stateDiagram-v2
    [*] --> confirmed: Có chỗ
    [*] --> waitlisted: Hết chỗ
    waitlisted --> confirmed: Promotion FIFO
    confirmed --> cancelled: Hủy trước giờ bắt đầu
    waitlisted --> cancelled: Hủy trước giờ bắt đầu
    cancelled --> [*]
```

Đăng ký lại tạo record mới; record cancelled và token cũ chỉ xem/hủy lặp record cũ, không tác động record mới. Position = COUNT(waitlisted của event với id < current.id)+1. Không trả position cho confirmed/cancelled. Promotion không đổi id nên FIFO của các người còn chờ được giữ.

Token: random_bytes(32), encode hex 64 ký tự; raw có 256-bit entropy. Lưu hash('sha256', raw), unique index lookup; raw chỉ ở URL redirect và management page tương ứng. Không thể dựng lại raw từ DB. Không dùng password hashing chậm cho token ngẫu nhiên cần lookup. Token collision nếu unique lỗi phải rollback và retry tạo token, không trả token chưa commit.

Tất cả datetime UTC, app và DB session UTC; nhập Asia/Ho_Chi_Minh chuyển UTC trước khi lưu; convert khi render và hiển thị nhãn. Không dựa timezone host Windows. ID không cần liên tục; rollback có thể bỏ số, không ảnh hưởng FIFO.

```mermaid
erDiagram
    EVENTS ||--o{ REGISTRATIONS : has
    EVENTS {
        bigint id PK
        varchar title
        datetime starts_at
        int capacity
        datetime created_at
        datetime updated_at
    }
    REGISTRATIONS {
        bigint id PK
        bigint event_id FK
        varchar name
        varchar email
        varchar status
        char cancel_token_hash UK
        varchar active_email "generated; composite unique with event_id"
        datetime cancelled_at
        datetime created_at
        datetime updated_at
    }
```

## Eloquent

| Model | Relationships | Casts | Assignment và output |
|---|---|---|---|
| Event | registrations(): HasMany; confirmedRegistrations(): HasMany where status=confirmed; waitlistedRegistrations(): HasMany where status=waitlisted orderBy(id) | starts_at immutable_datetime; capacity integer | fillable title, starts_at, capacity; controller dùng validated DTO/array rõ ràng |
| Registration | event(): BelongsTo | status: RegistrationStatus backed enum; cancelled_at immutable_datetime | fillable name,email; service gán riêng event_id,status,hash,cancelled_at; hidden email,active_email,cancel_token_hash |

Enum PHP string backed với Confirmed/Waitlisted/Cancelled, không MySQL ENUM để dễ thay đổi constraint. Scopes confirmed(), waitlisted(), active() nếu giúp service đọc rõ; Event upcoming() cho truy vấn thực sự cần, không thêm API vô dụng. Không accessor remainingSeats tự query gây N+1: dùng withCount(confirmedRegistrations, waitlistedRegistrations) và phép trừ trong view/view data.

Listing paginate 12 + withCount, thứ tự starts_at,id xác định. Detail count và lists đọc trong một read transaction snapshot để số liệu không lệch giữa queries; chỉ select id,event_id,name,status khi công khai. Hai danh sách có thể paginate độc lập; position global theo số thứ tự toàn bộ hàng. Manage eager-load event và query position/count rõ ràng. hidden không đủ bảo vệ view: tuyệt đối không serialize model toàn bộ vào HTML/Alpine.

Mutation: lấy event lock trước bất kỳ snapshot read nghiệp vụ; đọc registration/duplicate/FIFO bằng locking reads khi thích hợp để thấy trạng thái committed mới nhất. Không reuse relation đã cache từ route binding. Count confirmed sau event lock trong transaction mới, không tạo snapshot trước khi đợi khóa. Xem quy tắc cụ thể trong TECHNICAL_DESIGN.md.
