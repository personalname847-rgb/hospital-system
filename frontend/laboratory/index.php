<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/testing_page.php';
$context = requireTestingPage('laboratory');
$staff = $context['user'];
$basePath = $context['base_path'];
$workspaceTitle = 'Laboratory';
$workspaceModuleLabel = 'Laboratory';
$workspaceModuleHref = $basePath . '/frontend/laboratory/index.php';
$workspaceSidebar = [
    'module' => 'laboratory',
    'active_page' => 'index',
    'global_active' => true,
    'caption' => 'LABORATORY',
    'help_title' => 'Laboratory tests',
    'help_text' => 'Blood, glucose, urine, pregnancy and pap smear.',
];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'L';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#f5f8fa">
    <title>Laboratory | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css"><link rel="stylesheet" href="../assets/css/admin.css"><link rel="stylesheet" href="../assets/css/testing.css"><link rel="stylesheet" href="../assets/css/layout.css"><link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/testing.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page testing-page" data-base-path="<?= $escape($basePath) ?>" data-testing-scope="laboratory">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main"><?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content testing-content" aria-labelledby="testing-heading"><div class="admin-welcome testing-welcome"><div><p class="eyebrow">LABORATORY SERVICES</p><h1 id="testing-heading">Laboratory orders</h1><p class="dashboard-subtitle">Process laboratory orders routed by the testing centre and record results against the original order.</p></div><span class="testing-date" data-current-date></span></div><div class="admin-notice" data-testing-message role="status" aria-live="polite" hidden></div>
                <section class="testing-stats" aria-label="Laboratory totals"><article><span>Ordered</span><strong data-count="ordered">—</strong></article><article><span>In progress</span><strong data-count="in_progress">—</strong></article><article><span>Completed</span><strong data-count="completed">—</strong></article></section>
                <section class="admin-panel testing-panel" aria-labelledby="orders-heading"><div class="admin-panel-heading"><div><h2 id="orders-heading">Laboratory test orders</h2><p>Only blood, glucose, urine, pregnancy and pap smear orders are shown.</p></div><div class="testing-filters"><label><span class="visually-hidden">Search laboratory orders</span><input type="search" maxlength="100" placeholder="Patient, visit or order ID" data-order-search></label><label><span class="visually-hidden">Filter by status</span><select data-status-filter><option value="">All statuses</option><option value="ordered">Ordered</option><option value="in_progress">In progress</option><option value="completed">Completed</option></select></label></div></div><div class="testing-table-wrap"><table class="testing-table"><thead><tr><th>Order</th><th>Patient</th><th>Visit</th><th>Test</th><th>Ordered</th><th>Status</th><th>Action</th></tr></thead><tbody data-order-rows><tr><td class="table-message" colspan="7">Loading laboratory orders…</td></tr></tbody></table></div></section>
                <section class="admin-panel testing-detail" data-order-detail hidden aria-labelledby="order-detail-heading"><div class="admin-panel-heading"><div><p class="eyebrow">ORIGINAL TEST ORDER</p><h2 id="order-detail-heading">Test details</h2><p data-order-summary></p></div><button class="button button-outline" type="button" data-close-detail>Close</button></div><dl class="testing-details" data-order-details></dl><div class="testing-history"><h3>Previous results for this test order</h3><div data-result-history></div></div><form class="testing-result-form" data-result-form hidden><label><span>Test result <b aria-hidden="true">*</b></span><textarea name="result_text" rows="5" maxlength="50000" required></textarea></label><label><span>Result notes</span><textarea name="notes" rows="3" maxlength="10000"></textarea></label><div class="testing-actions"><button class="button button-primary" type="submit" data-save-result>Save final result</button></div></form></section>
            </section>
        </main>
    </div>
</body>
</html>
