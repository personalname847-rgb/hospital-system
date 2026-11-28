# CareBridge patient-journey demo script

CareBridge is an academic prototype using fictional data. It is not a clinical
system, and no real patient information, clinical decisions, insurer
credentials, or real payment details should be entered. API routes are
provisional until reconciled with Person 3's specification.

This script follows the current live project copy. It includes the implemented
journey and identifies the branches that currently stop because their
downstream module is missing.

## 1. Before the demo

1. Start Apache and MySQL in XAMPP. Use the existing `hospital_system`
   database settings; do not create or alter database rows manually for this
   demo.
2. Confirm the schema and the existing-database migrations described in
   [Nursing](./NURSING.md), [Doctor](./DOCTOR.md), [Testing](./STAGE5_TESTING.md),
   [Specialist](./SPECIALIST.md), and [Medical Aid](./MEDICAL_AID.md) are
   already applied. Each migration is run once only. Fresh imports use
   `database/hosp.sql`.
3. Open `http://localhost/hospital-system/auth/login.php` and sign in with the
   existing system-administrator account. It is not seeded and cannot be
   created from the Staff accounts form.
4. From the dashboard, click **Staff accounts**. For each account below, enter
   its display name and username, choose the listed role, set a unique local
   password of at least 12 characters, then click **Create account**. The role
   list must finish loading before the button becomes enabled. Do not put
   passwords in this document or reuse a real password.

| Fictional display name | Username | Role to select |
|---|---|---|
| Demo Receptionist | `demo_reception` | receptionist |
| Demo Cashier | `demo_cashier` | cashier |
| Demo Nurse | `demo_nurse` | nurse |
| Demo General Doctor | `demo_doctor` | general doctor |
| Demo Testing Desk Clerk | `demo_testdesk` | testing desk clerk |
| Demo Laboratory Technician | `demo_lab` | laboratory technician |
| Demo Radiographer | `demo_radiology` | radiographer |
| Demo Cardiac Technician | `demo_cardiac` | cardiac technician |
| Demo Resident Specialist | `demo_resident` | resident specialist |
| Demo Locum Specialist | `demo_locum` | locum specialist |
| Demo Therapist | `demo_therapist` | therapist |
| Demo Pharmacist | `demo_pharmacist` | pharmacist |
| Demo Emergency Doctor | `demo_emergency_doc` | emergency doctor |
| Demo Emergency Nurse | `demo_emergency_nurse` | emergency nurse |

If the Medical Aid migration has been applied, also create `demo_aid` with the
`medical aid officer` role. It adds that role to the list. The emergency and
pharmacy accounts are included for the intended role set, but currently have
no corresponding working browser/API workflow.

The Staff accounts link is available to an administrator from
`http://localhost/hospital-system/frontend/dashboard.php`. Account creation is
admin-only; public signup is disabled.
If a username is already present from a previous demo, use a unique suffix
rather than trying to create it again.

Use clearly fictional names and leave National ID blank. For example, use a
different patient name and date of birth for each separate scenario so the
duplicate-patient warning does not interrupt the demo. Avoid real-looking
identifiers. The seeded fee and medicine amounts are samples, not real prices.

## 2. Normal visit, ticket payment, and in-house test

### Reception

1. Sign out and sign in as `demo_reception`.
2. Open `http://localhost/hospital-system/frontend/reception/index.php`.
3. Under **Register a new patient**, enter a fictional name (for example,
   `Demo Normal`), a fictional date of birth, and select **Unknown** for
   gender. Leave National ID, phone, and address blank. Click **Register
   patient**.
4. Confirm the success notice and generated patient number. Search by that
   patient number under **Find an existing patient**, then select the patient.
5. Under **Start a visit**, leave **Standard arrival** and **Walk-in**
   selected. Click **Confirm and start visit**.

**Expected:** the visit appears with status `awaiting_ticket_payment`.

### Cashier ticket payment

1. Sign in as `demo_cashier` and open
   `http://localhost/hospital-system/frontend/billing/`.
2. Find the new visit in **Awaiting ticket payment**. Select **Cash**, then
   click **Take payment**.
3. Follow the **Print receipt** link and confirm it shows the patient, visit,
   ticket charge, payment method, and receipt number.
4. For a separate normal visit, repeat the payment and choose **Card
   (simulated)** instead of **Cash**.

**Expected:** the visit advances to `awaiting_nurse`; the ticket payment and
receipt are recorded. The displayed fee is a demo value.
The card receipt labels its payment as simulated; it is not a real card charge.

### Nursing and test order

1. Sign in as `demo_nurse` and open
   `http://localhost/hospital-system/frontend/nursing/index.php`.
2. In **Patients awaiting nursing assessment**, open the visit.
3. Enter fictional text in **Main complaint**, **Symptoms**, and **Nursing
   notes / observations**. Leave vital signs blank. Click **Save assessment**.
