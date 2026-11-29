# Database setup

This is an academic prototype. Use fictional demo records only. On a private XAMPP machine, the local demo account may remain `root` with an empty password; shared or presentation machines should use a dedicated restricted account.

## Fresh database import order

In phpMyAdmin, create a database named `hospital_system` with `utf8mb4` character set, select it, and import `database/hosp.sql` first. Do not edit `hosp.sql` to add migration-only objects. Then apply the migrations below in order:

1. `20261107_stage3_nursing.sql`
2. `20261107_stage4_doctor.sql`
3. `20261107_stage5_testing.sql`
4. `20261107_stage9_specialist_referrals.sql`
5. `20261107_stage10_therapy_idempotency.sql`
6. `20261107_stage11_pharmacy_payment_idempotency.sql`
7. `20261107_stage12_reception_appointments.sql`
8. `20261108_fee_management_and_cashier_services.sql` — the current `hosp.sql` already contains the columns and constraints this migration adds. Skip this file for a fresh import of the current base schema; importing it then would fail with duplicate-column errors. Apply it once only to an older installation that is missing those fields.
9. `20261108_nursing_assignment.sql`
10. `20261108_specialist_acceptance.sql`
11. `20261109_medical_aid.sql`
12. `20261110_offline_idempotency.sql`
13. `20261129_login_attempt_lockout.sql`
14. `20261129_specialist_acceptance_compat.sql`
15. `20261129_specialist_accepted_at_guard.sql`

Use a MySQL administrator account to import schema files. The compatibility and guard migrations at the end are repeatable checks for `specialist_referrals.accepted_at`; the other migrations are not all repeatable. For an existing installation, compare against this list and import only files not already applied rather than rerunning earlier `ALTER TABLE` statements. The fee-management migration is already represented in the current base file, so do not import it again on a database created from that base.

After importing, open `/backend/index.php?route=/api/health` while signed in as a system administrator. The response includes the missing schema objects and their fixing files only for administrators. The admin dashboard also displays any missing updates.

The administrator Fee import page does not add database objects or require a
new migration. It uses the existing `fee_catalog` and `audit_log` tables.
Select a CSV in the browser; it is read in memory and sent as JSON rows only.
No uploaded file is written to disk.

## Troubleshooting SQL errors

- Apache/PHP error log: `C:\xampp\apache\logs\error.log`. Search for `Unhandled API error for GET` and `SQLSTATE[`. The API returns a generic JSON 500; PDO details stay in this server-side log.
- MySQL/MariaDB error log: `C:\xampp\mysql\data\mysql_error.log`. Search for `ERROR`, `Unknown database`, and `Can't connect`.
- If XAMPP services are stopped, start Apache and MySQL in the XAMPP Control Panel before testing the site. Do not interpret curl connection error `curl: (7)` as an endpoint response.

## Create the restricted Windows XAMPP account

Open phpMyAdmin, select or open the SQL tab, and run:

```sql
CREATE USER 'carebridge'@'localhost' IDENTIFIED BY '<choose-a-password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON hospital_system.* TO 'carebridge'@'localhost';
FLUSH PRIVILEGES;
```

Replace `<choose-a-password>` with a local password known only to the presentation setup. Do not commit or paste that password into tracked files.

## Configure the application

1. Copy `backend/config/local.example.php` to `backend/config/local.php`.
2. Set `host`, `port`, `database`, `user`, and `password` in `backend/config/local.php`.
3. For the restricted account, use `carebridge` as `user` and the password chosen above.
4. Restart Apache after changing local PHP configuration.

`backend/config/local.php` is gitignored. Environment variables remain supported as fallbacks:

- `HOSPITAL_DB_HOST`
- `HOSPITAL_DB_PORT`
- `HOSPITAL_DB_NAME`
- `HOSPITAL_DB_USER`
- `HOSPITAL_DB_PASSWORD`

Environment values take precedence over local.php values. The local config takes precedence over the demo defaults.

The admin dashboard warning disappears when the resolved database user is not `root`. It remains only when the resolved user is `root` and the password is empty.

## Health check

Open:

```text
/backend/index.php?route=/api/health
```

The response includes `schema_outdated` and `missing_schema`. For missing migrations, import the listed migration from phpMyAdmin or the MySQL client using an administrator account.
