# Seats — project instructions

Checkpoint A approved by Developer on 15/12/2026: Phase 05–06 authorized. Stop at Checkpoint B; frontend requires `APPROVED — START FRONTEND IMPLEMENTATION`.

Checkpoint B approved by Developer on 15/12/2026 with runtime/security evidence. Phase 07 is authorized; complete 4 screens/2 modals, verify frontend and stop for UI review. Do not declare Final MVP or add optional features.

Phase08 Testing & QA authorized by Developer: verify approved MVP, fix only actual bugs, use isolated clean-install volumes, preserve all17 tests/assertions. Stop after QA; finalization requires `APPROVED — START FINALIZATION`.

- Assessment MOVIQ CONNECT; MVP đăng ký sự kiện giới hạn chỗ, waitlist FIFO và tự động promotion.
- Stack đề xuất chờ duyệt: PHP 8.4, Laravel 13, Blade, Alpine 3, Tailwind 4, MySQL 8.4 LTS, PHPUnit 12, Docker Compose. Không SPA, Repository Pattern hoặc bảng users nghiệp vụ.
- Code/UI/README dùng tiếng Anh; tài liệu thiết kế dùng tiếng Việt. MVC + RegistrationService; controllers mỏng, Form Requests validate, Eloquent truy vấn.
- Chỉ 4 màn hình, 2 modal; không auth, mail, payment, sửa/xóa event hoặc chức năng ngoài docs/REQUIREMENTS.md.
- Mọi mutation registration phải khóa event trước, sau đó registration, trong cùng transaction. Không nhận status từ client. Không lưu remaining seats hoặc waitlist position.
- Không expose email/token hash; token ngẫu nhiên chỉ lưu hash; cancellation POST + CSRF.
- PHPUnit nghiệp vụ; concurrency phải kiểm bằng MySQL và connection/process độc lập. Không tuyên bố SQLite chứng minh row locking.
- Không ghi đè source, không commit secrets; ghi bằng chứng thật trong docs/PROGRESS.md và docs/AI_USAGE.md.
- CHECKPOINT A: chỉ planning/design. Không initialize Laravel, install dependencies, tạo migration/model/controller/service/Blade hoặc chạy containers trước chỉ thị rõ `APPROVED — START IMPLEMENTATION`.
- CHECKPOINT B: review backend trước frontend. CHECKPOINT C: Final MVP chỉ sau kiểm chứng chức năng, clean startup, tests và README. Optional tối đa một tính năng, cần phê duyệt và còn thời gian.
