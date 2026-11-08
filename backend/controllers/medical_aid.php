<?php

declare(strict_types=1);

function requireMedicalAidAccess(PDO $database, array $roles): array
{
    $user = getAuthenticatedUser($database);
    if ($user === null) {
        jsonError('Authentication is required.', [], 401);
    }

    if (!in_array($user['role_name'], $roles, true)) {
        jsonError('Your role is not permitted to access this medical-aid information.', [], 403);
    }

    return $user;
}

function requireMedicalAidManager(PDO $database): array
{
    return requireMedicalAidAccess($database, [
        'medical_aid_officer',
        'receptionist',
        'system_administrator',
    ]);
}

function requireMedicalAidBilling(PDO $database): array
{
    return requireMedicalAidAccess($database, [
        'cashier',
        'medical_aid_officer',
        'system_administrator',
    ]);
}

function recordMedicalAidAudit(
    PDO $database,
    int $userId,
    string $action,
    ?int $patientId = null,
    ?int $visitId = null
): void {
    $statement = $database->prepare(
        'INSERT INTO audit_log (user_id, patient_id, visit_id, action)
         VALUES (:user_id, :patient_id, :visit_id, :action)'
    );
    $statement->execute([
        'user_id' => $userId,
        'patient_id' => $patientId,
        'visit_id' => $visitId,
        'action' => $action,
    ]);
}

function medicalAidPositiveId($value, string $field): int
{
    if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
        jsonError('A valid numeric identifier is required.', [
            $field => 'Enter a positive ID.',
        ], 422);
    }

    $id = (int) $value;
    if ($id < 1) {
        jsonError('A valid numeric identifier is required.', [
            $field => 'Enter a positive ID.',
        ], 422);
    }

    return $id;
}

function medicalAidText($value, string $field, int $maximum, bool $required = true): ?string
{
    if (!is_string($value)) {
        jsonError('One or more fields are invalid.', [
            $field => $required ? 'Enter a value.' : 'Enter text or leave this blank.',
        ], 422);
    }

    $value = trim($value);
    if (($required && $value === '') || strlen($value) > $maximum) {
        jsonError('One or more fields are invalid.', [
            $field => $required
                ? 'This field is required and must be within the length limit.'
                : 'Shorten this field.',
        ], 422);
    }

    return $value === '' ? null : $value;
}

function medicalAidAmount($value, string $field, bool $allowZero = false): string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        jsonError('A valid amount is required.', [
            $field => 'Enter an amount with up to two decimal places.',
        ], 422);
    }

    $amount = (string) $value;
    if (!preg_match('/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/', $amount)) {
        jsonError('A valid amount is required.', [
            $field => 'Enter a non-negative amount with up to two decimal places.',
        ], 422);
    }

    $cents = (int) round((float) $amount * 100);
    if ((!$allowZero && $cents < 1) || $cents > 999999999999) {
        jsonError('A valid amount is required.', [
            $field => $allowZero ? 'The amount is too large.' : 'The amount must be greater than zero.',
        ], 422);
    }

    return number_format($cents / 100, 2, '.', '');
}

function medicalAidAmountCents(string $amount): int
{
    return (int) round((float) $amount * 100);
}

function medicalAidRoleForRead(PDO $database): array
{
    return requireMedicalAidAccess($database, [
        'cashier',
        'medical_aid_officer',
        'receptionist',
        'system_administrator',
    ]);
}

function medicalAidDashboardGet(): void
{
    $database = getDatabaseConnection();
    requireMedicalAidBilling($database);
    $statement = $database->query(
        'SELECT
            (SELECT COUNT(*) FROM medical_aid_providers WHERE is_active = 1) AS active_providers,
            (SELECT COUNT(*) FROM patient_medical_aid_memberships
             WHERE is_active = 1
               AND verification_status = \'verified\'
               AND (expiry_date IS NULL OR expiry_date >= CURDATE())) AS verified_members,
            (SELECT COUNT(*) FROM medical_aid_claims
             WHERE status IN (\'submitted\', \'pending\')) AS pending_claims,
            (SELECT COUNT(*) FROM medical_aid_claims
             WHERE status = \'rejected\') AS rejected_claims,
            (SELECT COALESCE(SUM(claimed_amount), 0.00)
             FROM medical_aid_claims
             WHERE status IN (\'submitted\', \'pending\', \'approved\', \'partially_approved\'))
                AS active_claim_amount,
            (SELECT COALESCE(SUM(remittance.amount), 0.00)
             FROM medical_aid_remittances remittance) AS remittances_received'
    );
    $stats = $statement->fetch();
    foreach ($stats as $key => $value) {
        if (is_numeric($value) && strpos((string) $value, '.') === false) {
            $stats[$key] = (int) $value;
        }
    }

    jsonSuccess('Medical-aid dashboard loaded.', ['statistics' => $stats]);
}

function medicalAidProvidersGet(): void
{
    $database = getDatabaseConnection();
    medicalAidRoleForRead($database);
    $statement = $database->query(
        'SELECT provider.provider_id, provider.provider_name, provider.contact_person,
                provider.email, provider.phone, provider.address, provider.is_active,
                (SELECT COUNT(*)
                 FROM medical_aid_schemes scheme
                 WHERE scheme.provider_id = provider.provider_id) AS scheme_count
         FROM medical_aid_providers provider
         ORDER BY provider.provider_name'
    );
    jsonSuccess('Medical-aid providers loaded.', ['providers' => $statement->fetchAll()]);
}

function medicalAidProviderCreate(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $name = medicalAidText($input['provider_name'] ?? null, 'provider_name', 150);
    $contact = medicalAidText($input['contact_person'] ?? '', 'contact_person', 150, false);
    $email = medicalAidText($input['email'] ?? '', 'email', 150, false);
    $phone = medicalAidText($input['phone'] ?? '', 'phone', 50, false);
    $address = medicalAidText($input['address'] ?? '', 'address', 255, false);
    if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        jsonError('Enter a valid contact email address.', [
            'email' => 'Enter a valid email address.',
        ], 422);
    }
    $duplicate = $database->prepare(
        'SELECT provider_id FROM medical_aid_providers
         WHERE provider_name = :name LIMIT 1'
    );
    $duplicate->execute(['name' => $name]);
    if ($duplicate->fetchColumn() !== false) {
        jsonError('That insurer is already registered.', [], 409);
    }

    $insert = $database->prepare(
        'INSERT INTO medical_aid_providers
            (provider_name, contact_person, email, phone, address, created_by_user_id)
         VALUES (:name, :contact, :email, :phone, :address, :user_id)'
    );
    $insert->execute([
        'name' => $name,
        'contact' => $contact,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'user_id' => (int) $user['user_id'],
    ]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.provider.created'
    );
    jsonSuccess('Provider registered.', [
        'provider_id' => (int) $database->lastInsertId(),
    ], 201);
}

function medicalAidProviderUpdate(int $providerId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $name = medicalAidText($input['provider_name'] ?? null, 'provider_name', 150);
    $contact = medicalAidText($input['contact_person'] ?? '', 'contact_person', 150, false);
    $email = medicalAidText($input['email'] ?? '', 'email', 150, false);
    $phone = medicalAidText($input['phone'] ?? '', 'phone', 50, false);
    $address = medicalAidText($input['address'] ?? '', 'address', 255, false);
    $active = $input['is_active'] ?? null;
    if (!is_bool($active) && !in_array($active, [0, 1, '0', '1'], true)) {
        jsonError('Choose whether this provider is active.', [
            'is_active' => 'Choose active or inactive.',
        ], 422);
    }
    if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        jsonError('Enter a valid contact email address.', [
            'email' => 'Enter a valid email address.',
        ], 422);
    }

    $update = $database->prepare(
        'UPDATE medical_aid_providers
         SET provider_name = :name, contact_person = :contact,
             email = :email, phone = :phone, address = :address,
             is_active = :active
         WHERE provider_id = :provider_id'
    );
    $update->execute([
        'name' => $name,
        'contact' => $contact,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'active' => (int) $active,
        'provider_id' => $providerId,
    ]);
    if ($update->rowCount() === 0 && !medicalAidRowExists(
        $database,
        'medical_aid_providers',
        'provider_id',
        $providerId
    )) {
        jsonError('Provider not found.', [], 404);
    }
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.provider.updated'
    );
    jsonSuccess('Provider updated.');
}

function medicalAidSchemesGet(): void
{
    $database = getDatabaseConnection();
    medicalAidRoleForRead($database);
    $statement = $database->query(
        'SELECT scheme.medical_aid_scheme_id, scheme.provider_id,
                scheme.scheme_name, scheme.is_active, provider.provider_name
         FROM medical_aid_schemes scheme
         LEFT JOIN medical_aid_providers provider
            ON provider.provider_id = scheme.provider_id
         ORDER BY scheme.scheme_name'
    );
    jsonSuccess('Medical-aid schemes loaded.', ['schemes' => $statement->fetchAll()]);
}

function medicalAidSchemeCreate(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $providerId = medicalAidPositiveId($input['provider_id'] ?? null, 'provider_id');
    $name = medicalAidText($input['scheme_name'] ?? null, 'scheme_name', 150);
    $provider = $database->prepare(
        'SELECT provider_id FROM medical_aid_providers
         WHERE provider_id = :provider_id AND is_active = 1'
    );
    $provider->execute(['provider_id' => $providerId]);
    if ($provider->fetchColumn() === false) {
        jsonError('Choose an active insurer.', [], 422);
    }
    $duplicate = $database->prepare(
        'SELECT medical_aid_scheme_id FROM medical_aid_schemes
         WHERE scheme_name = :name LIMIT 1'
    );
    $duplicate->execute(['name' => $name]);
    if ($duplicate->fetchColumn() !== false) {
        jsonError('That scheme is already registered.', [], 409);
    }
    $insert = $database->prepare(
        'INSERT INTO medical_aid_schemes (provider_id, scheme_name)
         VALUES (:provider_id, :name)'
    );
    $insert->execute(['provider_id' => $providerId, 'name' => $name]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.scheme.created'
    );
    jsonSuccess('Scheme registered.', [
        'medical_aid_scheme_id' => (int) $database->lastInsertId(),
    ], 201);
}

function medicalAidSchemeUpdate(int $schemeId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $name = medicalAidText($input['scheme_name'] ?? null, 'scheme_name', 150);
    $active = $input['is_active'] ?? null;
    if (!is_bool($active) && !in_array($active, [0, 1, '0', '1'], true)) {
        jsonError('Choose whether this scheme is active.', [
            'is_active' => 'Choose active or inactive.',
        ], 422);
    }
    $providerId = null;
    if (isset($input['provider_id']) && $input['provider_id'] !== '') {
        $providerId = medicalAidPositiveId($input['provider_id'], 'provider_id');
        $provider = $database->prepare(
            'SELECT provider_id FROM medical_aid_providers
             WHERE provider_id = :provider_id AND is_active = 1'
        );
        $provider->execute(['provider_id' => $providerId]);
        if ($provider->fetchColumn() === false) {
            jsonError('Choose an active insurer.', [], 422);
        }
    }
    $update = $database->prepare(
        'UPDATE medical_aid_schemes
         SET scheme_name = :name, is_active = :active,
             provider_id = COALESCE(:provider_id, provider_id)
         WHERE medical_aid_scheme_id = :scheme_id'
    );
    $update->execute([
        'name' => $name,
        'active' => (int) $active,
        'provider_id' => $providerId,
        'scheme_id' => $schemeId,
    ]);
    if ($update->rowCount() === 0 && !medicalAidRowExists(
        $database,
        'medical_aid_schemes',
        'medical_aid_scheme_id',
        $schemeId
    )) {
        jsonError('Scheme not found.', [], 404);
    }
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.scheme.updated'
    );
    jsonSuccess('Scheme updated.');
}

function medicalAidMembershipsGet(): void
{
    $database = getDatabaseConnection();
    $user = medicalAidRoleForRead($database);
    $patientFilter = $_GET['patient_id'] ?? '';
    $search = $_GET['search'] ?? '';
    if (!is_string($search) || strlen($search) > 100) {
        jsonError('Search text must be 100 characters or fewer.', [
            'search' => 'Shorten the search text.',
        ], 422);
    }
    $where = [];
    $parameters = [];
    if ($patientFilter !== '') {
        $patientId = medicalAidPositiveId($patientFilter, 'patient_id');
        $where[] = 'membership.patient_id = :patient_id';
        $parameters['patient_id'] = $patientId;
    }
    if (trim($search) !== '') {
        $where[] = '(patient.patient_number LIKE :patient_number
            OR patient.first_name LIKE :first_name
            OR patient.last_name LIKE :last_name
            OR membership.member_number LIKE :member_number
            OR membership.member_name LIKE :member_name
            OR scheme.scheme_name LIKE :scheme_name
            OR provider.provider_name LIKE :provider_name)';
        $pattern = '%' . trim($search) . '%';
        $parameters += [
            'patient_number' => $pattern,
            'first_name' => $pattern,
            'last_name' => $pattern,
            'member_number' => $pattern,
            'member_name' => $pattern,
            'scheme_name' => $pattern,
            'provider_name' => $pattern,
        ];
    }
    $sql = 'SELECT membership.membership_id, membership.patient_id,
                   patient.patient_number,
                   CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name,
                   membership.medical_aid_scheme_id, scheme.scheme_name,
                   scheme.provider_id, provider.provider_name,
                   membership.member_number, membership.policy_number,
                   membership.member_name, membership.relationship,
                   membership.principal_membership_id, membership.expiry_date,
                   membership.is_active, membership.verification_status,
                   CASE
                     WHEN membership.is_active = 0 THEN \'inactive\'
                     WHEN membership.expiry_date IS NOT NULL
                       AND membership.expiry_date < CURDATE() THEN \'expired\'
                     ELSE membership.verification_status
                   END AS coverage_status
            FROM patient_medical_aid_memberships membership
            INNER JOIN patients patient ON patient.patient_id = membership.patient_id
            INNER JOIN medical_aid_schemes scheme
                ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
            LEFT JOIN medical_aid_providers provider ON provider.provider_id = scheme.provider_id';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY membership.updated_at DESC, membership.membership_id DESC LIMIT 250';
    $statement = $database->prepare($sql);
    $statement->execute($parameters);
    $memberships = $statement->fetchAll();
    foreach ($memberships as $membership) {
        recordMedicalAidAudit(
            $database,
            (int) $user['user_id'],
            'medical_aid.membership.viewed',
            (int) $membership['patient_id']
        );
    }
    jsonSuccess('Memberships loaded.', ['memberships' => $memberships]);
}

