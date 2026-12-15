# KHADRA execution checkpoint

## Current phase

P2 commerce foundation, with open P0 and P1 release verification. The platform has no defensible overall completion percentage until requirements are traced and weighted. Production release has not been verified.

## Completed

- AUTH-RESET-LINK is IMPLEMENTED. The password reset notification now targets the existing React form. A Laravel notification regression test confirms the path and query parameters.
- ORG-INVITE-LINK is IMPLEMENTED. The existing email fragment opens a bilingual acceptance page. React navigation state carries the token through sign-in and MFA. The existing organization endpoint checks the recipient and accepts the invitation on explicit submission. Browser execution against the API remains pending.
- Reproduced the prior workforce failure set on the current code. All 53 attendance, shift, and compensation tests passed.
- Private media scanning is IMPLEMENTED. A scheduled command scans local private files with ClamAV and only activates files with an affirmative clean response and matching checksum. Unavailable and inconclusive scans keep files pending for retry. Flagged files and integrity failures remain quarantined. Execution with a real ClamAV installation remains pending.
- Attendance date validation and UTC handling are IMPLEMENTED. Check-in uses the shift's local date, defaulting to Amman when there is no shift. An ongoing overnight schedule may keep the previous work date. Offset-bearing schedule input is normalized to UTC. Attendance approval, rejection, and permission denial have new API tests.
- Attendance mutations are recorded transactionally in the shared audit log. Rejection requires a reason at the API. Precise coordinates are excluded from responses.
- The bilingual admin attendance page supports organization and employee selection, status filtering, check-in, checkout, approval, and rejection. Component tests exercise permissions and rejection. A browser session against the real API remains open.
- Added a provisional 263-item requirements register and a GitHub Actions workflow for PHP, MySQL 8.4, and React. CI has not run remotely.
- Added Teams create, list and membership lifecycle endpoints and Work Log draft, submission, approval and rejection endpoints. Integration tests exercised both lifecycles and denied cross-organization records.
- Added bilingual Teams and Work Logs administration pages. Team creation lists active departments for the selected organization. Team members can be added or ended. Work logs can be drafted, edited, submitted, approved, or rejected. Existing work log relations are preserved when a draft edit omits them. Optional team, branch, and attendance selectors are still open.
- Verified invitation navigation through login, MFA, and explicit acceptance in a React integration test with substituted authentication and API responses.
- Split admin routes into on-demand chunks and added a localized error boundary. The initial minified JavaScript fell from 1,114.46 kB to 633.19 kB. This is a build size comparison.
- Added Nginx and systemd deployment templates and deployment, rollback, and recovery instructions. Templates have not run on a staging host.
- Added catalog categories, products, variants, a publication API, and a bilingual public catalog. Added organization-owned warehouses and balances, replay-safe adjustments, stock movement history, transactional holds, and scheduled expiration.
- Applied the commerce migration only to `khadra_testing` after verifying the resolved database name on the running connection. It remains pending on the application database.
- Added approved organization seller listings, public offers, customer-scoped cart and order history, pending checkout, and cancellation. The frontend includes seller listings and offers, cart, order details, and order history in both languages.
- Checkout snapshots quoted prices, rolls back all lines if stock is insufficient, and uses one order per customer request key. Cancellation releases reservations.
- Implemented local/test sandbox capture with retryable attempts, signed callbacks, amount and currency checks, and atomic stock consumption. Live provider integration and individual seller inventory remain open.
- Implemented seller-scoped fulfillment. Customers can save delivery details after sandbox capture, view each seller's tracking details, and confirm receipt. The destination is encrypted and cannot be edited after first dispatch.
- Implemented delivered-line return requests, seller review, refund quantity and payment caps, and optional restocking of inspected items. Refunds use the internal sandbox capture only.
- Implemented sandbox seller settlement after the recorded return window. Finance reconciles original charges, refunds and commission before recording one settlement per shipment. Seller and finance pages display the records.
- Implemented atomic double-entry postings for sandbox captures, refunds and settlements, finance review by order, and a reconciliation and backfill command.

## Files changed

