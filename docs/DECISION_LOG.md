# KHADRA decision log

| ID | Decision | Reason and follow-up |
| --- | --- | --- |
| ADR-001 | Use the execution directive and repository architecture as the provisional requirements baseline. | Original requirements, approved database amendment, and approved design references were absent from the accessible sources. Confirm exact traceability when those sources become available. |
| ADR-002 | Keep the invitation token in the email URL fragment and pass it through React navigation state for sign-in and MFA. | Preserve the existing link contract and avoid transmitting the token in query parameters or writing it to local storage. Submit it only when a signed-in user accepts the invitation. |
| ADR-003 | Keep pending uploads in the private disk and activate only a conclusive clean scan. | The existing media table and download gates support quarantine. Keep the scanner executable configurable and require updated signatures. |
| ADR-004 | Store punches and schedule instants in UTC and validate work dates against the shift timezone. | Preserve the prior UTC storage convention. Use Asia/Amman for schedules without a shift and honor a prior local date during an ongoing overnight schedule. |
| ADR-005 | Store attendance mutation actors and rejection reasons in the shared audit log. | Preserve a transactional history without duplicating audit storage or changing the attendance schema. Require a reason from API callers. Keep precise location out of API responses until a dedicated authorization and retention policy is agreed. |