function medicalAidMemberDetailsGet(int $membershipId): void
{
    $database = getDatabaseConnection();
    $user = medicalAidRoleForRead($database);
    $statement = $database->prepare(
        'SELECT membership.membership_id, membership.patient_id,
                patient.patient_number,
                CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name,
                membership.medical_aid_scheme_id, scheme.scheme_name,
                scheme.provider_id, provider.provider_name,
                membership.member_number, membership.policy_number,
                membership.member_name, membership.relationship,
                membership.principal_membership_id, membership.expiry_date,
                membership.is_active, membership.verification_status,
                membership.created_at, membership.updated_at
         FROM patient_medical_aid_memberships membership
         INNER JOIN patients patient ON patient.patient_id = membership.patient_id
         INNER JOIN medical_aid_schemes scheme
            ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
         LEFT JOIN medical_aid_providers provider ON provider.provider_id = scheme.provider_id
         WHERE membership.membership_id = :membership_id'
    );
    $statement->execute(['membership_id' => $membershipId]);
    $membership = $statement->fetch();
    if ($membership === false) {
        jsonError('Membership not found.', [], 404);
    }
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.membership.details_viewed',
        (int) $membership['patient_id']
    );
    $history = $database->prepare(
        'SELECT history.old_member_number, history.old_policy_number,
                history.old_member_name, history.old_relationship,
                history.old_expiry_date, history.old_is_active,
                history.changed_at, user.display_name AS changed_by
         FROM medical_aid_membership_history history
         LEFT JOIN users user ON user.user_id = history.changed_by_user_id
         WHERE history.membership_id = :membership_id
         ORDER BY history.changed_at DESC, history.history_id DESC'
    );
    $history->execute(['membership_id' => $membershipId]);
    $verifications = $database->prepare(
        'SELECT verification.status, verification.method,
                verification.reference_number, verification.notes,
                verification.verified_at, user.display_name AS verified_by
         FROM medical_aid_verifications verification
         LEFT JOIN users user ON user.user_id = verification.verified_by_user_id
         WHERE verification.membership_id = :membership_id
         ORDER BY verification.verified_at DESC, verification.verification_id DESC'
    );
    $verifications->execute(['membership_id' => $membershipId]);
    jsonSuccess('Member details loaded.', [
        'membership' => $membership,
        'history' => $history->fetchAll(),
        'verifications' => $verifications->fetchAll(),
    ]);
}