- `backend/app/Modules/Identity/Notifications/ResetAccountPassword.php`
- `backend/tests/Unit/AccountNotificationLinksTest.php`
- `frontend/src/routes/AppRouter.jsx`
- `frontend/src/components/auth/GuestRoute.jsx`
- `frontend/src/components/organizations/OrganizationInvitationForm.jsx`
- `frontend/src/pages/auth/LoginPage.jsx`
- `frontend/src/pages/auth/TwoFactorPage.jsx`
- `frontend/src/pages/organizations/AcceptInvitationPage.jsx`
- `frontend/src/utils/organizationInvitation.js`
- `frontend/src/tests/organizationInvitation.test.js`
- Execution status, execution log, and development roadmap in `docs/`.
- `backend/app/Console/Commands/ScanPrivateMedia.php`, `backend/app/Shared/Services/Media/PrivateMediaScanner.php`, `backend/config/media.php`, `backend/.env.example`, `backend/routes/console.php`, and `backend/tests/Feature/Identity/PrivateMediaScanTest.php`.
- `backend/config/app.php`, attendance and schedule controllers and services, and attendance API and service tests.
- `frontend/src/pages/admin/AdminAttendancePage.jsx`, `frontend/src/services/adminAttendanceService.js`, `frontend/src/layouts/DashboardLayout.jsx`, and `frontend/src/tests/adminAttendance.test.jsx`.
- `.github/workflows/verification.yml`, security plan, deployment guide, decision log, master requirements register, and traceability matrix.
- `backend/routes/api.php`, `backend/routes/admin-workforce-teams.php`, `backend/routes/admin-workforce-work-logs.php`, `AdminTeamController`, `AdminWorkLogController`, `AdminTeamService`, `AdminWorkLogService`, `WorkLog`, and two workforce API test classes.
- API reference, workflows, database ERD and dictionary, testing strategy, readiness, and changelog in `docs/`.
- `frontend/src/App.jsx`, `frontend/src/components/common/RouteErrorBoundary.jsx`, `frontend/src/tests/invitationJourney.test.jsx`, lazy routes in the router, `infrastructure/nginx/`, and `infrastructure/systemd/`.
- `frontend/src/pages/admin/AdminWorkforcePage.jsx`, `frontend/src/services/adminWorkforceService.js`, `frontend/src/tests/adminWorkforce.test.jsx`, workforce navigation, team department endpoint, write throttle keys, and draft association persistence.
- `backend/database/migrations/2026_11_29_120000_create_catalog_and_inventory_foundation.php`, Commerce and Inventory controllers and services, reservation expiry command, catalog and inventory routes, and commerce API and concurrency tests.
- `frontend/src/pages/public/CatalogPage.jsx`, the public catalog route and auth navigation link, and `frontend/src/tests/catalog.test.jsx`.
- Marketplace checkout migration, `MarketplaceController`, `MarketplaceService`, marketplace routes, workspace ULID handling, and expanded Commerce integration tests.
- `marketplaceService.js`, `ProductOffers.jsx`, `MarketplaceCartPage.jsx`, `SellerListingsPage.jsx`, customer and partner navigation, and `marketplaceCart.test.jsx`.
- Marketplace payment migration, sandbox gateway and payment service, config, payment routes, order screen simulation, and payment integration assertions.
- Shipment migration, `MarketplaceFulfillmentService`, fulfillment API routes, seller fulfillment page, customer shipping component, and workflow tests.
- Returns migration, `MarketplaceReturnService`, marketplace return routes, seller return page, customer return panel, and API and React regression tests.
- Settlement migration, `SandboxSettlementPolicy`, `MarketplaceSettlementService`, receipt policy snapshot, finance and seller routes, settlement screens and tests.

## Test evidence

