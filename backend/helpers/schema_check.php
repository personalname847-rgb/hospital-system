<?php

declare(strict_types=1);

function getMissingSchemaUpdates(PDO $database): array
{
    $requiredTables = [
        'patients' => 'database/hosp.sql',
        'visits' => 'database/hosp.sql',
        'users' => 'database/hosp.sql',
        'bills' => 'database/hosp.sql',
        'bill_items' => 'database/hosp.sql',
        'payments' => 'database/hosp.sql',
        'fee_catalog' => 'database/hosp.sql',
        'audit_log' => 'database/hosp.sql',
        'specialist_referrals' => 'database/hosp.sql',
        'outside_referrals' => 'database/hosp.sql',
        'nurse_assessments' => 'database/hosp.sql',
        'therapy_referrals' => 'database/hosp.sql',
        'medical_aid_schemes' => 'database/hosp.sql',
        'patient_medical_aid_memberships' => 'database/hosp.sql',
        'medical_aid_providers' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_membership_history' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_verifications' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_authorisations' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_claims' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_claim_items' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_claim_events' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_remittances' => 'database/migrations/20261109_medical_aid.sql',
        'medical_aid_remittance_allocations' => 'database/migrations/20261109_medical_aid.sql',
        'api_idempotency' => 'database/migrations/20261110_offline_idempotency.sql',
        'login_attempts' => 'database/migrations/20261129_login_attempt_lockout.sql',
    ];
    $requiredColumns = [
        'fee_catalog' => [
            'currency_code' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'cashier_addable' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'updated_at' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'updated_by_user_id' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
        ],
        'bill_items' => [
            'client_request_id' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'created_by_user_id' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'is_voided' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'voided_at' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
            'voided_by_user_id' => 'database/migrations/20261108_fee_management_and_cashier_services.sql',
        ],
        'medical_aid_schemes' => [
            'provider_id' => 'database/migrations/20261109_medical_aid.sql',
            'updated_at' => 'database/migrations/20261109_medical_aid.sql',
        ],
        'patient_medical_aid_memberships' => [
            'policy_number' => 'database/migrations/20261109_medical_aid.sql',
            'relationship' => 'database/migrations/20261109_medical_aid.sql',
            'principal_membership_id' => 'database/migrations/20261109_medical_aid.sql',
            'expiry_date' => 'database/migrations/20261109_medical_aid.sql',
            'verification_status' => 'database/migrations/20261109_medical_aid.sql',
            'created_by_user_id' => 'database/migrations/20261109_medical_aid.sql',
            'updated_at' => 'database/migrations/20261109_medical_aid.sql',
        ],
        'specialist_referrals' => [
            'accepted_at' => 'database/migrations/20261129_specialist_accepted_at_guard.sql',
        ],
        'outside_referrals' => [
            'specialist_referral_id' => 'database/migrations/20261107_stage9_specialist_referrals.sql',
        ],
        'visits' => [
            'nursing_assigned_to_user_id' => 'database/migrations/20261108_nursing_assignment.sql',
            'nursing_started_at' => 'database/migrations/20261108_nursing_assignment.sql',
        ],
        'nurse_assessments' => [
            'symptoms' => 'database/migrations/20261107_stage3_nursing.sql',
            'symptom_duration' => 'database/migrations/20261107_stage3_nursing.sql',
        ],
        'therapy_referrals' => [
            'client_request_id' => 'database/migrations/20261107_stage10_therapy_idempotency.sql',
        ],
        'payments' => [
            'client_request_id' => 'database/migrations/20261107_stage11_pharmacy_payment_idempotency.sql',
            'client_request_hash' => 'database/migrations/20261107_stage11_pharmacy_payment_idempotency.sql',
        ],
    ];

    $tableStatement = $database->query(
        'SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_TYPE = \'BASE TABLE\''
    );
    $existingTables = array_fill_keys(
        $tableStatement->fetchAll(PDO::FETCH_COLUMN),
        true
    );
    $columnStatement = $database->query(
        'SELECT TABLE_NAME, COLUMN_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()'
    );
    $existingColumns = [];
    foreach ($columnStatement->fetchAll() as $column) {
        $existingColumns[$column['TABLE_NAME']][$column['COLUMN_NAME']] = true;
    }

    $missing = [];
    foreach ($requiredTables as $table => $migration) {
        if (!isset($existingTables[$table])) {
            $missing[] = [
                'object' => 'table ' . $table,
                'migration' => $migration,
            ];
        }
    }
    foreach ($requiredColumns as $table => $columns) {
        if (!isset($existingTables[$table])) {
            continue;
        }
        foreach ($columns as $column => $migration) {
            if (!isset($existingColumns[$table][$column])) {
                $missing[] = [
                    'object' => 'column ' . $table . '.' . $column,
                    'migration' => $migration,
                ];
            }
        }
    }

    return $missing;
}