function medicalAidMembershipCreate(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $patientId = medicalAidPositiveId($input['patient_id'] ?? null, 'patient_id');
    $schemeId = medicalAidPositiveId(
        $input['medical_aid_scheme_id'] ?? null,
        'medical_aid_scheme_id'
    );
    $memberNumber = medicalAidText($input['member_number'] ?? null, 'member_number', 100);
    $policyNumber = medicalAidText($input['policy_number'] ?? '', 'policy_number', 100, false);
    $memberName = medicalAidText($input['member_name'] ?? null, 'member_name', 150);
    $relationship = $input['relationship'] ?? 'principal';
    if (!is_string($relationship) || !in_array(
        $relationship,
        ['principal', 'spouse', 'child', 'dependent', 'other'],
        true
    )) {
        jsonError('Choose a valid membership relationship.', [
            'relationship' => 'Choose principal, spouse, child, dependent or other.',
        ], 422);
    }
    $expiry = medicalAidDate($input['expiry_date'] ?? null, 'expiry_date');
    $principalId = null;
    if (isset($input['principal_membership_id']) && $input['principal_membership_id'] !== '') {
        $principalId = medicalAidPositiveId(
            $input['principal_membership_id'],
            'principal_membership_id'
        );
    }
    if ($relationship === 'principal' && $principalId !== null) {
        jsonError('A principal membership cannot refer to another principal.', [
            'principal_membership_id' => 'Leave this blank for the principal member.',
        ], 422);
    }
    if ($relationship !== 'principal' && $principalId === null) {
        jsonError('A dependant must be linked to a principal membership.', [
            'principal_membership_id' => 'Select the principal member.',
        ], 422);
    }

    $patient = $database->prepare('SELECT patient_id FROM patients WHERE patient_id = :patient_id');
    $patient->execute(['patient_id' => $patientId]);
    if ($patient->fetchColumn() === false) {
        jsonError('Patient not found.', [], 404);
    }
    $scheme = $database->prepare(
        'SELECT medical_aid_scheme_id FROM medical_aid_schemes
         WHERE medical_aid_scheme_id = :scheme_id AND is_active = 1'
    );
    $scheme->execute(['scheme_id' => $schemeId]);
    if ($scheme->fetchColumn() === false) {
        jsonError('Choose an active medical-aid scheme.', [], 422);
    }
    if ($principalId !== null) {
        $principal = $database->prepare(
            'SELECT membership_id
             FROM patient_medical_aid_memberships
             WHERE membership_id = :membership_id
               AND medical_aid_scheme_id = :scheme_id
               AND member_number = :member_number
               AND relationship = \'principal\'
               AND is_active = 1'
        );
        $principal->execute([
            'membership_id' => $principalId,
            'scheme_id' => $schemeId,
            'member_number' => $memberNumber,
        ]);
        if ($principal->fetchColumn() === false) {
            jsonError('The selected principal membership does not match this scheme and member number.', [], 422);
        }
    }
    $duplicate = $database->prepare(
        'SELECT membership_id
         FROM patient_medical_aid_memberships
         WHERE patient_id = :patient_id
           AND medical_aid_scheme_id = :scheme_id
           AND member_number = :member_number
         LIMIT 1'
    );
    $duplicate->execute([
        'patient_id' => $patientId,
        'scheme_id' => $schemeId,
        'member_number' => $memberNumber,
    ]);
    if ($duplicate->fetchColumn() !== false) {
        jsonError('This patient already has this membership. Update the existing record instead.', [], 409);
    }

    $insert = $database->prepare(
        'INSERT INTO patient_medical_aid_memberships
            (patient_id, medical_aid_scheme_id, member_number, policy_number,
             member_name, relationship, principal_membership_id, expiry_date,
             created_by_user_id)
         VALUES
            (:patient_id, :scheme_id, :member_number, :policy_number,
             :member_name, :relationship, :principal_id, :expiry_date, :user_id)'
    );
    $insert->execute([
        'patient_id' => $patientId,
        'scheme_id' => $schemeId,
        'member_number' => $memberNumber,
        'policy_number' => $policyNumber,
        'member_name' => $memberName,
        'relationship' => $relationship,
        'principal_id' => $principalId,
        'expiry_date' => $expiry,
        'user_id' => (int) $user['user_id'],
    ]);
    $membershipId = (int) $database->lastInsertId();
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.membership.created',
        $patientId
    );
    jsonSuccess('Membership registered; external coverage has not been verified.', [
        'membership_id' => $membershipId,
        'verification_status' => 'unverified',
    ], 201);
}

function medicalAidMembershipUpdate(int $membershipId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $database->beginTransaction();
    $currentStatement = $database->prepare(
        'SELECT membership_id, patient_id, medical_aid_scheme_id,
                member_number, policy_number,
                member_name, relationship, expiry_date, is_active
         FROM patient_medical_aid_memberships
         WHERE membership_id = :membership_id
         FOR UPDATE'
    );
    $currentStatement->execute(['membership_id' => $membershipId]);
    $current = $currentStatement->fetch();
    if ($current === false) {
        jsonError('Membership not found.', [], 404);
    }

    $memberNumber = medicalAidText(
        $input['member_number'] ?? $current['member_number'],
        'member_number',
        100
    );
    $policyNumber = medicalAidText(
        $input['policy_number'] ?? (string) $current['policy_number'],
        'policy_number',
        100,
        false
    );
    $memberName = medicalAidText($input['member_name'] ?? $current['member_name'], 'member_name', 150);
    $relationship = $input['relationship'] ?? $current['relationship'];
    if (!is_string($relationship) || !in_array(
        $relationship,
        ['principal', 'spouse', 'child', 'dependent', 'other'],
        true
    )) {
        jsonError('Choose a valid membership relationship.', [], 422);
    }
    $expiry = array_key_exists('expiry_date', $input)
        ? medicalAidDate($input['expiry_date'], 'expiry_date')
        : $current['expiry_date'];
    $active = $input['is_active'] ?? $current['is_active'];
    if (!is_bool($active) && !in_array($active, [0, 1, '0', '1'], true)) {
        jsonError('Choose whether this membership is active.', [], 422);
    }
    $updatePrincipal = $input['principal_membership_id'] ?? null;
    if ($relationship === 'principal') {
        $updatePrincipal = null;
    } elseif ($updatePrincipal === null || $updatePrincipal === '') {
        jsonError('A dependant must be linked to a principal membership.', [], 422);
    } else {
        $updatePrincipal = medicalAidPositiveId($updatePrincipal, 'principal_membership_id');
        $principal = $database->prepare(
            'SELECT membership_id
             FROM patient_medical_aid_memberships
             WHERE membership_id = :membership_id
               AND medical_aid_scheme_id = :scheme_id
               AND member_number = :member_number
               AND relationship = \'principal\'
               AND is_active = 1'
        );
        $principal->execute([
            'membership_id' => $updatePrincipal,
            'scheme_id' => (int) $current['medical_aid_scheme_id'],
            'member_number' => $memberNumber,
        ]);
        if ($principal->fetchColumn() === false) {
            jsonError('The selected principal membership does not match this scheme and member number.', [], 422);
        }
    }
    $duplicate = $database->prepare(
        'SELECT membership_id
         FROM patient_medical_aid_memberships
         WHERE patient_id = :patient_id
           AND medical_aid_scheme_id = :scheme_id
           AND member_number = :member_number
           AND membership_id <> :membership_id
         LIMIT 1'
    );
    $duplicate->execute([
        'patient_id' => (int) $current['patient_id'],
        'scheme_id' => (int) $current['medical_aid_scheme_id'],
        'member_number' => $memberNumber,
        'membership_id' => $membershipId,
    ]);
    if ($duplicate->fetchColumn() !== false) {
        jsonError('This patient already has that membership number for the scheme.', [], 409);
    }

    $history = $database->prepare(
        'INSERT INTO medical_aid_membership_history
            (membership_id, changed_by_user_id, old_member_number, old_policy_number,
             old_member_name, old_relationship, old_expiry_date, old_is_active)
         VALUES
            (:membership_id, :user_id, :member_number, :policy_number,
             :member_name, :relationship, :expiry_date, :is_active)'
    );
    $history->execute([
        'membership_id' => $membershipId,
        'user_id' => (int) $user['user_id'],
        'member_number' => $current['member_number'],
        'policy_number' => $current['policy_number'],
        'member_name' => $current['member_name'],
        'relationship' => $current['relationship'],
        'expiry_date' => $current['expiry_date'],
        'is_active' => (int) $current['is_active'],
    ]);
    $update = $database->prepare(
        'UPDATE patient_medical_aid_memberships
         SET member_number = :member_number, policy_number = :policy_number,
             member_name = :member_name, relationship = :relationship,
             principal_membership_id = :principal_id, expiry_date = :expiry_date,
             is_active = :is_active, verification_status = \'unverified\'
         WHERE membership_id = :membership_id'
    );
    $update->execute([
        'member_number' => $memberNumber,
        'policy_number' => $policyNumber,
        'member_name' => $memberName,
        'relationship' => $relationship,
        'principal_id' => $updatePrincipal,
        'expiry_date' => $expiry,
        'is_active' => (int) $active,
        'membership_id' => $membershipId,
    ]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.membership.updated',
        (int) $current['patient_id']
    );
    $database->commit();
    jsonSuccess('Membership updated. Verification was reset and must be repeated.');
}

function medicalAidMembershipVerify(int $membershipId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $status = $input['status'] ?? null;
    if (!is_string($status) || !in_array($status, ['verified', 'rejected'], true)) {
        jsonError('Choose a manual verification outcome.', [
            'status' => 'Choose verified or rejected.',
        ], 422);
    }
    $reference = medicalAidText(
        $input['reference_number'] ?? '',
        'reference_number',
        150,
        false
    );
    $notes = medicalAidText($input['notes'] ?? '', 'notes', 2000, false);
    $membership = $database->prepare(
        'SELECT patient_id, is_active, expiry_date
         FROM patient_medical_aid_memberships
         WHERE membership_id = :membership_id'
    );
    $membership->execute(['membership_id' => $membershipId]);
    $row = $membership->fetch();
    if ($row === false) {
        jsonError('Membership not found.', [], 404);
    }
    if ($status === 'verified'
        && (!(bool) $row['is_active']
            || ($row['expiry_date'] !== null && $row['expiry_date'] < date('Y-m-d')))) {
        jsonError('An inactive or expired membership cannot be marked verified.', [], 409);
    }

    $database->beginTransaction();
    $event = $database->prepare(
        'INSERT INTO medical_aid_verifications
            (membership_id, verified_by_user_id, status, reference_number, notes)
         VALUES (:membership_id, :user_id, :status, :reference, :notes)'
    );
    $event->execute([
        'membership_id' => $membershipId,
        'user_id' => (int) $user['user_id'],
        'status' => $status,
        'reference' => $reference,
        'notes' => $notes,
    ]);
    $update = $database->prepare(
        'UPDATE patient_medical_aid_memberships
         SET verification_status = :status
         WHERE membership_id = :membership_id'
    );
    $update->execute(['status' => $status, 'membership_id' => $membershipId]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.membership.manually_verified',
        (int) $row['patient_id']
    );
    $database->commit();
    jsonSuccess('Manual verification recorded. No insurer API was contacted.', [
        'verification_status' => $status,
        'method' => 'manual',
    ]);
}

