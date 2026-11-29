<?php

declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/backend/helpers/security_headers.php';
sendSecurityHeaders(false);

$projectPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$projectPath = rtrim($projectPath, '/');
if ($projectPath === '.' || $projectPath === '/') {
    $projectPath = '';
}

$loginUrl = $projectPath . '/auth/login.php';
$healthUrl = $projectPath . '/backend/index.php?route=%2Fapi%2Fhealth';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#eff7f7">
    <title>Hospital Integrated Patient Processing System</title>
    <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>
    <main>
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">+</span>
            <span>CareBridge Hospital System</span>
        </div>

        <section class="hero" aria-labelledby="page-title">
            <p class="eyebrow">CSC411 · ACADEMIC PROTOTYPE</p>
            <h1 id="page-title">Hospital Integrated Patient Processing System</h1>
            <p class="intro">
                A staff workspace supporting the patient journey from arrival and
                assessment through tests, diagnosis, referrals, pharmacy and payment.
                This is an academic prototype; hospital workflow modules are being
                implemented incrementally.
            </p>
            <div class="actions">
                <a class="button" href="<?= htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') ?>">Staff sign in</a>
                <a class="button button-secondary" href="<?= htmlspecialchars($healthUrl, ENT_QUOTES, 'UTF-8') ?>">Check API status</a>
            </div>

            <div class="details">
                <article class="detail">
                    <h2>Staff access</h2>
                    <p>Sign in with an account created by the system administrator.</p>
                </article>
                <article class="detail">
                    <h2>Patient workflow</h2>
                    <p>Emergency, medication collection, nursing, tests, referrals, therapy and pharmacy flows are in scope.</p>
                </article>
                <article class="detail">
                    <h2>Current stage</h2>
                    <p>Database, backend foundation and initial authentication pages are available; department modules are pending.</p>
                </article>
            </div>
        </section>

        <footer>Fictional data only · Not for production or clinical use</footer>
    </main>
</body>
</html>
