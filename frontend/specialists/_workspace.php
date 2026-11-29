<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/specialist_page.php';
$context = requireSpecialistPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$pages = [
    'dashboard' => [
        'title' => 'Specialist dashboard',
        'heading' => 'Specialist dashboard',
        'description' => 'Live referral counts and the referrals assigned to your account.',
        'filter' => 'active',
    ],
    'referrals' => [
        'title' => 'Incoming referrals',
        'heading' => 'Incoming referrals',
        'description' => 'Referrals assigned to your logged-in specialist account.',
        'filter' => 'active',
    ],
    'pending' => [
        'title' => 'Pending referrals',
        'heading' => 'Awaiting acceptance',
        'description' => 'Accept a referral to begin specialist care.',
        'filter' => 'pending',
    ],
    'accepted' => [
        'title' => 'Accepted referrals',
        'heading' => 'Accepted referrals',
        'description' => 'Continue the patient consultation and record its outcome.',
        'filter' => 'accepted',
    ],
    'consultations' => [
        'title' => 'Specialist consultations',
        'heading' => 'Patient consultations',
        'description' => 'Review completed specialist consultations and findings.',
        'filter' => 'completed',
    ],
    'diagnoses' => [
        'title' => 'Specialist diagnoses',
        'heading' => 'Diagnoses and findings',
        'description' => 'Record a specialist consultation, diagnosis, treatment plan, and optional follow-up.',
        'filter' => 'all',
    ],
    'prescriptions' => [
        'title' => 'Specialist prescriptions',
        'heading' => 'Prescriptions',
        'description' => 'Create an electronic prescription with the diagnosed specialist outcome.',
        'filter' => 'all',
    ],
    'outside-referrals' => [
        'title' => 'Outside referrals',
        'heading' => 'Outside referrals',
        'description' => 'Review external referrals and their preserved clinical summaries.',
        'filter' => 'all',
    ],
    'history' => [
        'title' => 'Specialist history',
        'heading' => 'Previous consultations and referrals',
        'description' => 'Review completed and cancelled specialist referrals.',
        'filter' => 'history',
    ],
    'referral-details' => [
        'title' => 'Referral details',
        'heading' => 'Referral and patient record',
        'description' => 'Review the complete shared patient record for this assigned referral.',
        'filter' => 'all',
    ],
];
$activePage = is_string($specialistPage ?? null) && isset($pages[$specialistPage])
    ? $specialistPage
    : 'dashboard';
