<?php

declare(strict_types=1);

$workspaceSidebar = $workspaceSidebar ?? [];
$roleName = (string) ($staff['role_name'] ?? '');
$basePath = (string) ($basePath ?? '');
$frontendPath = $basePath . '/frontend';
$activeModule = (string) ($workspaceSidebar['module'] ?? '');
$activePage = (string) ($workspaceSidebar['active_page'] ?? '');
$compactWorkspaceNavigation = $roleName === 'system_administrator';
$allRoles = [
    'system_administrator',
    'receptionist',
    'cashier',
    'emergency_doctor',
    'emergency_nurse',
    'nurse',
    'general_doctor',
    'resident_specialist',
    'locum_specialist',
    'testing_desk_clerk',
    'laboratory_technician',
    'radiographer',
    'cardiac_technician',
    'therapist',
    'pharmacist',
    'medical_aid_officer',
];
$navigationGroups = [
    [
        'label' => 'Workspace',
        'links' => [
            [
                'module' => 'dashboard',
                'href' => $frontendPath . '/dashboard.php',
                'label' => 'Overview',
                'icon' => '⌂',
                'roles' => $allRoles,
            ],
            [
                'module' => 'visit-status',
                'href' => $frontendPath . '/visit-status.php',
                'label' => 'Visit status tracker',
                'icon' => '◷',
                'roles' => [
                    'system_administrator',
                    'emergency_doctor',
                    'emergency_nurse',
                    'nurse',
                    'general_doctor',
                    'resident_specialist',
                    'locum_specialist',
                    'testing_desk_clerk',
                    'laboratory_technician',
                    'radiographer',
                    'cardiac_technician',
                    'therapist',
                    'pharmacist',
                ],
            ],
        ],
    ],
    [
        'label' => 'Patient care',
        'links' => [
            [
                'module' => 'reception',
                'href' => $frontendPath . '/reception/index.php',
                'label' => 'Reception',
                'icon' => '⌕',
                'roles' => ['receptionist', 'system_administrator'],
            ],
            [
                'module' => 'emergency',
                'href' => $frontendPath . '/emergency/index.php',
                'label' => 'Emergency',
                'icon' => '＋',
                'roles' => ['emergency_doctor', 'emergency_nurse', 'system_administrator'],
            ],
            [
                'module' => 'nursing',
                'href' => $frontendPath . '/nursing/index.php',
                'label' => 'Nursing',
                'icon' => '＋',
                'roles' => ['nurse', 'system_administrator'],
            ],
            [
                'module' => 'doctor',
                'href' => $frontendPath . '/doctor/index.php',
                'label' => 'General doctor',
                'icon' => '＋',
                'roles' => ['general_doctor', 'system_administrator'],
            ],
            [
                'module' => 'specialists',
                'href' => $frontendPath . '/specialists/index.php',
                'label' => 'Specialists',
                'icon' => '＋',
                'roles' => ['resident_specialist', 'locum_specialist', 'system_administrator'],
            ],
            [
                'module' => 'therapy',
                'href' => $frontendPath . '/therapy/index.php',
                'label' => 'Therapy',
                'icon' => '＋',
                'roles' => ['therapist', 'system_administrator'],
            ],
            [
                'module' => 'pharmacy',
                'href' => $frontendPath . '/pharmacy/index.php',
                'label' => 'Pharmacy',
                'icon' => '＋',
                'roles' => ['pharmacist', 'system_administrator'],
            ],
        ],
    ],
    [
        'label' => 'Testing',
        'links' => [
            [
                'module' => 'testing_desk',
                'href' => $frontendPath . '/testing-desk/index.php',
                'label' => 'Testing centre desk',
                'icon' => '◷',
                'roles' => ['testing_desk_clerk', 'system_administrator'],
            ],
            [
                'module' => 'laboratory',
                'href' => $frontendPath . '/laboratory/index.php',
                'label' => 'Laboratory',
                'icon' => '＋',
                'roles' => ['laboratory_technician', 'system_administrator'],
            ],
            [
                'module' => 'radiology',
                'href' => $frontendPath . '/radiology/index.php',
                'label' => 'Radiology',
                'icon' => '＋',
                'roles' => ['radiographer', 'system_administrator'],
            ],
            [
                'module' => 'cardiac',
                'href' => $frontendPath . '/cardiac/index.php',
                'label' => 'Cardiac',
                'icon' => '＋',
                'roles' => ['cardiac_technician', 'system_administrator'],
            ],
        ],
    ],
    [
        'label' => 'Operations',
        'links' => [
            [
                'module' => 'billing',
                'href' => $frontendPath . '/billing/index.php',
                'label' => 'Billing',
                'icon' => '$',
                'roles' => ['cashier', 'system_administrator'],
            ],
            [
                'module' => 'medical_aid',
                'href' => $frontendPath . '/medical-aid/index.php',
                'label' => 'Medical aid',
                'icon' => '＋',
                'roles' => [
                    'medical_aid_officer',
                    'cashier',
                    'receptionist',
                    'system_administrator',
                ],
            ],
        ],
    ],
    [
        'label' => 'Administration',
        'links' => [
            [
                'module' => 'admin',
                'href' => $frontendPath . '/admin/dashboard.php',
                'label' => 'Administration',
                'icon' => '⚙',
                'roles' => ['system_administrator'],
            ],
            [
                'module' => 'admin',
                'page' => 'fees-import',
                'href' => $frontendPath . '/admin/fees-import.php',
                'label' => 'Fee import',
                'icon' => '⇧',
                'roles' => ['system_administrator'],
            ],
        ],
    ],
];
$workspaceSidebarLinks = $workspaceSidebar['links'] ?? [];
$workspaceCaption = (string) ($workspaceSidebar['caption'] ?? 'CAREBRIDGE');
$workspaceAriaLabel = (string) ($workspaceSidebar['aria_label'] ?? 'Staff navigation');
$workspaceHelpTitle = (string) ($workspaceSidebar['help_title'] ?? 'CareBridge workspace');
$workspaceHelpText = (string) ($workspaceSidebar['help_text']
    ?? 'Use the links available for your staff role.');
