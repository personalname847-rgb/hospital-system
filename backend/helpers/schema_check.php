<?php

declare(strict_types=1);

function getMissingSchemaUpdates(PDO $database): array
{
    $medicalAidMigration = 'database/migrations/20261109_medical_aid.sql';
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
        'medical_aid_providers' => $medicalAidMigration,
        'medical_aid_membership_history' => $medicalAidMigration,
        'medical_aid_verifications' => $medicalAidMigration,
        'medical_aid_authorisations' => $medicalAidMigration,
        'medical_aid_claims' => $medicalAidMigration,
        'medical_aid_claim_items' => $medicalAidMigration,
        'medical_aid_claim_events' => $medicalAidMigration,
        'medical_aid_remittances' => $medicalAidMigration,
        'medical_aid_remittance_allocations' => $medicalAidMigration,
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
            'medical_aid_scheme_id' => 'database/hosp.sql',
            'scheme_name' => 'database/hosp.sql',
            'is_active' => 'database/hosp.sql',
            'provider_id' => $medicalAidMigration,
            'updated_at' => $medicalAidMigration,
        ],
        'patient_medical_aid_memberships' => [
            'membership_id' => 'database/hosp.sql',
            'patient_id' => 'database/hosp.sql',
            'medical_aid_scheme_id' => 'database/hosp.sql',
            'member_number' => 'database/hosp.sql',
            'member_name' => 'database/hosp.sql',
            'is_active' => 'database/hosp.sql',
            'policy_number' => $medicalAidMigration,
            'relationship' => $medicalAidMigration,
            'principal_membership_id' => $medicalAidMigration,
            'expiry_date' => $medicalAidMigration,
            'verification_status' => $medicalAidMigration,
            'created_by_user_id' => $medicalAidMigration,
            'updated_at' => $medicalAidMigration,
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
        'api_idempotency' => [
            'user_id' => 'database/migrations/20261110_offline_idempotency.sql',
            'endpoint' => 'database/migrations/20261110_offline_idempotency.sql',
            'idempotency_key' => 'database/migrations/20261110_offline_idempotency.sql',
            'request_hash' => 'database/migrations/20261110_offline_idempotency.sql',
            'response_status' => 'database/migrations/20261110_offline_idempotency.sql',
            'resource_id' => 'database/migrations/20261110_offline_idempotency.sql',
            'created_at' => 'database/migrations/20261110_offline_idempotency.sql',
        ],
        'login_attempts' => [
            'attempt_id' => 'database/migrations/20261129_login_attempt_lockout.sql',
            'username' => 'database/migrations/20261129_login_attempt_lockout.sql',
            'ip_address' => 'database/migrations/20261129_login_attempt_lockout.sql',
            'attempted_at' => 'database/migrations/20261129_login_attempt_lockout.sql',
        ],
    ];
    $medicalAidColumns = [
        'medical_aid_providers' => [
            'provider_id', 'provider_name', 'contact_person', 'email', 'phone',
            'address', 'is_active', 'created_by_user_id', 'created_at', 'updated_at',
        ],
        'medical_aid_membership_history' => [
            'history_id', 'membership_id', 'changed_by_user_id', 'old_member_number',
            'old_policy_number', 'old_member_name', 'old_relationship',
            'old_expiry_date', 'old_is_active', 'changed_at',
        ],
        'medical_aid_verifications' => [
            'verification_id', 'membership_id', 'verified_by_user_id', 'status',
            'method', 'reference_number', 'notes', 'verified_at',
        ],
        'medical_aid_authorisations' => [
            'authorisation_id', 'membership_id', 'visit_id', 'provider_id',
            'requested_by_user_id', 'status', 'external_reference',
            'requested_services', 'approved_services', 'approved_limit',
            'valid_from', 'valid_until', 'rejection_reason', 'notes',
            'created_at', 'updated_at',
        ],
        'medical_aid_claims' => [
            'claim_id', 'bill_id', 'membership_id', 'provider_id',
            'prepared_by_user_id', 'status', 'submission_reference',
            'claimed_amount', 'approved_amount', 'patient_copayment',
            'insurer_feedback', 'rejection_reason', 'submitted_at',
            'responded_at', 'created_at', 'updated_at',
        ],
        'medical_aid_claim_items' => [
            'claim_item_id', 'claim_id', 'bill_item_id', 'authorisation_id',
            'claimed_amount', 'approved_amount', 'patient_copayment',
            'rejection_reason',
        ],
        'medical_aid_claim_events' => [
            'event_id', 'claim_id', 'actor_user_id', 'event_type', 'old_status',
            'new_status', 'details', 'created_at',
        ],
        'medical_aid_remittances' => [
            'remittance_id', 'provider_id', 'payment_reference', 'amount',
            'received_at', 'recorded_by_user_id', 'notes', 'created_at',
        ],
        'medical_aid_remittance_allocations' => [
            'allocation_id', 'remittance_id', 'claim_id', 'payment_id',
            'amount', 'created_at',
        ],
    ];
    foreach ($medicalAidColumns as $table => $columns) {
        $requiredColumns[$table] = array_fill_keys($columns, $medicalAidMigration);
    }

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
