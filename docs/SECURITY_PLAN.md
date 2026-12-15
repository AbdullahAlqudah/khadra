# KHADRA security verification

Use the OWASP ASVS 5.0 control families to scope verification. Record evidence by endpoint and role before claiming production readiness. [OWASP ASVS](https://asvs.owasp.org/)

| Control | Current evidence | Open verification |
| --- | --- | --- |
| Authentication and sessions | Existing Laravel tests cover login, session revocation, TOTP replay protection, recovery code reuse, and cache controls. Password reset notification links have regression coverage. | Browser execution of signed links and recovery with production-like cookie and proxy settings. |
| Authorization | Workforce checks admin role, action permission, and record ownership. Attendance API tests exercise permission denial and mismatched target organizations. | Confirm which administrative roles have cross-organization authority and add actor membership denial tests for scoped access. Audit consent enforcement by endpoint. |
| Private uploads | Verification and employee uploads use generated paths, private storage, and a 10 MiB limit. The scanner verifies SHA-256 and denies download until a clean scan. | Test real ClamAV signatures and scope quotas, storage permissions, alerting, retention, and replacement. Scanner flagging includes unsupported inspection conditions such as encrypted content. [OWASP file upload guidance](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) |
| Audit and privacy | Attendance mutations are recorded in the same transaction as the audit row. Rejection reasons are stored in restricted audit metadata. Precise coordinates are omitted from attendance responses. | Confirm location purpose and retention rules. Establish an authorized audit review surface and retention policy. |
| Financial integrity | No live payment integration is present. | Verify provider signatures, retry safety, reconciliation, and exact decimal accounting before any sandbox-to-production transition. |
| Deployment | Local CORS, Sanctum, and test configuration exist. Composer and npm reported no known dependency vulnerabilities in the tested lockfiles. Nginx and service templates are available. | Verify HTTPS and cookie policies, secrets, headers, monitoring, and restore drills on the target infrastructure. Repeat dependency scans in CI. |
