<?php

declare(strict_types=1);

$workspaceSidebar = $workspaceSidebar ?? [
    'caption' => 'SPECIALIST CARE',
    'aria_label' => 'Specialist navigation',
    'help_title' => 'Shared patient record',
    'help_text' => 'Review the visit record before recording an outcome.',
    'links' => [
        ['page' => 'dashboard', 'href' => 'index.php', 'label' => 'Overview', 'icon' => '⌂'],
        ['page' => 'referrals', 'href' => 'referrals.php', 'label' => 'Incoming referrals', 'icon' => '＋'],
        ['page' => 'pending', 'href' => 'pending.php', 'label' => 'Awaiting acceptance', 'icon' => '◷'],
        ['page' => 'accepted', 'href' => 'accepted.php', 'label' => 'Accepted referrals', 'icon' => '✓'],
        ['page' => 'consultations', 'href' => 'consultations.php', 'label' => 'Consultations', 'icon' => '＋'],
        ['page' => 'diagnoses', 'href' => 'diagnoses.php', 'label' => 'Diagnoses', 'icon' => '＋'],
        ['page' => 'prescriptions', 'href' => 'prescriptions.php', 'label' => 'Prescriptions', 'icon' => '＋'],
        ['page' => 'outside-referrals', 'href' => 'outside-referrals.php', 'label' => 'Outside referrals', 'icon' => '↗'],
        ['page' => 'history', 'href' => 'history.php', 'label' => 'History', 'icon' => '◷'],
    ],
];
$isAdministrator = $staff['role_name'] === 'system_administrator';
$selectedSidebarPage = $workspaceSidebar['active_page'] ?? $activePage;
?>
<aside class="sidebar admin-sidebar carebridge-sidebar" id="specialist-sidebar">
    <a class="brand-lockup sidebar-brand" href="index.php">
        <span class="brand-mark" aria-hidden="true">+</span>
        <span>Care<span class="brand-light">Bridge</span></span>
    </a>
    <p class="sidebar-caption"><?= htmlspecialchars(
        $isAdministrator ? 'CAREBRIDGE WORKSPACE' : $workspaceSidebar['caption'],
        ENT_QUOTES,
        'UTF-8'
    ) ?></p>
    <nav class="side-nav" aria-label="<?= htmlspecialchars(
        $workspaceSidebar['aria_label'],
        ENT_QUOTES,
        'UTF-8'
    ) ?>">
        <a class="side-link" href="../dashboard.php"><span aria-hidden="true">⌂</span> Staff workspace</a>
        <?php if ($isAdministrator): ?>
            <a class="side-link" href="../admin/dashboard.php"><span aria-hidden="true">＋</span> Administration</a>
            <a class="side-link" href="../reception/index.php"><span aria-hidden="true">⌕</span> Reception desk</a>
            <a class="side-link" href="../nursing/index.php"><span aria-hidden="true">＋</span> Nursing</a>
            <a class="side-link" href="../doctor/index.php"><span aria-hidden="true">＋</span> General doctor</a>
            <a class="side-link" href="../testing-desk/index.php"><span aria-hidden="true">◷</span> Testing centre desk</a>
            <a class="side-link" href="../laboratory/index.php"><span aria-hidden="true">＋</span> Laboratory</a>
            <a class="side-link" href="../radiology/index.php"><span aria-hidden="true">＋</span> Radiology</a>
            <a class="side-link" href="../cardiac/index.php"><span aria-hidden="true">＋</span> Cardiac</a>
            <a class="side-link" href="../billing/index.php"><span aria-hidden="true">$</span> Cashier / Billing</a>
            <a class="side-link" href="../medical-aid/index.php"><span aria-hidden="true">＋</span> Medical aid</a>
            <a class="side-link" href="../therapy/index.php"><span aria-hidden="true">＋</span> Therapy</a>
        <?php endif; ?>
        <?php foreach ($workspaceSidebar['links'] as $link): ?>
            <a class="side-link<?= $selectedSidebarPage === $link['page'] ? ' active' : '' ?>"
               href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>"
               <?= $selectedSidebarPage === $link['page'] ? 'aria-current="page"' : '' ?>>
                <span aria-hidden="true"><?= htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                <?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-help">
            <span class="help-icon" aria-hidden="true">i</span>
            <div><strong><?= htmlspecialchars($workspaceSidebar['help_title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($workspaceSidebar['help_text'], ENT_QUOTES, 'UTF-8') ?></small></div>
        </div>
        <span class="sidebar-version">CareBridge<br>Academic prototype</span>
    </div>
</aside>
