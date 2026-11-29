<?php

declare(strict_types=1);

$topbarBasePath = (string) ($basePath ?? '');
$topbarTitle = (string) ($workspaceTitle ?? 'Staff workspace');
$topbarModuleLabel = (string) ($workspaceModuleLabel ?? '');
$topbarModuleHref = (string) ($workspaceModuleHref ?? '');
$topbarRole = str_replace('_', ' ', (string) ($staff['role_name'] ?? 'staff'));
$topbarInitialMatch = [];
preg_match('/^./us', (string) ($staff['display_name'] ?? ''), $topbarInitialMatch);
$topbarInitial = $topbarInitialMatch[0] ?? 'S';
$topbarLogoutAttribute = (string) ($workspaceLogoutAttribute ?? 'data-sign-out');
$topbarExtraActions = $workspaceTopbarActions ?? [];
$escapeTopbar = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<header class="topbar">
    <div class="topbar-title">
        <span class="mobile-brand-mark" aria-hidden="true">+</span>
        <nav class="staff-breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= $escapeTopbar($topbarBasePath . '/frontend/dashboard.php') ?>">Staff workspace</a>
            <?php if ($topbarModuleLabel !== '' && $topbarModuleHref !== ''
                && $topbarModuleLabel !== $topbarTitle): ?>
                <span aria-hidden="true">/</span>
                <a href="<?= $escapeTopbar($topbarModuleHref) ?>"><?= $escapeTopbar($topbarModuleLabel) ?></a>
            <?php endif; ?>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= $escapeTopbar($topbarTitle) ?></span>
        </nav>
    </div>
    <div class="topbar-actions">
        <?php foreach ($topbarExtraActions as $action): ?>
            <?php if (($action['kind'] ?? '') === 'print'): ?>
                <button class="button button-outline button-small" type="button" data-print>
                    <?= $escapeTopbar($action['label'] ?? 'Print') ?>
                </button>
            <?php elseif (($action['kind'] ?? '') === 'print80'): ?>
                <button class="button button-outline button-small"
                        type="button"
                        data-print-scope="receipt"
                        data-print-size="80mm">
                    <?= $escapeTopbar($action['label'] ?? 'Print 80mm receipt') ?>
                </button>
            <?php elseif (($action['kind'] ?? '') === 'link' && isset($action['href'])): ?>
                <a class="button button-outline button-small"
                   href="<?= $escapeTopbar($action['href']) ?>">
                    <?= $escapeTopbar($action['label'] ?? 'Back') ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
        <span class="user-avatar" aria-hidden="true"><?= $escapeTopbar($topbarInitial) ?></span>
        <div class="user-summary">
            <strong><?= $escapeTopbar($staff['display_name'] ?? 'Staff member') ?></strong>
            <span class="role-badge"><?= $escapeTopbar($topbarRole) ?></span>
        </div>
        <button class="button button-outline button-logout"
                type="button"
                <?= $topbarLogoutAttribute ?>>Sign out</button>
    </div>
</header>
