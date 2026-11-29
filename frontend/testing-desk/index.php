<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/testing_page.php';
$context = requireTestingPage('testing_desk');
$staff = $context['user'];
$basePath = $context['base_path'];
$workspaceTitle = 'Testing Centre Desk';
$workspaceModuleLabel = 'Testing centre desk';
$workspaceModuleHref = $basePath . '/frontend/testing-desk/index.php';
$workspaceSidebar = [
    'module' => 'testing_desk',
    'active_page' => 'index',
    'global_active' => true,
    'caption' => 'TESTING CENTRE',
    'help_title' => 'Route existing orders',
    'help_text' => 'Test requests come from the nursing and doctor workflows.',
];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'T';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title>Testing Centre Desk | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/testing.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/testing.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page testing-page" data-base-path="<?= $escape($basePath) ?>" data-testing-scope="testing_desk">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content testing-content" aria-labelledby="testing-heading">
                <div class="admin-welcome testing-welcome"><div><p class="eyebrow">TEST ORDER ROUTING</p><h1 id="testing-heading">Testing centre</h1><p class="dashboard-subtitle">Review valid orders, direct each patient to the listed department, and track progress.</p></div><span class="testing-date" data-current-date></span></div>
                <div class="admin-notice" data-testing-message role="status" aria-live="polite" hidden></div>
                <section class="testing-stats" aria-label="Order totals"><article><span>Awaiting routing</span><strong data-count="ordered">—</strong></article><article><span>In progress</span><strong data-count="in_progress">—</strong></article><article><span>Completed</span><strong data-count="completed">—</strong></article></section>
                <section class="admin-panel testing-panel" aria-labelledby="orders-heading">
                    <div class="admin-panel-heading"><div><h2 id="orders-heading">Valid test orders</h2><p>Department is determined by the approved test order and cannot be changed here.</p></div><div class="testing-filters"><label><span class="visually-hidden">Search test orders</span><input type="search" maxlength="100" placeholder="Patient, visit or order ID" data-order-search></label><label><span class="visually-hidden">Filter by department</span><select data-department-filter><option value="">All departments</option><option value="laboratory">Laboratory</option><option value="radiology">Radiology</option><option value="cardiac">Cardiac</option></select></label><label><span class="visually-hidden">Filter by status</span><select data-status-filter><option value="">All statuses</option><option value="ordered">Ordered</option><option value="in_progress">In progress</option><option value="completed">Completed</option></select></label></div></div>
                    <div class="testing-table-wrap"><table class="testing-table"><thead><tr><th>Order</th><th>Patient</th><th>Visit</th><th>Test</th><th>Department</th><th>Ordered</th><th>Progress</th><th>Result</th><th>Routing</th></tr></thead><tbody data-order-rows><tr><td class="table-message" colspan="9">Loading test orders…</td></tr></tbody></table></div>
                </section>
            </section>
        </main>
    </div>
</body>
</html>