$escapeSidebar = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<aside class="sidebar admin-sidebar carebridge-sidebar<?= $compactWorkspaceNavigation ? ' carebridge-sidebar--compact' : '' ?>" id="staff-sidebar">
    <a class="brand-lockup sidebar-brand" href="<?= $escapeSidebar($frontendPath . '/dashboard.php') ?>">
        <span class="brand-mark" aria-hidden="true">+</span>
        <span>Care<span class="brand-light">Bridge</span></span>
    </a>
    <p class="sidebar-caption"><?= $escapeSidebar($workspaceCaption) ?></p>
    <nav class="side-nav" aria-label="<?= $escapeSidebar($workspaceAriaLabel) ?>">
        <?php foreach ($navigationGroups as $group): ?>
            <?php
            $visibleLinks = array_values(array_filter(
                $group['links'],
                static function (array $link) use (
                    $roleName,
                    $compactWorkspaceNavigation,
                    $activeModule
                ): bool {
                    if (!in_array($roleName, $link['roles'], true)) {
                        return false;
                    }
                    return !$compactWorkspaceNavigation
                        || in_array($link['module'], ['dashboard', $activeModule], true);
                }
            ));
            ?>
            <?php if ($visibleLinks !== []): ?>
                <?php if (!$compactWorkspaceNavigation): ?>
                    <p class="sidebar-group-title"><?= $escapeSidebar($group['label']) ?></p>
                <?php endif; ?>
                <?php foreach ($visibleLinks as $link): ?>
                    <?php
                    $isActive = ($activeModule === $link['module']
                            && !empty($workspaceSidebar['global_active']))
                        || (isset($link['page']) && $activePage === $link['page']);
                    ?>
                    <a class="side-link<?= $isActive ? ' active' : '' ?>"
                       href="<?= $escapeSidebar($link['href']) ?>"
                       aria-label="<?= $escapeSidebar($link['label']) ?>"
                       <?= $isActive ? 'aria-current="page"' : '' ?>>
                        <span class="side-link-icon" aria-hidden="true"><?= $escapeSidebar($link['icon']) ?></span>
                        <span class="side-link-label"><?= $escapeSidebar($link['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($workspaceSidebarLinks !== []): ?>
            <p class="sidebar-group-title"><?= $escapeSidebar($workspaceSidebar['group_label'] ?? 'This department') ?></p>
            <?php foreach ($workspaceSidebarLinks as $link): ?>
                <?php
                $linkRoles = $link['roles'] ?? $allRoles;
                if (!in_array($roleName, $linkRoles, true)) {
                    continue;
                }
                $isActive = isset($link['page']) && $activePage === $link['page'];
                ?>
                <a class="side-link<?= $isActive ? ' active' : '' ?>"
                   href="<?= $escapeSidebar($link['href']) ?>"
                   aria-label="<?= $escapeSidebar($link['label']) ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <span class="side-link-icon" aria-hidden="true"><?= $escapeSidebar($link['icon'] ?? '•') ?></span>
                    <span class="side-link-label"><?= $escapeSidebar($link['label']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-help">
            <span class="help-icon" aria-hidden="true">i</span>
            <div>
                <strong><?= $escapeSidebar($workspaceHelpTitle) ?></strong>
                <small><?= $escapeSidebar($workspaceHelpText) ?></small>
            </div>
        </div>
        <span class="sidebar-version">CareBridge<br>Academic prototype</span>
    </div>
</aside>