function medicalAidAuthorisationsGet(): void
{
    $database = getDatabaseConnection();
    $user = medicalAidRoleForRead($database);
    $status = $_GET['status'] ?? '';
    if (!is_string($status)) {
        jsonError('Choose a valid status filter.', [], 422);
    }
    $allowed = ['', 'pending', 'approved', 'rejected', 'expired'];
    if (!in_array($status, $allowed, true)) {
        jsonError('Choose a valid status filter.', [], 422);
    }
    $sql = 'SELECT auth.authorisation_id, auth.membership_id, auth.visit_id,
                   auth.status, auth.external_reference, auth.requested_services,
                   auth.approved_services, auth.approved_limit, auth.valid_from,
                   auth.valid_until, auth.rejection_reason, auth.notes, auth.created_at,
                   membership.patient_id, membership.member_number,
                   CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name,
                   provider.provider_name
            FROM medical_aid_authorisations auth
            INNER JOIN patient_medical_aid_memberships membership
                ON membership.membership_id = auth.membership_id
            INNER JOIN patients patient ON patient.patient_id = membership.patient_id
            INNER JOIN medical_aid_schemes scheme
                ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
            LEFT JOIN medical_aid_providers provider ON provider.provider_id = scheme.provider_id';
    if ($status !== '') {
        $sql .= ' WHERE auth.status = :status';
    }
    $sql .= ' ORDER BY auth.created_at DESC LIMIT 250';
    $statement = $database->prepare($sql);
    $statement->execute($status === '' ? [] : ['status' => $status]);
    $rows = $statement->fetchAll();
    foreach ($rows as $row) {
        recordMedicalAidAudit(
            $database,
            (int) $user['user_id'],
            'medical_aid.authorisation.viewed',
            (int) $row['patient_id'],
            (int) $row['visit_id']
        );
    }
    jsonSuccess('Authorisations loaded.', ['authorisations' => $rows]);
}

function medicalAidAuthorisationCreate(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $membershipId = medicalAidPositiveId($input['membership_id'] ?? null, 'membership_id');
    $visitId = medicalAidPositiveId($input['visit_id'] ?? null, 'visit_id');
    $services = medicalAidText($input['requested_services'] ?? null, 'requested_services', 4000);
    $notes = medicalAidText($input['notes'] ?? '', 'notes', 2000, false);
    $check = $database->prepare(
        'SELECT membership.patient_id, scheme.provider_id
         FROM patient_medical_aid_memberships membership
         INNER JOIN medical_aid_schemes scheme
            ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
         WHERE membership.membership_id = :membership_id
           AND membership.is_active = 1
           AND membership.verification_status = \'verified\'
           AND (membership.expiry_date IS NULL OR membership.expiry_date >= CURDATE())'
    );
    $check->execute(['membership_id' => $membershipId]);
    $member = $check->fetch();
    if ($member === false) {
        jsonError('A current, manually verified membership is required.', [], 409);
    }
    $visit = $database->prepare(
        'SELECT visit_id FROM visits
         WHERE visit_id = :visit_id AND patient_id = :patient_id'
    );
    $visit->execute([
        'visit_id' => $visitId,
        'patient_id' => (int) $member['patient_id'],
    ]);
    if ($visit->fetchColumn() === false) {
        jsonError('The visit does not belong to this member.', [], 422);
    }
    $insert = $database->prepare(
        'INSERT INTO medical_aid_authorisations
            (membership_id, visit_id, provider_id, requested_by_user_id,
             requested_services, notes)
         VALUES (:membership_id, :visit_id, :provider_id, :user_id, :services, :notes)'
    );
    $insert->execute([
        'membership_id' => $membershipId,
        'visit_id' => $visitId,
        'provider_id' => $member['provider_id'],
        'user_id' => (int) $user['user_id'],
        'services' => $services,
        'notes' => $notes,
    ]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.authorisation.requested',
        (int) $member['patient_id'],
        $visitId
    );
    jsonSuccess('Authorisation request recorded as pending; no external request was sent.', [
        'authorisation_id' => (int) $database->lastInsertId(),
        'status' => 'pending',
    ], 201);
}

