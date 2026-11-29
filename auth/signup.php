<?php

declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/../backend/middleware/admin_page.php';
requireAdministratorPage();

header('Location: ../frontend/admin/users.php');
exit;
?>
