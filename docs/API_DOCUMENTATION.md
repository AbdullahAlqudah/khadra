# KHADRA API

Laravel serves the SPA API under `/api/v1`. Authenticated requests use the stateful Sanctum session. The SPA initializes CSRF before mutations. Administrative workforce routes require an active account and administrative MFA, plus server-side resource permissions.

From `backend`, run `php artisan route:list --path=api/v1` to enumerate the current routes. This document covers the new workflow contracts.

## Attendance

Base path `/admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/attendance`.

| Method and path | Payload or filters | Permission |
| --- | --- | --- |
| GET base | `page`, `from`, `to`, `status`, `source` | `attendance.view` |
| GET `/{id}` | Attendance row ID | `attendance.view` |
| POST `/check-in` | `work_date` in ISO calendar format, optional source and notes | `attendance.view` and `attendance.create` |
| POST `/{id}/check-out` | Non-negative integer `break_minutes` | `attendance.view` and `attendance.update` |
| POST `/{id}/approve` | Completed pending attendance | `attendance.view` and `attendance.approve` |
| POST `/{id}/reject` | Required `reason`, at most 1,000 characters | `attendance.view` and `attendance.approve` |

Check-in uses the shift's local work date with a conditional overnight exception. Punch timestamps are UTC. Permission-protected mutations can collect optional location coordinates, which are excluded from the response. Rejection reasons are audit metadata.

## Teams

Base path `/admin/workforce/organizations/{organizationPublicId}/teams`. All operations require `teams.view`.

| Method and path | Purpose | Additional permission |
| --- | --- | --- |
| GET base | List organization teams, optionally filtering by status | — |
| GET `/departments` | List active departments in the selected organization for team creation | `teams.create` |
| POST base | Create a team inside an active organization department, with optional organization branch | `teams.create` |
| GET `/{teamPublicId}/members` | List historical memberships | — |
| POST `/{teamPublicId}/members` | Add an eligible same-organization employee with role and start date | `teams.update` |
| PATCH `/{teamPublicId}/members/{memberId}/end` | Close membership with an end date | `teams.update` |

## Work logs

Base path `/admin/workforce/organizations/{organizationPublicId}/employees/{employeePublicId}/work-logs`. All operations require `work_logs.view`.

| Method and path | Purpose | Additional permission |
| --- | --- | --- |
| GET base | List work logs with optional status and page | — |
| POST base | Create a draft with work type, timestamps, break and optional scoped team and attendance links | `work_logs.create` |
| PUT `/{workLogPublicId}` | Replace the editable fields of a draft | `work_logs.update` |
| POST `/{workLogPublicId}/submit` | Submit a completed draft for review | `work_logs.update` |
| POST `/{workLogPublicId}/decision` | Approve or reject a pending log. Rejection requires a reason. | `work_logs.approve` |

Use UTC or an explicit offset for work log timestamps. The server computes elapsed and worked minutes. On draft edits, omitted team and attendance references are retained. Send an explicit null to remove either reference. Generic project reference fields are reserved until an authorized project model is integrated. Team and work-log list responses currently wrap the Laravel paginator in `data`.

## Catalog and inventory

Public routes are `GET /catalog/categories`, `GET /catalog/products` with optional `category`, `search`, and `page`, and `GET /catalog/products/{slug}`. Product and variant names are bilingual. Product reads require a published product, active category, and at least one active variant with an active unit.

Administrators with the relevant product, category, or inventory permissions and MFA can use these endpoints:

| Method and path | Operation |
| --- | --- |
| POST `/admin/catalog/categories` | Create a category with its slug, names, and optional parent public ID |
| POST `/admin/catalog/products` | Create a draft and its variants, including SKU, bilingual names, and existing unit code |
| POST `/admin/catalog/products/{product}/publish` | Publish the product |
| GET `/admin/inventory/organizations/{organization}/balances` | List scoped warehouse and variant balances |
| POST `/admin/inventory/organizations/{organization}/warehouses` | Create a warehouse with its code and bilingual names |
| POST `/admin/inventory/organizations/{organization}/balances` | Provision or retrieve a balance by warehouse and variant public IDs |
| POST `/admin/inventory/organizations/{organization}/balances/{balance}/adjustments` | Apply signed `delta_milli` with a lowercase request key and reason. Exact replays do not create another movement. |

