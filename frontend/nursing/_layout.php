<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/nursing_page.php';
$context = requireNursingPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$pages = [
    'overview' => ['Nursing overview', 'index.php'],
    'queue' => ['Incoming patient queue', 'queue.php'],
    'completed' => ['Completed assessments', 'completed.php'],
    'referrals' => ['Doctor referrals', 'referrals.php'],
    'assessment' => ['Patient assessment', 'assessment.php'],
];
if (!isset($pages[$nursingPage])) {
    http_response_code(404);
    exit('Nursing page not found.');
}
$activePage = $nursingPage === 'assessment' ? 'queue' : $nursingPage;
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'N';
$roleLabel = ucwords(str_replace('_', ' ', (string) $staff['role_name']));
$pageTitle = $pages[$nursingPage][0];
$workspaceTitle = $pageTitle;
$workspaceModuleLabel = 'Nursing';
$workspaceModuleHref = $basePath . '/frontend/nursing/index.php';
$workspaceSidebar = [
    'module' => 'nursing',
    'active_page' => $activePage,
    'global_active' => $activePage === 'overview',
    'caption' => 'NURSING',
    'help_title' => 'Nursing workflow',
    'help_text' => 'Assess eligible patients and route them to the next service.',
    'links' => [
        ['page' => 'queue', 'href' => $basePath . '/frontend/nursing/queue.php', 'label' => 'Incoming patient queue', 'icon' => '◷'],
        ['page' => 'completed', 'href' => $basePath . '/frontend/nursing/completed.php', 'label' => 'Completed assessments', 'icon' => '✓'],
        ['page' => 'referrals', 'href' => $basePath . '/frontend/nursing/referrals.php', 'label' => 'Doctor referrals', 'icon' => '↗'],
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
    <link rel="stylesheet" href="../assets/css/nursing.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/nursing.js?v=<?= (int) filemtime(__DIR__ . '/../assets/js/nursing.js') ?>" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page nursing-page" data-base-path="<?= $escape($basePath) ?>" data-nursing-page="<?= $escape($nursingPage) ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content nursing-content" aria-labelledby="nursing-heading">
                <div class="admin-notice" data-nursing-message role="status" aria-live="polite" hidden></div>
                <?php require __DIR__ . '/_' . $nursingPage . '.php'; ?>
            </section>
        </main>
    </div>
</body>
</html>