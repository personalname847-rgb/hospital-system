<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/admin_page.php';
$context = requireAdministratorPage();
$admin = $context['user'];
$staff = $admin;
$basePath = $context['base_path'];
$workspaceTitle = 'Fee management';
$workspaceModuleLabel = 'Administration';
$workspaceModuleHref = $basePath . '/frontend/admin/dashboard.php';
$workspaceLogoutAttribute = 'data-admin-logout';
$workspaceSidebar = [
    'module' => 'admin',
    'active_page' => 'fees',
    'caption' => 'ADMINISTRATION',
    'help_title' => 'Fee configuration',
    'help_text' => 'Deactivate historical services; do not delete fee records.',
    'links' => [
        ['page' => 'users', 'href' => $basePath . '/frontend/admin/users.php', 'label' => 'Staff accounts', 'icon' => '♙'],
        ['page' => 'fees', 'href' => $basePath . '/frontend/admin/fees.php', 'label' => 'Fee management', 'icon' => '$'],
    ],
];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$initialMatch = [];
preg_match('/^./us', (string) $admin['display_name'], $initialMatch);
$adminInitial = $initialMatch[0] ?? 'A';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title>Fee management | CareBridge</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/fees.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/admin.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page" data-page="admin-fees">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content fees-content" aria-labelledby="fees-heading">
                <div class="admin-welcome">
                    <div><p class="eyebrow">SERVICE CONFIGURATION</p><h1 id="fees-heading">Fee management</h1><p class="dashboard-subtitle">Manage active prices from the fee catalog. Existing bill-item amounts remain unchanged.</p></div>
                    <div class="fee-page-actions">
                        <a class="button button-outline" href="fees-import.php">Import from CSV</a>
                        <span class="demo-badge">ADMINISTRATOR ONLY</span>
                    </div>
                </div>
                <div class="admin-notice" data-admin-message role="status" aria-live="polite" hidden></div>
                <section class="admin-panel fee-editor-panel" aria-labelledby="fee-editor-heading">
                    <div class="admin-panel-heading"><div><h2 id="fee-editor-heading" data-fee-editor-heading>Add a service fee</h2><p>Workflow-managed fees remain controlled by Reception, Testing, Therapy, Pharmacy, Emergency and Referral workflows.</p></div></div>
                    <form class="staff-form fee-form" data-fee-form>
                        <input type="hidden" name="fee_id">
                        <div class="staff-form-field"><label for="fee-code">Fee code</label><input id="fee-code" name="fee_code" maxlength="60" pattern="[A-Z][A-Z0-9_]{1,59}" required><small>Unique, uppercase identifier. Codes for department-managed services cannot be cashier-added.</small></div>
                        <div class="staff-form-field"><label for="fee-description">Service name / description</label><input id="fee-description" name="description" maxlength="180" required></div>
                        <div class="staff-form-field"><label for="fee-amount">Configured amount</label><input id="fee-amount" name="amount" type="number" min="0" max="99999999.99" step="0.01" required></div>
                        <div class="staff-form-field fee-currency"><span>Currency</span><strong data-fee-currency>Catalog currency</strong></div>
                        <label class="fee-check"><input name="is_active" type="checkbox" checked> Active for new charges</label>
                        <label class="fee-check"><input name="cashier_addable" type="checkbox"> Cashier may add as a standalone service</label>
                        <div class="fee-form-actions"><button class="button button-primary" type="submit" data-fee-submit>Add service</button><button class="button button-outline" type="button" data-fee-cancel hidden>Cancel edit</button></div>
                    </form>
                </section>
                <section class="admin-panel fee-list-panel" aria-labelledby="fee-list-heading">
                    <div class="admin-panel-heading fee-list-heading">
                        <div><h2 id="fee-list-heading">Configured services</h2><p>Search all active and inactive fee codes. Historical entries are retained.</p></div>
                        <label class="search-field"><span aria-hidden="true">⌕</span><input type="search" maxlength="100" placeholder="Search code or name" data-fee-search></label>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table fee-table">
                            <thead><tr><th>Fee code</th><th>Service</th><th>Amount</th><th>Status</th><th>Cashier add</th><th>Last updated</th><th>Administrator</th><th>Action</th></tr></thead>
                            <tbody data-fee-rows><tr><td class="table-message" colspan="8">Loading configured services…</td></tr></tbody>
                        </table>
                    </div>
                    <p class="admin-footnote">Changing a fee only changes future charges. Existing bill items retain their recorded unit amount. Fees cannot be deleted; deactivate them instead.</p>
                </section>
            </section>
        </main>
    </div>
</body>
</html>
