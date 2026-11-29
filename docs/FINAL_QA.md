# Final QA Baseline

Checkpoint: commit `a0c5a93` (`Checkpoint before final hardening`)  
Date: 2026-11-29  
Scope: top-level project only. The nested `hospital-system/hospital-system/` duplicate was excluded.

## 1. Lint baseline

- PHP: XAMPP executable `C:\xampp\php\php.exe`.
- PHP files checked: 118; failures: 0.
- Node: available.
- JavaScript files checked: 20; failures: 0.

## 2. Frontend and auth page access

Every page below is staff-facing or an auth entry point. `Public` means no department role middleware was found; authentication is still required by some APIs/actions.

| Page or partial | Allowed role(s) |
|---|---|
| `auth/login.php` | Public staff login |
| `auth/signup.php` | `system_administrator` (redirects to admin users) |
| `frontend/dashboard.php` | All authenticated staff roles; links are filtered by role |
| `frontend/visit-status.php` | `system_administrator`, `emergency_doctor`, `emergency_nurse`, `nurse`, `general_doctor`, `resident_specialist`, `locum_specialist`, `testing_desk_clerk`, `laboratory_technician`, `radiographer`, `cardiac_technician`, `therapist`, `pharmacist` |
| `frontend/signup.php` | `system_administrator` (registration redirect) |
| `frontend/admin/dashboard.php` | `system_administrator` |
| `frontend/admin/fees.php` | `system_administrator` |
| `frontend/admin/users.php` | `system_administrator` |
| `frontend/billing/_find.php`, `_layout.php`, `_overview.php`, `_recent-payments.php`, `_ticket-payments.php`, `find.php`, `index.php`, `receipt.php`, `recent-payments.php`, `ticket-payments.php` | `cashier`, `system_administrator` (Billing layout) |
| `frontend/cardiac/index.php` | `cardiac_technician`, `system_administrator` |
| `frontend/doctor/index.php` | `general_doctor`, `system_administrator` |
| `frontend/emergency/index.php` | `emergency_doctor`, `emergency_nurse`, `system_administrator` |
| `frontend/includes/carebridge-sidebar.php` | Shared include; no direct role of its own |
| `frontend/includes/carebridge-topbar.php` | Shared include; no direct role of its own |
| `frontend/laboratory/index.php` | `laboratory_technician`, `system_administrator` |
| `frontend/medical-aid/authorisations.php`, `claim-details.php`, `claims.php`, `index.php`, `member-details.php`, `members.php`, `page.php`, `pending.php`, `providers.php`, `reconciliation.php`, `rejected.php`, `remittances.php`, `reports.php`, `verification.php` | `medical_aid_officer`, `cashier`, `receptionist`, `system_administrator` |
| `frontend/nursing/_assessment.php`, `_completed.php`, `_layout.php`, `_overview.php`, `_queue.php`, `_referrals.php`, `assessment.php`, `completed.php`, `index.php`, `queue.php`, `referrals.php` | `nurse`, `system_administrator` (nursing layout/partials) |
| `frontend/pharmacy/index.php`, `receipt.php` | `pharmacist`, `system_administrator` |
| `frontend/radiology/index.php` | `radiographer`, `system_administrator` |
| `frontend/reception/appointments.php`, `arrivals.php`, `find-patient.php`, `index.php`, `pages/appointments.php`, `pages/arrivals.php`, `pages/find-patient.php`, `pages/overview.php`, `pages/patient-records.php`, `pages/queue.php`, `pages/referrals.php`, `pages/register-patient.php`, `patient-records.php`, `queue.php`, `referrals.php`, `register-patient.php`, `workspace.php` | `receptionist`, `system_administrator` (reception workspace/partials) |
| `frontend/specialists/_workspace.php`, `accepted.php`, `consultations.php`, `diagnoses.php`, `history.php`, `index.php`, `outside-referral.php`, `outside-referrals.php`, `pending.php`, `prescriptions.php`, `referral-details.php`, `referrals.php` | `resident_specialist`, `locum_specialist`, `system_administrator` |
| `frontend/testing-desk/index.php` | `testing_desk_clerk`, `system_administrator` |
| `frontend/therapy/index.php` | `therapist`, `system_administrator` |

The role inventory comes from `backend/middleware/*_page.php` and role-filtered dashboard links. Shared include and partial files inherit the surrounding protected page middleware.

## 3. API routes and allowed roles

All routes below are provisional and are enforced by controller helpers. `Auth only` means the route checks a signed-in user but does not restrict a named department role.

