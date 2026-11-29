<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/therapy_page.php';
$context = requireTherapyPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$workspaceTitle = 'Therapy queue';
$workspaceModuleLabel = 'Therapy';
$workspaceModuleHref = $basePath . '/frontend/therapy/index.php';
$workspaceSidebar = [
    'module' => 'therapy',
    'active_page' => 'index',
    'global_active' => true,
    'caption' => 'THERAPY',
    'help_title' => 'Therapy workflow',
    'help_text' => 'Record each session before completing the referral.',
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
    <title>Therapy | Hospital Patient Processing</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/therapy.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/therapy.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page therapy-page" data-base-path="<?= $escape($basePath) ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content therapy-content" aria-labelledby="therapy-heading">
                <div class="admin-welcome therapy-welcome">
                    <div><p class="eyebrow">IN-HOUSE CARE</p><h1 id="therapy-heading">Therapy referrals</h1><p class="dashboard-subtitle">Review the diagnosis and referral, record each session, then complete therapy.</p></div>
                    <span class="therapy-count" data-therapy-count>— referrals</span>
                </div>
                <div class="admin-notice" data-therapy-message role="status" aria-live="polite" hidden></div>
                <div class="therapy-layout" data-has-selection="false">
                    <section class="admin-panel therapy-queue-panel" aria-labelledby="queue-heading">
                        <div class="admin-panel-heading"><div><h2 id="queue-heading">All therapy referrals</h2><p>Active referrals and completed session history</p></div><button class="button button-outline button-small" type="button" data-refresh>Refresh</button></div>
                        <div class="therapy-queue" data-therapy-list><p class="therapy-empty">Loading therapy referrals…</p></div>
                    </section>
                    <section class="admin-panel therapy-record-panel" data-record-panel hidden>
                        <div class="admin-panel-heading">
                            <div><h2 data-record-heading>Visit record</h2><p data-record-subheading></p></div>
                            <span class="therapy-status" data-record-status></span>
                        </div>
                        <div class="therapy-record">
                            <section class="therapy-record-section">
                                <h3>Referral</h3>
                                <dl class="therapy-details">
                                    <div><dt>Therapy type</dt><dd data-therapy-type>—</dd></div>
                                    <div><dt>Reason</dt><dd data-referral-reason>—</dd></div>
                                    <div><dt>Referred by</dt><dd data-referrer>—</dd></div>
                                    <div><dt>Diagnosis</dt><dd data-diagnosis>—</dd></div>
                                    <div><dt>Clinical findings</dt><dd data-findings>—</dd></div>
                                    <div><dt>Treatment plan</dt><dd data-treatment-plan>—</dd></div>
                                </dl>
                            </section>
                            <section class="therapy-record-section">
                                <h3>Referring clinical notes</h3>
                                <dl class="therapy-details">
                                    <div><dt>Presenting complaint</dt><dd data-presenting-complaint>—</dd></div>
                                    <div><dt>Clinical observations</dt><dd data-clinical-observations>—</dd></div>
                                    <div><dt>Examination findings</dt><dd data-examination-findings>—</dd></div>
                                    <div><dt>Consultation notes</dt><dd data-consultation-notes>—</dd></div>
                                </dl>
                            </section>
                            <section class="therapy-record-section">
                                <h3>Recorded sessions</h3>
                                <div class="therapy-sessions" data-sessions><p class="therapy-record-empty">No sessions recorded yet.</p></div>
                            </section>
                            <section class="therapy-record-section therapy-actions">
                                <form class="therapy-session-form" data-session-form>
                                    <h3>Record a session</h3>
                                    <label class="therapy-field"><span>Session notes</span><textarea name="session_notes" rows="3" maxlength="5000" required placeholder="Describe the therapy performed and patient response"></textarea></label>
                                    <button class="button button-primary" type="submit" data-record-session>Save session</button>
                                </form>
                                <div class="therapy-complete">
                                    <p>Complete therapy after all sessions have been recorded.</p>
                                    <button class="button button-outline" type="button" data-complete disabled>Complete therapy</button>
                                </div>
                            </section>
                        </div>
                    </section>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
