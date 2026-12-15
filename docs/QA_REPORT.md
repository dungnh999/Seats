# Phase08 — QA report (15/12/2026)

Status: **IN_PROGRESS**. Finalization is not authorized. Evidence labels distinguish AI browser/Node execution, Developer Docker execution, static review and NOT RUN.

## Environment and automated evidence

Developer baseline confirmed PHP8.4.28/Laravel13.46.0/MySQL8.4.13/PHPUnit12.5.48, REPEATABLE-READ. Latest accepted pre-QA suite17tests/126assertions PASS6.398s/50.50MB; previous build/Blade PASS. No existing test or assertion removed.

AI Phase08 executed `node --test tests/ui-behavior.test.mjs`:4PASS,0FAIL,0SKIP (212.6565ms). These execute production Alpine controllers with controlled clipboard/DOM stubs, not a real permission dialog. Scenarios: success only after resolved clipboard promise; denied permission; unavailable API; manual focus/select fallback; no false copied message; repeated submit prevented, close blocked while submitting and new controller ready after validation.

AI Docker attempts `up --build -d app`, view:cache and docker/test.sh still denied by Engine permissions. Developer was asked to execute them and isolated clean-install helper. Outcomes pending; no PASS inferred from script source.

## Requirements traceability

Original requirements are traced through approved REQUIREMENTS.md; no separate original assessment file is supplied for independent comparison.

| Requirement | Status | Actual evidence |
|---|---|---|
| Organizer creates event | VERIFIED | AI Phase07 browser; Phase08 created event7 with long title/capacity2; server redirected to detail |
| Title/date/time/capacity | VERIFIED | Server validation and UTC conversion in Developer17test suite; AI form/date rendering |
| Public details | VERIFIED | AI browser details with capacity/counts/status/date |
| Remaining seats | VERIFIED | Developer lifecycle tests and AI before/after registration views |
| Confirmed attendees | VERIFIED | Developer tests; AI A/B confirmed |
| Waitlist/positions | VERIFIED | AI C#1/D#2 in Phase08; Developer FIFO/position tests |
| Name/email registration | VERIFIED | AI posted fake attendees; private email hidden publicly |
| Automatic status | VERIFIED | Developer tests; AI stale modal claimed seat but backend returned waitlisted after capacity filled |
| Cancellation | VERIFIED baseline | Phase07 browser modal POST; Developer tests; Phase08 repeated lifecycle still in progress |
| FIFO promotion | VERIFIED baseline | Developer tests and Phase07 browser A cancellation promoted waiting attendee |
| One-command startup | PENDING clean environment | Existing-environment build passed; cannot claim clean installation from existing volumes |
| Seed data | VERIFIED existing / PENDING fresh | Developer persistence baseline; isolated helper checks exact3events/5registrations/allstates |
| Automated tests | VERIFIED baseline / PENDING post-fix | Existing17/126 Developer PASS; new AI4Node tests PASS; post-QA fix regression requested |

## Browser results this phase

- Copy public event URL: actual clipboard contents exactly matched event URL; opened copied URL in another tab.
- Copy private management URL: actual clipboard contents exactly matched management page URL; raw token not recorded here.
- Separate tab shared the same browser session. Isolated cookie/browser context creation is not exposed by available browser API; do not call shared tabs independent contexts.
- Opened registration modal before seats filled. A/B registered in another tab; submitting stale Confirm registration for C returned waitlisted#1. D then returned#2. Server is authoritative.
- A double-click on Create event produced a redirect to event7; browser locator reported navigation while trying second click. No automatic mutation retry was performed. Exact database duplicate count verification remains pending.
- Long event title wraps. Long attendee name was clipped inside manage card (Medium, QA-01); fix added min-w-0/max-w-full/wrap-anywhere to dd. Await rebuilt-render verification.
- Network throttling/permission overrides are not supported by documented browser API. Clipboard failure paths exercised with production-controller unit tests; real browser permission-denial/manual-keyboard-copy remains a documented limitation.

## Responsive matrix

Requested widths320/390/768/1024/1440; screens Listing/Create/Detail/Manage and both dialogs. Phase07 baseline1440/390 PASS for ordinary data.

Phase08 partial run (actual measured viewport, not just requested setting):

| Width | Listing | Create | Detail long title | Registration modal | Manage long name | Cancellation modal |
|---|---|---|---|---|---|---|
|320|No page overflow|No page overflow|No page overflow|Named dialog, no overflow|QA-01 clipping|Named dialog; background QA-01|
|390|No page overflow|No page overflow|No page overflow|Named dialog, no overflow|Interrupted|Interrupted|
|768|NOT RUN|NOT RUN|NOT RUN|NOT RUN|NOT RUN|NOT RUN|
|1024|NOT RUN|NOT RUN|NOT RUN|NOT RUN|NOT RUN|NOT RUN|
|1440|Baseline only|Baseline only|Baseline only|Baseline only|Baseline only|Baseline only|

A tab received ERR_EMPTY_RESPONSE during the matrix (possibly app recreate; cause not established); browser error-page state then prevented further use of that tab. No sensitive URLs from that error are persisted here. Matrix will resume with fresh tab after build.

## Accessibility

Phase07 actual: labels, field error focus/descriptions, named native dialogs, ShiftTab focus wrap, Escape and trigger focus restoration, status text, disabled closed action, reduced-motion CSS. Phase08320: dialog title references present; normal controls readable. Modal scrolling, focus styling and full matrix post-fix still need verification. Empty attendee lists verified; empty entire event-list state remains source review, cannot delete real data to simulate it.

## Security

Developer accepted real HTTP419/404/private no-store/no-referrer and runtime log privacy, debug=false and private authorization. Existing suite covers rate limit, XSS (name/title), forged fields and token404. AI static review: dynamic text uses Blade escaping including decoded-then-escaped title; private URLs masked; no unescaped Blade output directives; no schema/service changes. Git in AI shell is not initialized/access-denied, so staged/committed-secret inspection cannot be claimed. Existing .gitignore excludes.env/vendor/node_modules/storage. Post-QA build/security regression pending.

## Clean installation

`docker/qa-clean-install.sh`: selects a unique seatsqa timestamp/PID Compose project and port18080. Before startup checks that its volumes do not exist. Runs the same `up --build -d --wait`, then fresh credentials/app-key/MySQL app+test DB/grants/migrations/seed-counts/assets/UTC checks, Blade/platform, full17tests and HTTP200. Volumes/network/image use project prefix; current seats database/secrets/storage retained. No delete/reset/prune commands; isolated resources remain available for review. Source only; execution pending Developer.

Main compose gained SEATS_PORT with unchanged default8080; APP_URL uses same port. Static `docker compose -p seatsqa-configcheck config` resolved seatsqa-configcheck_database/secrets/storage, confirming isolated volume names; this is not runtime proof.

## Bugs and fixes

| ID | Severity | Finding | Fix / verification |
|---|---|---|---|
|QA-01|Medium|Unbroken105-character attendee name clipped in Manage card at desktop and320px|dd min-width0/max-width100%/wrap-anywhere; final browser retest pending|

No Critical/High business bug found so far; incomplete checks are not a PASS. No backend/schema refactor.

## Remaining acceptance

Need final post-fix rebuild/17tests, completed responsive/accessibility matrix, exact duplicate-event/count evidence and clean-install output. Loading uses direct controller test plus browser double-click attempt; delayed HTTP/button-state behavior remains unverified without network control. Phase08 not READY until mandatory gaps are resolved or accurately accepted as tool limitations where allowed.

Total actual assessment duration remains unconfirmed. No Final MVP or Phase09 work.
