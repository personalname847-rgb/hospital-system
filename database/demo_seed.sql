-- Optional, fictional dashboard demo data only. This file is never run automatically.
-- It creates no users, passwords, or credentials. All patient records are DEMO.
-- Import after hosp.sql/migrations and after at least one active staff account exists.

USE hospital_system;
START TRANSACTION;

INSERT IGNORE INTO patients
    (patient_number, national_id, first_name, last_name, date_of_birth, gender, phone, address)
VALUES
    ('DEMO-PAT-0001', 'DEMO-ID-0001', 'DEMO Ada', 'Example', '1990-04-12', 'female',
     NULL, 'DEMO address - fictional'),
    ('DEMO-PAT-0002', 'DEMO-ID-0002', 'DEMO Ben', 'Sample', '1984-09-23', 'male',
     NULL, 'DEMO address - fictional'),
    ('DEMO-PAT-0003', 'DEMO-ID-0003', 'DEMO Casey', 'Fiction', '2001-01-08', 'unknown',
     NULL, 'DEMO address - fictional');

INSERT INTO visits (patient_id, arrived_at, reason_for_visit, reception_notes, status)
SELECT patient.patient_id, CURRENT_TIMESTAMP,
       'DEMO - example visit awaiting nursing', 'DEMO DATA ONLY',
       'awaiting_nurse'
FROM patients patient
WHERE patient.patient_number = 'DEMO-PAT-0001'
  AND NOT EXISTS (
      SELECT 1 FROM visits visit
      WHERE visit.patient_id = patient.patient_id
        AND visit.reason_for_visit = 'DEMO - example visit awaiting nursing'
  );

INSERT INTO visits (patient_id, arrived_at, reason_for_visit, reception_notes, status)
SELECT patient.patient_id, CURRENT_TIMESTAMP,
       'DEMO - example visit awaiting doctor', 'DEMO DATA ONLY',
       'awaiting_doctor'
FROM patients patient
WHERE patient.patient_number = 'DEMO-PAT-0002'
  AND NOT EXISTS (
      SELECT 1 FROM visits visit
      WHERE visit.patient_id = patient.patient_id
        AND visit.reason_for_visit = 'DEMO - example visit awaiting doctor'
  );

INSERT INTO visits (patient_id, arrived_at, reason_for_visit, reception_notes, status)
SELECT patient.patient_id, CURRENT_TIMESTAMP,
       'DEMO - example completed visit', 'DEMO DATA ONLY',
       'completed'
FROM patients patient
WHERE patient.patient_number = 'DEMO-PAT-0003'
  AND NOT EXISTS (
      SELECT 1 FROM visits visit
      WHERE visit.patient_id = patient.patient_id
        AND visit.reason_for_visit = 'DEMO - example completed visit'
  );

INSERT INTO bills (visit_id, bill_number, total_amount, status)
SELECT visit.visit_id, 'DEMO-BILL-0001', fee.default_amount, 'paid'
FROM visits visit
INNER JOIN patients patient ON patient.patient_id = visit.patient_id
INNER JOIN fee_catalog fee ON fee.fee_code = 'TICKET_DEMO' AND fee.is_demo = 1
WHERE patient.patient_number = 'DEMO-PAT-0003'
  AND visit.reason_for_visit = 'DEMO - example completed visit'
  AND NOT EXISTS (
      SELECT 1 FROM bills existing_bill WHERE existing_bill.visit_id = visit.visit_id
  )
LIMIT 1;

INSERT INTO bill_items
    (bill_id, fee_id, charge_type, description, quantity, unit_amount)
SELECT bill.bill_id, fee.fee_id, 'ticket',
       'DEMO - fictional ticket fee', 1, fee.default_amount
FROM bills bill
INNER JOIN visits visit ON visit.visit_id = bill.visit_id
INNER JOIN patients patient ON patient.patient_id = visit.patient_id
INNER JOIN fee_catalog fee ON fee.fee_code = 'TICKET_DEMO' AND fee.is_demo = 1
WHERE bill.bill_number = 'DEMO-BILL-0001'
  AND patient.patient_number = 'DEMO-PAT-0003'
  AND NOT EXISTS (
      SELECT 1 FROM bill_items item
      WHERE item.bill_id = bill.bill_id
        AND item.description = 'DEMO - fictional ticket fee'
  );

INSERT INTO payments
    (bill_id, payment_method, amount, status, receipt_number, is_simulated, paid_at)
SELECT bill.bill_id, 'cash', bill.total_amount, 'approved',
       'DEMO-RECEIPT-0001', 1, CURRENT_TIMESTAMP
FROM bills bill
WHERE bill.bill_number = 'DEMO-BILL-0001'
  AND NOT EXISTS (
      SELECT 1 FROM payments payment
      WHERE payment.receipt_number = 'DEMO-RECEIPT-0001'
  );

SELECT LAST_INSERT_ID(0);
INSERT INTO prescriptions (visit_id, prescribed_by_user_id, status)
SELECT visit.visit_id, staff.user_id, 'active'
FROM visits visit
INNER JOIN patients patient ON patient.patient_id = visit.patient_id
INNER JOIN users staff ON staff.is_active = 1
WHERE patient.patient_number = 'DEMO-PAT-0003'
  AND visit.reason_for_visit = 'DEMO - example completed visit'
  AND NOT EXISTS (
      SELECT 1 FROM prescriptions prescription
      WHERE prescription.visit_id = visit.visit_id
        AND prescription.status = 'active'
  )
ORDER BY staff.user_id
LIMIT 1;
SET @demo_seed_prescription_id = LAST_INSERT_ID();

INSERT INTO prescription_items
    (prescription_id, medicine_id, quantity, instructions)
SELECT prescription.prescription_id, medicine.medicine_id, 1,
       'DEMO DATA ONLY - fictional record, not for clinical use'
FROM prescriptions prescription
INNER JOIN visits visit ON visit.visit_id = prescription.visit_id
INNER JOIN patients patient ON patient.patient_id = visit.patient_id
INNER JOIN medicines medicine
    ON medicine.medicine_name = 'DEMO - General example medicine (replace before use)'
WHERE patient.patient_number = 'DEMO-PAT-0003'
  AND visit.reason_for_visit = 'DEMO - example completed visit'
  AND prescription.prescription_id = @demo_seed_prescription_id;

COMMIT;
