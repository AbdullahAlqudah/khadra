# Commerce Financial Reconciliation

## Integrated financial protections

- Refund limits use CommerceIntegrityRules.
- Existing payment and order locks are preserved.
- Settlement arithmetic uses the shared integrity rules.
- Commission is calculated after refunds.
- Existing journal posting validates debit and credit balance.
- Fully refunded zero-proceeds settlements remain supported.
- Existing journal reconciliation is reused.

## Read-only reconciliation

    php artisan khadra:commerce-reconcile

Checks include:

- Captured payment amount and currency.
- Multiple captures per order.
- Refunds exceeding captured payments.
- Refund payment validity.
- Settlement arithmetic.
- Journal balance and invalid lines.
- Missing, mismatched and orphaned journal entries.

The command does not repair, delete, refund or transfer funds.

The current payment and settlement implementation remains sandbox-based.

## Remaining work

- Production payment provider configuration.
- Real payment webhook and refund integration.
- Adversarial database-backed transaction tests.
- Admin reconciliation dashboard.
- Automated operational monitoring.
- Shipping provider integration.
- Browser acceptance testing.
- Production deployment verification.