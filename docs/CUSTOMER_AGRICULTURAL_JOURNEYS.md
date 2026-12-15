# Customer and Agricultural Journeys

## Customer dashboard

The customer dashboard now provides:

- Marketplace discovery.
- Actual cart line count from the existing API.
- Cart and order management links.
- Growing advisor and plant encyclopedia.
- Garden management.
- Agricultural experts and service booking.
- Equipment rental.
- Membership and wallet access.
- Customer support and profile management.

## Authorization

Shopping actions depend on the existing canShop policy.
Backend authorization remains authoritative.
Organization ownership and manager restrictions are unchanged.
No admin permissions or two-factor requirements are removed.

## Navigation

Commerce navigation connects cart and order pages
to the marketplace.

Agricultural navigation connects existing growing,
encyclopedia, garden and service pages.

The services hub includes the growing advisor,
agricultural services and provider directory.

## Verification limitations

Automated utility tests verify navigation rules.
Lint and production build verify frontend compatibility.

Browser testing, actual bookings, checkout execution,
responsive visual review and payment reconciliation
remain required.

No production transactions or artificial balances
are created by this batch.