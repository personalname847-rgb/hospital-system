<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/doctor_page.php';

$context = requireDoctorPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$doctorPages = [
    'overview' => ['Overview', 'Overview', 'index.php'],
    'queue' => ['Consultation queue', 'Consultation queue', 'queue.php'],
    'clinical-record' => ['Clinical record', 'Clinical record', 'clinical-record.php'],
];
$doctorPage = is_string($doctorPage ?? null) && isset($doctorPages[$doctorPage])
    ? $doctorPage
    : 'overview';
$page = $doctorPages[$doctorPage];

$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'D';
$roleLabel = ucwords(str_replace('_', ' ', (string) $staff['role_name']));

$workspaceTitle = $page[0];
$workspaceModuleLabel = 'General doctor';
$workspaceModuleHref = $basePath . '/frontend/doctor/index.php';
$workspaceSidebar = [
    'module' => 'doctor',
    'active_page' => $doctorPage,
    'global_active' => $doctorPage === 'overview',
    'caption' => 'GENERAL DOCTOR',
    'help_title' => 'Clinical records',
    'help_text' => 'Use the correct visit before recording care.',
    'links' => [
        ['page' => 'overview', 'href' => $basePath . '/frontend/doctor/index.php', 'label' => 'Overview', 'icon' => '⌂'],
        ['page' => 'queue', 'href' => $basePath . '/frontend/doctor/queue.php', 'label' => 'Consultation queue', 'icon' => '◷'],
        ['page' => 'clinical-record', 'href' => $basePath . '/frontend/doctor/clinical-record.php', 'label' => 'Clinical record', 'icon' => '＋'],
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title><?= $escape($page[0]) ?> | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/doctor.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/doctor.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page doctor-page"
      data-base-path="<?= $escape($basePath) ?>"
      data-doctor-page="<?= $escape($doctorPage) ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content doctor-content" aria-labelledby="doctor-heading">
                <div class="admin-welcome doctor-welcome">
                    <div>
                        <p class="eyebrow">CONSULTATIONS / DIAGNOSES / TREATMENT</p>
                        <h1 id="doctor-heading"><?= $escape($page[1]) ?></h1>
                        <p class="dashboard-subtitle"><?= $doctorPage === 'clinical-record'
                            ? "Review the visit record and document the patient's next clinical step."
                            : ($doctorPage === 'queue'
                                ? 'Only visits ready for doctor review are listed.'
                                : 'Review current workload and open a patient clinical record.') ?></p>
                    </div>
                    <span class="doctor-date" data-current-date></span>
                </div>
                <div class="admin-notice" data-doctor-message role="status" aria-live="polite" hidden></div>
                <?php require __DIR__ . '/_pages/' . $doctorPage . '.php'; ?>
            </section>
        </main>
    </div>
</body>
</html>
