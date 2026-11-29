<?php

declare(strict_types=1);

function adminUserResponse(array $user): array
{
    return [
        'user_id' => (int) $user['user_id'],
        'display_name' => $user['display_name'],
        'username' => $user['username'],
        'role' => [
            'role_id' => (int) $user['role_id'],
            'role_name' => $user['role_name'],
        ],
        'is_active' => (bool) $user['is_active'],
        'created_at' => $user['created_at'],
    ];
}

function handleAdminUsersGet(string $search): void
{
    $database = getDatabaseConnection();
    requireAdministrator($database);

    $search = trim($search);
    if (strlen($search) > 100) {
        jsonError('Search text must be 100 characters or fewer.', [
            'search' => 'Shorten the search text.',
        ], 422);
    }

    $sql = 'SELECT u.user_id, u.display_name, u.username, u.is_active,
                   u.created_at, r.role_id, r.role_name
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id';
    $parameters = [];

    if ($search !== '') {
        $sql .= ' WHERE u.display_name LIKE :name_search
                  OR u.username LIKE :username_search
                  OR r.role_name LIKE :role_search';
        $pattern = '%' . $search . '%';
        $parameters = [
            'name_search' => $pattern,
            'username_search' => $pattern,
            'role_search' => $pattern,
        ];
    }

    $sql .= ' ORDER BY u.created_at DESC, u.user_id DESC LIMIT 200';
    $statement = $database->prepare($sql);
    $statement->execute($parameters);
    $users = array_map('adminUserResponse', $statement->fetchAll());

    jsonSuccess('Staff accounts loaded.', ['users' => $users]);
}

function handleAdminRolesGet(): void
{
    $database = getDatabaseConnection();
    requireAdministrator($database);

    $statement = $database->query(
        'SELECT role_id, role_name, description
         FROM roles
         ORDER BY role_name'
    );
    $roles = array_map(static function (array $role): array {
        return [
            'role_id' => (int) $role['role_id'],
            'role_name' => $role['role_name'],
            'description' => $role['description'],
        ];
    }, $statement->fetchAll());

    jsonSuccess('Roles loaded.', ['roles' => $roles]);
}

function adminFeeResponse(array $fee): array
{
    return [
        'fee_id' => (int) $fee['fee_id'],
        'fee_code' => $fee['fee_code'],
        'description' => $fee['description'],
        'amount' => (string) $fee['default_amount'],
        'currency' => $fee['currency_code'],
        'is_demo' => (bool) $fee['is_demo'],
        'is_active' => (bool) $fee['is_active'],
        'cashier_addable' => (bool) $fee['cashier_addable'],
        'updated_at' => $fee['updated_at'],
        'updated_by' => $fee['updated_by'],
    ];
}

function handleAdminFeesGet(string $search, int $offset = 0): void
{
    $database = getDatabaseConnection();
    requireAdministrator($database);
    $search = trim($search);
    if (strlen($search) > 100) {
        jsonError('Search text must be 100 characters or fewer.', [
            'search' => 'Shorten the search text.',
        ], 422);
    }

    $sql = 'SELECT fee.fee_id, fee.fee_code, fee.description,
                   fee.default_amount, fee.currency_code, fee.is_demo,
                   fee.is_active, fee.cashier_addable, fee.updated_at,
                   staff.display_name AS updated_by
            FROM fee_catalog fee
            LEFT JOIN users staff ON staff.user_id = fee.updated_by_user_id';
    $parameters = [];
    if ($search !== '') {
        $sql .= ' WHERE fee.fee_code LIKE :code_search
                  OR fee.description LIKE :description_search';
        $pattern = '%' . $search . '%';
        $parameters = [
            'code_search' => $pattern,
            'description_search' => $pattern,
        ];
    }
    $sql .= ' ORDER BY fee.is_active DESC, fee.fee_code LIMIT 250 OFFSET ' . $offset;
    $statement = $database->prepare($sql);
    $statement->execute($parameters);
    $fees = array_map('adminFeeResponse', $statement->fetchAll());
    jsonSuccess('Configured fees loaded.', ['fees' => $fees]);
}