function medicalAidAuthorisationDecision(int $authorisationId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidManager($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $status = $input['status'] ?? null;
    if (!is_string($status) || !in_array($status, ['approved', 'rejected'], true)) {
        jsonError('Choose an authorisation outcome.', [], 422);
    }
    $externalReference = medicalAidText(
        $input['external_reference'] ?? '',
        'external_reference',
        150,
        $status === 'approved'
    );
    $approvedServices = medicalAidText(
        $input['approved_services'] ?? '',
        'approved_services',
        4000,
        $status === 'approved'
    );
    $limit = $status === 'approved'
        ? medicalAidAmount($input['approved_limit'] ?? null, 'approved_limit')
        : null;
    $validFrom = medicalAidDate($input['valid_from'] ?? null, 'valid_from');
    $validUntil = medicalAidDate($input['valid_until'] ?? null, 'valid_until');
    $reason = medicalAidText(
        $input['rejection_reason'] ?? '',
        'rejection_reason',
        2000,
        $status === 'rejected'
    );
    $database->beginTransaction();
    $current = $database->prepare(
        'SELECT auth.status, membership.patient_id, auth.visit_id
         FROM medical_aid_authorisations auth
         INNER JOIN patient_medical_aid_memberships membership
            ON membership.membership_id = auth.membership_id
         WHERE auth.authorisation_id = :authorisation_id
         FOR UPDATE'
    );
    $current->execute(['authorisation_id' => $authorisationId]);
    $row = $current->fetch();
    if ($row === false) {
        jsonError('Authorisation not found.', [], 404);
    }
    if ($row['status'] !== 'pending') {
        jsonError('Only pending authorisations can receive a decision.', [], 409);
    }
    $update = $database->prepare(
        'UPDATE medical_aid_authorisations
         SET status = :status, external_reference = :reference,
             approved_services = :services, approved_limit = :limit_amount,
             valid_from = :valid_from, valid_until = :valid_until,
             rejection_reason = :reason
         WHERE authorisation_id = :authorisation_id AND status = \'pending\''
    );
    $update->execute([
        'status' => $status,
        'reference' => $externalReference,
        'services' => $approvedServices,
        'limit_amount' => $limit,
        'valid_from' => $validFrom,
        'valid_until' => $validUntil,
        'reason' => $reason,
        'authorisation_id' => $authorisationId,
    ]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.authorisation.decision_recorded',
        (int) $row['patient_id'],
        (int) $row['visit_id']
    );
    $database->commit();
    jsonSuccess('Authorisation decision recorded as a staff-entered response.');
}

function medicalAidClaimsGet(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    $status = $_GET['status'] ?? '';
    if (!is_string($status)
        || !in_array($status, [
            '', 'draft', 'submitted', 'pending', 'approved',
            'partially_approved', 'rejected', 'paid',
        ], true)) {
        jsonError('Choose a valid claim status filter.', [], 422);
    }
    $sql = 'SELECT claim.claim_id, claim.bill_id, bill.bill_number, bill.visit_id,
                   membership.membership_id, membership.member_number,
                   membership.patient_id, patient.patient_number,
                   CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name,
                   provider.provider_name, claim.status, claim.submission_reference,
                   claim.claimed_amount, claim.approved_amount, claim.patient_copayment,
                   claim.submitted_at, claim.responded_at, claim.created_at,
                   COALESCE((
                     SELECT SUM(allocation.amount)
                     FROM medical_aid_remittance_allocations allocation
                     WHERE allocation.claim_id = claim.claim_id
                   ), 0.00) AS remitted_amount
            FROM medical_aid_claims claim
            INNER JOIN bills bill ON bill.bill_id = claim.bill_id
            INNER JOIN visits visit ON visit.visit_id = bill.visit_id
            INNER JOIN patients patient ON patient.patient_id = visit.patient_id
            INNER JOIN patient_medical_aid_memberships membership
                ON membership.membership_id = claim.membership_id
            INNER JOIN medical_aid_schemes scheme
                ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
            LEFT JOIN medical_aid_providers provider ON provider.provider_id = scheme.provider_id';
    if ($status !== '') {
        $sql .= ' WHERE claim.status = :status';
    }
    $sql .= ' ORDER BY claim.updated_at DESC, claim.claim_id DESC LIMIT 250';
    $statement = $database->prepare($sql);
    $statement->execute($status === '' ? [] : ['status' => $status]);
    $claims = $statement->fetchAll();
    foreach ($claims as $claim) {
        recordMedicalAidAudit(
            $database,
            (int) $user['user_id'],
            'medical_aid.claim.viewed',
            (int) $claim['patient_id'],
            (int) $claim['visit_id']
        );
    }
    jsonSuccess('Claims loaded.', ['claims' => $claims]);
}

function medicalAidInvoicesGet(): void
{
    $database = getDatabaseConnection();
    requireMedicalAidBilling($database);
    $statement = $database->query(
        'SELECT bill.bill_id, bill.bill_number, bill.visit_id,
                visit.patient_id, patient.patient_number,
                CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name,
                bill.status, bill.created_at,
                CAST((
                    SELECT SUM(item.quantity * item.unit_amount)
                    FROM bill_items item
                    WHERE item.bill_id = bill.bill_id
                ) AS DECIMAL(12,2)) AS invoice_amount,
                (SELECT COUNT(*) FROM bill_items item
                 WHERE item.bill_id = bill.bill_id) AS service_count
         FROM bills bill
         INNER JOIN visits visit ON visit.visit_id = bill.visit_id
         INNER JOIN patients patient ON patient.patient_id = visit.patient_id
         WHERE bill.status <> \'cancelled\'
           AND EXISTS (
               SELECT 1 FROM bill_items item WHERE item.bill_id = bill.bill_id
           )
           AND EXISTS (
               SELECT 1
               FROM patient_medical_aid_memberships membership
               INNER JOIN medical_aid_schemes scheme
                   ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
               INNER JOIN medical_aid_providers provider
                   ON provider.provider_id = scheme.provider_id
               WHERE membership.patient_id = visit.patient_id
                 AND membership.is_active = 1
                 AND membership.verification_status = \'verified\'
                 AND (membership.expiry_date IS NULL OR membership.expiry_date >= CURDATE())
                 AND scheme.is_active = 1 AND provider.is_active = 1
           )
           AND NOT EXISTS (
               SELECT 1 FROM medical_aid_claims claim WHERE claim.bill_id = bill.bill_id
           )
         ORDER BY bill.created_at DESC, bill.bill_id DESC
         LIMIT 250'
    );
    jsonSuccess('Unclaimed invoices with current verified memberships loaded.', [
        'invoices' => $statement->fetchAll(),
    ]);
}

function medicalAidInvoiceGet(int $billId): void
{
    $database = getDatabaseConnection();
    requireMedicalAidBilling($database);
    $billStatement = $database->prepare(
        'SELECT bill.bill_id, bill.bill_number, bill.status, bill.visit_id,
                visit.patient_id, patient.patient_number,
                CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name
         FROM bills bill
         INNER JOIN visits visit ON visit.visit_id = bill.visit_id
         INNER JOIN patients patient ON patient.patient_id = visit.patient_id
         WHERE bill.bill_id = :bill_id AND bill.status <> \'cancelled\''
    );
    $billStatement->execute(['bill_id' => $billId]);
    $bill = $billStatement->fetch();
    if ($bill === false) {
        jsonError('Invoice not found.', [], 404);
    }
    $items = $database->prepare(
        'SELECT bill_item_id, charge_type, description, quantity, unit_amount,
                CAST(quantity * unit_amount AS DECIMAL(12,2)) AS invoice_amount
         FROM bill_items
         WHERE bill_id = :bill_id
         ORDER BY bill_item_id'
    );
    $items->execute(['bill_id' => $billId]);
    $members = $database->prepare(
        'SELECT membership.membership_id, membership.member_number,
                membership.member_name, membership.relationship,
                scheme.scheme_name, provider.provider_name
         FROM patient_medical_aid_memberships membership
         INNER JOIN medical_aid_schemes scheme
            ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
         INNER JOIN medical_aid_providers provider
            ON provider.provider_id = scheme.provider_id AND provider.is_active = 1
         WHERE membership.patient_id = :patient_id
           AND membership.is_active = 1
           AND membership.verification_status = \'verified\'
           AND scheme.is_active = 1
           AND (membership.expiry_date IS NULL OR membership.expiry_date >= CURDATE())
         ORDER BY membership.membership_id DESC'
    );
    $members->execute(['patient_id' => (int) $bill['patient_id']]);
    jsonSuccess('Invoice services and verified memberships loaded.', [
        'invoice' => $bill,
        'items' => $items->fetchAll(),
        'memberships' => $members->fetchAll(),
    ]);
}

function medicalAidClaimCreate(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $billId = medicalAidPositiveId($input['bill_id'] ?? null, 'bill_id');
    $membershipId = medicalAidPositiveId($input['membership_id'] ?? null, 'membership_id');
    $items = $input['items'] ?? null;
    if (!is_array($items) || $items === [] || count($items) > 100) {
        jsonError('Select at least one invoice service.', [
            'items' => 'Select one or more bill items.',
        ], 422);
    }
    $database->beginTransaction();
    $billStatement = $database->prepare(
        'SELECT bill.bill_id, bill.status, bill.visit_id, visit.patient_id
         FROM bills bill
         INNER JOIN visits visit ON visit.visit_id = bill.visit_id
         WHERE bill.bill_id = :bill_id
         FOR UPDATE'
    );
    $billStatement->execute(['bill_id' => $billId]);
    $bill = $billStatement->fetch();
    if ($bill === false) {
        jsonError('Invoice not found.', [], 404);
    }
    if ($bill['status'] === 'cancelled') {
        jsonError('A cancelled invoice cannot be claimed.', [], 409);
    }
    $memberStatement = $database->prepare(
        'SELECT membership.membership_id, membership.patient_id,
                membership.medical_aid_scheme_id, scheme.provider_id
         FROM patient_medical_aid_memberships membership
         INNER JOIN medical_aid_schemes scheme
            ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
         INNER JOIN medical_aid_providers provider
            ON provider.provider_id = scheme.provider_id AND provider.is_active = 1
         WHERE membership.membership_id = :membership_id
           AND membership.is_active = 1
           AND scheme.is_active = 1
           AND membership.verification_status = \'verified\'
           AND (membership.expiry_date IS NULL OR membership.expiry_date >= CURDATE())
         FOR UPDATE'
    );
    $memberStatement->execute(['membership_id' => $membershipId]);
    $member = $memberStatement->fetch();
    if ($member === false || (int) $member['patient_id'] !== (int) $bill['patient_id']) {
        jsonError('A current, manually verified membership for this invoice patient is required.', [], 409);
    }
    $duplicate = $database->prepare(
        'SELECT claim_id FROM medical_aid_claims WHERE bill_id = :bill_id'
    );
    $duplicate->execute(['bill_id' => $billId]);
    if ($duplicate->fetchColumn() !== false) {
        jsonError('This invoice already has a claim. Use its claim history to resubmit or reconcile it.', [], 409);
    }

    $itemStatement = $database->prepare(
        'SELECT bill_item_id, quantity, unit_amount
         FROM bill_items
         WHERE bill_item_id = :bill_item_id AND bill_id = :bill_id
         FOR UPDATE'
    );
    $normalisedItems = [];
    $claimTotalCents = 0;
    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            jsonError('Each selected invoice service must be an object.', [
                'items.' . $index => 'Select a bill item and claimed amount.',
            ], 422);
        }
        $billItemId = medicalAidPositiveId($item['bill_item_id'] ?? null, 'bill_item_id');
        $claimedAmount = medicalAidAmount(
            $item['claimed_amount'] ?? null,
            'claimed_amount'
        );
        $itemStatement->execute([
            'bill_item_id' => $billItemId,
            'bill_id' => $billId,
        ]);
        $billItem = $itemStatement->fetch();
        if ($billItem === false) {
            jsonError('A selected service is not on this invoice.', [], 422);
        }
        if (medicalAidAmountCents($claimedAmount)
            > (int) round((float) $billItem['quantity'] * (float) $billItem['unit_amount'] * 100)) {
            jsonError('A claimed amount cannot exceed its invoice charge.', [], 422);
        }
        $normalisedItems[] = [
            'bill_item_id' => $billItemId,
            'claimed_amount' => $claimedAmount,
        ];
        $claimTotalCents += medicalAidAmountCents($claimedAmount);
    }
    $claimTotal = number_format($claimTotalCents / 100, 2, '.', '');
    $claimInsert = $database->prepare(
        'INSERT INTO medical_aid_claims
            (bill_id, membership_id, provider_id, prepared_by_user_id, claimed_amount)
         VALUES (:bill_id, :membership_id, :provider_id, :user_id, :claimed_amount)'
    );
    $claimInsert->execute([
        'bill_id' => $billId,
        'membership_id' => $membershipId,
        'provider_id' => $member['provider_id'],
        'user_id' => (int) $user['user_id'],
        'claimed_amount' => $claimTotal,
    ]);
    $claimId = (int) $database->lastInsertId();
    $itemInsert = $database->prepare(
        'INSERT INTO medical_aid_claim_items
            (claim_id, bill_item_id, claimed_amount)
         VALUES (:claim_id, :bill_item_id, :claimed_amount)'
    );
    foreach ($normalisedItems as $item) {
        $itemInsert->execute([
            'claim_id' => $claimId,
            'bill_item_id' => $item['bill_item_id'],
            'claimed_amount' => $item['claimed_amount'],
        ]);
    }
    medicalAidClaimEvent(
        $database,
        $claimId,
        (int) $user['user_id'],
        'created',
        null,
        'draft',
        'Claim prepared from invoice ' . (int) $billId . '.'
    );
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.claim.created',
        (int) $bill['patient_id'],
        (int) $bill['visit_id']
    );
    $database->commit();
    jsonSuccess('Draft claim created from existing invoice services.', [
        'claim_id' => $claimId,
        'claimed_amount' => $claimTotal,
    ], 201);
}

function medicalAidClaimGet(int $claimId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    $claim = medicalAidClaimRecord($database, $claimId);
    if ($claim === null) {
        jsonError('Claim not found.', [], 404);
    }
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.claim.details_viewed',
        (int) $claim['patient_id'],
        (int) $claim['visit_id']
    );
    $items = $database->prepare(
        'SELECT claim_item.claim_item_id, claim_item.bill_item_id,
                bill_item.charge_type, bill_item.description, bill_item.quantity,
                bill_item.unit_amount,
                CAST(bill_item.quantity * bill_item.unit_amount AS DECIMAL(12,2))
                    AS invoice_amount,
                claim_item.claimed_amount, claim_item.approved_amount,
                claim_item.patient_copayment, claim_item.rejection_reason
         FROM medical_aid_claim_items claim_item
         INNER JOIN bill_items bill_item ON bill_item.bill_item_id = claim_item.bill_item_id
         WHERE claim_item.claim_id = :claim_id
         ORDER BY claim_item.claim_item_id'
    );
    $items->execute(['claim_id' => $claimId]);
    $events = $database->prepare(
        'SELECT event.event_type, event.old_status, event.new_status,
                event.details, event.created_at, user.display_name AS actor_name
         FROM medical_aid_claim_events event
         LEFT JOIN users user ON user.user_id = event.actor_user_id
         WHERE event.claim_id = :claim_id
         ORDER BY event.created_at DESC, event.event_id DESC'
    );
    $events->execute(['claim_id' => $claimId]);
    jsonSuccess('Claim details loaded.', [
        'claim' => $claim,
        'items' => $items->fetchAll(),
        'history' => $events->fetchAll(),
    ]);
}