- `php artisan test --filter 'Attendance|Shift|Compensation' --do-not-cache-result` passed 53 tests with 129 assertions.
- `php artisan test --do-not-cache-result` passed 253 tests with 645 assertions. The isolated `khadra_testing` connection was used. No migrations were executed.
- `npm.cmd test` passed 19 tests across four files. `npm.cmd run lint` reported one existing registration effect warning.
- `npm.cmd run build -- --outDir <temporary-directory>` succeeded. Vite reported an approximately 1.1 MB minified initial JS chunk. The existing dist directory was preserved.
- `php artisan test --filter 'PrivateMediaScan|Attendance' --do-not-cache-result` passed 28 tests with 66 assertions. Scanner tests substitute process responses. ClamAV was not installed on the execution host.
- Latest full backend run passed 266 tests with 713 assertions, including department tenant scope and preservation of draft references. The latest application DB inspection passed all 302 checks without changes.
- Latest frontend run passed 24 tests across seven files, including team creation and work log rejection with substituted API responses. The registration and bundle-size warnings remain. No browser tests against real Laravel or mail services ran.
- Dependency audits completed. `composer.bat audit --locked --no-interaction` returned no known security advisories and `npm.cmd audit --audit-level=high` found zero vulnerabilities.
- The catalog checkpoint passed 274 backend tests and 25 frontend tests. Independent PHP workers attempted to reserve the last unit against the real MariaDB test connection. One held the unit and one was denied.
- Latest full backend suite passed 275 tests with 804 assertions. The seller and checkout integration covers tenant isolation, changed prices, multi-line rollback, repeat checkout and repeat cancellation. Frontend passed 26 tests and production build, with existing lint and bundle-size warnings. The subsequent focused cart test also passed with a cancellation assertion. Laravel registered 175 API routes with no duplicate names.
- Applied the marketplace migration only on `khadra_testing`. The first attempt hit MariaDB's identifier limit on an automatically named index. Corrected it and resumed test migration without dropping any tables. The application migration remains pending.

- Latest full backend suite passed 275 tests with 839 assertions. The React suite passed 27 tests and the production build passed. Verified disabled-by-default payments, invalid and stale signatures, wrong amount and currency, conflicted event IDs, failed attempts, cancelled and expired orders, replay, and one stock deduction. Payment tables migrated only on `khadra_testing`.
- Latest full verification passed 275 Laravel tests with 862 assertions, 28 React tests, and the production build. Backend tests cover encrypted destinations, access denial for a nonparticipating seller, repeat dispatch, tracking and receipt. Frontend tests cover saving the destination. Registered 183 named API routes with no duplicates. The shipment migration ran only on `khadra_testing`. Lint reports the existing registration warning and an unused AdminTeamPage declaration outside this milestone.
- Latest full verification passed 275 Laravel tests with 883 assertions, 29 React tests, and the production build. Verified delivery eligibility, quantity exhaustion, seller isolation, refund replay, and refund with or without restocking. Registered 186 named API routes with no duplicates. The returns migration ran only on `khadra_testing`.
- Latest full verification passed 275 Laravel tests with 924 assertions, 30 React tests, and production build. Verified recorded policy, waiting period, pending disputes, capture mismatches, rounding, zero net on full refund, replay and seller isolation. The guarded migration invocation targeted `khadra_testing`. A separate read-only check also found the settlement migration already recorded in the local `khadra` database. Registered 189 named routes with no duplicates.

- Latest verification passed 280 Laravel tests with 948 assertions, 31 React tests and the production build. Read-only reconciliation found no persisted sandbox sources on either configured database. The guarded test migration applied the journal and a separate pending stock transfer migration. The journal migration is also recorded in local `khadra`, as verified by a read-only status check.

## Open findings and next task

Verify the scanner with real ClamAV in staging. Next implement organization-scoped procurement, purchase orders and idempotent partial receipts. Inspect recent stock transfer work and reuse stock movements for receiving. Real payouts and production accounting require provider and policy approval. Keep pre-payment delivery validation, carrier integration and individual seller inventory open.

Start from the repository root:

```powershell
rg -n "Purchase orders|Purchase requests|Goods receipts|Stock transfers" docs/MASTER_REQUIREMENTS.md
rg --files backend | rg -i "inventory|procurement|stock.transfer|warehouse"
Get-Content backend/app/Modules/Inventory/Services/StockService.php
Get-Content docs/API_DOCUMENTATION.md
Set-Location backend
php artisan test --filter "StockConcurrencyTest|CatalogInventoryTest" --do-not-cache-result
```

The prior audit searched the repository and accessible history without finding the original 60-part requirements, approved database amendment, or approved design references. Use the directive and checked-in docs as the working baseline. Preserve unresolved acceptance decisions in traceability. Live credentials and confirmed agricultural reference data are also outstanding for their respective integrations. The 263-item source register is provisional. Requirement-level implementation and test mapping is still incomplete.

Git branch `codex/khadra-completion`, baseline commit `b114298`. Existing modifications and untracked files remain in place. No staging, commits, or push performed.
