# KHADRA execution log

## Foundation recovery

- Rechecked the two broken email-link paths. Updated the reset notification and wired the invitation link to the existing token form, with a return path after login and MFA. The invitation API remains responsible for matching the invited email address.
- Ran the focused workforce suite against `khadra_testing`. All 53 tests passed, including the cases flagged in the historical PHPUnit cache.
- Ran the full backend suite and frontend verification. Backend 253 passed, frontend 19 passed, and the production build succeeded. Existing lint and bundle-size warnings remain. Browser acceptance is pending.

## Private media and attendance

- Added the scheduled ClamAV adapter with checksum verification, fail-closed publication, terminal quarantine for flagged files, and retry on scanner failure. The real ClamAV executable and signatures remain to be verified in staging.
- Made attendance enforce the shift's local work date, including an overnight exception, while persisting punch timestamps in UTC. New schedule input with an explicit offset is normalized to UTC. Existing schedule datetimes are interpreted as UTC, consistent with the prior app default.
- Added API coverage for attendance decisions and permission denial, then ran the scanner and attendance tests. All 28 passed with 66 assertions.
- Recorded check-in, checkout, approval, and rejection actors in the shared audit log. Required a rejection reason at the API and removed coordinates from attendance responses.
- Added the bilingual admin attendance workspace and tests for page permissions and the rejection workflow. Latest checks passed with 262 Laravel tests, 679 assertions, 21 React tests, and a successful production build.
- Registered 263 provisional feature requirements from the directive and prepared CI for Laravel on MySQL 8.4 and for the React verification suite. No CI run or production deployment was performed.

## Team membership and work logs

- Added and tested ten workforce routes for team setup and membership, work log drafts, review, and decisions. Employee, team, and attendance references are checked against their scoped parent records.
- Verified 266 backend tests and 708 assertions. Registered 155 unique versioned route names. The local database inspector again passed 302 checks.
- Added the API reference, business workflows, foundation ERD and dictionary, testing strategy, readiness checks, and changelog.

## Browser component coverage and deployment preparation

- Added a React test for the emailed invitation through login and MFA, then explicit acceptance. Authentication and backend calls were substituted. The frontend suite passed 22 tests.
- Split admin routes and added localized route recovery. Production build passed and initial JavaScript fell from 1,114.46 kB to 633.19 kB.
- Ran Composer and npm advisory checks. Neither reported known vulnerabilities. Added both commands to CI.
- Added Nginx and systemd templates and documented staging, restore, and rollback checks. Actual Linux deployment and remote CI are pending.

## Workforce screens

- Added bilingual Teams and Work Logs administration with authenticated Axios calls, paginated selectors, permission-aware actions, and form validation feedback.
- Added a scoped active-department endpoint for team creation. Draft edits preserve existing optional references when omitted.
- Separated general request throttles from mutation counters for team and work log routes. The expanded workflow test initially hit an early 429 and passed after the correction.
- The full backend suite passed 266 tests with 713 assertions. The frontend suite passed 24 tests across seven files.

## Catalog and inventory foundation

- Added bilingual categories, products, variants and public product browsing. Added permission-protected catalog publishing and organization inventory APIs.
- Added stock balance constraints, idempotent adjustments and reservation transitions, movement history, and expiration scheduling.
- Applied the additive migration to the verified `khadra_testing` connection. The application database migration remains pending.
- The two-process last-unit test held one unit and denied the other worker. Commerce verification passed 8 tests and 46 assertions within the full backend run of 274 tests and 759 assertions. The frontend passed 25 tests and its production build.

## Seller listings and pending checkout

- Added approved organization seller listings and a bilingual cart and order workflow. A pending checkout locks cart and listings, snapshots prices, and reserves all stock or rolls the transaction back. Cancellation returns inventory and replays safely.
- Found that lower-case ULIDs produced by Laravel could fail the existing workspace route check. Updated workspace resolution and route constraints to accept both forms while checking the resolved workspace's identity.
- The initial test migration failed on an overlong generated index name. Named the indexes explicitly and completed the additive migration in `khadra_testing`. No application database changes.
- Verified the complete Laravel suite at 275 tests and 804 assertions, React at 26 tests, and production build. A focused follow-up React test confirmed cancellation after replaying checkout.

## Sandbox payment and capture

- Added local and test payment simulation, HMAC-authenticated sandbox webhooks, event identity, and transactional capture with stock consumption. The application database migration remains pending.
- Verified the full Laravel suite at 275 tests and 839 assertions, React at 27 tests, and production build. This is an internal sandbox integration. Real gateway, fulfillment, refunds, and settlement are pending.

## Seller fulfillment and receipt

- Added encrypted destinations for paid orders, seller-specific order queues and manual tracking, and customer receipt confirmation.
- Verified seller isolation, address immutability after dispatch, dispatch retries, and customer tracking and receipt. Laravel passed 275 tests and 862 assertions. React passed 28 tests and the production build succeeded. The application database migration remains pending.

## Marketplace returns

- Added delivery-gated requests, seller decisions, sandbox refunds bounded by captured amounts, and separate restocking confirmation.
- Verified seller isolation, request and refund retries, cumulative purchased quantity, and refunds with and without inventory adjustments. Laravel passed 275 tests and 883 assertions. React passed 29 tests and the production build succeeded.
- The returns migration ran only on the isolated test database. Next milestone is seller settlement and reconciliation.

## Sandbox settlement

- Snapshot commission basis points and the return deadline upon delivery confirmation when the explicit sandbox policy is active.
- Added a finance-approved reconciliation against the original capture and each recorded refund, and a seller-scoped settlement statement. No payout is initiated.
- Verified policy stability, pending disputes, capture mismatch, full refunds, rounding, replay, and seller isolation. Laravel passed 275 tests with 924 assertions. React passed 30 tests and the build succeeded.

## Sandbox transaction journal

- Added double-entry posting in capture, refund and settlement transactions, a finance review page, and audit/backfill for missing entries.
- Laravel passed 280 tests and 948 assertions. React passed 31 tests and the build succeeded. The isolated test migration also applied a separately pending stock transfer migration.