$page = $pages[$activePage];
$workspaceTitle = $page['title'];
$workspaceModuleLabel = 'Specialists';
$workspaceModuleHref = $basePath . '/frontend/specialists/index.php';
$workspaceSidebar = [
    'module' => 'specialists',
    'active_page' => $activePage,
    'global_active' => $activePage === 'dashboard',
    'caption' => 'SPECIALIST CARE',
    'help_title' => 'Shared patient record',
    'help_text' => 'Review the visit record before recording an outcome.',
    'links' => [
        ['page' => 'referrals', 'href' => $basePath . '/frontend/specialists/referrals.php', 'label' => 'Incoming referrals', 'icon' => '＋'],
        ['page' => 'pending', 'href' => $basePath . '/frontend/specialists/pending.php', 'label' => 'Awaiting acceptance', 'icon' => '◷'],
        ['page' => 'accepted', 'href' => $basePath . '/frontend/specialists/accepted.php', 'label' => 'Accepted referrals', 'icon' => '✓'],
        ['page' => 'consultations', 'href' => $basePath . '/frontend/specialists/consultations.php', 'label' => 'Consultations', 'icon' => '＋'],
        ['page' => 'diagnoses', 'href' => $basePath . '/frontend/specialists/diagnoses.php', 'label' => 'Diagnoses', 'icon' => '＋'],
        ['page' => 'prescriptions', 'href' => $basePath . '/frontend/specialists/prescriptions.php', 'label' => 'Prescriptions', 'icon' => '＋'],
        ['page' => 'outside-referrals', 'href' => $basePath . '/frontend/specialists/outside-referrals.php', 'label' => 'Outside referrals', 'icon' => '↗'],
        ['page' => 'history', 'href' => $basePath . '/frontend/specialists/history.php', 'label' => 'History', 'icon' => '◷'],
    ],
];
$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'S';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title><?= $escape($page['title']) ?> | CareBridge</title>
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
<body class="dashboard-page admin-page specialist-page"
      data-base-path="<?= $escape($basePath) ?>"
      data-specialist-page="<?= $escape($activePage) ?>"
      data-referral-status="<?= $escape($page['filter']) ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content specialist-content" aria-labelledby="specialist-heading">
                <div class="admin-welcome specialist-welcome">
                    <div>
                        <p class="eyebrow">SPECIALIST CARE</p>
                        <h1 id="specialist-heading"><?= $escape($page['heading']) ?></h1>
                        <p class="dashboard-subtitle"><?= $escape($page['description']) ?></p>
                    </div>
                    <span class="specialist-count" data-referral-count>Loading referrals…</span>
                </div>
                <?php if ($activePage === 'dashboard'): ?>
                    <div class="admin-stat-grid specialist-stat-grid" data-specialist-stats>
                        <article class="stat-card"><p>Awaiting acceptance</p><strong data-stat="pending">—</strong><span>Assigned to this account</span></article>
                        <article class="stat-card"><p>Accepted</p><strong data-stat="accepted">—</strong><span>Active specialist care</span></article>
                        <article class="stat-card"><p>Completed</p><strong data-stat="completed">—</strong><span>Preserved in history</span></article>
                    </div>
                <?php endif; ?>
                <div class="admin-notice" data-specialist-message role="status" aria-live="polite" hidden></div>
                <div class="specialist-layout" data-has-selection="false">
                    <section class="admin-panel specialist-queue-panel" aria-labelledby="queue-heading">
                        <div class="admin-panel-heading">
                            <div>
                                <h2 id="queue-heading"><?= $escape($page['heading']) ?></h2>
                                <p>Resident and locum specialists see referrals assigned to their own user ID.</p>
                            </div>
                            <button class="button button-outline button-small" type="button" data-refresh>Refresh</button>
                        </div>
                        <div class="specialist-queue" data-referral-list>
                            <p class="specialist-empty">Loading assigned referrals…</p>
                        </div>
                    </section>
                    <div class="specialist-workspace">
                        <section class="admin-panel specialist-record-panel" data-record-panel hidden>
                            <div class="admin-panel-heading">
                                <div><h2 data-record-heading>Visit record</h2><p data-record-subheading></p></div>
                                <span class="specialist-status" data-record-status></span>
                            </div>
                            <div class="specialist-record" data-record></div>
                            <div class="specialist-accept-row" data-accept-row hidden>
                                <button class="button button-primary" type="button" data-accept>Accept referral</button>
                            </div>
                        </section>
                        <section class="admin-panel specialist-outcome-panel" data-outcome-panel hidden>
                            <div class="admin-panel-heading">
                                <div><h2>Record specialist outcome</h2><p>Consultation, diagnosis, prescription or referral are saved with the visit transition.</p></div>
                            </div>
                            <form class="specialist-form" data-outcome-form>
                                <label class="specialist-field"><span>Outcome</span><select name="outcome" required><option value="diagnosed">Diagnosed</option><option value="undiagnosed">Undiagnosed — refer outside</option></select></label>
                                <div class="specialist-form-section">
                                    <h3>Specialist consultation</h3>
                                    <label class="specialist-field"><span>Presenting complaint</span><textarea name="presenting_complaint" rows="2" maxlength="5000"></textarea></label>
                                    <label class="specialist-field"><span>Clinical observations</span><textarea name="clinical_observations" rows="2" maxlength="10000"></textarea></label>
                                    <label class="specialist-field"><span>Examination findings</span><textarea name="examination_findings" rows="2" maxlength="10000"></textarea></label>
                                    <label class="specialist-field"><span>Consultation notes</span><textarea name="notes" rows="2" maxlength="10000"></textarea></label>
                                </div>
                                <div class="specialist-form-section" data-diagnosed-fields>
                                    <h3>Diagnosis and plan</h3>
                                    <label class="specialist-field"><span>Diagnosis <b aria-hidden="true">*</b></span><textarea name="diagnosis_description" rows="2" maxlength="5000"></textarea></label>
                                    <label class="specialist-field"><span>Diagnosis-specific findings</span><textarea name="clinical_findings" rows="2" maxlength="10000"></textarea></label>
                                    <label class="specialist-field"><span>Treatment plan</span><textarea name="treatment_plan" rows="2" maxlength="10000"></textarea></label>
                                    <label class="specialist-check"><input type="checkbox" name="refer_for_therapy"><span>Refer for in-house therapy before pharmacy</span></label>
                                    <div class="specialist-therapy-fields" data-therapy-fields hidden>
                                        <label class="specialist-field"><span>Therapy type</span><input name="therapy_type" maxlength="100" type="text"></label>
                                        <label class="specialist-field"><span>Therapy reason</span><textarea name="therapy_reason" rows="2" maxlength="5000"></textarea></label>
                                    </div>
                                    <label class="specialist-check"><input type="checkbox" name="create_prescription"><span>Create an electronic prescription</span></label>
                                    <div class="specialist-prescription-fields" data-prescription-fields hidden>
                                        <label class="specialist-field"><span>Medicine</span><select name="medicine_id" data-medicine-select></select></label>
                                        <div class="specialist-field-grid">
                                            <label class="specialist-field"><span>Quantity</span><input name="quantity" type="number" min="0.01" max="10000" step="0.01" value="1"></label>
                                            <label class="specialist-field"><span>Dosage</span><input name="dosage" maxlength="100" type="text"></label>
                                            <label class="specialist-field"><span>Frequency</span><input name="frequency" maxlength="100" type="text"></label>
                                            <label class="specialist-field"><span>Duration</span><input name="duration" maxlength="100" type="text"></label>
                                        </div>
                                        <label class="specialist-field"><span>Instructions</span><textarea name="instructions" rows="2" maxlength="2000"></textarea></label>
                                    </div>
                                </div>
                                <div class="specialist-form-section" data-outside-fields hidden>
                                    <h3>Outside referral and deferred charge</h3>
                                    <label class="specialist-field"><span>Outside hospital or doctor name <b aria-hidden="true">*</b></span><input name="provider_name" maxlength="150" type="text"></label>
                                    <label class="specialist-field"><span>Clinical summary <b aria-hidden="true">*</b></span><textarea name="clinical_summary" rows="4" maxlength="10000"></textarea></label>
                                    <label class="specialist-field"><span>Outside tests charge (manual amount) <b aria-hidden="true">*</b></span><input name="outside_tests_amount" type="number" min="0.01" max="9999999999.99" step="0.01"></label>
                                    <p class="specialist-hint">The entered amount is billed as an unpaid visit charge.</p>
                                </div>
                                <button class="button button-primary specialist-submit" type="submit">Save outcome</button>
                            </form>
                        </section>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