function adminFeeImportProtectedCodes(): array
{
    return [
        'TICKET_DEMO',
        'TEST_BLOOD_DEMO',
        'TEST_GLUCOSE_DEMO',
        'TEST_URINE_DEMO',
        'TEST_PREGNANCY_DEMO',
        'TEST_PAP_SMEAR_DEMO',
        'TEST_X_RAY_DEMO',
        'TEST_ECG_DEMO',
        'THERAPY_SESSION_DEMO',
        'EMERGENCY_CARE_DEMO',
        'MINOR_TREATMENT_DEMO',
        'OUTSIDE_TESTS_MANUAL',
    ];
}

function adminFeeImportTextLength(string $value): int
{
    $matched = preg_match_all('/./us', $value, $characters);
    return $matched === false ? PHP_INT_MAX : $matched;
}

function adminFeeImportFlag(
    array $row,
    string $field,
    int $default,
    array &$errors
): int {
    if (!array_key_exists($field, $row)) {
        return $default;
    }

    $value = $row[$field];
    if ($value === 0 || $value === 1) {
        return $value;
    }
    if (is_string($value) && in_array(trim($value), ['0', '1'], true)) {
        return (int) trim($value);
    }

    $errors[] = $field . ' must be 0 or 1.';
    return $default;
}

function adminFeeImportAmount($value, array &$errors): ?string
{
    if (is_int($value) || is_float($value)) {
        $value = (string) $value;
    }
    if (!is_string($value)) {
        $errors[] = 'Amount must be a non-negative number with up to two decimals.';
        return null;
    }

    $value = trim($value);
    if (!preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
        $errors[] = 'Amount must be a non-negative number with up to two decimals.';
        return null;
    }

    $whole = ltrim($parts[1], '0');
    $whole = $whole === '' ? '0' : $whole;
    if (strlen($whole) > 8) {
        $errors[] = 'Amount cannot exceed 99,999,999.99.';
        return null;
    }

    $fraction = str_pad($parts[2] ?? '', 2, '0');
    return $whole . '.' . $fraction;
}