Inventory quantities are integer thousandths of the variant's unit. The reservation lifecycle is called by trusted application workflows. It is not exposed as a customer-facing stock endpoint.

## Marketplace offers, cart and pending orders

| Method and path | Operation |
| --- | --- |
| GET `/catalog/products/{slug}/offers` | List published in-stock seller offers with currency code, minor-unit price, and decimal places |
| GET `/marketplace/sellers/{activity}/inventory` | List stock balances and listings owned by the approved organization seller activity |
| PUT `/marketplace/sellers/{activity}/inventory/{balance}/listing` | Set currency, `unit_price_minor`, and active state for an owned balance |
| GET `/marketplace/customers/{customer}/cart` | Read the selected customer's cart |
| PUT `/marketplace/customers/{customer}/cart/{listing}` | Set whole-unit quantity and refresh the quoted price. Zero removes the line. |
| POST `/marketplace/customers/{customer}/checkout` | Supply a lowercase `request_key`. One order per customer and key is produced with a 15-minute stock hold. A replay returns its current state without a second hold. |
| GET `/marketplace/customers/{customer}/orders` | List paginated order history |
| GET `/marketplace/customers/{customer}/orders/{order}` | Read order and immutable line prices |
| POST `/marketplace/customers/{customer}/orders/{order}/cancel` | Cancel an unexpired pending order and release its stock. A repeated cancellation returns the cancelled order. |

Checkout requires accepted legal consents and one currency per order. Changed prices require a fresh cart quote. A failed reservation rolls back the entire checkout and keeps the cart. Expired pending holds are shown as expired and the stock scheduler releases them.

## Sandbox payment

The payment routes are available only in local or testing environments when `MARKETPLACE_SANDBOX_PAYMENTS=true` and a webhook secret of at least 32 characters is configured. They never charge any money.

- `POST /marketplace/customers/{customer}/orders/{order}/payments` starts or returns the current pending payment attempt. The server takes amount and currency from the order.
- `POST /marketplace/customers/{customer}/orders/{order}/payments/{attempt}/simulate` records `outcome` of `captured` or `failed` for the customer's own sandbox attempt.
- `POST /marketplace/webhooks/sandbox` accepts a JSON body with `event_id`, `attempt`, `amount_minor`, `currency`, and `outcome`. Pass the Unix timestamp in `X-Khadra-Timestamp` and the lowercase hex HMAC-SHA256 of `timestamp.rawBody` in `X-Khadra-Signature`. Requests must arrive within five minutes. Byte-identical accepted event retries return 204. A reused ID with different content is rejected.

Capture changes the order to paid and consumes its holds in a single transaction. Failed attempts leave the order payable while its hold lasts. Expired and cancelled orders reject capture. There is no live credential integration, live gateway, or refund flow yet.

## Marketplace shipment tracking

| Method and path | Operation |
| --- | --- |
| PUT `/marketplace/customers/{customer}/orders/{order}/destination` | Save recipient, phone, governorate and address for a paid order before its first dispatch |
| GET `/marketplace/sellers/{activity}/orders` | List the seller's paid orders that have a destination |
| GET `/marketplace/sellers/{activity}/orders/{order}` | Retrieve that seller's lines, shipping destination and shipment |
| POST `/marketplace/sellers/{activity}/orders/{order}/dispatch` | Record carrier and tracking code for that seller's part of the order |
| POST `/marketplace/customers/{customer}/orders/{order}/shipments/{shipment}/receive` | Confirm receipt for a shipment of the customer's order |

Paid order details include a destination-saved flag and each shipment's carrier, tracking code, dispatch and receipt timestamps. Full destinations are encrypted at rest and released only to the participating seller's authorized workspace. An identical dispatch replay returns the existing shipment. Conflicting dispatch details are rejected. Delivery requires customer confirmation. Carrier registration and automatic tracking updates remain pending.

