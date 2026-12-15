# KHADRA verification strategy

Use the configuration and guard in `backend/phpunit.xml` and `backend/tests/TestCase.php`. Verify that the resolved connection is the isolated MySQL-compatible `khadra_testing` database before running database tests. Do not target the application database.

| Layer | Commands | Release evidence still required |
| --- | --- | --- |
| Laravel | `php artisan test --do-not-cache-result` from backend | Staging-equivalent MySQL 8.4, concurrent writes, baseline and upgrade migration tests. |
| React | `npm.cmd run lint`, `npm.cmd test`, and `npm.cmd run build` on Windows from frontend | Browser suites for email, cookie and CSRF, MFA, verification, workforce, Arabic and English, and accessibility. |
| Database | `php artisan migrate:status` and `php artisan khadra:inspect-database` | Production schema and runtime privileges, recovery rehearsal, and storage and ledger integrity. |
| Security | Route authorization and denial tests, media state tests, audit assertions | Dependency audit, browser headers and cookie behavior, real scanner tests, organization actor scoping, and payment replay when integration exists. |

GitHub Actions defines a disposable backend database and separate frontend job. Remote verification has not run. See [execution status](AUTONOMOUS_EXECUTION_STATUS.md) for actual local counts.
