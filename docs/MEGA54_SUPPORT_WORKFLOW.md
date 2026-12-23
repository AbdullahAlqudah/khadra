# Support and customer-care workflow

Support ticket replies are scoped by owner or the pre-existing administrator
middleware. A UUID reply key and digest, scoped to ticket and actor and recorded
in the existing audit log transaction, prevent duplicate messages and notices.
A key with different content is rejected. The integrated customer/admin clients
send a reply key; other API consumers must now send a UUID request_key as well.

The existing status transition policy remains authoritative. Customers can add
public replies to non-closed tickets, including a reply to a resolved ticket
(which returns to in_progress). Administrators can claim unassigned tickets,
release their own assignment, set priorities and record internal reasons.
Triage checks a revision of the current status, priority and assignment.

Both workspaces receive private in-app support notifications using the existing
notifications table. Staff notifications are separately scoped to active
super-administrator recipients and administrative routes with 2FA. Internal
notes and message bodies do not appear in notification payloads. No email, SMS,
push-provider delivery, automatic escalation, or financial action is enabled.

The existing appointment inbox is also accessible in the customer support
workspace. Queue counts describe current records, not contractual SLA metrics.
No schema migration or application-data import is required.
