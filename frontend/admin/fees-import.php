<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/admin_page.php';

$context = requireAdministratorPage();
$admin = $context['user'];
$staff = $admin;
$basePath = $context['base_path'];
$workspaceTitle = 'Fee import';
$workspaceModuleLabel = 'Admin';
$workspaceModuleHref = $basePath . '/frontend/admin/dashboard.php';
$workspaceLogoutAttribute = 'data-admin-logout';
$workspaceSidebar = [
    'module' => 'admin',
    'active_page' => 'fees-import',
    'caption' => 'ADMINISTRATION',
    'help_title' => 'Fee import',
    'help_text' => 'Preview CSV changes before applying them to the fee catalog.',
    'links' => [
        ['page' => 'users', 'href' => $basePath . '/frontend/admin/users.php', 'label' => 'Staff accounts', 'icon' => '♙'],
        ['page' => 'fees', 'href' => $basePath . '/frontend/admin/fees.php', 'label' => 'Fee management', 'icon' => '$'],
    ],
];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title>Fee import | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/fees.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/fees-import.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page fees-import-page"
      data-page="admin-fees-import"
      data-base-path="<?= $escape($basePath) ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content fees-content fees-import-content"
                     aria-labelledby="fees-import-heading">
                <div class="admin-welcome">
                    <div>
                        <p class="eyebrow">FEE CATALOG</p>
                        <h1 id="fees-import-heading">Fee import</h1>
                        <p class="dashboard-subtitle">Import configured services from a CSV after reviewing every proposed change.</p>
                    </div>
                    <span class="demo-badge">ADMINISTRATOR ONLY</span>
                </div>

                <div class="admin-notice" data-import-message role="status" aria-live="polite" hidden></div>
                <aside class="fee-import-prototype-note" role="note">
                    Academic prototype: tariffs and sample amounts are fictional. Confirm approved rates before using any imported fee. The selected CSV is read in memory and is never saved to the server.
                </aside>

                <section class="admin-panel fee-import-tools" aria-labelledby="fee-import-tools-heading">
                    <div class="admin-panel-heading">
                        <div>
                            <h2 id="fee-import-tools-heading">CSV tools</h2>
                            <p>Use the project’s sample, prepare a template, or export the current catalog.</p>
                        </div>
                        <a class="button button-outline" href="fees.php">Manage individual fees</a>
                    </div>
                    <div class="fee-import-actions">
                        <button class="button button-outline" type="button" data-download-sample>Download sample CSV</button>
                        <button class="button button-outline" type="button" data-download-template>Download blank template</button>
                        <button class="button button-outline" type="button" data-export-fees>Export current fees</button>
                    </div>
                </section>

                <section class="admin-panel fee-import-file-panel" aria-labelledby="fee-import-file-heading">
                    <div class="admin-panel-heading">
                        <div>
                            <h2 id="fee-import-file-heading">Choose a CSV</h2>
                            <p>UTF-8, comma- or semicolon-separated, up to 1 MB and 500 data rows.</p>
                        </div>
                    </div>
                    <div class="fee-import-file-control">
                        <label for="fee-import-file">Fee catalog CSV</label>
                        <input id="fee-import-file" type="file" accept=".csv,text/csv" data-fee-file>
                        <small data-fee-file-status>No file is selected. Imports are never queued while offline.</small>
                    </div>
                </section>

                <section class="admin-panel fee-import-preview-panel"
                         aria-labelledby="fee-import-preview-heading"
                         data-import-preview-panel
                         hidden>
                    <div class="admin-panel-heading">
                        <div>
                            <h2 id="fee-import-preview-heading">Review import</h2>
                            <p data-preview-summary>Map columns and check each fee before applying.</p>
                        </div>
                    </div>

                    <div class="fee-import-mapping" data-column-mapping hidden>
                        <p>Match the CSV columns to fee fields. Category is optional and is only shown in this preview.</p>
                        <div class="fee-import-mapping-grid" data-mapping-fields></div>
                    </div>

                    <div class="fee-import-options">
                        <label class="fee-import-check">
                            <input type="checkbox" data-mark-demo checked>
                            Mark imported fees as DEMO
                        </label>
                        <label class="fee-import-check">
                            <input type="checkbox" data-deactivate-missing>
                            Deactivate active fees missing from this file
                        </label>
                        <label class="fee-import-check">
                            <input type="checkbox" data-skip-errors>
                            Skip error rows and import valid rows
                        </label>
                    </div>
                    <p class="fee-import-deactivation-note" data-deactivation-summary hidden></p>

                    <div class="table-wrap fee-import-table-wrap">
                        <table class="admin-table fee-import-table">
                            <thead>
                                <tr>
                                    <th scope="col">Row</th>
                                    <th scope="col">Fee code</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">Category</th>
                                    <th scope="col" data-numeric>Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Notes</th>
                                </tr>
                            </thead>
                            <tbody data-preview-rows>
                                <tr><td class="table-message" colspan="7">Choose a CSV to preview its rows.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="fee-import-footer">
                        <span class="fee-import-row-count" data-preview-count></span>
                        <button class="button button-primary" type="button" data-apply-import disabled>Import fees</button>
                    </div>
                </section>

                <section class="admin-panel fee-import-result"
                         aria-labelledby="fee-import-result-heading"
                         data-import-result
                         hidden>
                    <div class="admin-panel-heading">
                        <div>
                            <h2 id="fee-import-result-heading">Import result</h2>
                            <p data-import-result-summary></p>
                        </div>
                        <a class="button button-outline" href="fees.php">View fee management</a>
                    </div>
                    <div class="fee-import-actions">
                        <button class="button button-outline" type="button" data-download-error-report hidden>Download CSV error report</button>
                        <button class="button button-outline" type="button" data-import-another>Import another CSV</button>
                    </div>
                </section>

                <p class="admin-footnote">The importer does not store or upload the CSV file. Protected workflow fee codes cannot be renamed, deactivated or deleted by import. OUTSIDE_TESTS_MANUAL must stay at 0.00.</p>
            </section>
        </main>
    </div>
</body>
</html>