| Method | Route / pattern | Allowed role(s) |
|---|---|---|
| GET | `/api/health` | Public health check |
| GET | `/api/auth/csrf` | Public/authenticated session helper |
| POST | `/api/auth/login` | Public login |
| POST | `/api/auth/logout` | Auth only |
| GET | `/api/auth/me` | Auth only |
| POST | `/api/auth/register` | Public staff registration is disabled; controller permits `system_administrator` only |
| GET | `/api/auth/roles` | Auth only |
| GET, POST | `/api/admin/users` | `system_administrator` |
| PATCH | `/api/admin/users/{id}/status` | `system_administrator` |
| GET, POST | `/api/admin/fees` | `system_administrator` |
| PATCH | `/api/admin/fees/{id}` | `system_administrator` |
| GET | `/api/admin/roles` | `system_administrator` |
| GET | `/api/admin/audit-log` | `system_administrator` |
| GET | `/api/admin/reports` | `system_administrator` |
| GET | `/api/visits/status` | Clinical roles and `system_administrator` |
| GET | `/api/reception/dashboard` | `receptionist`, `system_administrator` |
| GET, POST | `/api/reception/appointments` | `receptionist`, `system_administrator` |
| PATCH | `/api/reception/appointments/{id}` | `receptionist`, `system_administrator` |
| POST | `/api/reception/appointments/{id}/arrive` | `receptionist`, `system_administrator` |
| GET | `/api/reception/arrivals` | `receptionist`, `system_administrator` |
| GET | `/api/reception/queue` | `receptionist`, `system_administrator` |
| GET | `/api/reception/referrals` | `receptionist`, `system_administrator` |
| GET | `/api/reception/organizations` | `receptionist`, `system_administrator` |
| GET, POST | `/api/reception/patients` | `receptionist`, `system_administrator` |
| GET, PATCH | `/api/reception/patients/{id}` | `receptionist`, `system_administrator` |
| POST | `/api/reception/visits` | `receptionist`, `system_administrator` |
| GET | `/api/nursing/dashboard` | `nurse`, `system_administrator` |
| GET | `/api/nursing/queue` | `nurse`, `system_administrator` |
| GET | `/api/nursing/completed` | `nurse`, `system_administrator` |
| GET | `/api/nursing/referrals` | `nurse`, `system_administrator` |
| GET | `/api/nursing/nurses` | `nurse`, `system_administrator` |
| GET | `/api/nursing/visits/{id}` | `nurse`, `system_administrator` |
| POST | `/api/nursing/visits/{id}/{start,reassign,assessment,decision,minor-treatment}` | `nurse`, `system_administrator`; some actions also enforce nurse-only semantics |
| GET | `/api/doctor/dashboard` | `general_doctor`, `system_administrator` |
| GET | `/api/doctor/queue` | `general_doctor`, `system_administrator` |
| GET | `/api/doctor/visits/{id}` | `general_doctor`, `system_administrator` |
| GET | `/api/doctor/visits/{id}/history` | `general_doctor`, `system_administrator` |
| POST | `/api/consultations` | `general_doctor`, `system_administrator` |
| POST | `/api/diagnoses` | `general_doctor`, `system_administrator` |
| POST | `/api/prescriptions` | `general_doctor`, `system_administrator` |
| GET | `/api/testing-desk/orders` | `testing_desk_clerk`, `system_administrator` |
| POST | `/api/testing-desk/orders/{id}/route` | `testing_desk_clerk`, `system_administrator` |
| GET | `/api/laboratory/orders` | `laboratory_technician`, `system_administrator` |
| POST | `/api/laboratory/orders/{id}/start` | `laboratory_technician`, `system_administrator` |
| POST | `/api/laboratory/results` | `laboratory_technician`, `system_administrator` |
| GET | `/api/radiology/orders` | `radiographer`, `system_administrator` |
| POST | `/api/radiology/orders/{id}/start` | `radiographer`, `system_administrator` |
| POST | `/api/radiology/results` | `radiographer`, `system_administrator` |
| GET | `/api/cardiac/orders` | `cardiac_technician`, `system_administrator` |
| POST | `/api/cardiac/orders/{id}/start` | `cardiac_technician`, `system_administrator` |
| POST | `/api/cardiac/results` | `cardiac_technician`, `system_administrator` |
| GET | `/api/emergency/queue` | `emergency_doctor`, `emergency_nurse`, `system_administrator` |
| GET | `/api/emergency/visits/{id}` | `emergency_doctor`, `emergency_nurse`, `system_administrator` |
| POST | `/api/emergency/visits/{id}/{encounter,nurses,prescription,finish}` | Emergency role set; encounter/finish paths may use doctor-only checks |
| GET | `/api/billing/ticket-queue` | `cashier`, `system_administrator` |
| GET | `/api/billing/dashboard` | `cashier`, `system_administrator` |
| GET | `/api/billing/patients` | `cashier`, `system_administrator` |
| GET | `/api/billing/queue` | `cashier`, `system_administrator` |
| GET | `/api/billing/visits/{id}` | `cashier`, `system_administrator` |
| POST | `/api/billing/visits/{id}/ticket-payment` | `cashier`, `system_administrator` |
| GET | `/api/billing/visits/{id}/bill` | `cashier`, `system_administrator` |
| POST | `/api/billing/bills/{id}/items` | `cashier`, `system_administrator` |
| DELETE | `/api/billing/bills/{billId}/items/{itemId}` | `cashier`, `system_administrator` |
| POST | `/api/billing/bills/{id}/payments` | `cashier`, `system_administrator` |
| GET | `/api/billing/payments/{id}/receipt` | `cashier`, `system_administrator` |
| GET | `/api/specialists/referrals` | `resident_specialist`, `locum_specialist`, `system_administrator` |
| GET, POST | `/api/specialists/referrals/{id}` and `/accept`, `/outcome` | `resident_specialist`, `locum_specialist`, `system_administrator` |
| GET | `/api/specialists/outside-referrals/{id}` | `resident_specialist`, `locum_specialist`, `system_administrator` |
| GET | `/api/therapy/queue` | `therapist`, `system_administrator` |
| GET | `/api/therapy/referrals/{id}` | `therapist`, `system_administrator` |
| POST | `/api/therapy/referrals/{id}/sessions` | `therapist`, `system_administrator` |
| POST | `/api/therapy/referrals/{id}/complete` | `therapist`, `system_administrator` |
| GET | `/api/pharmacy/queue` | `pharmacist`, `system_administrator` |
| GET | `/api/pharmacy/visits/{id}` | `pharmacist`, `system_administrator` |
| POST | `/api/pharmacy/visits/{id}/prescription` | `pharmacist`, `system_administrator` |
| POST | `/api/pharmacy/visits/{id}/payments` | `pharmacist`, `system_administrator` |
| POST | `/api/pharmacy/visits/{id}/dispense` | `pharmacist`, `system_administrator` |
| GET | `/api/pharmacy/visits/{id}/dispensings` | `pharmacist`, `system_administrator` |
| GET | `/api/pharmacy/payments/{id}/receipt` | `pharmacist`, `system_administrator` |
| GET, POST | `/api/medical-aid/dashboard`, `/providers`, `/schemes`, `/members`, `/invoices`, `/authorisations`, `/claims`, `/reconciliation`, `/reports`, `/remittances` | Medical-aid, cashier, receptionist, and administrator combinations enforced per handler |
| PATCH/GET/POST | `/api/medical-aid/providers/{id}`, `/schemes/{id}`, `/members/{id}`, `/members/{id}/verification`, `/authorisations/{id}/decision`, `/claims/{id}`, `/invoices/{id}`, `/claims/{id}/submit`, `/resubmit`, `/response`, `/remittances/{id}/allocations` | Medical-aid, cashier, receptionist, and administrator combinations enforced per handler |