4. Select **Send for in-house tests**, check **Blood**, then click **Confirm
   decision**.

**Expected:** the saved assessment remains visible and the visit becomes
`awaiting_tests` with a blood order.

### Testing desk and laboratory

1. Sign in as `demo_testdesk` and open
   `http://localhost/hospital-system/frontend/testing-desk/index.php`.
2. Find the blood order and click **Route patient**. Confirm the browser
   prompt.
3. Sign in as `demo_lab` and open
   `http://localhost/hospital-system/frontend/laboratory/index.php`.
4. Find the routed order. Click **Start test** and confirm. Click **Record
   result**, enter a clearly fictional workflow-test result (not a clinical
   result), then click **Save final result** and confirm.

**Expected:** the order is completed, its result is retained, and the visit
can be opened from the General Doctor queue.

### Doctor diagnosis

1. Sign in as `demo_doctor` and open
   `http://localhost/hospital-system/frontend/doctor/index.php`.
2. Open the ready visit and review the nursing assessment and test result.
3. In **Record consultation**, enter fictional text in **Presenting complaint**
   and optional notes. Click **Save consultation**.
4. In **Diagnosis and next step**, leave **Was a diagnosis made?** as **Yes**,
   leave **Next step** as **Diagnosis and treatment plan**, enter fictional
   text in the required diagnosis and treatment-plan fields, and click **Save
   decision**. Do not add a prescription for this branch.

**Expected:** the diagnosis and consultation are retained. The current code
marks a diagnosis without prescription or therapy as `completed`; this does
not prove that all bill items have been settled. See the known limitations
below.

## 3. Retest

Use a separate fictional patient and normal visit, complete ticket payment,
assessment, and the first blood test as above, and open the visit as
`demo_doctor` after the result is available.

1. Save a consultation if the visit has none awaiting a decision.
2. In **Diagnosis and next step**, select **No** for **Was a diagnosis made?**
   and **Order more in-house tests** for **Next step**.
3. Check **Blood** and click **Save decision**.
4. As `demo_testdesk`, click **Route patient** for the new blood order and
   confirm. As `demo_lab`, click **Start test**, then **Record result**, enter
   a second fictional workflow-test result, and click **Save final result**.
5. Reopen the visit as `demo_doctor`.

**Expected:** the second order is a new retest linked to the earlier blood
order. Both orders and their results remain visible; the new result is not
written over the old one.

## 4. Specialist referral

Use a separate visit that is ready for the doctor.

1. As `demo_doctor`, open the visit and save a consultation.
2. Select **No** for **Was a diagnosis made?** and **Refer to resident / locum
   specialist** for **Next step**.
3. Choose **Demo Resident Specialist** in the specialist list, enter fictional
   text in **Referral reason**, and click **Save decision**.
4. Sign in as `demo_resident` and open
   `http://localhost/hospital-system/frontend/specialists/`.
5. Open the assigned referral, click **Accept referral**, choose **Diagnosed**,
   enter fictional consultation and diagnosis text, and click **Save outcome**.
   Leave therapy and prescription unchecked for this example.

**Expected:** the referral is assigned to the resident, then completed with
the diagnosis retained. With no therapy or prescription, the visit is marked
`completed` by the current code.

## 5. Outside referral

Use another doctor-ready visit and repeat the doctor consultation/referral
steps, assigning it to `Demo Locum Specialist`.

1. As `demo_locum`, open the referral, click **Accept referral**, and select
   **Undiagnosed — refer outside**.
2. Enter a fictional provider such as `DEMO Outside Clinic`, a fictional
   clinical summary, and a clearly labelled demo amount in **Outside tests
   charge (manual amount)**. Click **Save outcome**.
3. Open the specialist **Outside referrals** view and click the referral
   link to review its printable summary.

**Expected:** the outside referral is stored and an unpaid outside-tests bill
item is created; the visit becomes `awaiting_payment`. This is a manual demo
charge, not a real outside-provider fee. The current app has no pharmacy
payment workflow to settle it.

## 6. Therapy

Use another doctor-ready visit.

1. As `demo_doctor`, open the visit and save a consultation.
2. Select **Yes** for **Was a diagnosis made?** and **Diagnosis and treatment
   plan** for **Next step**. Enter fictional diagnosis and plan text.
3. Check **Refer for in-house therapy**; enter a fictional **Therapy type**
   and **Therapy referral reason**. Leave the prescription blank for this
   branch, then click **Save decision**.
4. Sign in as `demo_therapist` and open
   `http://localhost/hospital-system/frontend/therapy/`.
5. Open the referral, enter fictional text in **Session notes**, and click
   **Save session**. After at least one session is recorded, click **Complete
   therapy**.

**Expected:** each session and its demo fee item are retained; after therapy
the visit becomes `awaiting_payment` when there is no active prescription.
The charge cannot currently be settled in the browser because the pharmacy
payment module is absent.

