# KHADRA — Release acceptance / قبول الإصدار

MEGA59 adds automated cross-module acceptance assertions. The application is still gated from production release. No live provider credentials, payments, external AI calls, or production writes are required by this batch.

## Automated acceptance scope

Run the MEGA59 script from the WAMP project root. Evidence is written to its dated backup directory only after the checks complete.

| Journey | Evidence | Expected result |
| --- | --- | --- |
| Procurement to inventory and payable accounting | CatalogInventoryTest: procurement approval and partial receipts | Accepted stock, two posted receipts, open-to-received order, payable and reconciliation checks; aggregate procurement metrics reflect exactly those new records. |
| Seller listing to checkout, delivery, return and settlement | CatalogInventoryTest: seller offers and checkout replay | Stock reservation, sandbox payment, owner-scoped delivery and refunds, duplicate protection, settlement and ledger reconciliation; operational metrics record both orders and both refunds without retry duplication. |
| Customer support to operational report | CrossModuleAcceptanceTest | One case, scoped inbox, internal note excluded, closure and live queue reflected in reporting. |
| Subscription to AI usage | CrossModuleAcceptanceTest | Free activation, immutable entitlement snapshot, one simulated provider call, replay, quota rejection, two actual usage log rows and one subscription start. |
| Scientific knowledge to garden and completed task | CrossModuleAcceptanceTest | Verified species adoption, replay-safe plan, task completion, record counts reflected in reporting. |
| Rental, maintenance and fleet delivery | CrossModuleAcceptanceTest | Free rental returned, maintenance completed, delivery event replay-safe, all four milestones visible in aggregate reports. |
| Access controls and account boundaries | Existing backend and frontend suites | Existing authentication, permissions, 2FA, ownership, stale requests and workspace isolation stay in place. |

The reports count records and milestones, not money or unique AI requests. Financial totals continue to use dedicated finance screens. Subscription activation and all financial or AI simulations in this acceptance suite use isolated test fixtures; they do not authorize production transactions.

## Production sign-off checklist (pending)

Perform browser journeys against a separate disposable acceptance environment, using representative non-real accounts. Do not submit test transactions to the application database.

| Area | Manual acceptance / التحقق اليدوي |
| --- | --- |
| Identity and permissions | Arabic and English login, second factor, reset and verification with test mail, logout, workspace switching, forbidden access and expired sessions. |
| Customer and seller | Product search on /catalog, cart, order, sandbox capture, seller fulfillment, customer receipt, return, commission and settlement evidence. Test mobile and desktop. |
| Procurement and workforce | Test managed supplier mapping, accepted and rejected receipt quantities, quality claim, purchase payable review, project material consumption, attendance and assignments. |
| Content and scientific governance | Human reference and publication review; separately approve the large image library and image rights. No automatic publication. |
| Garden and AI | Review consent, private image upload and diagnostics, data retention and provider output with approved sandbox settings. Real AI usage and costs need explicit approval. |
| Subscriptions and services | Verify free-plan activation, renewal, accepted quotes, service delivery, project and customer acceptance. Paid activation stays closed pending payment integration. |
| Support and operations | Customer support, private replies, rental, maintenance, warranty, fleet logistics, operational reports and Arabic CSV. |
| Deployment and data | Fresh staging deployment, verified TLS and Apache boundaries, limited database user, queue and scheduler, email, storage and scanner, backup restore rehearsal, monitoring, performance and rollback rehearsal. |
| Financial and legal | Approved sandbox gateway contracts and test reconciliation, production payment/payout authorization, business accounting policy, privacy/terms and final stakeholder acceptance. |

The successful automated regression is evidence of local behavior, not a measured production readiness percentage or proof of every browser journey. Live payments, paid activation and live provider calls remain disabled or unperformed unless separately authorized.