## 4. HTTP smoke baseline

PHP and MySQL are runnable here through XAMPP.

| Check | Baseline |
|---|---|
| Login page `/auth/login.php` | 200 |
| Health `/backend/index.php?route=/api/health` | 200 |
| `/frontend/dashboard.php` signed out | 200 (dashboard shell; client-side auth handling) |
| `/frontend/admin/dashboard.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/billing/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/emergency/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/reception/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/nursing/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/doctor/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/specialists/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/therapy/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/pharmacy/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/testing-desk/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/laboratory/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/radiology/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/cardiac/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `/frontend/medical-aid/index.php` signed out | 302 to `/auth/login.php?message=session-expired` |
| `frontend/signup.php` and `auth/signup.php` signed out | `frontend/signup.php` currently 200; `auth/signup.php` redirects based on server admin middleware |

## 5. Fresh database migration baseline

`hosp.sql` creates and uses `hospital_system`, and is intended to be imported before migrations.

Required migration order for a fresh database, based on stage dependencies and filenames:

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

A throwaway database test was performed. `hosp.sql` imported. `20261107_stage3_nursing.sql` failed with:

- MySQL error `1060 Duplicate column name 'symptoms'`
- Reason: `database/hosp.sql` already defines `nurse_assessments.symptoms`, while stage 3 adds it again.

Therefore `hosp.sql + migrations` are not currently clean as an end-to-end import sequence. The stage 3 migration is not safe to apply after the current base schema. Remaining migrations were not imported in that test because the sequence stopped at the first failure.