function handleAdminFeesImport(): void
{
    $database = getDatabaseConnection();
    $admin = requireAdministrator($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $rows = $input['rows'] ?? null;
    if (!is_array($rows) || $rows === []
        || array_keys($rows) !== range(0, count($rows) - 1)) {
        jsonError('Provide at least one fee row to import.', [
            'rows' => 'Choose a CSV with a header and at least one data row.',
        ], 422);
    }
    if (count($rows) > 500) {
        jsonError('The CSV contains too many rows.', [
            'rows' => 'Import no more than 500 data rows at a time.',
        ], 422);
    }

    $optionErrors = [];
    foreach (['mark_demo' => true, 'deactivate_missing' => false, 'skip_errors' => false] as $key => $default) {
        if (array_key_exists($key, $input) && !is_bool($input[$key])) {
            $optionErrors[$key] = 'Choose a valid import option.';
        }
    }
    if ($optionErrors !== []) {
        jsonError('Please correct the import options.', $optionErrors, 422);
    }
    $markDemo = $input['mark_demo'] ?? true;
    $deactivateMissing = $input['deactivate_missing'] ?? false;
    $skipErrors = $input['skip_errors'] ?? false;

    $fileName = $input['file_name'] ?? 'fees.csv';
    if (!is_string($fileName)) {
        jsonError('The import file name is invalid.', [], 422);
    }
    $fileName = basename(str_replace('\\', '/', $fileName));
    $fileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName);
    $fileName = substr(is_string($fileName) && $fileName !== '' ? $fileName : 'fees.csv', 0, 35);

    $protectedCodes = array_fill_keys(adminFeeImportProtectedCodes(), true);
    $codeCounts = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row['fee_code']) && is_string($row['fee_code'])) {
            $code = trim($row['fee_code']);
            if (preg_match('/^[A-Z0-9_]{3,60}$/D', $code)) {
                $codeCounts[$code] = ($codeCounts[$code] ?? 0) + 1;
            }
        }
    }

    $validRows = [];
    $rowErrors = [];
    foreach ($rows as $index => $row) {
        $rowNumber = $index + 2;
        if (!is_array($row)) {
            $rowErrors[$index] = [
                'row' => $rowNumber,
                'messages' => ['This row is not a valid fee record.'],
            ];
            continue;
        }
        if (isset($row['row_number']) && (is_int($row['row_number'])
            || (is_string($row['row_number']) && ctype_digit($row['row_number'])))) {
            $rowNumber = max(2, (int) $row['row_number']);
        }

        $errors = [];
        if (isset($row['parse_error']) && is_string($row['parse_error'])
            && trim($row['parse_error']) !== '') {
            $errors[] = 'This row contains more values than the CSV header.';
        }
        $feeCode = $row['fee_code'] ?? null;
        if (!is_string($feeCode)
            || !preg_match('/^[A-Z0-9_]{3,60}$/D', trim($feeCode))) {
            $errors[] = 'Fee code must use 3-60 uppercase letters, numbers or underscores.';
            $feeCode = '';
        } else {
            $feeCode = trim($feeCode);
            if (($codeCounts[$feeCode] ?? 0) > 1) {
                $errors[] = 'Fee code is duplicated in this file.';
            }
        }

        $description = $row['description'] ?? null;
        if (!is_string($description) || trim($description) === ''
            || adminFeeImportTextLength(trim($description)) > 180) {
            $errors[] = 'Description is required and must be 1-180 characters.';
            $description = '';
        } else {
            $description = trim($description);
        }

        $amount = adminFeeImportAmount($row['amount'] ?? null, $errors);
        $currency = $row['currency_code'] ?? 'SZL';
        if (!is_string($currency)) {
            $errors[] = 'Currency code must contain three letters.';
            $currency = 'SZL';
        } else {
            $currency = strtoupper(trim($currency));
            if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
                $errors[] = 'Currency code must contain three letters.';
                $currency = 'SZL';
            }
        }
        $isActive = adminFeeImportFlag($row, 'is_active', 1, $errors);
        $cashierAddable = adminFeeImportFlag($row, 'cashier_addable', 0, $errors);
        if ($feeCode === 'OUTSIDE_TESTS_MANUAL' && $amount !== null
            && (float) $amount !== 0.0) {
            $errors[] = 'OUTSIDE_TESTS_MANUAL must remain at 0.00 for manual entry.';
        }
        if (isset($protectedCodes[$feeCode]) && $isActive !== 1) {
            $errors[] = 'Protected system fees cannot be deactivated.';
        }
        if ($cashierAddable === 1 && !billingFeeAllowsCashierAdd($feeCode)) {
            $cashierAddable = 0;
        }

        if ($errors !== []) {
            $rowErrors[$index] = ['row' => $rowNumber, 'messages' => $errors];
            continue;
        }
        $validRows[] = [
            'index' => $index,
            'row_number' => $rowNumber,
            'fee_code' => $feeCode,
            'description' => $description,
            'amount' => $amount,
            'currency_code' => $currency,
            'is_active' => $isActive,
            'cashier_addable' => $cashierAddable,
        ];
    }

    if ($validRows !== []) {
        $existingFee = $database->prepare(
            'SELECT currency_code, is_active
             FROM fee_catalog
             WHERE fee_code = :fee_code
             LIMIT 1'
        );
        foreach ($validRows as $feeRow) {
            if (!isset($protectedCodes[$feeRow['fee_code']])) {
                continue;
            }
            $existingFee->execute(['fee_code' => $feeRow['fee_code']]);
            $existing = $existingFee->fetch();
            if ($existing !== false
                && strtoupper((string) $existing['currency_code']) !== $feeRow['currency_code']) {
                $rowErrors[$feeRow['index']] = [
                    'row' => $feeRow['row_number'],
                    'messages' => ['The currency of a protected system fee cannot be changed.'],
                ];
            } elseif ($existing !== false && (int) $existing['is_active'] !== 1) {
                $rowErrors[$feeRow['index']] = [
                    'row' => $feeRow['row_number'],
                    'messages' => ['This protected system fee is inactive and must be reviewed by an administrator.'],
                ];
            }
        }
    }

    if ($rowErrors !== [] && (!$skipErrors || $deactivateMissing)) {
        $message = $deactivateMissing
            ? 'Correct or remove invalid rows before deactivating missing fees.'
            : 'Fee import contains rows that need attention.';
        jsonError($message, [
            'rows' => array_values($rowErrors),
            'counts' => ['rejected' => count($rowErrors)],
        ], 422);
    }
    $validRows = array_values(array_filter(
        $validRows,
        static fn (array $row): bool => !isset($rowErrors[$row['index']])
    ));

    $counts = [
        'created' => 0,
        'updated' => 0,
        'unchanged' => 0,
        'skipped' => count($rowErrors),
        'rejected' => 0,
        'deactivated' => 0,
    ];
    $includedCodes = [];
    try {
        $database->beginTransaction();
        $findFee = $database->prepare(
            'SELECT fee_id, fee_code, description, default_amount, currency_code,
                    is_demo, is_active, cashier_addable
             FROM fee_catalog
             WHERE fee_code = :fee_code
             LIMIT 1
             FOR UPDATE'
        );
        $insertFee = $database->prepare(
            'INSERT INTO fee_catalog
                (fee_code, description, default_amount, currency_code, is_demo,
                 is_active, cashier_addable, updated_at, updated_by_user_id)
             VALUES
                (:fee_code, :description, :amount, :currency_code, :is_demo,
                 :is_active, :cashier_addable, CURRENT_TIMESTAMP, :updated_by_user_id)'
        );
        $updateFee = $database->prepare(
            'UPDATE fee_catalog
             SET description = :description, default_amount = :amount,
                 currency_code = :currency_code, is_demo = :is_demo,
                 is_active = :is_active, cashier_addable = :cashier_addable,
                 updated_at = CURRENT_TIMESTAMP,
                 updated_by_user_id = :updated_by_user_id
             WHERE fee_id = :fee_id'
        );
        $updateProtectedFee = $database->prepare(
            'UPDATE fee_catalog
             SET description = :description, default_amount = :amount,
                 cashier_addable = :cashier_addable,
                 updated_at = CURRENT_TIMESTAMP,
                 updated_by_user_id = :updated_by_user_id
             WHERE fee_id = :fee_id'
        );

        foreach ($validRows as $feeRow) {
            $feeCode = $feeRow['fee_code'];
            $includedCodes[$feeCode] = true;
            $findFee->execute(['fee_code' => $feeCode]);
            $existing = $findFee->fetch();
            $isProtected = isset($protectedCodes[$feeCode]);
            $cashierAddable = $feeRow['cashier_addable'];

            if ($existing === false) {
                $insertFee->execute([
                    'fee_code' => $feeCode,
                    'description' => $feeRow['description'],
                    'amount' => $feeRow['amount'],
                    'currency_code' => $feeRow['currency_code'],
                    'is_demo' => $markDemo ? 1 : 0,
                    'is_active' => $feeRow['is_active'],
                    'cashier_addable' => $cashierAddable,
                    'updated_by_user_id' => (int) $admin['user_id'],
                ]);
                $counts['created']++;
                continue;
            }

            if ($isProtected
                && (strtoupper((string) $existing['currency_code']) !== $feeRow['currency_code']
                    || (int) $existing['is_active'] !== 1)) {
                $database->rollBack();
                jsonError('A protected system fee changed during import. Reload and review the preview.', [], 409);
            }

            $amount = number_format((float) $feeRow['amount'], 2, '.', '');
            $currentAmount = number_format((float) $existing['default_amount'], 2, '.', '');
            $demoValue = $isProtected
                ? (int) $existing['is_demo']
                : ($markDemo ? 1 : 0);
            $currencyValue = $isProtected
                ? (string) $existing['currency_code']
                : $feeRow['currency_code'];
            $activeValue = $isProtected
                ? (int) $existing['is_active']
                : $feeRow['is_active'];
            $changed = (string) $existing['description'] !== $feeRow['description']
                || $currentAmount !== $amount
                || (int) $existing['cashier_addable'] !== $cashierAddable;
            if (!$isProtected) {
                $changed = $changed
                    || strtoupper((string) $existing['currency_code']) !== $currencyValue
                    || (int) $existing['is_demo'] !== $demoValue
                    || (int) $existing['is_active'] !== $activeValue;
            }

            if (!$changed) {
                $counts['unchanged']++;
                continue;
            }

            $updateParameters = [
                'description' => $feeRow['description'],
                'amount' => $amount,
                'cashier_addable' => $cashierAddable,
                'updated_by_user_id' => (int) $admin['user_id'],
                'fee_id' => (int) $existing['fee_id'],
            ];
            if ($isProtected) {
                $updateProtectedFee->execute($updateParameters);
            } else {
                $updateFee->execute($updateParameters + [
                    'currency_code' => $currencyValue,
                    'is_demo' => $demoValue,
                    'is_active' => $activeValue,
                ]);
            }
            $counts['updated']++;
        }

        if ($deactivateMissing) {
            $existingFees = $database->prepare(
                'SELECT fee_id, fee_code
                 FROM fee_catalog
                 WHERE is_active = 1
                 FOR UPDATE'
            );
            $existingFees->execute();
            $deactivateFee = $database->prepare(
                'UPDATE fee_catalog
                 SET is_active = 0, updated_at = CURRENT_TIMESTAMP,
                     updated_by_user_id = :updated_by_user_id
                 WHERE fee_id = :fee_id AND is_active = 1'
            );
            foreach ($existingFees->fetchAll() as $fee) {
                $feeCode = (string) $fee['fee_code'];
                if (isset($protectedCodes[$feeCode]) || isset($includedCodes[$feeCode])) {
                    continue;
                }
                $deactivateFee->execute([
                    'updated_by_user_id' => (int) $admin['user_id'],
                    'fee_id' => (int) $fee['fee_id'],
                ]);
                $counts['deactivated']++;
            }
        }

        $auditCounts = sprintf(
            'c%d,u%d,n%d,s%d,r%d,d%d',
            $counts['created'],
            $counts['updated'],
            $counts['unchanged'],
            $counts['skipped'],
            $counts['rejected'],
            $counts['deactivated']
        );
        recordAuthAudit(
            $database,
            (int) $admin['user_id'],
            'admin.fees.import:' . $fileName . ':' . $auditCounts
        );
        $database->commit();
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        if (($exception->errorInfo[0] ?? $exception->getCode()) === '23000') {
            jsonError('A fee code changed while importing. Reload and try again.', [], 409);
        }
        error_log('Administrator fee import failed: ' . $exception->getMessage());
        jsonError('Fee import could not be completed.', [], 500);
    }

    jsonSuccess(
        $counts['skipped'] > 0
            ? 'Fee import completed; invalid rows were skipped.'
            : 'Fee import completed.',
        ['counts' => $counts, 'row_errors' => array_values($rowErrors)]
    );
}