function medicalAidClaimSubmit(int $claimId, bool $resubmission = false): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $reference = medicalAidText(
        $input['submission_reference'] ?? null,
        'submission_reference',
        150
    );
    $database->beginTransaction();
    $claim = medicalAidClaimRecord($database, $claimId, true);
    if ($claim === null) {
        jsonError('Claim not found.', [], 404);
    }
    $allowedStatuses = $resubmission
        ? ['rejected', 'partially_approved']
        : ['draft'];
    if (!in_array($claim['status'], $allowedStatuses, true)) {
        jsonError('This claim cannot be submitted in its current state.', [], 409);
    }
    $oldStatus = $claim['status'];
    $newStatus = 'submitted';
    $correctionDetails = '';
    $updatedClaimTotal = (string) $claim['claimed_amount'];
    if ($resubmission && array_key_exists('items', $input)) {
        $requestedItems = $input['items'];
        if (!is_array($requestedItems) || $requestedItems === [] || count($requestedItems) > 100) {
            jsonError('Provide the corrected claim services.', [
                'items' => 'Select one or more services.',
            ], 422);
        }
        $existingItems = $database->prepare(
            'SELECT claim_item.bill_item_id, bill_item.quantity, bill_item.unit_amount
             FROM medical_aid_claim_items claim_item
             INNER JOIN bill_items bill_item
                ON bill_item.bill_item_id = claim_item.bill_item_id
             WHERE claim_item.claim_id = :claim_id
             FOR UPDATE'
        );
        $existingItems->execute(['claim_id' => $claimId]);
        $existingById = [];
        foreach ($existingItems->fetchAll() as $item) {
            $existingById[(int) $item['bill_item_id']] = $item;
        }
        if (count($requestedItems) !== count($existingById)) {
            jsonError('A corrected claim must preserve its invoice service set.', [], 422);
        }
        $updateItem = $database->prepare(
            'UPDATE medical_aid_claim_items
             SET claimed_amount = :amount
             WHERE claim_id = :claim_id AND bill_item_id = :bill_item_id'
        );
        $correctedItems = [];
        $totalCents = 0;
        foreach ($requestedItems as $index => $item) {
            if (!is_array($item)) {
                jsonError('Each corrected service must be an object.', [
                    'items.' . $index => 'Provide an invoice item and claimed amount.',
                ], 422);
            }
            $billItemId = medicalAidPositiveId($item['bill_item_id'] ?? null, 'bill_item_id');
            if (!isset($existingById[$billItemId]) || isset($correctedItems[$billItemId])) {
                jsonError('A corrected service must be a unique item from the original invoice.', [], 422);
            }
            $itemAmount = medicalAidAmount($item['claimed_amount'] ?? null, 'claimed_amount');
            $invoiceCents = (int) round(
                (float) $existingById[$billItemId]['quantity']
                * (float) $existingById[$billItemId]['unit_amount']
                * 100
            );
            if (medicalAidAmountCents($itemAmount) > $invoiceCents) {
                jsonError('A corrected claimed amount cannot exceed its invoice charge.', [], 422);
            }
            $correctedItems[$billItemId] = $itemAmount;
            $totalCents += medicalAidAmountCents($itemAmount);
            $updateItem->execute([
                'amount' => $itemAmount,
                'claim_id' => $claimId,
                'bill_item_id' => $billItemId,
            ]);
        }
        $updatedClaimTotal = number_format($totalCents / 100, 2, '.', '');
        $minimumCents = medicalAidAmountCents((string) $claim['approved_amount'])
            + medicalAidAmountCents((string) $claim['patient_copayment']);
        $allocated = $database->prepare(
            'SELECT COALESCE(SUM(amount), 0.00)
             FROM medical_aid_remittance_allocations
             WHERE claim_id = :claim_id'
        );
        $allocated->execute(['claim_id' => $claimId]);
        $minimumCents = max(
            $minimumCents,
            medicalAidAmountCents((string) $allocated->fetchColumn())
        );
        if ($totalCents < $minimumCents) {
            jsonError('The corrected claim cannot be less than previously approved or remitted amounts.', [], 409);
        }
        $correctionDetails = 'Corrected submitted service amounts: '
            . json_encode($correctedItems, JSON_UNESCAPED_SLASHES);
    }
    $update = $database->prepare(
        'UPDATE medical_aid_claims
         SET status = :status, submission_reference = :reference,
             claimed_amount = :claimed_amount,
             submitted_at = CURRENT_TIMESTAMP, responded_at = NULL,
             insurer_feedback = NULL, rejection_reason = NULL
         WHERE claim_id = :claim_id'
    );
    $update->execute([
        'status' => $newStatus,
        'reference' => $reference,
        'claimed_amount' => $updatedClaimTotal,
        'claim_id' => $claimId,
    ]);
    medicalAidClaimEvent(
        $database,
        $claimId,
        (int) $user['user_id'],
        $resubmission ? 'resubmitted' : 'submitted',
        $oldStatus,
        $newStatus,
        'Staff-entered submission reference: ' . $reference
            . ($correctionDetails === '' ? '' : '. ' . $correctionDetails)
    );
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        $resubmission ? 'medical_aid.claim.resubmitted' : 'medical_aid.claim.submitted',
        (int) $claim['patient_id'],
        (int) $claim['visit_id']
    );
    $database->commit();
    jsonSuccess($resubmission
        ? 'Claim resubmission recorded; no external insurer connection was made.'
        : 'Claim submission recorded; no external insurer connection was made.');
}

function medicalAidClaimResponse(int $claimId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $approvedAmount = medicalAidAmount(
        $input['approved_amount'] ?? null,
        'approved_amount',
        true
    );
    $copayment = medicalAidAmount(
        $input['patient_copayment'] ?? '0',
        'patient_copayment',
        true
    );
    $feedback = medicalAidText($input['insurer_feedback'] ?? '', 'insurer_feedback', 4000, false);
    $reason = medicalAidText($input['rejection_reason'] ?? '', 'rejection_reason', 2000, false);
    $externalReference = medicalAidText(
        $input['response_reference'] ?? '',
        'response_reference',
        150,
        false
    );
    $responseStatus = $input['response_status'] ?? 'decision';
    if (!is_string($responseStatus) || !in_array($responseStatus, ['decision', 'pending'], true)) {
        jsonError('Choose a valid insurer response type.', [], 422);
    }
    $database->beginTransaction();
    $claim = medicalAidClaimRecord($database, $claimId, true);
    if ($claim === null) {
        jsonError('Claim not found.', [], 404);
    }
    if (!in_array($claim['status'], ['submitted', 'pending'], true)) {
        jsonError('Only submitted claims can receive an insurer response.', [], 409);
    }
    $claimedCents = medicalAidAmountCents((string) $claim['claimed_amount']);
    $approvedCents = medicalAidAmountCents($approvedAmount);
    $copayCents = medicalAidAmountCents($copayment);
    if ($approvedCents + $copayCents > $claimedCents) {
        jsonError('Approved amount and patient co-payment cannot exceed the claim.', [], 422);
    }
    if ($responseStatus === 'pending' && ($approvedCents > 0 || $copayCents > 0)) {
        jsonError('A pending response cannot include an approval or co-payment amount.', [], 422);
    }
    if ($responseStatus !== 'pending' && $approvedCents === 0 && $reason === null) {
        jsonError('Enter the insurer rejection reason.', [], 422);
    }
    $allocated = $database->prepare(
        'SELECT COALESCE(SUM(amount), 0.00)
         FROM medical_aid_remittance_allocations
         WHERE claim_id = :claim_id'
    );
    $allocated->execute(['claim_id' => $claimId]);
    if ($approvedCents < medicalAidAmountCents((string) $allocated->fetchColumn())) {
        jsonError('The insurer approval cannot be reduced below funds already received.', [], 409);
    }
    $status = $responseStatus === 'pending'
        ? 'pending'
        : ($approvedCents === $claimedCents
            ? 'approved'
            : ($approvedCents === 0 ? 'rejected' : 'partially_approved'));
    $update = $database->prepare(
        'UPDATE medical_aid_claims
         SET status = :status, approved_amount = :approved_amount,
             patient_copayment = :copayment, insurer_feedback = :feedback,
             rejection_reason = :reason, responded_at = CURRENT_TIMESTAMP
         WHERE claim_id = :claim_id'
    );
    $update->execute([
        'status' => $status,
        'approved_amount' => $approvedAmount,
        'copayment' => $copayment,
        'feedback' => $feedback,
        'reason' => $reason,
        'claim_id' => $claimId,
    ]);
    $responseDetails = [
        'Staff-entered response',
        'approved amount: ' . $approvedAmount,
        'patient co-payment: ' . $copayment,
    ];
    if ($externalReference !== null) {
        $responseDetails[] = 'reference: ' . $externalReference;
    }
    if ($feedback !== null) {
        $responseDetails[] = 'insurer feedback: ' . $feedback;
    }
    if ($reason !== null) {
        $responseDetails[] = 'rejection reason: ' . $reason;
    }
    medicalAidClaimEvent(
        $database,
        $claimId,
        (int) $user['user_id'],
        'response_recorded',
        $claim['status'],
        $status,
        implode('; ', $responseDetails)
    );
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.claim.response_recorded',
        (int) $claim['patient_id'],
        (int) $claim['visit_id']
    );
    $database->commit();
    jsonSuccess('Claim response recorded as staff-entered information; no insurer API was contacted.', [
        'status' => $status,
        'approved_amount' => $approvedAmount,
        'patient_copayment' => $copayment,
    ]);
}