## Marketplace returns and sandbox refunds

| Method and path | Operation |
| --- | --- |
| POST `/marketplace/customers/{customer}/orders/{order}/lines/{line}/returns` | Request a return using a whole-unit quantity, reason, and lowercase request key after receipt of that seller's shipment |
| GET `/marketplace/sellers/{activity}/returns` | List requests for that seller's items |
| POST `/marketplace/sellers/{activity}/returns/{return}/decision` | Record `refund` or `reject`, an explanation, and whether inspected units should be restocked |

The order detail response includes return records and an eligibility flag for each delivered line. Requested and refunded quantities count against the purchased quantity. Rejected requests do not occupy that quantity. A sandbox refund uses the original line price and captured currency and is capped by the remaining captured amount. It records an internal refund only. If the seller confirms that the returned goods were inspected and are eligible for resale, the transaction creates a single stock adjustment. Identical request and decision retries return the recorded result.

## Sandbox settlement and reconciliation

- `GET /admin/marketplace/settlements` lists delivered shipments with elapsed return windows. It requires administrative MFA and `finance.view`.
- `POST /admin/marketplace/settlements/{shipment}` also requires `finance.approve`. It reconciles one capture, order lines and refunds, then records gross, refunds, commission and seller net. Repeating the operation returns the existing record.
- `GET /marketplace/sellers/{activity}/settlements` lists only that approved seller's recorded settlements.

Set `MARKETPLACE_SANDBOX_COMMISSION_BPS` from 0 to 10000 and `MARKETPLACE_SANDBOX_RETURN_DAYS` from 1 to 365 in the local or testing environment with sandbox payments enabled. With both settings present, receipt records the commission rate and return deadline. A later configuration change does not alter a recorded policy. Shipments received without this policy have no automatic sandbox settlement. New return requests close at the recorded deadline. Pending requests still require a decision before reconciliation.

Commission is computed on gross minus refunds and rounded to the nearest minor unit, with ties rounded up. The service rejects mismatches against the capture and original line prices. Settlement posts to the sandbox transaction journal. There is no payout.

## Sandbox transaction journal

`GET /admin/marketplace/journal` requires administrative MFA and `finance.view`. Filter with an optional order public ID using `order`. Each record includes the source public ID, currency, source and posting times, and debit and credit lines in minor currency units. A zero-net settlement with no commission is recorded with no value lines.

New sandbox captures, refunds, and settlements post in the same database transaction as their source. `php artisan khadra:reconcile-marketplace-journal` compares the stored sides and metadata with finalized sources. It reports missing, mismatched or orphaned entries and exits nonzero when discrepancies remain. Running with `--apply` posts missing entries only. This requires enabled sandbox payments in local/testing. Existing discrepancies must be reviewed separately. Use an isolated sandbox database when replaying history.

## Procurement

The base path is `/admin/procurement/organizations/{organization}` and requires an authenticated super admin and relevant procurement permissions.

- `GET /options?search=...` finds active variants, licensed supplier profiles, active organization warehouses and currencies.
- `GET /requests`, `GET /orders`, and `GET /receipts` list organization records. Append their public ID for detail.
- `POST /requests` creates a draft. Submit it at `/requests/{request}/submit`. A different authorized user decides it at `/requests/{request}/decision`.
- `POST /orders` allocates quantities from an approved request for one supplier and warehouse. Issue it at `/orders/{order}/issue`. The server rounds monetary line totals to the selected currency precision.
- `POST /receipts` records received, accepted and rejected quantities. Accepted stock is added to the warehouse. Rejected stock requires inspection notes. Batch metadata and dates are optional. Identical receipt retries return the original record. Changed data with the same key is rejected.

Quantities are expressed as integer thousandths. Purchase receipt movements use the reserved `purchase-receipt:` key prefix. Partial and final receipts update the order and stock atomically.