function handleAdminFeeCreate(): void
{
    $database = getDatabaseConnection();
    $admin = requireAdministrator($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $feeCode = $input['fee_code'] ?? null;
    $description = $input['description'] ?? null;
    $amount = $input['amount'] ?? null;
    $isActive = $input['is_active'] ?? null;
    $cashierAddable = $input['cashier_addable'] ?? null;
    $errors = [];
    if (!is_string($feeCode)
        || !preg_match('/^[A-Z][A-Z0-9_]{1,59}$/', $feeCode)) {
        $errors['fee_code'] = 'Use 2-60 uppercase letters, numbers or underscores.';
    }
    if (!is_string($description) || trim($description) === ''
        || strlen(trim($description)) > 180) {
        $errors['description'] = 'Enter a description of no more than 180 characters.';
    }
    if (!is_string($amount) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $amount)) {
        $errors['amount'] = 'Enter a non-negative amount with up to two decimals.';
    }
    if (!is_bool($isActive) || !is_bool($cashierAddable)) {
        $errors['status'] = 'Choose valid active and cashier-addable settings.';
    }
    if (is_string($feeCode) && is_bool($cashierAddable) && $cashierAddable
        && !billingFeeAllowsCashierAdd($feeCode)) {
        $errors['cashier_addable'] = 'Workflow-managed fees must be charged by their department.';
    }
    if ($errors !== []) {
        jsonError('Please correct the fee details.', $errors, 422);
    }
    if ($cashierAddable && (float) $amount <= 0) {
        jsonError('A cashier-addable service must have a positive configured price.', [
            'amount' => 'Enter a positive amount before enabling cashier additions.',
        ], 422);
    }

    try {
        $database->beginTransaction();
        $insert = $database->prepare(
            'INSERT INTO fee_catalog
                (fee_code, description, default_amount, is_active, cashier_addable,
                 updated_by_user_id)
             VALUES
                (:fee_code, :description, :amount, :is_active, :cashier_addable,
                 :updated_by_user_id)'
        );
        $insert->execute([
            'fee_code' => $feeCode,
            'description' => trim($description),
            'amount' => $amount,
            'is_active' => $isActive ? 1 : 0,
            'cashier_addable' => $cashierAddable ? 1 : 0,
            'updated_by_user_id' => (int) $admin['user_id'],
        ]);
        $feeId = (int) $database->lastInsertId();
        $audit = $database->prepare(
            'INSERT INTO audit_log (user_id, action)
             VALUES (:user_id, :action)'
        );
        $audit->execute([
            'user_id' => (int) $admin['user_id'],
            'action' => 'admin.fee.created:' . $feeCode,
        ]);
        $database->commit();
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        if (($exception->errorInfo[0] ?? $exception->getCode()) === '23000') {
            jsonError('That fee code already exists.', [
                'fee_code' => 'Choose a unique fee code.',
            ], 409);
        }
        error_log('Administrator fee creation failed: ' . $exception->getMessage());
        jsonError('Unable to create the fee right now.', [], 500);
    }
    jsonSuccess('Fee created.', ['fee_id' => $feeId], 201);
}

