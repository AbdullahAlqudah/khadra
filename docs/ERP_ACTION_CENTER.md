# ERP Operations Action Center

## Capabilities

- Consolidated operational integrity findings.
- Inventory balance exception details.
- Expired and expiring batch details.
- Workforce integrity status.
- Procurement quality report integration.
- Paginated administrative inspection.
- Arabic and English dashboard.
- Scheduled read-only operational monitoring.

## Security

All action-center routes require authentication, active
account, secure session, super-admin role and existing 2FA.

No stock adjustments, automatic disposals, procurement
approvals or workforce changes are performed.

## Interpretation

Summary values count finding categories, not unique records.
One record may appear in multiple findings.

Stock quantities use integer milli-units. Quantities from
different units of measurement must not be combined into
a single physical total.

## Remaining work

- Organization-specific operational workflows.
- Equipment reservation conflict prevention.
- Logistics assignment and delivery lifecycle validation.
- Unit-specific procurement quality reporting.
- Actionable record links and authorized resolution workflows.
- Browser and concurrent workflow testing.