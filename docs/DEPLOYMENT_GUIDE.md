# KHADRA deployment guide

## Local development

For the existing XAMPP setup, start its MariaDB service. Run `php artisan serve --host=localhost --port=8000` from `backend` and `npm.cmd run dev -- --host localhost` from `frontend` in separate terminals. These commands use the existing local configuration.

For a new development environment, install Composer dependencies and run `npm.cmd ci` in the frontend. Copy the example environment files only where local configuration is absent. Provision a development database and generate a key for that new environment. Confirm host and database identity before applying migrations.

## XAMPP MariaDB recovery

When port 3306 accepts TCP but the client reports `ERROR 2013` while reading the initial handshake, check both `C:\xampp\mysql\data\mysql_error.log` and the Windows Application log for events from MariaDB. Match the server PID and startup timestamp to the listening process. The file log can stop at socket creation while the Windows event log records the fatal error.

The December 4, 2026 investigation traced the failure to Aria's `mysql.db` privilege table. MariaDB reported that automatic repair failed, aborted startup, and then logged an Aria checkpoint failure. A bounded direct connection failed over both IPv4 and IPv6 before authentication, so a logical backup was unavailable at that point.

1. Obtain approval for downtime and repair. Stop the identified MariaDB instance and confirm the process has exited and port 3306 has no MariaDB listener.
2. Copy the entire data directory and the active `my.ini` to a restricted backup location outside the web root and Git working tree. Verify file counts and SHA-256 hashes against the stopped source. Preserve the verified backup for rollback and restore validation.
3. With MariaDB stopped, use the matching XAMPP `aria_chk` binary to check the affected table with `--read-only`. Rehearse any targeted repair on a separate copy of the cold backup and verify the repaired table before touching the active data directory. Escalate any evidence of unrecoverable rows or corruption beyond the approved repair scope.
4. Restart normally and verify the CLI handshake, `SELECT VERSION()`, access to `khadra`, table counts, `php artisan db:show`, migration status, and `/api/v1/health`. Verify customer, partner, and administrator sign-in, including mandatory 2FA, with authorized accounts. Confirm the test target is `khadra_testing` before running database tests.

[MariaDB aria_chk documentation](https://mariadb.com/docs/server/clients-and-utilities/aria-clients-and-utilities/aria_chk)

## Staging and production layout

The templates in `infrastructure/nginx` and `infrastructure/systemd` assume a Linux host, one HTTPS origin, and a persistent `/srv/khadra` release directory. Render them for the target host and verify Nginx and systemd configuration before enabling services. Keep the local XAMPP setup independent.

1. Build a release from a revision that passed CI. In `backend`, install locked production dependencies with `composer install --no-dev --prefer-dist --optimize-autoloader`. In `frontend`, run `npm ci` and `VITE_API_URL=https://khadra.example npm run build` with the actual HTTPS origin.
2. Provision MySQL 8.4, a restricted application account, and a separate migration identity. Configure the production environment outside the release directory. Set `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL` and `FRONTEND_URL`, the correct `SANCTUM_STATEFUL_DOMAINS`, and secure HTTP-only session cookies. Set a stable `APP_KEY`, working SMTP credentials, and shared cache and sessions where multiple instances are used. Set worker timeout below the queue retry interval.
3. Persist private storage outside the public document root. Restrict access to the PHP, worker and scanner operating-system users. Configure PHP upload limits for document uploads and test the Nginx, PHP and application limits together.
4. Take and verify a backup, confirm the migration target with the migration identity, and run `php artisan migrate --force` during the approved release window. Cache configuration and routes. Change the release symlink, reload PHP-FPM and restart workers using the host service controls. Enable the scheduler timer.
5. Check `/up`, `/api/v1/health`, the SPA and the CSRF-cookie endpoint. Verify a real delivery of email, a worker job, a scheduled expiration and a private document scan. Monitor application exceptions, queue latency and failures, scheduler runs, pending scan age, disk capacity and database connectivity.

## Backup, restore and rollback

- Encrypt database and private-media backups. Record their creation time, release ID and schema migration level. Keep access and retention separate from day-to-day application permissions.
- Restore both data sources into an isolated environment before accepting a backup as recoverable. Run the database inspector and verify that a known private document, membership and audit record can be read by the intended roles.
- For application rollback, return the symlink to the previous release and restart PHP and workers. Check database compatibility first. For a schema-incompatible release, use the approved forward fix or an authorized database recovery procedure. Recheck login, health, scheduled tasks and worker processing after the rollback.

These templates have not been installed or run on a staging host.

## Private media scanning

Install a maintained ClamAV release on the host where operators run Artisan. Run the ClamAV signature updater and monitor its last successful update. Set `MEDIA_CLAMAV_BINARY` to the absolute path of the trusted `clamscan` executable. Set `MEDIA_CLAMAV_DATABASE` if signatures are stored outside ClamAV's default location. The operator account needs permission to run the scanner, read `backend/storage/app/private`, and update scan results through the application. Keep private storage outside the web server document root and restrict file mutations to the application account.

Run `php artisan khadra:scan-private-media --limit=100` manually. On staging, confirm that a normal document becomes available, a scanner-flagged fixture stays quarantined, and an unavailable scanner leaves the record pending. Monitor failed scans and the age of pending records. The command holds flagged and integrity-failed files in private storage for investigation and retention handling.

Keep the Laravel scheduler enabled for expiration tasks. Private media scanning is operator-initiated. A failed or missing scanner leaves affected downloads and verification submission blocked.