function handleAdminFeeUpdate(string $feeId): void
{
    if (!ctype_digit($feeId) || (int) $feeId < 1) {
        jsonError('A valid fee ID is required.', [], 422);
    }
    $database = getDatabaseConnection();
    $admin = requireAdministrator($database);
    requireCsrfRequest();
    $input = readJsonRequest();
    $description = $input['description'] ?? null;
    $amount = $input['amount'] ?? null;
    $isActive = $input['is_active'] ?? null;
    $cashierAddable = $input['cashier_addable'] ?? null;
    $errors = [];
    if (!is_string($description) || trim($description) === ''
        || strlen(trim($description)) > 180) {
        $errors['description'] = 'Enter a description of no more than 180 characters.';
    }
    if (!is_string($amount) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $amount)) {
        $errors['amount'] = 'Enter a non-negative amount with up to two decimals.';
    }
    if (!is_bool($isActive) || !is_bool($cashierAddable)) {
        $errors['status'] = 'Choose valid active and cashier-addable settings.';
    }
    if ($errors !== []) {
        jsonError('Please correct the fee details.', $errors, 422);
    }
    if ($cashierAddable && (float) $amount <= 0) {
        jsonError('A cashier-addable service must have a positive configured price.', [
            'amount' => 'Enter a positive amount before enabling cashier additions.',
        ], 422);
    }

    try {
        $database->beginTransaction();
        $feeStatement = $database->prepare(
            'SELECT fee_id, fee_code FROM fee_catalog
             WHERE fee_id = :fee_id LIMIT 1 FOR UPDATE'
        );
        $feeStatement->execute(['fee_id' => (int) $feeId]);
        $fee = $feeStatement->fetch();
        if ($fee === false) {
            $database->rollBack();
            jsonError('Fee not found.', [], 404);
        }
        if ($cashierAddable
            && !billingFeeAllowsCashierAdd((string) $fee['fee_code'])) {
            $database->rollBack();
            jsonError('Workflow-managed fees must be charged by their department.', [
                'cashier_addable' => 'This fee code cannot be added by cashiers.',
            ], 422);
        }
        $update = $database->prepare(
            'UPDATE fee_catalog
             SET description = :description, default_amount = :amount,
                 is_active = :is_active, cashier_addable = :cashier_addable,
                 updated_by_user_id = :updated_by_user_id
             WHERE fee_id = :fee_id'
        );
        $update->execute([
            'description' => trim($description),
            'amount' => $amount,
            'is_active' => $isActive ? 1 : 0,
            'cashier_addable' => $cashierAddable ? 1 : 0,
            'updated_by_user_id' => (int) $admin['user_id'],
            'fee_id' => (int) $feeId,
        ]);
        $audit = $database->prepare(
            'INSERT INTO audit_log (user_id, action)
             VALUES (:user_id, :action)'
        );
        $audit->execute([
            'user_id' => (int) $admin['user_id'],
            'action' => 'admin.fee.updated:' . $fee['fee_code'],
        ]);
        $database->commit();
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        error_log('Administrator fee update failed: ' . $exception->getMessage());
        jsonError('Unable to update the fee right now.', [], 500);
    }
    jsonSuccess('Fee updated.', ['fee_id' => (int) $feeId]);
}

