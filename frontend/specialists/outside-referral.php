<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/specialist_page.php';
$context = requireSpecialistPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$activePage = 'outside-referrals';
$workspaceTitle = 'Outside referral summary';
$workspaceModuleLabel = 'Specialists';
$workspaceModuleHref = 'index.php';
$workspaceSidebar = [
    'module' => 'specialists',
    'active_page' => $activePage,
    'global_active' => true,
];
$workspaceTopbarActions = [
    ['kind' => 'print', 'label' => 'Print summary'],
    ['kind' => 'link', 'href' => 'outside-referrals.php', 'label' => 'Back to outside referrals'],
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
    <title>Outside referral | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/specialist.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/specialist.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page specialist-page outside-referral-page" data-base-path="<?= $escape($basePath) ?>" data-outside-referral-page>
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content specialist-content">
                <div class="admin-notice" data-specialist-message role="status" aria-live="polite" hidden></div>
                <article class="admin-panel outside-letter" data-outside-letter hidden>
                    <div class="outside-letter-heading"><div><p class="eyebrow">OUTSIDE REFERRAL</p><h1>CareBridge Hospital</h1><p>Clinical referral summary</p></div><span class="specialist-status">Issued</span></div>
                    <dl class="outside-letter-details">
                        <div><dt>Patient</dt><dd data-letter-patient></dd></div>
                        <div><dt>Patient number</dt><dd data-letter-patient-number></dd></div>
                        <div><dt>Visit ID</dt><dd data-letter-visit></dd></div>
                        <div><dt>Referred to</dt><dd data-letter-provider></dd></div>
                        <div><dt>Referral date</dt><dd data-letter-date></dd></div>
                        <div><dt>Issued by</dt><dd data-letter-issuer></dd></div>
                    </dl>
                    <section class="outside-letter-summary"><h2>Clinical summary</h2><p data-letter-summary></p></section>
                    <p class="outside-letter-note">The patient is responsible for outside test costs. This document contains fictional/sample clinical data for an academic prototype.</p>
                </article>
            </section>
        </main>
    </div>
</body>
</html>
