# Database setup

This is an academic prototype. The existing demo default remains `root` with an empty password; this guide does not change it automatically. For a presentation machine, use a dedicated restricted application account.

## 1. Create the restricted application account in phpMyAdmin

1. Start Apache and MySQL in the XAMPP Control Panel, then open phpMyAdmin.
2. Sign in as `root` or another MySQL administrator and open the **SQL** tab.
3. Paste and run the following statements. Replace `<choose-a-strong-password>` with a strong password of your own before running the SQL; do not keep the angle-bracket placeholder.

   ```sql
   CREATE USER 'carebridge'@'localhost' IDENTIFIED BY '<choose-a-strong-password>';
   GRANT SELECT, INSERT, UPDATE, DELETE ON hospital_system.* TO 'carebridge'@'localhost';
   FLUSH PRIVILEGES;
   ```

4. Confirm phpMyAdmin reports that the statements completed successfully.

## 2. Configure the application

1. Copy `backend/config/local.example.php` to `backend/config/local.php`.
2. In `backend/config/local.php`, set `host` to `127.0.0.1`, `port` to `3306`, `database` to `hospital_system`, `user` to `carebridge`, and `password` to the password you chose.
3. Save the file. `backend/config/local.php` is gitignored; do not commit it or share its password.
4. Reload the application and sign in as a system administrator. The root/empty-password warning should disappear automatically when the application connects as `carebridge`.

Database settings are resolved in this order: `backend/config/local.php`, then non-empty `HOSPITAL_DB_*` environment variables, then the existing defaults. The default remains unchanged until you create `local.php` or set environment variables.

## 3. Check the connection

Open `http://localhost/hospital-system/backend/index.php?route=/api/health` in the same browser session where you are signed in as a system administrator. The response includes `data.connected_as`, for example `carebridge (restricted)` or `root (not recommended)`. This field is omitted for unauthenticated users and other roles. It never includes a password.

The administrator warning is shown only when the actual MySQL account is `root` and the configured password is empty. **I understand, demo machine** dismisses it for the current browser tab/session only; the choice is stored in `sessionStorage`, not permanently. It does not change the database account or configuration.

## 4. Runtime privileges and migrations

The application runtime uses `SELECT`, `INSERT`, `UPDATE`, and `DELETE`; it does not create, alter, or drop tables. The health/admin schema check reads `information_schema.COLUMNS`, which is available for this schema with the account's existing `SELECT` grant. No additional privilege is needed for normal application use.

Run the schema imports and migrations as `root` or another MySQL administrator in phpMyAdmin. The restricted `carebridge` account is sufficient to run the application, but it is not intended for migrations. If MySQL reports a permission error, verify the `carebridge` account/host and that the grant targets `hospital_system.*`; do not grant runtime DDL privileges.

Import `database/hosp.sql` first. Then import these migrations once, in order:

1. `20261107_stage3_nursing.sql`
2. `20261107_stage4_doctor.sql`
3. `20261107_stage5_testing.sql`
4. `20261107_stage9_specialist_referrals.sql`
5. `20261107_stage10_therapy_idempotency.sql`
6. `20261107_stage11_pharmacy_payment_idempotency.sql`
7. `20261107_stage12_reception_appointments.sql`
8. `20261108_fee_management_and_cashier_services.sql`
9. `20261108_nursing_assignment.sql`
10. `20261108_specialist_acceptance.sql`
11. `20261109_medical_aid.sql`
12. `20261110_offline_idempotency.sql`
13. `20261129_login_attempt_lockout.sql`
14. `20261129_specialist_acceptance_compat.sql`
15. `20261129_specialist_accepted_at_guard.sql`

## 5. Optional: set a password for XAMPP's root account

1. In phpMyAdmin, open **User accounts**, find `root` for `localhost`, choose **Change password**, and set a strong password.
2. Check `C:\xampp\phpMyAdmin\config.inc.php`. If phpMyAdmin uses `$cfg['Servers'][$i]['auth_type'] = 'config'`, update its configured root password there or phpMyAdmin may report an access-denied error. Keep that local XAMPP file private and do not copy the password into this repository.
3. If phpMyAdmin uses `auth_type = 'cookie'`, it asks for the password at sign-in; you generally do not need to store it in `config.inc.php`.
4. The application's existing default is still `root` with an empty password. Changing the MySQL root password without configuring `local.php` or environment variables for the application will make that default connection fail. Use the `carebridge` account for the app and root/admin credentials only for imports and maintenance.

## Optional fictional dashboard data

`database/demo_seed.sql` adds a small set of clearly labelled fictional DEMO
patients, visits at different statuses, a bill, an approved demo payment, and
a prescription. It is not run automatically. Import it only after the schema,
migrations, DEMO medicine/fee catalogue, and at least one active staff account
are present. The staff account supplies the required prescription author; the
seed creates no users, passwords, or credentials.

To remove only records created for these DEMO patient numbers, import
`database/clear_demo.sql`. It removes their prescription items and records,
payments, bill items and bills, visits, and patient rows. It does not remove
staff accounts, the shared DEMO catalogue, or other patient data. Cleanup uses
the seed's exact DEMO markers and preserves visits or patients that have gained
other records (for example audit history, assessments, or dispensing activity).
