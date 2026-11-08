<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

function requireMedicalAidPage(): array
{
    try {
        startSecureSession();
        $database = getDatabaseConnection();
        $user = getAuthenticatedUser($database);
    } catch (Throwable $exception) {
        error_log('Unable to verify medical-aid page access: '
            . $exception->getMessage());
        http_response_code(503);
        exit('The medical-aid service is temporarily unavailable.');
    }

    $basePath = getProjectBasePath();
    if ($user === null) {
        header('Location: ' . $basePath . '/auth/login.php?message=session-expired');
        exit;
    }

    if (!in_array($user['role_name'], [
        'medical_aid_officer',
        'cashier',
        'receptionist',
        'system_administrator',
    ], true)) {
        http_response_code(403);
        exit('Medical-aid officer, cashier, receptionist or administrator access is required.');
    }

    return [
        'user' => $user,
        'base_path' => $basePath,
    ];
}
