<?php
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/../backend/middleware/auth.php';
requireStaffPage();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title>Staff workspace | CareBridge</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/staff-layout.css">
    <script src="assets/js/layout.js" defer></script>
    <script src="assets/js/offline-queue.js" defer></script>
    <script src="assets/js/api.js" defer></script>
    <script src="assets/js/auth.js" defer></script>
    <script src="assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page staff-dashboard-page" data-page="dashboard">
    <div class="dashboard-layout">
        <aside class="sidebar">
            <a class="brand-lockup sidebar-brand" href="dashboard.php" aria-label="CareBridge staff workspace">
                <span class="brand-mark" aria-hidden="true">+</span>
                <span>Care<span class="brand-light">Bridge</span></span>
            </a>
            <p class="sidebar-caption">STAFF WORKSPACE</p>
            <nav class="side-nav" aria-label="Staff navigation">
                <p class="sidebar-group-title">Workspace</p>
                <a class="side-link active" href="dashboard.php" aria-current="page" aria-label="Overview">
                    <span class="side-link-icon" aria-hidden="true">⌂</span><span class="side-link-label">Overview</span>
                </a>
                <a class="side-link" href="visit-status.php" data-module-link
                   data-roles="system_administrator,emergency_doctor,emergency_nurse,nurse,general_doctor,resident_specialist,locum_specialist,testing_desk_clerk,laboratory_technician,radiographer,cardiac_technician,therapist,pharmacist"
                   hidden aria-label="Visit status tracker">
                    <span class="side-link-icon" aria-hidden="true">◷</span><span class="side-link-label">Visit status tracker</span>
                </a>
                <p class="sidebar-group-title">Patient care</p>
                <a class="side-link" href="reception/index.php" data-module-link data-roles="receptionist,system_administrator" hidden aria-label="Reception">
                    <span class="side-link-icon" aria-hidden="true">⌕</span><span class="side-link-label">Reception</span>
                </a>
                <a class="side-link" href="emergency/index.php" data-module-link data-roles="emergency_doctor,emergency_nurse,system_administrator" hidden aria-label="Emergency">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Emergency</span>
                </a>
                <a class="side-link" href="nursing/index.php" data-module-link data-roles="nurse,system_administrator" hidden aria-label="Nursing">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Nursing</span>
                </a>
                <a class="side-link" href="doctor/index.php" data-module-link data-roles="general_doctor,system_administrator" hidden aria-label="General doctor">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">General doctor</span>
                </a>
                <a class="side-link" href="specialists/index.php" data-module-link data-roles="resident_specialist,locum_specialist,system_administrator" hidden aria-label="Specialists">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Specialists</span>
                </a>
                <a class="side-link" href="therapy/index.php" data-module-link data-roles="therapist,system_administrator" hidden aria-label="Therapy">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Therapy</span>
                </a>
                <a class="side-link" href="pharmacy/index.php" data-module-link data-roles="pharmacist,system_administrator" hidden aria-label="Pharmacy">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Pharmacy</span>
                </a>
                <p class="sidebar-group-title">Testing</p>
                <a class="side-link" href="testing-desk/index.php" data-module-link data-roles="testing_desk_clerk,system_administrator" hidden aria-label="Testing centre desk">
                    <span class="side-link-icon" aria-hidden="true">◷</span><span class="side-link-label">Testing centre desk</span>
                </a>
                <a class="side-link" href="laboratory/index.php" data-module-link data-roles="laboratory_technician,system_administrator" hidden aria-label="Laboratory">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Laboratory</span>
                </a>
                <a class="side-link" href="radiology/index.php" data-module-link data-roles="radiographer,system_administrator" hidden aria-label="Radiology">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Radiology</span>
                </a>
                <a class="side-link" href="cardiac/index.php" data-module-link data-roles="cardiac_technician,system_administrator" hidden aria-label="Cardiac">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Cardiac</span>
                </a>
                <p class="sidebar-group-title">Operations</p>
                <a class="side-link" href="billing/index.php" data-module-link data-roles="cashier,system_administrator" hidden aria-label="Billing">
                    <span class="side-link-icon" aria-hidden="true">$</span><span class="side-link-label">Billing</span>
                </a>
                <a class="side-link" href="medical-aid/index.php" data-module-link data-roles="medical_aid_officer,cashier,receptionist,system_administrator" hidden aria-label="Medical aid">
                    <span class="side-link-icon" aria-hidden="true">＋</span><span class="side-link-label">Medical aid</span>
                </a>
                <p class="sidebar-group-title">Administration</p>
                <a class="side-link" href="admin/dashboard.php" data-module-link data-roles="system_administrator" hidden aria-label="Administration">
                    <span class="side-link-icon" aria-hidden="true">⚙</span><span class="side-link-label">Administration</span>
                </a>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-help">
                    <span class="help-icon" aria-hidden="true">i</span>
                    <div><strong>CareBridge workspace</strong><small>Use the tools available for your staff role.</small></div>
                </div>
                <span class="sidebar-version">Academic prototype</span>
            </div>
        </aside>
        <main class="dashboard-main">
            <header class="topbar">
                <div class="topbar-title">
                    <span class="mobile-brand-mark" aria-hidden="true">+</span>
                    <nav class="staff-breadcrumbs" aria-label="Breadcrumb">
                        <span aria-current="page">Staff workspace</span>
                    </nav>
                </div>
                <div class="topbar-actions">
                    <span class="user-avatar" id="user-avatar" aria-hidden="true">—</span>
                    <div class="user-summary">
                        <strong id="header-user-name">Staff member</strong>
                        <span class="role-badge" id="header-user-role">Checking session</span>
                    </div>
                    <button class="button button-outline button-logout" id="logout-button" type="button">Sign out</button>
                </div>
            </header>
            <section class="dashboard-content" aria-labelledby="welcome-heading">
                <div class="welcome-row">
                    <div>
                        <p class="eyebrow">HOSPITAL OPERATIONS</p>
                        <h1 id="welcome-heading">Welcome, <span id="welcome-name">there</span></h1>
                        <p class="dashboard-subtitle" id="dashboard-subtitle">Your role-specific operations summary.</p>
                    </div>
                    <div class="date-pill"><span class="date-dot" aria-hidden="true"></span> Staff portal</div>
                </div>
                <div class="notice" id="dashboard-message" role="status" aria-live="polite" hidden></div>
                <div class="section-heading">
                    <div>
                        <h2 id="summary-heading">Today's overview</h2>
                        <p id="summary-description">Current figures from your department work queues.</p>
                    </div>
                    <span class="demo-badge">ACADEMIC PROTOTYPE</span>
                </div>
                <div class="stat-grid" data-dashboard-summary aria-label="Role-specific summary" aria-busy="true">
                    <article class="stat-card" aria-hidden="true"><div class="loading-skeleton"></div><p><span class="loading-skeleton"></span></p><strong><span class="loading-skeleton"></span></strong><span class="loading-skeleton"></span></article>
                    <article class="stat-card" aria-hidden="true"><div class="loading-skeleton"></div><p><span class="loading-skeleton"></span></p><strong><span class="loading-skeleton"></span></strong><span class="loading-skeleton"></span></article>
                    <article class="stat-card" aria-hidden="true"><div class="loading-skeleton"></div><p><span class="loading-skeleton"></span></p><strong><span class="loading-skeleton"></span></strong><span class="loading-skeleton"></span></article>
                    <article class="stat-card" aria-hidden="true"><div class="loading-skeleton"></div><p><span class="loading-skeleton"></span></p><strong><span class="loading-skeleton"></span></strong><span class="loading-skeleton"></span></article>
                </div>
                <nav class="dashboard-module-links" data-admin-module-links hidden aria-label="Hospital modules">
                    <a class="dashboard-module-link" href="admin/dashboard.php">Administration</a>
                    <a class="dashboard-module-link" href="reception/index.php">Reception</a>
                    <a class="dashboard-module-link" href="emergency/index.php">Emergency</a>
                    <a class="dashboard-module-link" href="nursing/index.php">Nursing</a>
                    <a class="dashboard-module-link" href="doctor/index.php">General doctor</a>
                    <a class="dashboard-module-link" href="specialists/index.php">Specialists</a>
                    <a class="dashboard-module-link" href="testing-desk/index.php">Testing centre desk</a>
                    <a class="dashboard-module-link" href="laboratory/index.php">Laboratory</a>
                    <a class="dashboard-module-link" href="radiology/index.php">Radiology</a>
                    <a class="dashboard-module-link" href="cardiac/index.php">Cardiac</a>
                    <a class="dashboard-module-link" href="therapy/index.php">Therapy</a>
                    <a class="dashboard-module-link" href="pharmacy/index.php">Pharmacy</a>
                    <a class="dashboard-module-link" href="billing/index.php">Billing</a>
                    <a class="dashboard-module-link" href="medical-aid/index.php">Medical aid</a>
                </nav>
                <section class="activity-card" aria-labelledby="focus-heading">
                    <div class="activity-heading">
                        <div><h2 id="focus-heading">Today's focus</h2><p>Queue status for your current role</p></div>
                        <span class="activity-live"><i aria-hidden="true"></i> Live data</span>
                    </div>
                    <div class="empty-activity" data-dashboard-focus role="status" aria-live="polite">
                        <span class="empty-icon" aria-hidden="true">◷</span>
                        <strong>Loading your dashboard totals…</strong>
                        <p>If the server takes too long, a retry option will appear.</p>
                    </div>
                </section>
            </section>
        </main>
    </div>
</body>
</html>