function medicalAidRemittancesGet(): void
{
    $database = getDatabaseConnection();
    requireMedicalAidBilling($database);
    $statement = $database->query(
        'SELECT remittance.remittance_id, remittance.provider_id,
                provider.provider_name, remittance.payment_reference,
                remittance.amount, remittance.received_at, remittance.notes,
                COALESCE((
                    SELECT SUM(allocation.amount)
                    FROM medical_aid_remittance_allocations allocation
                    WHERE allocation.remittance_id = remittance.remittance_id
                ), 0.00) AS allocated_amount,
                CAST(remittance.amount - COALESCE((
                    SELECT SUM(allocation.amount)
                    FROM medical_aid_remittance_allocations allocation
                    WHERE allocation.remittance_id = remittance.remittance_id
                ), 0.00)
                    AS DECIMAL(12,2)) AS unallocated_amount
         FROM medical_aid_remittances remittance
         INNER JOIN medical_aid_providers provider
            ON provider.provider_id = remittance.provider_id
         ORDER BY remittance.received_at DESC, remittance.remittance_id DESC
         LIMIT 250'
    );
    jsonSuccess('Remittances loaded.', ['remittances' => $statement->fetchAll()]);
}

function medicalAidRemittanceCreate(): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $providerId = medicalAidPositiveId($input['provider_id'] ?? null, 'provider_id');
    $reference = medicalAidText($input['payment_reference'] ?? null, 'payment_reference', 150);
    $amount = medicalAidAmount($input['amount'] ?? null, 'amount');
    $receivedAt = medicalAidDateTime($input['received_at'] ?? null);
    $notes = medicalAidText($input['notes'] ?? '', 'notes', 2000, false);
    $provider = $database->prepare(
        'SELECT provider_id FROM medical_aid_providers
         WHERE provider_id = :provider_id AND is_active = 1'
    );
    $provider->execute(['provider_id' => $providerId]);
    if ($provider->fetchColumn() === false) {
        jsonError('Choose an active insurer.', [], 422);
    }
    $duplicate = $database->prepare(
        'SELECT remittance_id
         FROM medical_aid_remittances
         WHERE provider_id = :provider_id AND payment_reference = :reference
         LIMIT 1'
    );
    $duplicate->execute([
        'provider_id' => $providerId,
        'reference' => $reference,
    ]);
    if ($duplicate->fetchColumn() !== false) {
        jsonError('This insurer payment reference has already been recorded.', [], 409);
    }
    $insert = $database->prepare(
        'INSERT INTO medical_aid_remittances
            (provider_id, payment_reference, amount, received_at, recorded_by_user_id, notes)
         VALUES (:provider_id, :reference, :amount, :received_at, :user_id, :notes)'
    );
    $insert->execute([
        'provider_id' => $providerId,
        'reference' => $reference,
        'amount' => $amount,
        'received_at' => $receivedAt,
        'user_id' => (int) $user['user_id'],
        'notes' => $notes,
    ]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.remittance.recorded'
    );
    jsonSuccess('Received insurer remittance recorded.', [
        'remittance_id' => (int) $database->lastInsertId(),
        'unallocated_amount' => $amount,
    ], 201);
}