function handleAdminUserCreate(): void
{
    $database = getDatabaseConnection();
    $admin = requireAdministrator($database);
    requireCsrfRequest();

    $input = readJsonRequest();
    $displayName = $input['display_name'] ?? null;
    $username = $input['username'] ?? null;
    $password = $input['password'] ?? null;
    $roleId = $input['role_id'] ?? null;
    $errors = [];

    if (!is_string($displayName) || trim($displayName) === ''
        || strlen(trim($displayName)) > 150) {
        $errors['display_name'] = 'Enter a name of no more than 150 characters.';
    }
    if (!is_string($username)
        || !preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
        $errors['username'] = 'Use 3-80 letters, numbers, periods, underscores or hyphens.';
    }
    if (!is_string($password) || !isValidAccountPassword($password)) {
        $errors['password'] = 'Use 8-4096 characters, including an uppercase letter, lowercase letter, number, and special character.';
    }
    if ((!is_int($roleId) && !(is_string($roleId) && ctype_digit($roleId)))
        || (int) $roleId < 1) {
        $errors['role_id'] = 'Select a valid role.';
    }
    if ($errors !== []) {
        jsonError('Please correct the highlighted fields.', $errors, 422);
    }

    try {
        $roleStatement = $database->prepare(
            'SELECT role_id, role_name
             FROM roles
             WHERE role_id = :role_id
             LIMIT 1'
        );
        $roleStatement->execute(['role_id' => (int) $roleId]);
        $role = $roleStatement->fetch();
        if ($role === false) {
            jsonError('The selected role does not exist.', [
                'role_id' => 'Select an available role.',
            ], 422);
        }
        if ($role['role_name'] === 'system_administrator') {
            jsonError('Administrator accounts cannot be created over HTTP.', [
                'role_id' => 'Select a non-administrator staff role.',
            ], 403);
        }

        $insertStatement = $database->prepare(
            'INSERT INTO users (role_id, username, password_hash, display_name)
             VALUES (:role_id, :username, :password_hash, :display_name)'
        );
        $insertStatement->execute([
            'role_id' => (int) $role['role_id'],
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'display_name' => trim($displayName),
        ]);
        recordAuthAudit($database, (int) $admin['user_id'], 'admin.account.created:' . $username);

        jsonSuccess('Staff account created.', [
            'user' => [
                'user_id' => (int) $database->lastInsertId(),
                'display_name' => trim($displayName),
                'username' => $username,
                'role' => [
                    'role_id' => (int) $role['role_id'],
                    'role_name' => $role['role_name'],
                ],
                'is_active' => true,
            ],
        ], 201);
    } catch (PDOException $exception) {
        if (isDuplicateKeyException($exception)) {
            jsonError('That username is already in use.', [
                'username' => 'Choose a different username.',
            ], 409);
        }

        error_log('Admin staff account creation failed: ' . $exception->getMessage());
        jsonError('Unable to create the staff account right now.', [], 500);
    }
}

