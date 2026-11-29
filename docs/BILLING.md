# Cashier / Ticket Billing

The cashier module records ticket fees for visits in `awaiting_ticket_payment`.
It uses the shared `fee_catalog`, `bills`, `bill_items`, `payments`, and
`audit_log` tables. No schema migration is required.

Ticket amounts are read from the active `TICKET_DEMO` fee entry; the fee is a
sample/demo value, not a real hospital tariff. Cash payments are recorded as
approved. Card payments are simulated and labelled as such. Medical-aid
payments cannot be recorded at the ticket counter; they are posted to an
invoice only after an actual insurer remittance is entered and reconciled in
the Medical Aid module.

## Status transition

`awaiting_ticket_payment` → `awaiting_nurse`

In one database transaction the API creates or reuses the visit bill, adds the
ticket bill item if it is missing, records one approved payment and unique
receipt number, sets the bill to `partially_paid`, advances the visit, and
writes an audit entry. Emergency and medication-collection-only visits cannot
pay the ticket fee here. Medication-collection-only visits skip the ticket fee
and nursing; their medication charge is still expected to be paid at the
pharmacy payment point (working assumption to confirm).

## API endpoints

All endpoints require an authenticated `cashier` or `system_administrator`.
Changing requests require the existing `X-CSRF-Token` header. Amounts are
server-calculated from `fee_catalog`; clients cannot supply the charge amount.

| Method | Route | Request | Result |
|---|---|---|---|
| GET | `/api/billing/queue` | Optional `search` query (patient number, name, or visit ID) | Eligible visits and current ticket fee |
| POST | `/api/billing/visits/{visit_id}/ticket-payment` | `{"payment_method":"cash"}`; also accepts `card` (simulated) | Payment, receipt number, bill state, and visit state |
| GET | `/api/billing/payments/{payment_id}/receipt` | None | Approved payment, bill, visit, patient, and bill items |

With XAMPP, the endpoints are called using the existing entry point and `route`
query parameter. For example:

`GET http://localhost/hospital-system/backend/index.php?route=/api/billing/queue`

Successful POST response example:

```json
{
  "success": true,
  "message": "Ticket payment recorded; visit sent to nursing.",
  "data": {
    "payment_id": 41,
    "receipt_number": "RCT-20261107-A1B2C3D4E5F6",
    "bill_id": 12,
    "bill_number": "BILL-20261107-A1B2C3D4E5F6",
    "bill_total": "10.00",
    "amount": "10.00",
    "payment_method": "cash",
    "is_simulated": false,
    "payment_status": "approved",
    "bill_status": "partially_paid",
    "visit_id": 25,
    "visit_status": "awaiting_nurse"
  }
}
```

IDs and fee amounts vary with the local database. API errors use the existing
JSON error shape and HTTP status codes. Invalid payment methods return 422;
ineligible or already-paid visits return 409; missing visits or receipts return
404.

## Browser testing

1. Start Apache and MySQL in XAMPP and open
   `http://localhost/hospital-system/frontend/billing/`.
2. Sign in with an active cashier account (or system administrator).
3. Create a normal walk-in, school-appointment, or referral visit at Reception.
4. Confirm the visit appears in the queue, with its source and source
   organization where present.
5. Select a payment method and click **Take payment**. Confirm the receipt link
   appears and the visit disappears from the queue.
6. Open/print the receipt. Confirm its payment, patient, visit, and ticket
   charge details.
7. Open Nursing and confirm that visit appears in its queue.
8. Confirm emergency and medication-collection-only visits do not appear in
   Cashier. A direct payment attempt for either returns HTTP 409.

## Postman testing

1. Sign in using the existing login endpoint and retain the session cookie.
2. Call `GET /backend/index.php?route=/api/auth/me` with that cookie; copy
   `data.csrf_token`.
3. Call `GET /backend/index.php?route=/api/billing/queue` with the same cookie.
   To search, append `&search=<patient-number-or-name-or-visit-id>`.
