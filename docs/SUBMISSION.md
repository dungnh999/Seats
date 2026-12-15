> Event editing was subsequently authorized; this historical submission draft needs Developer review against the current [progress](PROGRESS.md) before use.

# Submission draft - Seats

**Status: hold for CheckpointC approval.** Authenticated production acceptance, remaining evidence and time confirmation are pending; do not describe the package as fully production-verified.

- Assessment: MOVIQ CONNECT Fullstack Developer Assessment.
- Repository: https://github.com/dungnh999/Seats
- Live demo: https://seats.dungnh.dev
- Entry point: [README.md](../README.md).
- Screenshots: [UI_SCREENSHOTS.md](UI_SCREENSHOTS.md).
- Test evidence: Developer-reported rebuilt image, 45 tests, 404 assertions PASS in 8.874s,MySQL8.4.13/REPEATABLE-READ; AI4JS testsPASS.
- Technical design/schema: [TECHNICAL_DESIGN.md](TECHNICAL_DESIGN.md),[DATABASE_DESIGN.md](DATABASE_DESIGN.md).
- AI usage: [AI_USAGE.md](AI_USAGE.md),3verified technical cases with historical record.
- Final acceptance/limitations: [FINAL_ACCEPTANCE.md](FINAL_ACCEPTANCE.md).
- Organizer demo credentials: provide through a separate private channel after production gate works; none included here.
- Actual development time: awaiting Developer confirmation; Part1 separate.
- Part1 answers: not authored without actual questions and Developer input.

## Reviewer instructions

Clone the repository and run docker compose up --build; open http://localhost:8080. Reviewer mode requires no mandatory Organizer credentials. Run docker compose exec -T app sh docker/test.sh for the MySQL suite. Keep user data out of seats_test. Deployment mode enables HTTPS-only Organizer session authentication and uses an external password-hash file; public attendees need no Organizer credentials.

No email delivery/accounts/payment/dashboard. Event-first transactions protect capacity and FIFO promotion; positions/remaining seats are calculated. Private links are bearer credentials with no recovery, email is unverified, and one shared Organizer credential has no per-event ownership. See README for all assumptions and verification limits.

## Before sending

1. Verify authenticated HTTPS login/logout, proxy configuration, production workflows and log privacy; provide credentials privately.
2. Confirm image/source and development time, complete or explicitly review outstanding browser/session limitations.
3. Review git diff --check,git diff --stat and git status. Ensure only source/tests/lockfiles/Docker/docs/non-sensitive screenshots are included. Do not add.env,.seats-bootstrap,credentials or logs.
4. Commit/push reviewed final documents/evidence and verify repository access for the reviewer; do not rewrite history or silently publish a private repository.
5. After Developer CheckpointC approval, send repository/demo URLs and this documentation through the intended submission channel. No message has been sent by the AI.
