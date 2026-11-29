# Database setup

This is an academic prototype. The local demo account may remain `root` with an empty password on a private XAMPP machine. Shared or presentation machines should use a dedicated restricted account.

## Migration import order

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

Import migrations using root or another MySQL administrator account in phpMyAdmin or the MySQL client. The restricted application account described below is enough to run the app but should not be used to import schema migrations.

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
