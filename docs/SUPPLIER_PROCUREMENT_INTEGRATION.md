# Supplier Procurement Integration

The existing purchase order and goods receipt system remains
the source of truth for procurement.

Supplier workspace users can:

- Search active catalog variants.
- Map their supply products to catalog variants.
- View issued purchase orders assigned to their supplier profile.
- View order lines, prices, quantities and received quantities.

Draft orders are not exposed to suppliers.

The buyer's existing goods receipt workflow controls receipt
quantities. Supplier availability is not automatically reduced
by a buyer receipt.

Catalog mapping does not reserve stock or authorize marketplace
publication.

Order issuance revalidates supplier eligibility, warehouse
availability, currency and the presence of order lines.

RFQ, supplier quotation submission, dispatch confirmation and
supplier settlement require further workflow implementation.