4. Post to
   `/backend/index.php?route=/api/billing/visits/{visit_id}/ticket-payment`
   with the same cookie, `Content-Type: application/json`,
   `X-CSRF-Token: <token>`, and body `{"payment_method":"cash"}`.
5. Verify the response is HTTP 201, the bill is `partially_paid`, and the visit
   is `awaiting_nurse`. Fetch the receipt with
   `/backend/index.php?route=/api/billing/payments/{payment_id}/receipt`.
6. Repeat with `card` on a separate eligible visit and confirm
   `is_simulated: true`. Verify `medical_aid` is rejected at this endpoint and
   use Medical Aid reconciliation only for actual remittances. Try an invalid method, a completed/paid visit, an
   emergency visit, and a medication-only visit; they must not be charged.

The project is an academic prototype; payment-provider integrations are not
implemented.

## Fee catalog view and CSV import

The **Active configured fees** section on Billing / Recent payments is
read-only. Search and category filters are calculated in the browser; category
is derived from the fee-code prefix and is not stored in `fee_catalog`.
Administrators can use **Manage fees** for individual changes or open the
separate **Fee import** page for CSV imports.

The import columns are `fee_code`, `description`, optional `category`,
`amount`, `currency_code`, `is_active`, and `cashier_addable`. Category is
preview-only. CSVs are read in browser memory and normalized rows are sent as
JSON to `POST /api/admin/fees/import`; the CSV is never saved to the server or
queued offline. The endpoint requires a system administrator and the existing
CSRF token. Imports are limited to 1 MB and 500 rows, revalidated on the
server, and applied in one transaction. Re-importing unchanged rows does not
change fee data.
The current-fee API supports an `offset` query parameter in 250-row pages so
the export and deactivation preview include the complete catalog.

The JSON request contains `file_name`, `mark_demo`, `deactivate_missing`,
`skip_errors`, and `rows`; each row contains the fee columns above plus its
source row number. The response reports `created`, `updated`, `unchanged`,
`skipped`, `rejected`, and `deactivated` counts. A rejected import applies no
fee changes; when **Skip error rows** is selected, only valid rows are applied.

Protected workflow codes are
`TICKET_DEMO`, `TEST_BLOOD_DEMO`, `TEST_GLUCOSE_DEMO`, `TEST_URINE_DEMO`,
`TEST_PREGNANCY_DEMO`, `TEST_PAP_SMEAR_DEMO`, `TEST_X_RAY_DEMO`, `TEST_ECG_DEMO`,
`THERAPY_SESSION_DEMO`, `EMERGENCY_CARE_DEMO`, `MINOR_TREATMENT_DEMO`, and
`OUTSIDE_TESTS_MANUAL`. The importer never renames or deactivates these codes;
the last code must remain `0.00` for manual entry. Department-managed code
prefixes (`TICKET`, `TEST`, `THERAPY`, `MEDICATION`, `MINOR`, `EMERGENCY`,
`OUTSIDE`) are never cashier-addable. Any forced cashier-addability change is
shown in the preview.

Imported values are academic demo configuration, not approved hospital
tariffs. Mark-as-DEMO is enabled by default. Deactivating fees absent from a
file is optional and disabled by default; protected workflow codes are never
deactivated.

## Consolidated bills and pharmacy settlement

The cashier's ticket queue remains the entry-payment workflow. Subsequent
test, minor-treatment, emergency, outside-referral, therapy, and medication
charges are added to the same visit bill and are settled at the pharmacy
payment point. Pharmacy payment, dispensing, stock updates, retry handling,
and medication-only visits are documented in
[`PHARMACY.md`](./PHARMACY.md). These features require the
`20261108_fee_management_and_cashier_services.sql` migration on an existing
database; fresh imports use `database/hosp.sql`.

The billing API also exposes authenticated bill retrieval and item/payment
operations under `/api/billing/visits/{id}`, `/api/billing/bills/{id}/items`,
and `/api/billing/bills/{id}/payments`. The exact methods and fields are
provisional; see `docs/API_MAPPING.md` and the Pharmacy documentation before
using them from Postman.