function medicalAidRemittanceAllocate(int $remittanceId): void
{
    $database = getDatabaseConnection();
    $user = requireMedicalAidBilling($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $claimId = medicalAidPositiveId($input['claim_id'] ?? null, 'claim_id');
    $amount = medicalAidAmount($input['amount'] ?? null, 'amount');
    $database->beginTransaction();
    $remittanceStatement = $database->prepare(
        'SELECT remittance_id, provider_id, payment_reference, amount, received_at
         FROM medical_aid_remittances
         WHERE remittance_id = :remittance_id
         FOR UPDATE'
    );
    $remittanceStatement->execute(['remittance_id' => $remittanceId]);
    $remittance = $remittanceStatement->fetch();
    if ($remittance === false) {
        jsonError('Remittance not found.', [], 404);
    }
    $claimStatement = $database->prepare(
        'SELECT claim.claim_id, claim.bill_id, claim.membership_id,
                claim.status, claim.approved_amount,
                membership.patient_id,
                membership.medical_aid_scheme_id, scheme.provider_id,
                visit.visit_id
         FROM medical_aid_claims claim
         INNER JOIN patient_medical_aid_memberships membership
            ON membership.membership_id = claim.membership_id
         INNER JOIN medical_aid_schemes scheme
            ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
         INNER JOIN bills bill ON bill.bill_id = claim.bill_id
         INNER JOIN visits visit ON visit.visit_id = bill.visit_id
         WHERE claim.claim_id = :claim_id
         FOR UPDATE'
    );
    $claimStatement->execute(['claim_id' => $claimId]);
    $claim = $claimStatement->fetch();
    if ($claim === false) {
        jsonError('Claim not found.', [], 404);
    }
    if ((int) $claim['provider_id'] !== (int) $remittance['provider_id']) {
        jsonError('This claim belongs to a different insurer.', [], 422);
    }
    if (!in_array($claim['status'], ['approved', 'partially_approved'], true)) {
        jsonError('Only approved claims can receive a remittance allocation.', [], 409);
    }
    $remittanceTotals = $database->prepare(
        'SELECT COALESCE(SUM(amount), 0.00)
         FROM medical_aid_remittance_allocations
         WHERE remittance_id = :remittance_id'
    );
    $remittanceTotals->execute(['remittance_id' => $remittanceId]);
    $alreadyAllocatedCents = medicalAidAmountCents((string) $remittanceTotals->fetchColumn());
    if ($alreadyAllocatedCents + medicalAidAmountCents($amount)
        > medicalAidAmountCents((string) $remittance['amount'])) {
        jsonError('Allocation exceeds the remittance balance.', [], 409);
    }
    $claimTotals = $database->prepare(
        'SELECT COALESCE(SUM(amount), 0.00)
         FROM medical_aid_remittance_allocations
         WHERE claim_id = :claim_id'
    );
    $claimTotals->execute(['claim_id' => $claimId]);
    $claimAllocatedCents = medicalAidAmountCents((string) $claimTotals->fetchColumn());
    if ($claimAllocatedCents + medicalAidAmountCents($amount)
        > medicalAidAmountCents((string) $claim['approved_amount'])) {
        jsonError('Allocation exceeds the claim amount approved by the insurer.', [], 409);
    }

    $payment = $database->prepare(
        'INSERT INTO payments
            (bill_id, recorded_by_user_id, membership_id, payment_method,
             amount, status, external_reference, is_simulated, paid_at)
         VALUES
            (:bill_id, :user_id, :membership_id, \'medical_aid\',
             :amount, \'approved\', :reference, 0, :paid_at)'
    );
    $payment->execute([
        'bill_id' => (int) $claim['bill_id'],
        'user_id' => (int) $user['user_id'],
        'membership_id' => (int) $claim['membership_id'],
        'amount' => $amount,
        'reference' => $remittance['payment_reference'],
        'paid_at' => $remittance['received_at'],
    ]);
    $paymentId = (int) $database->lastInsertId();
    $allocation = $database->prepare(
        'INSERT INTO medical_aid_remittance_allocations
            (remittance_id, claim_id, payment_id, amount)
         VALUES (:remittance_id, :claim_id, :payment_id, :amount)'
    );
    $allocation->execute([
        'remittance_id' => $remittanceId,
        'claim_id' => $claimId,
        'payment_id' => $paymentId,
        'amount' => $amount,
    ]);
    $newClaimAllocatedCents = $claimAllocatedCents + medicalAidAmountCents($amount);
    $claimStatus = $newClaimAllocatedCents === medicalAidAmountCents((string) $claim['approved_amount'])
        ? 'paid'
        : $claim['status'];
    if ($claimStatus !== $claim['status']) {
        $statusUpdate = $database->prepare(
            'UPDATE medical_aid_claims SET status = :status WHERE claim_id = :claim_id'
        );
        $statusUpdate->execute(['status' => $claimStatus, 'claim_id' => $claimId]);
        medicalAidClaimEvent(
            $database,
            $claimId,
            (int) $user['user_id'],
            'remittance_allocated',
            (string) $claim['status'],
            $claimStatus,
            'Insurer funds received and allocated.'
        );
    } else {
        medicalAidClaimEvent(
            $database,
            $claimId,
            (int) $user['user_id'],
            'remittance_allocated',
            (string) $claim['status'],
            (string) $claim['status'],
            'Partial insurer remittance allocated.'
        );
    }
    $balance = billingGetBillBalance($database, (int) $claim['bill_id']);
    $billStatus = medicalAidAmountCents($balance['balance']) <= 0
        ? 'paid'
        : (medicalAidAmountCents($balance['approved_amount']) > 0 ? 'partially_paid' : 'pending');
    $billUpdate = $database->prepare(
        'UPDATE bills SET status = :status WHERE bill_id = :bill_id'
    );
    $billUpdate->execute(['status' => $billStatus, 'bill_id' => (int) $claim['bill_id']]);
    recordMedicalAidAudit(
        $database,
        (int) $user['user_id'],
        'medical_aid.remittance.allocated',
        (int) $claim['patient_id'],
        (int) $claim['visit_id']
    );
    $database->commit();
    jsonSuccess('Recorded insurer payment and allocated it to the invoice.', [
        'payment_id' => $paymentId,
        'claim_status' => $claimStatus,
        'invoice_balance' => $balance['balance'],
    ], 201);
}

function medicalAidReconciliationGet(): void
{
    $database = getDatabaseConnection();
    requireMedicalAidBilling($database);
    medicalAidRemittancesGet();
}

function medicalAidReportsGet(): void
{
    $database = getDatabaseConnection();
    requireMedicalAidBilling($database);
    $summary = $database->query(
        'SELECT claim.status, COUNT(*) AS claim_count,
                COALESCE(SUM(claim.claimed_amount), 0.00) AS claimed_amount,
                COALESCE(SUM(claim.approved_amount), 0.00) AS approved_amount,
                COALESCE(SUM(claim.patient_copayment), 0.00) AS patient_copayments,
                COALESCE(SUM((
                    SELECT SUM(allocation.amount)
                    FROM medical_aid_remittance_allocations allocation
                    WHERE allocation.claim_id = claim.claim_id
                )), 0.00) AS remitted_amount
         FROM medical_aid_claims claim
         GROUP BY claim.status
         ORDER BY claim.status'
    );
    jsonSuccess('Medical-aid claims and payment report loaded.', [
        'statuses' => $summary->fetchAll(),
    ]);
}

function medicalAidClaimRecord(PDO $database, int $claimId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT claim.claim_id, claim.bill_id, bill.bill_number, bill.visit_id,
                   visit.patient_id, patient.patient_number,
                   CONCAT_WS(\' \', patient.first_name, patient.last_name) AS patient_name,
                   membership.membership_id, membership.member_number,
                   scheme.scheme_name, provider.provider_name,
                   claim.status, claim.submission_reference, claim.claimed_amount,
                   claim.approved_amount, claim.patient_copayment,
                   claim.insurer_feedback, claim.rejection_reason,
                   claim.submitted_at, claim.responded_at, claim.created_at,
                   claim.updated_at
            FROM medical_aid_claims claim
            INNER JOIN bills bill ON bill.bill_id = claim.bill_id
            INNER JOIN visits visit ON visit.visit_id = bill.visit_id
            INNER JOIN patients patient ON patient.patient_id = visit.patient_id
            INNER JOIN patient_medical_aid_memberships membership
                ON membership.membership_id = claim.membership_id
            INNER JOIN medical_aid_schemes scheme
                ON scheme.medical_aid_scheme_id = membership.medical_aid_scheme_id
            LEFT JOIN medical_aid_providers provider ON provider.provider_id = scheme.provider_id
            WHERE claim.claim_id = :claim_id';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }
    $statement = $database->prepare($sql);
    $statement->execute(['claim_id' => $claimId]);
    $claim = $statement->fetch();

    return $claim === false ? null : $claim;
}

function medicalAidClaimEvent(
    PDO $database,
    int $claimId,
    int $userId,
    string $eventType,
    ?string $oldStatus,
    ?string $newStatus,
    ?string $details
): void {
    $statement = $database->prepare(
        'INSERT INTO medical_aid_claim_events
            (claim_id, actor_user_id, event_type, old_status, new_status, details)
         VALUES (:claim_id, :user_id, :event_type, :old_status, :new_status, :details)'
    );
    $statement->execute([
        'claim_id' => $claimId,
        'user_id' => $userId,
        'event_type' => $eventType,
        'old_status' => $oldStatus,
        'new_status' => $newStatus,
        'details' => $details,
    ]);
}

function medicalAidRowExists(PDO $database, string $table, string $column, int $id): bool
{
    $allowed = [
        'medical_aid_providers' => 'provider_id',
        'medical_aid_schemes' => 'medical_aid_scheme_id',
    ];
    if (($allowed[$table] ?? null) !== $column) {
        throw new RuntimeException('Invalid medical-aid record lookup.');
    }
    $statement = $database->prepare(
        'SELECT 1 FROM ' . $table . ' WHERE ' . $column . ' = :id LIMIT 1'
    );
    $statement->execute(['id' => $id]);

    return $statement->fetchColumn() !== false;
}

function medicalAidDate($value, string $field): ?string
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_string($value)) {
        jsonError('Enter a valid date.', [$field => 'Use YYYY-MM-DD.'], 422);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if ($date === false || $date->format('Y-m-d') !== $value) {
        jsonError('Enter a valid date.', [$field => 'Use YYYY-MM-DD.'], 422);
    }

    return $value;
}

function medicalAidDateTime($value): string
{
    if (!is_string($value) || trim($value) === '') {
        jsonError('Enter the remittance received date and time.', [
            'received_at' => 'A date and time are required.',
        ], 422);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    if ($date === false || $date->format('Y-m-d\TH:i') !== $value) {
        jsonError('Enter a valid remittance date and time.', [
            'received_at' => 'Use YYYY-MM-DDTHH:MM.',
        ], 422);
    }

    return $date->format('Y-m-d H:i:s');
}

function medicalAidRouteMethods(string $path): array
{
    $exact = [
        '/api/medical-aid/dashboard' => ['GET'],
        '/api/medical-aid/providers' => ['GET', 'POST'],
        '/api/medical-aid/schemes' => ['GET', 'POST'],
        '/api/medical-aid/members' => ['GET', 'POST'],
        '/api/medical-aid/invoices' => ['GET'],
        '/api/medical-aid/authorisations' => ['GET', 'POST'],
        '/api/medical-aid/claims' => ['GET', 'POST'],
        '/api/medical-aid/reconciliation' => ['GET'],
        '/api/medical-aid/reports' => ['GET'],
        '/api/medical-aid/remittances' => ['GET', 'POST'],
    ];
    if (isset($exact[$path])) {
        return $exact[$path];
    }
    $patterns = [
        '#^/api/medical-aid/providers/[0-9]+$#' => ['PATCH'],
        '#^/api/medical-aid/schemes/[0-9]+$#' => ['PATCH'],
        '#^/api/medical-aid/members/[0-9]+$#' => ['GET', 'PATCH'],
        '#^/api/medical-aid/members/[0-9]+/verification$#' => ['POST'],
        '#^/api/medical-aid/authorisations/[0-9]+/decision$#' => ['POST'],
        '#^/api/medical-aid/claims/[0-9]+$#' => ['GET'],
        '#^/api/medical-aid/invoices/[0-9]+$#' => ['GET'],
        '#^/api/medical-aid/claims/[0-9]+/submit$#' => ['POST'],
        '#^/api/medical-aid/claims/[0-9]+/resubmit$#' => ['POST'],
        '#^/api/medical-aid/claims/[0-9]+/response$#' => ['POST'],
        '#^/api/medical-aid/remittances/[0-9]+/allocations$#' => ['POST'],
    ];
    foreach ($patterns as $pattern => $methods) {
        if (preg_match($pattern, $path) === 1) {
            return $methods;
        }
    }

    return [];
}

function handleMedicalAidApi(string $method, string $path): void
{
    if ($path === '/api/medical-aid/dashboard') {
        medicalAidDashboardGet();
    } elseif ($path === '/api/medical-aid/providers') {
        $method === 'GET' ? medicalAidProvidersGet() : medicalAidProviderCreate();
    } elseif ($path === '/api/medical-aid/schemes') {
        $method === 'GET' ? medicalAidSchemesGet() : medicalAidSchemeCreate();
    } elseif ($path === '/api/medical-aid/members') {
        $method === 'GET' ? medicalAidMembershipsGet() : medicalAidMembershipCreate();
    } elseif ($path === '/api/medical-aid/invoices') {
        medicalAidInvoicesGet();
    } elseif ($path === '/api/medical-aid/authorisations') {
        $method === 'GET'
            ? medicalAidAuthorisationsGet()
            : medicalAidAuthorisationCreate();
    } elseif ($path === '/api/medical-aid/claims') {
        $method === 'GET' ? medicalAidClaimsGet() : medicalAidClaimCreate();
    } elseif ($path === '/api/medical-aid/remittances') {
        $method === 'GET' ? medicalAidRemittancesGet() : medicalAidRemittanceCreate();
    } elseif ($path === '/api/medical-aid/reconciliation') {
        medicalAidReconciliationGet();
    } elseif ($path === '/api/medical-aid/reports') {
        medicalAidReportsGet();
    } elseif (preg_match('#^/api/medical-aid/providers/([0-9]+)$#', $path, $matches)) {
        medicalAidProviderUpdate((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/schemes/([0-9]+)$#', $path, $matches)) {
        medicalAidSchemeUpdate((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/members/([0-9]+)$#', $path, $matches)) {
        $method === 'GET'
            ? medicalAidMemberDetailsGet((int) $matches[1])
            : medicalAidMembershipUpdate((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/invoices/([0-9]+)$#', $path, $matches)) {
        medicalAidInvoiceGet((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/members/([0-9]+)/verification$#', $path, $matches)) {
        medicalAidMembershipVerify((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/authorisations/([0-9]+)/decision$#', $path, $matches)) {
        medicalAidAuthorisationDecision((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/claims/([0-9]+)$#', $path, $matches)) {
        medicalAidClaimGet((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/claims/([0-9]+)/submit$#', $path, $matches)) {
        medicalAidClaimSubmit((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/claims/([0-9]+)/resubmit$#', $path, $matches)) {
        medicalAidClaimSubmit((int) $matches[1], true);
    } elseif (preg_match('#^/api/medical-aid/claims/([0-9]+)/response$#', $path, $matches)) {
        medicalAidClaimResponse((int) $matches[1]);
    } elseif (preg_match('#^/api/medical-aid/remittances/([0-9]+)/allocations$#', $path, $matches)) {
        medicalAidRemittanceAllocate((int) $matches[1]);
    } else {
        jsonError('API route not found.', [], 404);
    }
}