## 7. Emergency arrival

1. Sign in as `demo_reception` and open the Reception page.
2. Under **Register a new patient**, check **Emergency temporary record**.
   Leave the temporary patient's name and date of birth blank if unavailable,
   select **Unknown** for gender, and click **Register patient**.
3. Select that patient. Under **Start a visit**, select **Emergency** and click
   **Confirm and start visit**.

**Expected:** Reception creates an emergency visit with status
`emergency_in_progress`. **Stop here:** the live copy has no emergency
department page or emergency API handlers to assign emergency clinicians,
record treatment, or route the encounter onward. The emergency accounts do
not unlock a missing module.

## 8. Medication-collection-only arrival and pharmacy payment

1. At Reception, select or register a fictional patient.
2. Under **Start a visit**, select **Medication collection only** and click
   **Confirm and start visit**.

**Expected:** the visit becomes `awaiting_pharmacy` and skips ticket payment
and nursing. **Stop here:** the live copy has no pharmacy page, pharmacy API,
dispensing, stock update, or pharmacy-payment workflow. A pharmacist account
does not make the missing workflow available. Prescriptions created by a
doctor also route to `awaiting_pharmacy` and cannot currently be paid or
dispensed.

## 9. Medical Aid

The Medical Aid module is a manual-records workflow; it does not contact an
insurer and does not provide simulated insurer approvals. Use fictional
records only, and never represent a made-up response or remittance as real.

1. As a `receptionist` or `medical aid officer`, open
   `http://localhost/hospital-system/frontend/medical-aid/providers.php`.
   Register a clearly fictional provider and scheme.
2. Open **Members** in the Medical Aid sidebar. Link an existing fictional
   patient by patient ID, choose the scheme, enter fictional membership details,
   and click **Register membership**.
3. Open **Verification**. Enter the membership ID, choose **Verified
   manually**, and click **Record verification** only if a real staff
   verification was performed for this test data. This is not an insurer API
   check.
4. To prepare a claim, use an existing visit invoice that is eligible for the
   verified fictional membership. Sign in as `demo_cashier` and open
   `http://localhost/hospital-system/frontend/medical-aid/claims.php`.
5. Click **Prepare claim**, select the verified membership and actual invoice
   items to be considered, then click **Create draft claim**. The invoice and
   services are reused; no duplicate bill is created.
6. Open the new claim from the **Claims** list. Enter a submission reference
   and click **Record submission** only when an actual claim was sent through
   an authorized test process.
7. For a submitted claim, enter the actual response fields and click **Record
   insurer response** only when the response came from an actual authorized
   test fixture/insurer communication.
8. Open **Remittances**, enter an actual received payment reference, amount,
   and received time, then click **Record remittance**. Open **Reconciliation**,
   enter the remittance ID and approved claim ID, enter the allocation amount,
   and click **Allocate received funds**.

**Expected:** claim events and manual records remain visible. A real remittance
allocation creates a medical-aid payment against the existing invoice. Without
an authorized response and actual remittance, stop before recording approval,
funds, or payment; a complete medical-aid payment cannot be demonstrated with
fictional values alone.

## 10. Code-walk results and current blockers

Implemented in the live copy: patient registration and visit routing, normal
ticket payment by cash or simulated card, nurse assessment and routing,
approved in-house test orders and results, new orders for retests, doctor
consultations/diagnoses, specialist referrals/outside-referral records,
therapy sessions, and manual Medical Aid records. The test catalogue is
limited to blood, glucose, urine, pregnancy, pap smear, X-ray, and ECG.

The full journey cannot currently complete:

- **Emergency:** Reception creates `emergency_in_progress`, but no emergency
  page/API workflow exists for clinicians or treatment.
- **Medication-only and prescribed medicines:** Reception/doctor route to
  `awaiting_pharmacy`, but no pharmacy payment, dispensing, or stock workflow
  exists.
- **Deferred charges:** Minor-treatment, outside-referral, and therapy fees
  can leave a visit `awaiting_payment`; there is no pharmacy settlement path.
- **Completion vs. unpaid bill:** doctor/specialist diagnosis without therapy
  or prescription can set the visit to `completed` even when prior test bill
  items remain unpaid. Do not treat visit status alone as proof of bill
  settlement.
- **Medical Aid:** verification, claim responses, and remittances are
  staff-entered records. There is no external insurer integration or
  simulated approval; actual response/remittance evidence is required to
  complete payment reconciliation.

Two confirmed account-setup defects were corrected while walking the demo:
duplicate usernames now use the existing MySQL duplicate-key classifier, and
the dashboard's **Staff accounts** link now opens the admin user page instead
of the closed public-signup page.

This was a code and page-flow walkthrough, not a live end-to-end run against
the local database. No accounts, patients, payments, or other database rows
were created during this work.
