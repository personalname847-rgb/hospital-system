-- Remove only records bearing the optional DEMO seed markers.
USE hospital_system;
START TRANSACTION;

CREATE TEMPORARY TABLE demo_seed_prescriptions (
    prescription_id INT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=MEMORY;

INSERT IGNORE INTO demo_seed_prescriptions (prescription_id)
SELECT DISTINCT item.prescription_id
FROM prescription_items item
INNER JOIN prescriptions prescription
    ON prescription.prescription_id = item.prescription_id
INNER JOIN visits visit ON visit.visit_id = prescription.visit_id
INNER JOIN patients patient ON patient.patient_id = visit.patient_id
WHERE patient.patient_number = 'DEMO-PAT-0003'
  AND visit.reason_for_visit = 'DEMO - example completed visit'
  AND item.instructions =
      'DEMO DATA ONLY - fictional record, not for clinical use';

DELETE FROM prescription_items
WHERE instructions =
      'DEMO DATA ONLY - fictional record, not for clinical use'
  AND prescription_id IN (
      SELECT prescription_id FROM demo_seed_prescriptions
  );

DELETE FROM prescriptions
WHERE prescription_id IN (
    SELECT prescription_id FROM demo_seed_prescriptions
)
  AND NOT EXISTS (
      SELECT 1 FROM prescription_items item
      WHERE item.prescription_id = prescriptions.prescription_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM dispensings dispensing
      WHERE dispensing.prescription_id = prescriptions.prescription_id
  );

DROP TEMPORARY TABLE demo_seed_prescriptions;

DELETE FROM payments
WHERE receipt_number = 'DEMO-RECEIPT-0001'
  AND NOT EXISTS (
      SELECT 1 FROM dispensings dispensing
      WHERE dispensing.payment_id = payments.payment_id
  );

DELETE item
FROM bill_items item
INNER JOIN bills bill ON bill.bill_id = item.bill_id
WHERE bill.bill_number = 'DEMO-BILL-0001'
  AND item.description = 'DEMO - fictional ticket fee'
  AND NOT EXISTS (
      SELECT 1 FROM medical_aid_claim_items claim_item
      WHERE claim_item.bill_item_id = item.bill_item_id
  );

DELETE FROM bills
WHERE bill_number = 'DEMO-BILL-0001'
  AND NOT EXISTS (
      SELECT 1 FROM payments payment
      WHERE payment.bill_id = bills.bill_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM bill_items item
      WHERE item.bill_id = bills.bill_id
  );

DELETE visit
FROM visits visit
INNER JOIN patients patient ON patient.patient_id = visit.patient_id
WHERE patient.patient_number IN (
    'DEMO-PAT-0001', 'DEMO-PAT-0002', 'DEMO-PAT-0003'
)
  AND visit.reason_for_visit IN (
      'DEMO - example visit awaiting nursing',
      'DEMO - example visit awaiting doctor',
      'DEMO - example completed visit'
  )
  AND NOT EXISTS (
      SELECT 1 FROM appointments appointment
      WHERE appointment.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM emergency_encounters encounter
      WHERE encounter.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM nurse_assessments assessment
      WHERE assessment.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM test_orders test_order
      WHERE test_order.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM consultations consultation
      WHERE consultation.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM diagnoses diagnosis
      WHERE diagnosis.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM specialist_referrals referral
      WHERE referral.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM outside_referrals referral
      WHERE referral.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM therapy_referrals referral
      WHERE referral.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM prescriptions prescription
      WHERE prescription.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM bills bill
      WHERE bill.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM dispensings dispensing
      WHERE dispensing.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM medical_aid_authorisations authorisation
      WHERE authorisation.visit_id = visit.visit_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM audit_log audit
      WHERE audit.visit_id = visit.visit_id
  );

DELETE patient
FROM patients patient
WHERE (
    (patient.patient_number = 'DEMO-PAT-0001'
        AND patient.national_id = 'DEMO-ID-0001')
    OR (patient.patient_number = 'DEMO-PAT-0002'
        AND patient.national_id = 'DEMO-ID-0002')
    OR (patient.patient_number = 'DEMO-PAT-0003'
        AND patient.national_id = 'DEMO-ID-0003')
)
  AND NOT EXISTS (
      SELECT 1 FROM visits visit
      WHERE visit.patient_id = patient.patient_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM appointments appointment
      WHERE appointment.patient_id = patient.patient_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM patient_medical_aid_memberships membership
      WHERE membership.patient_id = patient.patient_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM audit_log audit
      WHERE audit.patient_id = patient.patient_id
  );

COMMIT;
