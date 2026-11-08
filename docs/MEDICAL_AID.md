# Medical Aid / Insurance

The Medical Aid module uses existing patient, visit, invoice (`bills` and
`bill_items`) and payment records. It does not create duplicate patient,
service, invoice or billing records. The API names and payloads below are
provisional until the team's API specification is available.

This is an academic prototype. There is no insurer API, provider credential,
automatic eligibility decision or simulated insurer approval. Staff-entered
verification, authorisation and claim-response records are labelled manual.
No document upload is provided; references and notes can be recorded instead.

## Setup

1. Start Apache and MySQL in XAMPP and import/fix the existing core schema.
2. Run [`database/migrations/20261109_medical_aid.sql`](../database/migrations/20261109_medical_aid.sql)
   once against the existing `hospital_system` database.
3. Use **Staff accounts** to create a `medical_aid_officer` account. The
   migration adds this role without changing existing role IDs.
4. Sign in at `/frontend/medical-aid/`. Cashiers have claim, remittance and
   reconciliation access. Receptionists can link existing patients and record
   manual membership checks. Officers and administrators can use the whole
   module. Every API write requires the existing session and CSRF header.

The migration is additive. It keeps existing scheme, membership and payment
rows; legacy schemes have no insurer contact until linked to a provider. Run
the migration only once. The existing base schema must be valid and loaded
first.

## Workflow

1. Register an insurer and one or more schemes.
2. From Reception, open an existing patient's details and choose **Medical
   aid**, or open **Members** directly. Link that existing patient to the
   principal membership or a dependant. Duplicate patient/scheme/member
   registrations are rejected.
3. Record a manual membership check. Membership entry alone stays
   **unverified**. Updating policy details resets the status to unverified and
   keeps the previous values in membership history.
4. Optionally record a service authorisation request and then enter the actual
   response provided to staff. Pending requests are not represented as
   approved coverage.
5. In **Claims**, select an existing invoice and specific billed services.
   The amount requested for a service cannot exceed its invoice charge, and an
   invoice can have only one claim. Submission references and insurer responses
   are entered by staff. Rejected or partially approved claims may be corrected
   and resubmitted with their prior events retained.
6. Record an actual remittance reference and amount. Reconcile it against an
   approved claim. Each allocation creates a non-simulated
   `payments.payment_method = medical_aid` payment against the existing bill.
   Partial allocations are supported; allocations cannot exceed either the
   received remittance or the amount approved by the insurer. The invoice
   balance remains its billed total less recorded approved payments.

Medical-aid payments are no longer available as a simulated cashier ticket
payment. The ticket endpoint accepts cash or the existing simulated card
method only. The existing ticket fee and visit flow are otherwise unchanged.

## Provisional API

All routes use `backend/index.php?route=<path>`, JSON request/response bodies,
authenticated sessions and role checks. Mutating methods also require
`X-CSRF-Token`.

| Method | Route | Access / use |
|---|---|---|
| GET | `/api/medical-aid/dashboard` | Officer, cashier, administrator: module statistics |
| GET, POST | `/api/medical-aid/providers` | Read: module staff; create: officer, receptionist, administrator |
| PATCH | `/api/medical-aid/providers/{id}` | Officer, receptionist, administrator |
| GET, POST | `/api/medical-aid/schemes` | Read: module staff; create: officer, receptionist, administrator |
| PATCH | `/api/medical-aid/schemes/{id}` | Officer, receptionist, administrator |
| GET, POST | `/api/medical-aid/members` | Read: module staff; create: officer, receptionist, administrator |
| GET, PATCH | `/api/medical-aid/members/{id}` | Read: module staff; update: officer, receptionist, administrator |
| POST | `/api/medical-aid/members/{id}/verification` | Officer, receptionist, administrator; records manual result |
| GET, POST | `/api/medical-aid/authorisations` | Read: module staff; request: officer, receptionist, administrator |
| POST | `/api/medical-aid/authorisations/{id}/decision` | Officer, receptionist, administrator |
| GET | `/api/medical-aid/invoices` | Officer, cashier, administrator; existing eligible invoices only |
| GET | `/api/medical-aid/invoices/{id}` | Officer, cashier, administrator; invoice items and verified memberships |
| GET, POST | `/api/medical-aid/claims` | Officer, cashier, administrator; list or create a draft |
| GET | `/api/medical-aid/claims/{id}` | Officer, cashier, administrator |
| POST | `/api/medical-aid/claims/{id}/submit` | Officer, cashier, administrator |
| POST | `/api/medical-aid/claims/{id}/resubmit` | Officer, cashier, administrator |
| POST | `/api/medical-aid/claims/{id}/response` | Officer, cashier, administrator; staff-entered response |
| GET, POST | `/api/medical-aid/remittances` | Officer, cashier, administrator |
| POST | `/api/medical-aid/remittances/{id}/allocations` | Officer, cashier, administrator |
| GET | `/api/medical-aid/reconciliation` | Officer, cashier, administrator |
| GET | `/api/medical-aid/reports` | Officer, cashier, administrator |

## Browser / Postman check

1. Create a provider and scheme, then link a fictional patient already in the
   database to a principal membership.
2. Confirm a newly entered membership is shown as **unverified**. Record a
   manual verification and check its timestamp, staff name and history.
3. Create a real bill through existing clinical workflows. Confirm only that
   invoice appears in the unclaimed invoice list for a current verified member.
4. Prepare a claim from selected `bill_items`, submit a reference, then enter a
   pending, approved, partially approved or rejected response. Confirm details
   and events are preserved. Resubmit a rejection with a new reference and
   corrected service amounts.
5. Record a remittance from an actual test payment reference, allocate part of
   it to an approved claim, and confirm a non-simulated `payments` row is
   created and the bill balance decreases by exactly the allocation. Reconcile
   a second partial payment and verify the claim becomes paid only when its
   approved amount has been received.
6. Try an expired/unverified member, duplicate member, duplicate claim,
   mismatched provider, over-limit claim, duplicate remittance reference,
   over-allocation and an unauthorised role; each must be rejected.

Use fictional patient data only. Do not enter real insurer credentials or
patient records.
