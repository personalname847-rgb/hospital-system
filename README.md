# Hospital Integrated Patient Processing System

Academic prototype for the CSC411 mini-project, built for local XAMPP use with
fictional data only.

## Start here
1. Open this folder in VS Code.
2. Read `AGENTS.md` before asking the coding agent to implement anything.
3. Use the project path `C:\xampp\htdocs\hospital-system`.
4. Start Apache and MySQL in XAMPP.
5. Configure the database and create the initial administrator as described
   in [`docs/AUTHENTICATION.md`](./docs/AUTHENTICATION.md).

Source documents are in `docs/source/`.

## Current workflow
The root project includes reception and appointments, cashier billing, nursing,
emergency, testing, doctor and specialist referrals, therapy, pharmacy payment
and dispensing, visit status, reports, and Medical Aid records. Card and
Medical Aid approvals in the pharmacy flow are simulated. API endpoints remain
provisional until reconciled with Person 3's specification.

Public registration is disabled; only administrators create staff accounts.
The staff dashboard is `frontend/dashboard.php`, and the API entry point is
[`backend/index.php`](./backend/index.php).

## Workflow documentation
- Reception and appointments: [`docs/RECEPTION.md`](./docs/RECEPTION.md)
- Cashier billing: [`docs/BILLING.md`](./docs/BILLING.md)
- Nursing: [`docs/NURSING.md`](./docs/NURSING.md)
- Doctor: [`docs/DOCTOR.md`](./docs/DOCTOR.md)
- Testing, laboratory, radiology and cardiac: [`docs/STAGE5_TESTING.md`](./docs/STAGE5_TESTING.md)
- Emergency: [`docs/EMERGENCY.md`](./docs/EMERGENCY.md)
- Pharmacy and dispensing: [`docs/PHARMACY.md`](./docs/PHARMACY.md)
- Visit status and reports: [`docs/REPORTS.md`](./docs/REPORTS.md)
- Full fictional patient-journey demo: [`docs/DEMO_SCRIPT.md`](./docs/DEMO_SCRIPT.md)
- Offline support and its limits: [`docs/OFFLINE_MODE.md`](./docs/OFFLINE_MODE.md)

For an existing database, follow the additive migration instructions in the
relevant workflow documentation. Fresh installations should import
`database/hosp.sql`.
