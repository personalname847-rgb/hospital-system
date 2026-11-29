<?php

declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/medical_aid_page.php';
$context = requireMedicalAidPage();
$staff = $context['user'];
$basePath = $context['base_path'];
$activePage = $activePage ?? 'dashboard';
$pages = [
    'dashboard' => ['Medical Aid', 'Coverage and claims overview', 'Track membership, claims and recorded insurer funds.'],
    'providers' => ['Providers and schemes', 'Manage insurers and schemes', 'Maintain provider contacts and the schemes linked to them.'],
    'members' => ['Members', 'Link coverage to existing patients', 'Register a principal member or dependant against an existing CareBridge patient.'],
    'member-details' => ['Member details', 'Membership and policy history', 'Review the current membership, verification history and changes.'],
    'verification' => ['Membership verification', 'Record a manual coverage check', 'Record what staff verified; no insurer API is contacted.'],
    'authorisations' => ['Authorisations', 'Track service authorisation requests', 'Record pending requests and manually entered insurer decisions.'],
    'claims' => ['Claims', 'Prepare claims from existing invoices', 'Select actual invoice services; no charges or patient records are duplicated.'],
    'claim-details' => ['Claim details', 'Claim history and response', 'Record claim submission references and insurer responses provided to staff.'],
    'pending' => ['Pending claims', 'Claims awaiting a response', 'Review draft, submitted and pending claims.'],
    'rejected' => ['Rejected claims', 'Rejected claims and reasons', 'Review rejection details and resubmit corrected claim information.'],
    'remittances' => ['Remittances', 'Record received insurer payments', 'Enter actual remittance references and amounts received.'],
    'reconciliation' => ['Reconciliation', 'Match remittances to approved claims', 'Allocations create approved medical-aid payment transactions on existing bills.'],
    'reports' => ['Reports', 'Claims and settlement summary', 'Review reported claim values and remittances recorded in CareBridge.'],
];
$page = $pages[$activePage] ?? $pages['dashboard'];
$workspaceTitle = $page[0];
$workspaceModuleLabel = 'Medical aid';
$workspaceModuleHref = $basePath . '/frontend/medical-aid/index.php';
$isManager = in_array($staff['role_name'], [
    'medical_aid_officer',
    'receptionist',
    'system_administrator',
], true);
$isBilling = in_array($staff['role_name'], [
    'medical_aid_officer',
    'cashier',
    'system_administrator',
], true);
$rolePages = [
    'cashier' => [
        'dashboard', 'providers', 'claims', 'claim-details', 'pending',
        'rejected', 'remittances', 'reconciliation', 'reports',
    ],
    'receptionist' => [
        'providers', 'members', 'member-details', 'verification', 'authorisations',
    ],
];
if (isset($rolePages[$staff['role_name']])
    && !in_array($activePage, $rolePages[$staff['role_name']], true)) {
    http_response_code(403);
    exit('Your role is not permitted to access this medical-aid page.');
}
$workspaceSidebar = [
    'caption' => 'MEDICAL AID',
    'aria_label' => 'Medical aid navigation',
    'module' => 'medical_aid',
    'active_page' => $activePage,
    'global_active' => $activePage === 'dashboard',
    'help_title' => 'Manual insurer records',
    'help_text' => 'Only record decisions and funds actually provided to staff.',
    'links' => [
        ['page' => 'providers', 'href' => $basePath . '/frontend/medical-aid/providers.php', 'label' => 'Providers and schemes', 'icon' => '＋'],
        ['page' => 'members', 'href' => $basePath . '/frontend/medical-aid/members.php', 'label' => 'Members', 'icon' => '＋'],
        ['page' => 'verification', 'href' => $basePath . '/frontend/medical-aid/verification.php', 'label' => 'Verification', 'icon' => '✓'],
        ['page' => 'authorisations', 'href' => $basePath . '/frontend/medical-aid/authorisations.php', 'label' => 'Authorisations', 'icon' => '◷'],
        ['page' => 'claims', 'href' => $basePath . '/frontend/medical-aid/claims.php', 'label' => 'Claims', 'icon' => '$'],
        ['page' => 'pending', 'href' => $basePath . '/frontend/medical-aid/pending.php', 'label' => 'Pending claims', 'icon' => '◷'],
        ['page' => 'rejected', 'href' => $basePath . '/frontend/medical-aid/rejected.php', 'label' => 'Rejected claims', 'icon' => '↻'],
        ['page' => 'remittances', 'href' => $basePath . '/frontend/medical-aid/remittances.php', 'label' => 'Remittances', 'icon' => '$'],
        ['page' => 'reconciliation', 'href' => $basePath . '/frontend/medical-aid/reconciliation.php', 'label' => 'Reconciliation', 'icon' => '✓'],
        ['page' => 'reports', 'href' => $basePath . '/frontend/medical-aid/reports.php', 'label' => 'Reports', 'icon' => '▤'],
    ],
];
if ($staff['role_name'] === 'cashier') {
    $workspaceSidebar['links'] = array_values(array_filter(
        $workspaceSidebar['links'],
        static function (array $link): bool {
            return in_array($link['page'], [
                'dashboard',
                'providers',
                'claims',
                'pending',
                'rejected',
                'remittances',
                'reconciliation',
                'reports',
            ], true);
        }
    ));
} elseif ($staff['role_name'] === 'receptionist') {
    $workspaceSidebar['links'] = array_values(array_filter(
        $workspaceSidebar['links'],
        static function (array $link): bool {
            return in_array($link['page'], [
                'providers',
                'members',
                'verification',
                'authorisations',
            ], true);
        }
    ));
}
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$initialMatch = [];
preg_match('/^./us', (string) $staff['display_name'], $initialMatch);
$initial = $initialMatch[0] ?? 'M';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8fa">
    <title><?= $escape($page[0]) ?> | CareBridge</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/medical-aid.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/staff-layout.css">
    <script src="../assets/js/layout.js" defer></script>
    <script src="../assets/js/offline-queue.js" defer></script>
    <script src="../assets/js/api.js" defer></script>
    <script src="../assets/js/medical-aid.js" defer></script>
    <script src="../assets/js/staff-sidebar.js" defer></script>
