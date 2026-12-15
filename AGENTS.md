# Seats — project instructions

Checkpoint A approved by Developer on 15/12/2026: Phase 05–06 authorized. Stop at Checkpoint B; frontend requires `APPROVED — START FRONTEND IMPLEMENTATION`.

Checkpoint B approved by Developer on 15/12/2026 with runtime/security evidence. Phase 07 is authorized; complete 4 screens/2 modals, verify frontend and stop for UI review. Do not declare Final MVP or add optional features.

Phase08 Testing & QA authorized by Developer: verify approved MVP, fix only actual bugs, use isolated clean-install volumes, preserve all17 tests/assertions. Stop after QA; finalization requires `APPROVED — START FINALIZATION`.

Latest direction: Phase07B Organizer/Attendee UX separation authorized. Implement and verify only this adjustment, then stop for Developer review before resuming broad Phase08 QA. Organizer detail /organizer/events/{event}; public detail /events/{event}; create redirects to organizer, shared links stay public. Layout separation is not authorization. No schema/auth changes; preserve original17 tests, add event-isolation regression coverage.

- Assessment MOVIQ CONNECT; MVP đăng ký sự kiện giới hạn chỗ, waitlist FIFO và tự động promotion.
- Stack đề xuất chờ duyệt: PHP 8.4, Laravel 13, Blade, Alpine 3, Tailwind 4, MySQL 8.4 LTS, PHPUnit 12, Docker Compose. Không SPA, Repository Pattern hoặc bảng users nghiệp vụ.
- Code/UI/README dùng tiếng Anh; tài liệu thiết kế dùng tiếng Việt. MVC + RegistrationService; controllers mỏng, Form Requests validate, Eloquent truy vấn.
- UI scope includes5page routes after approved07B (listing/create/organizer detail/public detail/manage),2modals; detail variants share one template. Không auth, mail, payment, sửa/xóa event hoặc chức năng ngoài docs/REQUIREMENTS.md.
- Mọi mutation registration phải khóa event trước, sau đó registration, trong cùng transaction. Không nhận status từ client. Không lưu remaining seats hoặc waitlist position.
- Không expose email/token hash; token ngẫu nhiên chỉ lưu hash; cancellation POST + CSRF.
- PHPUnit nghiệp vụ; concurrency phải kiểm bằng MySQL và connection/process độc lập. Không tuyên bố SQLite chứng minh row locking.
- Không ghi đè source, không commit secrets; ghi bằng chứng thật trong docs/PROGRESS.md và docs/AI_USAGE.md.
- CHECKPOINT A: chỉ planning/design. Không initialize Laravel, install dependencies, tạo migration/model/controller/service/Blade hoặc chạy containers trước chỉ thị rõ `APPROVED — START IMPLEMENTATION`.
- CHECKPOINT B: review backend trước frontend. CHECKPOINT C: Final MVP chỉ sau kiểm chứng chức năng, clean startup, tests và README. Optional tối đa một tính năng, cần phê duyệt và còn thời gian.

Latest authorization supersedes the07B stop: Phase08 QA and deployment readiness approved. Preserve21existing tests/assertions (original17 included); run deployment regression additions. No auth/gate implementation without approval. Stop before Phase09; exact approval phrase APPROVED — START PHASE 09 FINALIZATION. Project time cap180minutes, Part1 answers separate; do not invent actual time.

Latest Phase08 approval permits a minimal configurable Organizer HTTP Basic middleware gate only. Protect listing/create GET+POST/organizer detail; public attendees stay open. Hash credential file outside Git, fail closed when enabled/misconfigured, require HTTPS, default reviewer disabled. No users/accounts/recovery or service/schema changes. Preserve all24baseline tests; add authorization coverage. Stop before Phase09.

Latest authorization: Phase09 finalization approved. Documentation, final verification and submission readiness only; no feature/refactor/recovery/Phase10. Stop at CheckpointC. Use34tests250assertionsPASS8.127s as Developer evidence, preserve limitations and obtain Developer actual time. Production is https://seats.dungnh.dev via Cloudflare Tunnel on NAS8180; do not imply DSM is in use. Do not mark FINAL MVP READY FOR SUBMISSION while blocking verification/deployment issues remain.
