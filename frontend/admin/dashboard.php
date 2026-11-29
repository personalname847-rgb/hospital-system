<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/admin_page.php';
require_once __DIR__ . '/../../backend/helpers/schema_check.php';

$context = requireAdministratorPage();
$database = $context['database'];
$admin = $context['user'];
$staff = $admin;
$basePath = $context['base_path'];
$databaseSettings = getDatabaseSettings();
$workspaceTitle = 'Overview';
$workspaceModuleLabel = 'Administration';
$workspaceModuleHref = $basePath . '/frontend/admin/dashboard.php';
$workspaceLogoutAttribute = 'data-admin-logout';
$workspaceSidebar = [
    'module' => 'admin',
    'active_page' => 'dashboard',
    'global_active' => true,
    'caption' => 'ADMINISTRATION',
    'help_title' => 'Administration',
    'help_text' => 'Manage staff access, fees and hospital operations.',
    'links' => [
        ['page' => 'users', 'href' => $basePath . '/frontend/admin/users.php', 'label' => 'Staff accounts', 'icon' => '♙'],
        ['page' => 'fees', 'href' => $basePath . '/frontend/admin/fees.php', 'label' => 'Fee management', 'icon' => '$'],
    ],
];
$initialMatch = [];
preg_match('/^./us', (string) $admin['display_name'], $initialMatch);
$adminInitial = $initialMatch[0] ?? 'A';

try {
    $totalStatement = $database->prepare('SELECT COUNT(*) FROM users');
    $totalStatement->execute();
    $totalStaff = (int) $totalStatement->fetchColumn();
    $activeStatement = $database->prepare('SELECT COUNT(*) FROM users WHERE is_active = 1');
    $activeStatement->execute();
    $activeStaff = (int) $activeStatement->fetchColumn();
    $inactiveStaff = $totalStaff - $activeStaff;
    $recentStatement = $database->prepare(
        'SELECT u.display_name, u.username, u.created_at, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         ORDER BY u.created_at DESC, u.user_id DESC
         LIMIT 6'
    );
    $recentStatement->execute();
    $recentUsers = $recentStatement->fetchAll();
    $currentDatabaseUser = (string) $database->query('SELECT CURRENT_USER()')->fetchColumn();
} catch (PDOException $exception) {
    error_log('Unable to load administrator dashboard: ' . $exception->getMessage());
    http_response_code(503);
    exit('The administration dashboard is temporarily unavailable.');
}

<<<<<<< HEAD
$connectedDatabaseUser = explode('@', $currentDatabaseUser, 2)[0];
$rootDatabaseWarning = strcasecmp($connectedDatabaseUser, 'root') === 0
    && $databaseSettings['password'] === '';
$missingMigrations = [];
=======
$databaseSettings = getDatabaseSettings();
$dbUser = $databaseSettings['user'];
$dbPassword = $databaseSettings['password'];
$rootDatabaseWarning = $dbUser === 'root' && $dbPassword === '';
$missingSchemaUpdates = [];
$schemaCheckFailed = false;
>>>>>>> d32c08c22217917abe5754a303323921d11a521d
try {
    $missingSchemaUpdates = getMissingSchemaUpdates($database);
} catch (PDOException $exception) {
    error_log('Unable to check database schema updates: ' . $exception->getMessage());
    $schemaCheckFailed = true;
}
$schemaUpdatesByMigration = [];
foreach ($missingSchemaUpdates as $update) {
    $schemaUpdatesByMigration[$update['migration']][] = $update['object'];
}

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
    <title>Administration dashboard | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/admin.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page" data-page="admin-dashboard">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>

        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>

            <section class="dashboard-content admin-content" aria-labelledby="welcome-heading">
                <div class="admin-welcome">
                    <div>
                        <p class="eyebrow">STAFF & ACCESS</p>
                        <h1 id="welcome-heading">Welcome, <?= $escape($admin['display_name']) ?></h1>
                        <p class="dashboard-subtitle">Manage staff accounts and review access at a glance.</p>
                    </div>
                    <div class="admin-dashboard-actions">
                        <a class="button button-outline" href="fees-import.php">Import fees from CSV</a>
                        <a class="button button-primary admin-action" href="users.php#new-staff">＋ Create staff account</a>
                    </div>
                </div>

                <div class="admin-notice" data-admin-message role="status" aria-live="polite" hidden></div>
                <?php if ($rootDatabaseWarning): ?>
                    <div class="admin-notice error" data-root-database-warning role="alert">
                        <span>Database warning: the application is connected as root with an empty password. Configure a dedicated MySQL account using <code>docs/DATABASE_SETUP.md</code>.</span>
                        <button type="button" data-dismiss-root-database-warning>I understand, demo machine</button>
                    </div>
                <?php endif; ?>
                <?php if ($schemaCheckFailed): ?>
                    <div class="admin-notice error" role="alert">
                        Database updates could not be checked. Review the PHP error log.
                    </div>
                <?php endif; ?>
                <?php foreach ($schemaUpdatesByMigration as $migration => $objects): ?>
                    <div class="admin-notice error" role="alert">
                        Database is missing updates: <?= $escape(implode(', ', $objects)) ?>
                        &ndash; import <code><?= $escape($migration) ?></code>.
                    </div>
                <?php endforeach; ?>

                <div class="section-heading">
                    <div>
                        <h2>Staff overview</h2>
                        <p>Account totals from the hospital user directory.</p>
                    </div>
                    <span class="demo-badge">ADMINISTRATION</span>
                </div>

                <div class="stat-grid admin-stat-grid">
                    <article class="stat-card">
                        <div class="stat-icon stat-icon-teal" aria-hidden="true">♙</div>
                        <p>Total staff accounts</p>
                        <strong><?= $totalStaff ?></strong>
                        <span>Accounts in the system</span>
                    </article>
                    <article class="stat-card">
                        <div class="stat-icon stat-icon-blue" aria-hidden="true">✓</div>
                        <p>Active accounts</p>
                        <strong><?= $activeStaff ?></strong>
                        <span>Currently enabled</span>
                    </article>
                    <article class="stat-card">
                        <div class="stat-icon stat-icon-amber" aria-hidden="true">Ⅱ</div>
                        <p>Inactive accounts</p>
                        <strong><?= $inactiveStaff ?></strong>
                        <span>Currently disabled</span>
                    </article>
                </div>

                <section class="admin-panel recent-staff-panel" aria-labelledby="recent-staff-heading">
                    <div class="admin-panel-heading">
                        <div>
                            <h2 id="recent-staff-heading">Recent staff accounts</h2>
                            <p>Latest accounts added to the system.</p>
                        </div>
                        <a class="text-link" href="users.php">Manage staff <span aria-hidden="true">→</span></a>
                    </div>
                    <?php if ($recentUsers === []): ?>
                        <div class="admin-empty">No staff accounts have been created yet.</div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="admin-table recent-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Staff member</th>
                                        <th scope="col">Username</th>
                                        <th scope="col">Role</th>
                                        <th scope="col">Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentUsers as $staff): ?>
                                        <tr>
                                            <td><strong><?= $escape($staff['display_name']) ?></strong></td>
                                            <td><?= $escape($staff['username']) ?></td>
                                            <td><span class="role-badge"><?= $escape(str_replace('_', ' ', $staff['role_name'])) ?></span></td>
                                            <td><?= $escape(date('M j, Y', strtotime($staff['created_at']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <p class="admin-footnote">Administration tools are for this academic prototype and its fictional demo data.</p>
            </section>
        </main>
    </div>
</body>
</html>
