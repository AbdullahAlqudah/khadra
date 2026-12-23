# Subscription plan governance

The existing subscription lifecycle, plan versions at request time, free-only
activation, 90-day founding policy, and payment safeguards remain authoritative.

- Plan offers include all declared benefits and a deterministic revision hash.
  Public subscription and renewal requests now require the reviewed revision.
  A changed offer must be reviewed again; existing request keys replay their
  original subscription snapshot.
- Admin plan editing is an atomic update with an optimistic revision check,
  reason and audit log entry; the existing creation and individual-feature
  endpoints also record audit changes. Existing subscription amounts, currency,
  billing intervals and benefit snapshots are not retroactively rewritten.
- Retiring a plan prevents new subscriptions; the existing activation rule still
  requires an available plan. Paid activation and payment posting remain disabled.
- Renewal compares the current offer against the user's explicit confirmation.
- The entitlement check rejects conflicting current paid/free subscriptions and
  continues honoring only verified free entitlements.
- Commission preview uses the same sandbox configuration and existing
  historical commission-rate policy; it neither changes that policy nor posts a
  payment or modifies shipment snapshots.
- No schema migration, live payment, AI call, or application-data import is
  needed. The audit table already exists. External integrations, paid activation
  and full commercial rollout remain separate approval gates.
