<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/admin_page.php';

$context = requireAdministratorPage();
$admin = $context['user'];
$staff = $admin;
$basePath = $context['base_path'];
$workspaceTitle = 'Staff accounts';
$workspaceModuleLabel = 'Administration';
$workspaceModuleHref = $basePath . '/frontend/admin/dashboard.php';
$workspaceLogoutAttribute = 'data-admin-logout';
$workspaceSidebar = [
    'module' => 'admin',
    'active_page' => 'users',
    'caption' => 'ADMINISTRATION',
    'help_title' => 'Staff directory',
    'help_text' => 'Create accounts and update their status.',
    'links' => [
        ['page' => 'users', 'href' => $basePath . '/frontend/admin/users.php', 'label' => 'Staff accounts', 'icon' => '♙'],
        ['page' => 'fees', 'href' => $basePath . '/frontend/admin/fees.php', 'label' => 'Fee management', 'icon' => '$'],
    ],
];
$initialMatch = [];
preg_match('/^./us', (string) $admin['display_name'], $initialMatch);
$adminInitial = $initialMatch[0] ?? 'A';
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
    <title>Staff accounts | Hospital Patient Processing</title>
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
<body class="dashboard-page admin-page" data-page="admin-users">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>

        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>

            <section class="dashboard-content admin-content" aria-labelledby="users-heading">
                <div class="admin-welcome">
                    <div>
                        <p class="eyebrow">ADMINISTRATION</p>
                        <h1 id="users-heading">Staff accounts</h1>
                        <p class="dashboard-subtitle">Create staff logins, search accounts and manage access status.</p>
                    </div>
                    <a class="button button-outline admin-action" href="dashboard.php">← Overview</a>
                </div>

                <div class="admin-notice" data-admin-message role="status" aria-live="polite" hidden></div>

                <section class="admin-panel create-staff-panel" id="new-staff" aria-labelledby="create-staff-heading">
                    <div class="admin-panel-heading">
                        <div>
                            <h2 id="create-staff-heading">Create staff account</h2>
                            <p>Use 12-4096 characters, including an uppercase letter, lowercase letter, number, and special character. Administrator accounts are not created here.</p>
                        </div>
                    </div>
                    <form class="staff-form" data-create-user-form>
                        <div class="staff-form-field">
                            <label for="staff-name">Full name</label>
                            <input id="staff-name" name="display_name" type="text" maxlength="150" autocomplete="name" required>
                        </div>
                        <div class="staff-form-field">
                            <label for="staff-username">Username</label>
                            <input id="staff-username" name="username" type="text" minlength="3" maxlength="80" pattern="[A-Za-z0-9._\-]{3,80}" autocomplete="username" required>
                        </div>
                        <div class="staff-form-field">
                            <label for="staff-password">Temporary password</label>
                            <input id="staff-password" name="password" type="password" minlength="12" maxlength="4096" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{12,4096}" title="Use at least 12 characters, including an uppercase letter, lowercase letter, number, and special character." autocomplete="new-password" required>
                        </div>
                        <div class="staff-form-field">
                            <label for="staff-role">Role</label>
                            <select id="staff-role" name="role_id" required disabled>
                                <option value="">Loading roles…</option>
                            </select>
                        </div>
                        <div class="staff-form-submit">
                            <button class="button button-primary" type="submit" data-create-user-submit disabled>Create account</button>
                        </div>
                    </form>
                </section>

                <section class="admin-panel users-panel" aria-labelledby="directory-heading">
                    <div class="admin-panel-heading users-panel-heading">
                        <div>
                            <h2 id="directory-heading">Staff directory</h2>
                            <p>Search by name, username or role; activate or deactivate accounts.</p>
                        </div>
                        <label class="search-field">
                            <span class="visually-hidden">Search staff</span>
                            <span aria-hidden="true">⌕</span>
                            <input type="search" data-user-search placeholder="Search staff…" maxlength="100">
                        </label>
                    </div>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">Staff member</th>
                                    <th scope="col">Username</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Created</th>
                                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody data-user-rows>
                                <tr><td class="table-message" colspan="6">Loading staff accounts…</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="table-footnote">Showing up to 200 matching accounts.</p>
                </section>
            </section>
        </main>
    </div>
</body>
</html>