</head>
<body class="dashboard-page admin-page medical-aid-page"
      data-base-path="<?= $escape($basePath) ?>"
      data-page="<?= $escape($activePage) ?>"
      data-role="<?= $escape($staff['role_name']) ?>"
      data-record-id="<?= $escape($_GET['id'] ?? '') ?>"
      data-patient-id="<?= $escape($_GET['patient_id'] ?? '') ?>">
    <div class="dashboard-layout">
        <?php require __DIR__ . '/../includes/carebridge-sidebar.php'; ?>
        <main class="dashboard-main">
            <?php require __DIR__ . '/../includes/carebridge-topbar.php'; ?>
            <section class="dashboard-content admin-content medical-aid-content"
                     data-can-manage="<?= $isManager ? 'true' : 'false' ?>"
                     data-can-bill="<?= $isBilling ? 'true' : 'false' ?>">
                <div class="admin-welcome medical-aid-welcome">
                    <div><p class="eyebrow">CAREBRIDGE MEDICAL AID</p><h1><?= $escape($page[1]) ?></h1><p class="dashboard-subtitle"><?= $escape($page[2]) ?></p></div>
                    <span class="medical-aid-badge">MANUAL RECORDS</span>
                </div>
                <div class="admin-notice medical-aid-message" data-medical-aid-message
                     role="status" aria-live="polite" hidden></div>
                <div data-medical-aid-body aria-live="polite">
                    <?php if ($activePage === 'dashboard'): ?>
                        <div class="medical-aid-stats" data-dashboard-stats><div class="admin-panel">Loading overview…</div></div>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Workflow guidance</h2><p>Membership entry is not verification. Claim responses must come from actual insurer communications, and payments must follow an actual remittance.</p></div></div></section>
                    <?php elseif ($activePage === 'providers'): ?>
                        <section class="admin-panel medical-aid-panel" data-manager-only<?= $isManager ? '' : ' hidden' ?>>
                            <div class="admin-panel-heading"><div><h2>Register insurer</h2><p>Provider contact details only; no insurer integration is configured.</p></div></div>
                            <form class="medical-aid-form" data-form="provider">
                                <label class="medical-aid-field">Provider name <input name="provider_name" maxlength="150" required></label>
                                <label class="medical-aid-field">Contact person <input name="contact_person" maxlength="150"></label>
                                <label class="medical-aid-field">Email <input type="email" name="email" maxlength="150"></label>
                                <label class="medical-aid-field">Phone <input name="phone" maxlength="50"></label>
                                <label class="medical-aid-field medical-aid-wide">Address <input name="address" maxlength="255"></label>
                                <button class="button button-primary" type="submit">Save provider</button>
                            </form>
                        </section>
                        <section class="admin-panel medical-aid-panel" data-manager-only<?= $isManager ? '' : ' hidden' ?>>
                            <div class="admin-panel-heading"><div><h2>Register scheme</h2><p>Each scheme must be linked to a registered insurer.</p></div></div>
                            <form class="medical-aid-form" data-form="scheme">
                                <label class="medical-aid-field">Insurer <select name="provider_id" required data-provider-select></select></label>
                                <label class="medical-aid-field">Scheme name <input name="scheme_name" maxlength="150" required></label>
                                <button class="button button-primary" type="submit">Save scheme</button>
                            </form>
                        </section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Insurers</h2><p>Existing provider records and linked schemes.</p></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Provider</th><th>Contact</th><th>Phone / email</th><th>Schemes</th><th>Status</th><th>Actions</th></tr></thead><tbody data-provider-rows><tr><td colspan="6">Loading providers…</td></tr></tbody></table></div></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Schemes</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Scheme</th><th>Provider</th><th>Status</th><th>Actions</th></tr></thead><tbody data-scheme-rows><tr><td colspan="4">Loading schemes…</td></tr></tbody></table></div></section>
                        <dialog class="medical-aid-dialog" data-provider-dialog><form method="dialog" class="medical-aid-dialog-close"><button class="button button-outline" aria-label="Close">Close</button></form><div data-provider-dialog-body></div></dialog>
                    <?php elseif ($activePage === 'members'): ?>
                        <section class="admin-panel medical-aid-panel" data-manager-only<?= $isManager ? '' : ' hidden' ?>>
                            <div class="admin-panel-heading"><div><h2>Link coverage to a patient</h2><p>Enter an existing patient ID from Reception. This will not create or duplicate a patient record.</p></div></div>
                            <form class="medical-aid-form" data-form="member">
                                <label class="medical-aid-field">Existing patient ID <input name="patient_id" inputmode="numeric" required></label>
                                <label class="medical-aid-field">Scheme <select name="medical_aid_scheme_id" required data-scheme-select></select></label>
                                <label class="medical-aid-field">Membership number <input name="member_number" maxlength="100" required></label>
                                <label class="medical-aid-field">Policy number <input name="policy_number" maxlength="100"></label>
                                <label class="medical-aid-field">Member name <input name="member_name" maxlength="150" required></label>
                                <label class="medical-aid-field">Relationship <select name="relationship"><option value="principal">Principal</option><option value="spouse">Spouse</option><option value="child">Child</option><option value="dependent">Other dependant</option><option value="other">Other</option></select></label>
                                <label class="medical-aid-field">Principal membership ID <input name="principal_membership_id" inputmode="numeric"><small>Required for spouse, child or dependant; leave blank for principal.</small></label>
                                <label class="medical-aid-field">Expiry date <input name="expiry_date" type="date"></label>
                                <button class="button button-primary" type="submit">Register membership</button>
                            </form>
                        </section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading medical-aid-heading-row"><div><h2>Patient memberships</h2><p>Use a patient number, name or membership number to search.</p></div><input class="medical-aid-search" type="search" maxlength="100" placeholder="Search memberships" data-member-search></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Patient</th><th>Member</th><th>Scheme / insurer</th><th>Relationship</th><th>Expiry</th><th>Coverage status</th><th></th></tr></thead><tbody data-member-rows><tr><td colspan="7">Loading memberships…</td></tr></tbody></table></div></section>
                    <?php elseif ($activePage === 'member-details'): ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Policy information</h2></div></div><div data-member-details>Loading membership…</div></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Verification history</h2></div></div><div data-verification-history></div></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Membership change history</h2></div></div><div data-member-history></div></section>
                    <?php elseif ($activePage === 'verification'): ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Manual verification</h2><p>Record a check performed by staff. This does not contact the insurer.</p></div></div><form class="medical-aid-form" data-form="verification"><label class="medical-aid-field">Membership ID <input name="membership_id" inputmode="numeric" required></label><label class="medical-aid-field">Outcome <select name="status"><option value="verified">Verified manually</option><option value="rejected">Unable to verify</option></select></label><label class="medical-aid-field">Check/reference number <input name="reference_number" maxlength="150"></label><label class="medical-aid-field medical-aid-wide">Notes <textarea name="notes" maxlength="2000" rows="3"></textarea></label><button class="button button-primary" type="submit">Record verification</button></form></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Memberships</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Patient</th><th>Membership</th><th>Scheme</th><th>Status</th><th>Expiry</th><th></th></tr></thead><tbody data-verification-rows><tr><td colspan="6">Loading memberships…</td></tr></tbody></table></div></section>
                    <?php elseif ($activePage === 'authorisations'): ?>
                        <section class="admin-panel medical-aid-panel" data-manager-only<?= $isManager ? '' : ' hidden' ?>><div class="admin-panel-heading"><div><h2>Record request</h2><p>Enter an actual request sent by staff; it remains pending until a response is recorded.</p></div></div><form class="medical-aid-form" data-form="authorisation"><label class="medical-aid-field">Verified membership ID <input name="membership_id" inputmode="numeric" required></label><label class="medical-aid-field">Existing visit ID <input name="visit_id" inputmode="numeric" required></label><label class="medical-aid-field medical-aid-wide">Requested services <textarea name="requested_services" maxlength="4000" rows="3" required></textarea></label><label class="medical-aid-field medical-aid-wide">Notes <textarea name="notes" maxlength="2000" rows="2"></textarea></label><button class="button button-primary" type="submit">Record pending request</button></form></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Authorisations</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Patient / visit</th><th>Requested services</th><th>Status</th><th>Approved details / rejection</th><th>Decision</th></tr></thead><tbody data-authorisation-rows><tr><td colspan="5">Loading authorisations…</td></tr></tbody></table></div></section>
                    <?php elseif ($activePage === 'claims'): ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Unclaimed invoices</h2><p>Only existing invoices with active, manually verified memberships are listed.</p></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Invoice</th><th>Patient</th><th>Visit</th><th>Services</th><th>Invoice total</th><th></th></tr></thead><tbody data-invoice-rows><tr><td colspan="6">Loading invoices…</td></tr></tbody></table></div></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Claims</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Claim / invoice</th><th>Patient / member</th><th>Provider</th><th>Status</th><th>Claimed</th><th>Approved</th><th>Remitted</th></tr></thead><tbody data-claim-rows><tr><td colspan="7">Loading claims…</td></tr></tbody></table></div></section>
                        <dialog class="medical-aid-dialog" data-invoice-dialog><form method="dialog" class="medical-aid-dialog-close"><button class="button button-outline" aria-label="Close">Close</button></form><div data-invoice-detail></div></dialog>
                    <?php elseif ($activePage === 'claim-details'): ?>
                        <section class="admin-panel medical-aid-panel"><div data-claim-detail>Loading claim details…</div></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Claim status history</h2></div></div><div data-claim-history></div></section>
                    <?php elseif (in_array($activePage, ['pending', 'rejected'], true)): ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2><?= $activePage === 'pending' ? 'Pending claims' : 'Rejected claims' ?></h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Claim / invoice</th><th>Patient / member</th><th>Provider</th><th>Status</th><th>Claimed</th><th>Approved</th><th>Patient co-pay</th><th>Reason / feedback</th></tr></thead><tbody data-filtered-claim-rows><tr><td colspan="8">Loading claims…</td></tr></tbody></table></div></section>
                    <?php elseif ($activePage === 'remittances'): ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Record funds received</h2><p>Enter the actual payment reference and amount; do not record expected or simulated payments.</p></div></div><form class="medical-aid-form" data-form="remittance" data-confirm="Record this received remittance?"><label class="medical-aid-field">Insurer <select name="provider_id" required data-provider-select></select></label><label class="medical-aid-field">Payment reference <input name="payment_reference" maxlength="150" required></label><label class="medical-aid-field">Amount received <input name="amount" type="number" min="0.01" step="0.01" required></label><label class="medical-aid-field">Received at <input name="received_at" type="datetime-local" required></label><label class="medical-aid-field medical-aid-wide">Notes <textarea name="notes" maxlength="2000" rows="2"></textarea></label><button class="button button-primary" type="submit">Record remittance</button></form></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Recorded remittances</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Insurer / reference</th><th>Received</th><th>Amount</th><th>Allocated</th><th>Unallocated</th></tr></thead><tbody data-remittance-rows><tr><td colspan="5">Loading remittances…</td></tr></tbody></table></div></section>
                    <?php elseif ($activePage === 'reconciliation'): ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Allocate received remittance</h2><p>Each allocation creates a linked approved payment against the existing patient invoice.</p></div></div><form class="medical-aid-form" data-form="allocation" data-confirm="Allocate these received funds to the approved patient claim?"><label class="medical-aid-field">Remittance ID <input name="remittance_id" inputmode="numeric" required></label><label class="medical-aid-field">Approved claim ID <input name="claim_id" inputmode="numeric" required></label><label class="medical-aid-field">Amount to allocate <input name="amount" type="number" min="0.01" step="0.01" required></label><button class="button button-primary" type="submit">Allocate received funds</button></form></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Reconciliation status</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Remittance</th><th>Received</th><th>Amount</th><th>Allocated</th><th>Unallocated</th></tr></thead><tbody data-remittance-rows><tr><td colspan="5">Loading reconciliation…</td></tr></tbody></table></div></section>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Approved claims awaiting allocation</h2></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Claim</th><th>Patient</th><th>Approved</th><th>Already remitted</th><th>Status</th></tr></thead><tbody data-approved-claim-rows><tr><td colspan="5">Loading claims…</td></tr></tbody></table></div></section>
                    <?php else: ?>
                        <section class="admin-panel medical-aid-panel"><div class="admin-panel-heading"><div><h2>Claims by status</h2><p>Values reflect recorded claim responses and payments; they do not represent external verification.</p></div></div><div class="medical-aid-table-wrap"><table class="admin-table medical-aid-table"><thead><tr><th>Status</th><th>Claims</th><th>Claimed</th><th>Approved</th><th>Patient co-payments</th><th>Remitted</th></tr></thead><tbody data-report-rows><tr><td colspan="6">Loading report…</td></tr></tbody></table></div></section>
                    <?php endif; ?>
                </div>
                <p class="medical-aid-note">Academic prototype. Membership verification, authorisation decisions, claim submissions and responses are staff-entered records; no external insurer integration or automated coverage decision exists.</p>
            </section>
        </main>
    </div>
</body>
</html>
