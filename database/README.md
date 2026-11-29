# Database setup

Import `hosp.sql` first. It creates the base schema and fictional demo data.

Import the migrations in this order on a fresh database:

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

The specialist compatibility migration is repeatable and safe to run twice.
Do not edit `hosp.sql` to add migration-only columns.
