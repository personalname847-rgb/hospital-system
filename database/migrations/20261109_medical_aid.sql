-- Additive Medical Aid / Insurance support for existing patients and bills.
-- Run once against an existing, valid hospital_system database.

INSERT INTO roles (role_name, description)
VALUES ('medical_aid_officer', 'Manages medical aid membership and claims')
ON DUPLICATE KEY UPDATE description = VALUES(description);

CREATE TABLE medical_aid_providers (
    provider_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    provider_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(150) NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(50) NULL,
    address VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (provider_id),
    UNIQUE KEY uq_medical_aid_provider_name (provider_name),
    CONSTRAINT fk_medical_aid_provider_created_by
        FOREIGN KEY (created_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE medical_aid_schemes
    ADD COLUMN provider_id INT UNSIGNED NULL AFTER medical_aid_scheme_id,
    ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    ADD CONSTRAINT fk_medical_aid_scheme_provider
        FOREIGN KEY (provider_id) REFERENCES medical_aid_providers (provider_id)
        ON DELETE SET NULL;

ALTER TABLE patient_medical_aid_memberships
    ADD COLUMN policy_number VARCHAR(100) NULL AFTER member_number,
    ADD COLUMN relationship ENUM(
        'principal', 'spouse', 'child', 'dependent', 'other'
    ) NOT NULL DEFAULT 'principal' AFTER member_name,
    ADD COLUMN principal_membership_id INT UNSIGNED NULL AFTER relationship,
    ADD COLUMN expiry_date DATE NULL AFTER principal_membership_id,
    ADD COLUMN verification_status ENUM(
        'unverified', 'verified', 'rejected', 'expired'
    ) NOT NULL DEFAULT 'unverified' AFTER is_active,
    ADD COLUMN created_by_user_id INT UNSIGNED NULL AFTER verification_status,
    ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    ADD UNIQUE KEY uq_membership_patient_member (
        medical_aid_scheme_id, member_number, patient_id
    ),
    ADD KEY idx_membership_principal (principal_membership_id),
    ADD KEY idx_membership_expiry (expiry_date, is_active),
    ADD CONSTRAINT fk_membership_principal
        FOREIGN KEY (principal_membership_id)
        REFERENCES patient_medical_aid_memberships (membership_id)
        ON DELETE SET NULL,
    ADD CONSTRAINT fk_membership_created_by
        FOREIGN KEY (created_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL;

CREATE TABLE medical_aid_membership_history (
    history_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    membership_id INT UNSIGNED NOT NULL,
    changed_by_user_id INT UNSIGNED NULL,
    old_member_number VARCHAR(100) NOT NULL,
    old_policy_number VARCHAR(100) NULL,
    old_member_name VARCHAR(150) NOT NULL,
    old_relationship VARCHAR(20) NOT NULL,
    old_expiry_date DATE NULL,
    old_is_active TINYINT(1) NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (history_id),
    KEY idx_medical_aid_membership_history (membership_id, changed_at),
    CONSTRAINT fk_membership_history_member
        FOREIGN KEY (membership_id)
        REFERENCES patient_medical_aid_memberships (membership_id),
    CONSTRAINT fk_membership_history_user
        FOREIGN KEY (changed_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_verifications (
    verification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    membership_id INT UNSIGNED NOT NULL,
    verified_by_user_id INT UNSIGNED NULL,
    status ENUM('verified', 'rejected') NOT NULL,
    method ENUM('manual') NOT NULL DEFAULT 'manual',
    reference_number VARCHAR(150) NULL,
    notes TEXT NULL,
    verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (verification_id),
    KEY idx_medical_aid_verification_member (membership_id, verified_at),
    CONSTRAINT fk_medical_aid_verification_member
        FOREIGN KEY (membership_id)
        REFERENCES patient_medical_aid_memberships (membership_id),
    CONSTRAINT fk_medical_aid_verification_user
        FOREIGN KEY (verified_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_authorisations (
    authorisation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    membership_id INT UNSIGNED NOT NULL,
    visit_id INT UNSIGNED NOT NULL,
    provider_id INT UNSIGNED NULL,
    requested_by_user_id INT UNSIGNED NULL,
    status ENUM('pending', 'approved', 'rejected', 'expired')
        NOT NULL DEFAULT 'pending',
    external_reference VARCHAR(150) NULL,
    requested_services TEXT NOT NULL,
    approved_services TEXT NULL,
    approved_limit DECIMAL(12,2) NULL,
    valid_from DATE NULL,
    valid_until DATE NULL,
    rejection_reason TEXT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (authorisation_id),
    KEY idx_medical_aid_authorisation_member (membership_id, status),
    KEY idx_medical_aid_authorisation_visit (visit_id, status),
    CONSTRAINT fk_medical_aid_authorisation_member
        FOREIGN KEY (membership_id)
        REFERENCES patient_medical_aid_memberships (membership_id),
    CONSTRAINT fk_medical_aid_authorisation_visit
        FOREIGN KEY (visit_id) REFERENCES visits (visit_id),
    CONSTRAINT fk_medical_aid_authorisation_provider
        FOREIGN KEY (provider_id) REFERENCES medical_aid_providers (provider_id)
        ON DELETE SET NULL,
    CONSTRAINT fk_medical_aid_authorisation_user
        FOREIGN KEY (requested_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_claims (
    claim_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bill_id INT UNSIGNED NOT NULL,
    membership_id INT UNSIGNED NOT NULL,
    provider_id INT UNSIGNED NULL,
    prepared_by_user_id INT UNSIGNED NULL,
    status ENUM(
        'draft', 'submitted', 'pending', 'approved',
        'partially_approved', 'rejected', 'paid'
    ) NOT NULL DEFAULT 'draft',
    submission_reference VARCHAR(150) NULL,
    claimed_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    approved_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    patient_copayment DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    insurer_feedback TEXT NULL,
    rejection_reason TEXT NULL,
    submitted_at DATETIME NULL,
    responded_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (claim_id),
    UNIQUE KEY uq_medical_aid_claim_bill (bill_id),
    KEY idx_medical_aid_claim_status (status, created_at),
    KEY idx_medical_aid_claim_membership (membership_id, created_at),
    CONSTRAINT fk_medical_aid_claim_bill
        FOREIGN KEY (bill_id) REFERENCES bills (bill_id),
    CONSTRAINT fk_medical_aid_claim_member
        FOREIGN KEY (membership_id)
        REFERENCES patient_medical_aid_memberships (membership_id),
    CONSTRAINT fk_medical_aid_claim_provider
        FOREIGN KEY (provider_id) REFERENCES medical_aid_providers (provider_id)
        ON DELETE SET NULL,
    CONSTRAINT fk_medical_aid_claim_user
        FOREIGN KEY (prepared_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_claim_items (
    claim_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    claim_id BIGINT UNSIGNED NOT NULL,
    bill_item_id INT UNSIGNED NOT NULL,
    authorisation_id BIGINT UNSIGNED NULL,
    claimed_amount DECIMAL(12,2) NOT NULL,
    approved_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    patient_copayment DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    rejection_reason TEXT NULL,
    PRIMARY KEY (claim_item_id),
    UNIQUE KEY uq_medical_aid_claim_item_source (bill_item_id),
    KEY idx_medical_aid_claim_items_claim (claim_id),
    CONSTRAINT fk_medical_aid_claim_item_claim
        FOREIGN KEY (claim_id) REFERENCES medical_aid_claims (claim_id),
    CONSTRAINT fk_medical_aid_claim_item_bill
        FOREIGN KEY (bill_item_id) REFERENCES bill_items (bill_item_id),
    CONSTRAINT fk_medical_aid_claim_item_authorisation
        FOREIGN KEY (authorisation_id)
        REFERENCES medical_aid_authorisations (authorisation_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_claim_events (
    event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    claim_id BIGINT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    event_type ENUM(
        'created', 'updated', 'submitted', 'response_recorded',
        'resubmitted', 'remittance_allocated'
    ) NOT NULL,
    old_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NULL,
    details TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id),
    KEY idx_medical_aid_claim_events (claim_id, created_at),
    CONSTRAINT fk_medical_aid_claim_event_claim
        FOREIGN KEY (claim_id) REFERENCES medical_aid_claims (claim_id),
    CONSTRAINT fk_medical_aid_claim_event_user
        FOREIGN KEY (actor_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_remittances (
    remittance_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    provider_id INT UNSIGNED NOT NULL,
    payment_reference VARCHAR(150) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    received_at DATETIME NOT NULL,
    recorded_by_user_id INT UNSIGNED NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (remittance_id),
    UNIQUE KEY uq_medical_aid_remittance_reference (provider_id, payment_reference),
    KEY idx_medical_aid_remittance_date (received_at),
    CONSTRAINT fk_medical_aid_remittance_provider
        FOREIGN KEY (provider_id) REFERENCES medical_aid_providers (provider_id),
    CONSTRAINT fk_medical_aid_remittance_user
        FOREIGN KEY (recorded_by_user_id) REFERENCES users (user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE medical_aid_remittance_allocations (
    allocation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    remittance_id BIGINT UNSIGNED NOT NULL,
    claim_id BIGINT UNSIGNED NOT NULL,
    payment_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (allocation_id),
    UNIQUE KEY uq_medical_aid_remittance_claim (
        remittance_id, claim_id
    ),
    UNIQUE KEY uq_medical_aid_allocation_payment (payment_id),
    KEY idx_medical_aid_allocation_claim (claim_id),
    CONSTRAINT fk_medical_aid_allocation_remittance
        FOREIGN KEY (remittance_id)
        REFERENCES medical_aid_remittances (remittance_id),
    CONSTRAINT fk_medical_aid_allocation_claim
        FOREIGN KEY (claim_id) REFERENCES medical_aid_claims (claim_id),
    CONSTRAINT fk_medical_aid_allocation_payment
        FOREIGN KEY (payment_id) REFERENCES payments (payment_id)
) ENGINE=InnoDB;