function handleAdminUserUnlock(string $userId): void
{
    if (!ctype_digit($userId) || (int) $userId < 1) {
        jsonError('A valid user ID is required.', [], 400);
    }

    $database = getDatabaseConnection();
    $currentAdmin = requireAdministrator($database);
    requireCsrfRequest();

    $targetUserId = (int) $userId;
    try {
        $statement = $database->prepare(
            'SELECT username FROM users WHERE user_id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $targetUserId]);
        $target = $statement->fetch();
        if ($target === false) {
            jsonError('Staff account not found.', [], 404);
        }

        $delete = $database->prepare(
            'DELETE FROM login_attempts WHERE username = :username'
        );
        $delete->execute(['username' => strtolower((string) $target['username'])]);

        $audit = $database->prepare(
            'INSERT INTO audit_log (user_id, action)
             VALUES (:user_id, :action)'
        );
        $audit->execute([
            'user_id' => (int) $currentAdmin['user_id'],
            'action' => 'admin.login.unlock:user_id=' . $targetUserId,
        ]);
        jsonSuccess('Login attempts unlocked for this account.', ['user_id' => $targetUserId]);
    } catch (PDOException $exception) {
        error_log('Admin login unlock failed: ' . $exception->getMessage());
        jsonError('Unable to unlock the account right now.', [], 500);
    }
}

function handleAdminUserPasswordReset(string $userId): void
{
    if (!ctype_digit($userId) || (int) $userId < 1) {
        jsonError('A valid user ID is required.', [], 400);
    }

    $database = getDatabaseConnection();
    $currentAdmin = requireAdministrator($database);
    requireCsrfRequest();

    $input = readJsonRequest();
    $password = $input['password'] ?? null;
    if (!is_string($password) || !isValidAccountPassword($password)) {
        jsonError('The password does not meet the staff password policy.', [
            'password' => 'Use 8-4096 characters, including an uppercase letter, lowercase letter, number, and special character.',
        ], 422);
    }

    $targetUserId = (int) $userId;
    if ($targetUserId === (int) $currentAdmin['user_id']) {
        jsonError('Use a separate password-change process for your own account.', [], 409);
    }

    try {
        $database->beginTransaction();
        $statement = $database->prepare(
            'SELECT u.user_id
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = :user_id
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute(['user_id' => $targetUserId]);
        if ($statement->fetch() === false) {
            $database->rollBack();
            jsonError('Staff account not found.', [], 404);
        }

        $update = $database->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id'
        );
        $update->execute([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'user_id' => $targetUserId,
        ]);
        $audit = $database->prepare(
            'INSERT INTO audit_log (user_id, action)
             VALUES (:user_id, :action)'
        );
        $audit->execute([
            'user_id' => (int) $currentAdmin['user_id'],
            'action' => 'admin.password.reset:user_id=' . $targetUserId,
        ]);
        $database->commit();
        jsonSuccess('Staff password reset successfully.', ['user_id' => $targetUserId]);
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        error_log('Admin password reset failed: ' . $exception->getMessage());
        jsonError('Unable to reset the password right now.', [], 500);
    }
}

function handleAdminUserStatus(string $userId): void
{
    if (!ctype_digit($userId) || (int) $userId < 1) {
        jsonError('A valid user ID is required.', [], 400);
    }

    $database = getDatabaseConnection();
    $currentAdmin = requireAdministrator($database);
    requireCsrfRequest();

    $input = readJsonRequest();
    $isActive = $input['is_active'] ?? null;
    if (!is_bool($isActive)) {
        jsonError('Account status must be true or false.', [
            'is_active' => 'Choose active or inactive.',
        ], 422);
    }

    $targetUserId = (int) $userId;
    if ($targetUserId === (int) $currentAdmin['user_id']) {
        jsonError('You cannot change your own account status.', [], 409);
    }

    try {
        $database->beginTransaction();
        $targetStatement = $database->prepare(
            'SELECT u.user_id, u.is_active, r.role_name
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = :user_id
             LIMIT 1
             FOR UPDATE'
        );
        $targetStatement->execute(['user_id' => $targetUserId]);
        $target = $targetStatement->fetch();

        if ($target === false) {
            $database->rollBack();
            jsonError('Staff account not found.', [], 404);
        }

        if (!$isActive && $target['role_name'] === 'system_administrator'
            && (int) $target['is_active'] === 1) {
            $countStatement = $database->prepare(
                'SELECT COUNT(*)
                 FROM users u
                 INNER JOIN roles r ON r.role_id = u.role_id
                 WHERE r.role_name = :role_name AND u.is_active = 1'
            );
            $countStatement->execute(['role_name' => 'system_administrator']);
            if ((int) $countStatement->fetchColumn() <= 1) {
                $database->rollBack();
                jsonError('The last active administrator cannot be deactivated.', [], 409);
            }
        }

        $updateStatement = $database->prepare(
            'UPDATE users SET is_active = :is_active WHERE user_id = :user_id'
        );
        $updateStatement->execute([
            'is_active' => $isActive ? 1 : 0,
            'user_id' => $targetUserId,
        ]);
        $audit = $database->prepare(
            'INSERT INTO audit_log (user_id, action)
             VALUES (:user_id, :action)'
        );
        $audit->execute([
            'user_id' => (int) $currentAdmin['user_id'],
            'action' => 'admin.account.status:' . $targetUserId . ':' . ($isActive ? 'active' : 'inactive'),
        ]);
        $database->commit();

        jsonSuccess('Staff account status updated.', [
            'user_id' => $targetUserId,
            'is_active' => $isActive,
        ]);
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        error_log('Admin staff status update failed: ' . $exception->getMessage());
        jsonError('Unable to update account status right now.', [], 500);
    }
}
