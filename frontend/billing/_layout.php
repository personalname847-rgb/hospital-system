<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/billing_page.php';
$context = requireBillingPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$pages = [
    'overview' => ['Billing overview', 'index.php'],
    'find' => ['Find patient / visit', 'find.php'],
    'ticket-payments' => ['Initial ticket payments', 'ticket-payments.php'],
    'recent-payments' => ['Recent payments', 'recent-payments.php'],
];
if (!isset($pages[$billingPage])) {
    http_response_code(404);
    exit('Billing page not found.');
}
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'C';
$pageTitle = $pages[$billingPage][0];
$workspaceTitle = $pageTitle;
$workspaceModuleLabel = 'Billing';
$workspaceModuleHref = $basePath . '/frontend/billing/index.php';
$workspaceSidebar = [
    'module' => 'billing',
    'active_page' => $billingPage,
    'global_active' => $billingPage === 'overview',
    'caption' => 'CASHIER / BILLING',
    'help_title' => 'Payment approval',
    'help_text' => 'Card and medical aid are simulated; visit status remains unchanged by cashier payments.',
    'links' => [
        ['page' => 'find', 'href' => $basePath . '/frontend/billing/find.php', 'label' => 'Find patient / visit', 'icon' => '⌕'],
        ['page' => 'ticket-payments', 'href' => $basePath . '/frontend/billing/ticket-payments.php', 'label' => 'Initial ticket payments', 'icon' => '$'],
        ['page' => 'recent-payments', 'href' => $basePath . '/frontend/billing/recent-payments.php', 'label' => 'Recent payments', 'icon' => '◷'],
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title><?= $escape($pageTitle) ?> | CareBridge</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/billing.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/billing.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page billing-page" data-base-path="<?= $escape($basePath) ?>" data-billing-page="<?= $escape($billingPage) ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content billing-content" aria-labelledby="billing-heading">
                <div class="admin-notice" data-billing-message role="status" aria-live="polite" hidden></div>
                <?php require __DIR__ . '/_' . $billingPage . '.php'; ?>
            </section>
        </main>
    </div>
</body>
</html>