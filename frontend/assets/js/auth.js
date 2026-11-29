'use strict';

(() => {
    const projectBase = new URL('../../../', document.currentScript.src).pathname;
    let csrfToken = '';

    async function request(route, options = {}) {
        return window.CareBridgeApi.request(route, options, csrfToken);
    }

    function showMessage(element, message, type = 'error') {
        if (!element) return;
        element.textContent = message;
        element.classList.toggle('error', type === 'error');
        element.classList.toggle('success', type === 'success');
        element.hidden = false;
        if (window.CareBridgeToast) window.CareBridgeToast.show(message, type);
    }

    function hideMessage(element) {
        if (!element) return;
        element.hidden = true;
        element.textContent = '';
        element.classList.remove('error', 'success');
    }

    function errorMessage(payload, fallback) {
        if (payload && payload.errors && typeof payload.errors === 'object') {
            const first = Object.values(payload.errors).find((value) => typeof value === 'string');
            if (first) return first;
        }
        return payload && typeof payload.message === 'string' ? payload.message : fallback;
    }

    async function loadCsrfToken() {
        const { response, payload } = await request('/api/auth/csrf');
        if (!response.ok || !payload.success || typeof payload.data.csrf_token !== 'string') {
            throw new Error(errorMessage(payload, 'Could not start a secure session.'));
        }
        csrfToken = payload.data.csrf_token;
    }

    async function currentSession() {
        const { response, payload } = await request('/api/auth/me');
        if (response.ok && payload.success) {
            csrfToken = payload.data.csrf_token;
            return payload.data.user;
        }
        if (response.status === 401) return null;
        throw new Error(errorMessage(payload, 'Could not check your session.'));
    }

    function setBusy(button, busy, label) {
        if (!button) return;
        button.disabled = busy;
        const text = button.querySelector('span:first-child');
        if (text) text.textContent = busy ? label : button.dataset.originalLabel;
    }

    function setupPasswordToggles() {
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordToggle);
                if (!input) return;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Hide' : 'Show';
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        });
    }

    async function initLogin() {
        const form = document.getElementById('login-form');
        const message = document.getElementById('login-message');
        const submit = document.getElementById('login-submit');
        submit.dataset.originalLabel = 'Sign in';
        const query = new URLSearchParams(window.location.search);
        if (query.get('message') === 'session-expired') {
            showMessage(message, 'Your session has ended. Please sign in again.');
        }

        try {
            const user = await currentSession();
            if (user) {
                const destination = dashboardForRole(user.role.name);
                window.location.replace(`${projectBase}${destination}`);
                return;
            }
            await loadCsrfToken();
        } catch (error) {
            showMessage(message, error.message);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            hideMessage(message);
            if (!form.reportValidity()) return;

            const data = new FormData(form);
            setBusy(submit, true, 'Signing in…');

            try {
                if (!csrfToken) await loadCsrfToken();
                const { response, payload } = await request('/api/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({
                        username: data.get('username'),
                        password: data.get('password'),
                    }),
                });

                if (!response.ok || !payload.success) {
                    if (response.status === 403) await loadCsrfToken();
                    throw new Error(errorMessage(payload, 'Sign in failed. Please try again.'));
                }

                csrfToken = payload.data.csrf_token;
                const destination = dashboardForRole(payload.data.user.role.name);
                window.location.replace(`${projectBase}${destination}`);
            } catch (error) {
                showMessage(message, error.message);
                setBusy(submit, false);
            }
        });
    }

    async function initSignup() {
        const form = document.getElementById('signup-form');
        const message = document.getElementById('signup-message');
        const roleSelect = document.getElementById('signup-role');
        const submit = document.getElementById('signup-submit');
        submit.dataset.originalLabel = 'Create staff account';

        let user;
        try {
            user = await currentSession();
        } catch (error) {
            showMessage(message, error.message);
            return;
        }

        if (!user) {
            window.location.replace(`${projectBase}auth/login.php`);
            return;
        }
        if (user.role.name !== 'system_administrator') {
            showMessage(message, 'Administrator access is required to create staff accounts.');
            window.setTimeout(() => window.location.replace(`${projectBase}frontend/dashboard.php`), 1600);
            return;
        }

        try {
            const { response, payload } = await request('/api/auth/roles');
            if (!response.ok || !payload.success) {
                if (response.status === 401) {
                    window.location.replace(`${projectBase}auth/login.php`);
                    return;
                }
                if (response.status === 403) {
                    window.location.replace(`${projectBase}frontend/dashboard.php`);
                    return;
                }
                throw new Error(errorMessage(payload, 'Could not load staff roles.'));
            }
            roleSelect.replaceChildren(new Option('Choose a staff role', ''));
            payload.data.roles.forEach((role) => {
                roleSelect.add(new Option(role.name.replaceAll('_', ' '), role.name));
            });
            roleSelect.disabled = false;
            submit.disabled = false;
        } catch (error) {
            showMessage(message, error.message);
            return;
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            hideMessage(message);
            if (!form.reportValidity()) return;

            const data = new FormData(form);
            if (data.get('password') !== data.get('confirm_password')) {
                showMessage(message, 'The passwords do not match.');
                document.getElementById('signup-confirm-password').focus();
                return;
            }

            setBusy(submit, true, 'Creating account…');
            try {
                const { response, payload } = await request('/api/auth/register', {
                    method: 'POST',
                    body: JSON.stringify({
                        display_name: data.get('display_name'),
                        username: data.get('username'),
                        password: data.get('password'),
                        confirm_password: data.get('confirm_password'),
                        role: data.get('role'),
                    }),
                });

                if (!response.ok || !payload.success) {
                    if (response.status === 403) {
                        const activeUser = await currentSession();
                        if (!activeUser) {
                            window.location.replace(`${projectBase}auth/login.php`);
                            return;
                        }
                    }
                    throw new Error(errorMessage(payload, 'Could not create the account.'));
                }

                form.reset();
                showMessage(message, 'Staff account created successfully.', 'success');
            } catch (error) {
                showMessage(message, error.message);
            } finally {
                setBusy(submit, false);
            }
        });
    }

    function initials(name) {
        return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase() || 'U';
    }

    function dashboardForRole(role) {
        if (role === 'system_administrator') return 'frontend/dashboard.php';
        if (role === 'receptionist') return 'frontend/reception/index.php';
        if (role === 'nurse') return 'frontend/nursing/index.php';
        if (role === 'general_doctor') return 'frontend/doctor/index.php';
        if (role === 'testing_desk_clerk') return 'frontend/testing-desk/index.php';
        if (role === 'laboratory_technician') return 'frontend/laboratory/index.php';
        if (role === 'radiographer') return 'frontend/radiology/index.php';
        if (role === 'cardiac_technician') return 'frontend/cardiac/index.php';
        if (role === 'cashier') return 'frontend/billing/index.php';
        if (role === 'medical_aid_officer') return 'frontend/medical-aid/index.php';
        if (role === 'resident_specialist' || role === 'locum_specialist') {
            return 'frontend/specialists/index.php';
        }
        if (role === 'therapist') return 'frontend/therapy/index.php';
        return 'frontend/dashboard.php';
    }

    async function dashboardData(route, options = {}) {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 7000);
        let result;
        try {
            result = await request(route, {
                ...options,
                signal: controller.signal,
            });
        } catch (error) {
            if (controller.signal.aborted) {
                throw new Error('Dashboard data took too long to load. Check the server connection and retry.');
            }
            throw error;
        } finally {
            window.clearTimeout(timeout);
        }

        const { response, payload } = result;
        if (!response.ok || !payload.success) {
            throw new Error(errorMessage(payload, 'Could not load your role summary.'));
        }
        return payload.data;
    }

    function countCard(label, value, detail) {
        return { label, value: String(value), detail };
    }

    function unavailableCard(label, detail, retry) {
        return { ...countCard(label, 'Unavailable', detail), retry };
    }

    function todayDate() {
        const today = new Date();
        return [
            today.getFullYear(),
            String(today.getMonth() + 1).padStart(2, '0'),
            String(today.getDate()).padStart(2, '0'),
        ].join('-');
    }

    function requiredCount(value) {
        if (value === null || value === '' || typeof value === 'boolean') {
            throw new Error('A dashboard count was not returned.');
        }
        const count = Number(value);
        if (!Number.isSafeInteger(count) || count < 0) {
            throw new Error('A dashboard count was not returned.');
        }
        return count;
    }

    function requiredStatCount(data, key) {
        if (!data || !data.stats || !Object.prototype.hasOwnProperty.call(data.stats, key)) {
            throw new Error('A dashboard count was not returned.');
        }
        return requiredCount(data.stats[key]);
    }

    function requiredStatAmount(data, key) {
        if (!data || !data.stats || !Object.prototype.hasOwnProperty.call(data.stats, key)) {
            throw new Error('A dashboard amount was not returned.');
        }
        const value = data.stats[key];
        if (value === null || value === '' || typeof value === 'boolean') {
            throw new Error('A dashboard amount was not returned.');
        }
        const amount = Number(value);
        if (!Number.isFinite(amount) || amount < 0) {
            throw new Error('A dashboard amount was not returned.');
        }
        return amount;
    }

    function adminDashboardCard(definition, results, loaders) {
        const failedSource = definition.sources.find(
            (source) => !results[source] || results[source].error
        );
        if (failedSource) {
            return unavailableCard(
                definition.label,
                'Dashboard data unavailable. Retry this card.',
                async () => {
                    const refreshed = { ...results };
                    for (const source of definition.sources) {
                        refreshed[source] = { data: await loaders[source]() };
                    }
                    return adminDashboardCard(definition, refreshed, loaders);
                }
            );
        }

        try {
            const data = {};
            definition.sources.forEach((source) => {
                data[source] = results[source].data;
            });
            const value = definition.value(data);
            if (value === null || value === undefined || value === '') {
                throw new Error('A dashboard value was not returned.');
            }
            return countCard(definition.label, value, definition.detail);
        } catch (error) {
            return unavailableCard(
                definition.label,
                'Dashboard data unavailable. Retry this card.',
                async () => {
                    const refreshed = { ...results };
                    for (const source of definition.sources) {
                        refreshed[source] = { data: await loaders[source]() };
                    }
                    return adminDashboardCard(definition, refreshed, loaders);
                }
            );
        }
    }

    async function adminRoleSummary() {
        const today = todayDate();
        const loaders = {
            staff: () => dashboardData('/api/admin/users'),
            reports: () => dashboardData('/api/admin/reports', {
                query: { from: today, to: today },
            }),
            reception: () => dashboardData('/api/reception/dashboard'),
            nursing: () => dashboardData('/api/nursing/dashboard'),
            billing: () => dashboardData('/api/billing/dashboard', {
                query: { from: today, to: today },
            }),
        };
        const definitions = [
            {
                label: 'Staff accounts',
                detail: 'Listed staff accounts; existing API caps the list at 200',
                sources: ['staff'],
                value: ({ staff }) => {
                    if (!Array.isArray(staff.users)) {
                        throw new Error('Staff account data was not returned.');
                    }
                    if (staff.users.length >= 200) {
                        throw new Error('The staff account list may be truncated.');
                    }
                    return staff.users.length;
                },
            },
            {
                label: 'Active patients today',
                detail: 'Distinct patients with a visit today',
                sources: ['reports'],
                value: ({ reports }) => {
                    if (!Array.isArray(reports.patients_per_day)) {
                        throw new Error('Patient report data was not returned.');
                    }
                    return reports.patients_per_day.reduce(
                        (total, row) => total + requiredCount(row.patient_count),
                        0
                    );
                },
            },
            {
                label: 'Registered visits',
                detail: 'Visits not yet through reception',
                sources: ['reception'],
                value: ({ reception }) => requiredCount(
                    requiredStatCount(reception, 'waiting_for_processing')
                        - requiredStatCount(reception, 'awaiting_ticket_payment')
                ),
            },
            {
                label: 'Awaiting ticket payment',
                detail: 'Visits at the initial payment point',
                sources: ['reception'],
                value: ({ reception }) => requiredStatCount(
                    reception,
                    'awaiting_ticket_payment'
                ),
            },
            {
                label: 'Awaiting nursing',
                detail: 'Visits transferred to nursing',
                sources: ['reception'],
                value: ({ reception }) => requiredStatCount(
                    reception,
                    'transferred_to_nursing'
                ),
            },
            {
                label: 'Awaiting tests',
                detail: 'Visits in the testing workflow',
                sources: ['nursing'],
                value: ({ nursing }) => requiredStatCount(nursing, 'awaiting_tests'),
            },
            {
                label: 'Awaiting doctor',
                detail: 'Visits ready for doctor review',
                sources: ['nursing'],
                value: ({ nursing }) => requiredStatCount(nursing, 'awaiting_doctor'),
            },
            {
                label: 'Awaiting payment',
                detail: 'Excludes initial ticket payments',
                sources: ['billing', 'reception'],
                value: ({ billing, reception }) => requiredCount(
                    requiredStatCount(billing, 'awaiting_payment_visits')
                        - requiredStatCount(reception, 'awaiting_ticket_payment')
                ),
            },
            {
                label: 'Outstanding bills',
                detail: 'Bills with a remaining balance',
                sources: ['billing'],
                value: ({ billing }) => requiredStatCount(billing, 'outstanding_bills'),
            },
            {
                label: 'Payments received today',
                detail: 'Approved payment total',
                sources: ['billing'],
                value: ({ billing }) => requiredStatAmount(
                    billing,
                    'payments_received'
                ).toFixed(2),
            },
        ];
        const results = {};
        await Promise.all(Object.entries(loaders).map(async ([source, load]) => {
            try {
                results[source] = { data: await load() };
            } catch (error) {
                results[source] = { error };
            }
        }));

        return {
            cards: definitions.map((definition) =>
                adminDashboardCard(definition, results, loaders)
            ),
            focus: 'Counts come from existing staff, visit and billing records. Low-stock counts are not shown because no stock threshold is configured.',
        };
    }

    async function roleSummary(role) {
        if (role === 'system_administrator') {
            return adminRoleSummary();
        }

        if (role === 'receptionist') {
            const data = await dashboardData('/api/reception/dashboard');
            const stats = data.stats || {};
            return {
                cards: [
                    countCard('Arrivals today', stats.todays_arrivals || 0, 'Visits registered today'),
                    countCard('Waiting for processing', stats.waiting_for_processing || 0, 'Registered or awaiting ticket payment'),
                    countCard('Awaiting ticket payment', stats.awaiting_ticket_payment || 0, 'Before nursing assessment'),
                    countCard('Transferred to nursing', stats.transferred_to_nursing || 0, 'Ticket payment confirmed'),
                ],
                focus: Number(stats.waiting_for_processing || 0) === 0
                    ? 'No patients waiting at reception.'
                    : `${stats.waiting_for_processing} patient(s) waiting for reception processing.`,
            };
        }

        if (role === 'nurse') {
            const data = await dashboardData('/api/nursing/dashboard');
            const stats = data.stats || {};
            return {
                cards: [
                    countCard('Awaiting assessment', stats.awaiting_assessment || 0, 'Eligible for nursing'),
                    countCard('Currently being assessed', stats.currently_assessing || 0, 'Assessment in progress'),
                    countCard('Urgent patients', stats.urgent_patients || 0, 'Emergency workflow'),
                    countCard('Awaiting doctor', stats.awaiting_doctor || 0, 'Ready for doctor review'),
                ],
                focus: Number(stats.awaiting_assessment || 0) === 0
                    ? 'No patients waiting for nursing assessment.'
                    : `${stats.awaiting_assessment} patient(s) waiting for nursing assessment.`,
            };
        }

        if (role === 'general_doctor') {
            const data = await dashboardData('/api/doctor/dashboard');
            const stats = data.stats || {};
            return {
                cards: [
                    countCard('Awaiting consultation', stats.awaiting_consultation || 0, 'Eligible doctor visits'),
                    countCard('Awaiting test results', stats.awaiting_test_results || 0, 'Testing workflow'),
                    countCard('Consultations today', stats.consultations_today || 0, 'General doctor records'),
                    countCard('Pending specialist referrals', stats.specialist_referrals || 0, 'Assigned referrals'),
                ],
                focus: Number(stats.awaiting_consultation || 0) === 0
                    ? 'No patients waiting for a doctor consultation.'
                    : `${stats.awaiting_consultation} patient(s) waiting for consultation.`,
            };
        }

        if (role === 'cashier') {
            const today = todayDate();
            const data = await dashboardData('/api/billing/dashboard', {
                query: { from: today, to: today },
            });
            const stats = data.stats || {};
            return {
                cards: [
                    countCard('Outstanding bills', stats.outstanding_bills || 0, 'Balance remains on the bill'),
                    countCard('Visits awaiting payment', stats.awaiting_payment_visits || 0, 'Payment point queue'),
                    countCard('Partially paid bills', stats.partially_paid_bills || 0, 'Balance still due'),
                    countCard('Payments received today', stats.payments_received || '0.00', 'Approved payments'),
                ],
                focus: Number(stats.awaiting_payment_visits || 0) === 0
                    ? 'No visits are currently waiting for payment.'
                    : `${stats.awaiting_payment_visits} visit(s) waiting for payment.`,
            };
        }

        if (role === 'resident_specialist' || role === 'locum_specialist') {
            const data = await dashboardData('/api/specialists/referrals', {
                query: { status: 'active' },
            });
            const referrals = data.referrals || [];
            const pending = referrals.filter((referral) => {
                const details = referral.details || {};
                const referralDetails = details.referral || {};
                return referralDetails.status === 'pending';
            }).length;
            const accepted = referrals.filter((referral) => {
                const details = referral.details || {};
                const referralDetails = details.referral || {};
                return referralDetails.status === 'accepted';
            }).length;
            return {
                cards: [
                    countCard('Assigned referrals', referrals.length, 'Active specialist referrals'),
                    countCard('Awaiting acceptance', pending, 'Assigned to your account'),
                    countCard('Accepted referrals', accepted, 'Active specialist care'),
                ],
                focus: referrals.length === 0
                    ? 'No specialist referrals are currently assigned to you.'
                    : `${pending} referral(s) awaiting acceptance; ${accepted} accepted.`,
            };
        }

        const testingRoutes = {
            testing_desk_clerk: '/api/testing-desk/orders',
            laboratory_technician: '/api/laboratory/orders',
            radiographer: '/api/radiology/orders',
            cardiac_technician: '/api/cardiac/orders',
        };
        if (testingRoutes[role]) {
            const data = await dashboardData(testingRoutes[role]);
            const orders = data.orders || [];
            const ordered = orders.filter((order) => order.status === 'ordered').length;
            const inProgress = orders.filter((order) => order.status === 'in_progress').length;
            const completed = orders.filter((order) => order.status === 'completed').length;
            return {
                cards: [
                    countCard('Awaiting routing / work', ordered, 'Orders not yet started'),
                    countCard('In progress', inProgress, 'Orders being processed'),
                    countCard('Completed', completed, 'Final results recorded'),
                ],
                focus: ordered + inProgress === 0
                    ? 'No test orders are waiting for action.'
                    : `${ordered + inProgress} test order(s) need attention.`,
            };
        }

        if (role === 'emergency_doctor' || role === 'emergency_nurse') {
            const data = await dashboardData('/api/emergency/queue');
            const visits = data.visits || [];
            return {
                cards: [
                    countCard('Emergency visits in progress', visits.length, 'Active emergency queue'),
                    countCard('Emergency doctors on shift', '—', 'Recorded on each emergency encounter'),
                    countCard('Emergency nurses on shift', '—', 'Recorded on each emergency encounter'),
                ],
                focus: visits.length === 0
                    ? 'No emergency patients are currently waiting.'
                    : `${visits.length} emergency visit(s) in progress.`,
            };
        }

        if (role === 'therapist') {
            const data = await dashboardData('/api/therapy/queue');
            const referrals = data.referrals || [];
            const active = referrals.filter((referral) =>
                ['referred', 'in_progress'].includes(referral.status)
            ).length;
            const completed = referrals.filter((referral) => referral.status === 'completed').length;
            return {
                cards: [
                    countCard('Active referrals', active, 'Referred or in progress'),
                    countCard('Completed referrals', completed, 'Preserved in visit history'),
                    countCard('Total referrals', referrals.length, 'Visible in your workspace'),
                ],
                focus: active === 0
                    ? 'No therapy referrals are waiting for action.'
                    : `${active} therapy referral(s) need attention.`,
            };
        }

        if (role === 'pharmacist') {
            const data = await dashboardData('/api/pharmacy/queue');
            const visits = data.visits || [];
            return {
                cards: [
                    countCard('Visits awaiting pharmacy', visits.length, 'Payment or dispensing action'),
                    countCard('Emergency visits', visits.filter((visit) => Number(visit.is_emergency) === 1).length, 'Deferred charges may apply'),
                    countCard('Medication-only visits', visits.filter((visit) => Number(visit.medication_collection_only) === 1).length, 'No ticket fee or nursing assessment'),
                ],
                focus: visits.length === 0
                    ? 'No visits are currently waiting at the pharmacy.'
                    : `${visits.length} visit(s) waiting at the pharmacy.`,
            };
        }

        if (role === 'medical_aid_officer') {
            const data = await dashboardData('/api/medical-aid/dashboard');
            const stats = data.statistics || {};
            return {
                cards: [
                    countCard('Active insurers', stats.active_providers || 0, 'Provider records'),
                    countCard('Verified memberships', stats.verified_members || 0, 'Current coverage records'),
                    countCard('Pending claims', stats.pending_claims || 0, 'Awaiting recorded response'),
                    countCard('Rejected claims', stats.rejected_claims || 0, 'Require review'),
                ],
                focus: Number(stats.pending_claims || 0) === 0
                    ? 'No medical-aid claims are awaiting a response.'
                    : `${stats.pending_claims} claim(s) are awaiting a response.`,
            };
        }

        return {
            cards: [countCard('Workspace', 'Ready', 'Use the tools available for your role')],
            focus: 'No role-specific summary is configured for this account.',
        };
    }

    function renderSummary(summary) {
        const grid = document.querySelector('[data-dashboard-summary]');
        const focus = document.querySelector('[data-dashboard-focus]');
        grid.replaceChildren();
        (summary.cards || []).forEach((card, index) => {
            const article = document.createElement('article');
            article.dataset.dashboardCard = String(index);
            renderSummaryCard(article, card);
            grid.appendChild(article);
        });
        grid.setAttribute('aria-busy', 'false');
        focus.replaceChildren();
        const icon = document.createElement('span');
        icon.className = 'empty-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = '◷';
        const message = document.createElement('strong');
        message.textContent = summary.focus || 'Your work queues are ready.';
        const context = document.createElement('p');
        context.textContent = 'Figures are read-only and come from existing department endpoints.';
        focus.append(icon, message, context);
    }

    function renderSummaryCard(article, card) {
        article.replaceChildren();
        article.className = 'stat-card';
        const label = document.createElement('p');
        label.textContent = card.label;
        const value = document.createElement('strong');
        value.textContent = String(card.value);
        const detail = document.createElement('span');
        detail.textContent = card.detail;
        article.append(label, value, detail);

        if (typeof card.retry !== 'function') return;

        article.classList.add('is-unavailable');
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'button button-outline dashboard-card-retry';
        retry.textContent = 'Retry';
        retry.addEventListener('click', async () => {
            retry.disabled = true;
            retry.textContent = 'Retrying…';
            try {
                renderSummaryCard(article, await card.retry());
            } catch (error) {
                retry.disabled = false;
                retry.textContent = 'Retry';
                detail.textContent = 'Still unavailable. Retry again.';
            }
        });
        article.appendChild(retry);
    }

    function unavailableRoleSummary(role) {
        const roleCardLabels = {
            receptionist: [
                'Arrivals today',
                'Waiting for processing',
                'Awaiting ticket payment',
                'Transferred to nursing',
            ],
            nurse: [
                'Awaiting assessment',
                'Currently being assessed',
                'Urgent patients',
                'Awaiting doctor',
            ],
            general_doctor: [
                'Awaiting consultation',
                'Awaiting test results',
                'Consultations today',
                'Pending specialist referrals',
            ],
            cashier: [
                'Outstanding bills',
                'Visits awaiting payment',
                'Partially paid bills',
                'Payments received today',
            ],
            resident_specialist: [
                'Assigned referrals',
                'Awaiting acceptance',
                'Accepted referrals',
            ],
            locum_specialist: [
                'Assigned referrals',
                'Awaiting acceptance',
                'Accepted referrals',
            ],
            testing_desk_clerk: [
                'Awaiting routing / work',
                'In progress',
                'Completed',
            ],
            laboratory_technician: [
                'Awaiting routing / work',
                'In progress',
                'Completed',
            ],
            radiographer: [
                'Awaiting routing / work',
                'In progress',
                'Completed',
            ],
            cardiac_technician: [
                'Awaiting routing / work',
                'In progress',
                'Completed',
            ],
            emergency_doctor: [
                'Emergency visits in progress',
                'Emergency doctors on shift',
                'Emergency nurses on shift',
            ],
            emergency_nurse: [
                'Emergency visits in progress',
                'Emergency doctors on shift',
                'Emergency nurses on shift',
            ],
            therapist: [
                'Active referrals',
                'Completed referrals',
                'Total referrals',
            ],
            pharmacist: [
                'Visits awaiting pharmacy',
                'Emergency visits',
                'Medication-only visits',
            ],
            medical_aid_officer: [
                'Active insurers',
                'Verified memberships',
                'Pending claims',
                'Rejected claims',
            ],
            system_administrator: [
                'Staff accounts',
                'Active patients today',
                'Registered visits',
                'Awaiting ticket payment',
                'Awaiting nursing',
                'Awaiting tests',
                'Awaiting doctor',
                'Awaiting payment',
                'Outstanding bills',
                'Payments received today',
            ],
        };
        const labels = roleCardLabels[role] || ['Workspace'];

        return {
            cards: labels.map((label, index) => unavailableCard(
                label,
                'Dashboard data unavailable. Retry this card.',
                async () => {
                    const refreshed = await roleSummary(role);
                    if (!refreshed.cards[index]) {
                        throw new Error('This dashboard card could not be refreshed.');
                    }
                    return refreshed.cards[index];
                }
            )),
            focus: 'Dashboard data is unavailable. Use Retry on an unavailable card.',
        };
    }

    let dashboardSummaryRequestId = 0;

    async function loadDashboardSummary(user) {
        const grid = document.querySelector('[data-dashboard-summary]');
        const requestId = ++dashboardSummaryRequestId;
        grid.setAttribute('aria-busy', 'true');
        const timeout = window.setTimeout(() => {
            if (dashboardSummaryRequestId !== requestId) return;
            dashboardSummaryRequestId += 1;
            renderSummary(unavailableRoleSummary(user.role.name));
        }, 8000);
        try {
            const summary = await roleSummary(user.role.name);
            if (dashboardSummaryRequestId !== requestId) return;
            renderSummary(summary);
        } catch (error) {
            if (dashboardSummaryRequestId !== requestId) return;
            renderSummary(unavailableRoleSummary(user.role.name));
            if (window.CareBridgeToast) {
                window.CareBridgeToast.show(
                    'Dashboard totals could not be loaded. Retry an unavailable card.',
                    'error'
                );
            }
        } finally {
            window.clearTimeout(timeout);
        }
    }

    async function initDashboard() {
        const message = document.getElementById('dashboard-message');
        let user;
        try {
            user = await currentSession();
            if (!user) {
                window.location.replace(`${projectBase}auth/login.php?message=session-expired`);
                return;
            }

            document.getElementById('welcome-name').textContent = user.display_name;
            document.getElementById('header-user-name').textContent = user.display_name;
            document.getElementById('header-user-role').textContent = user.role.name.replaceAll('_', ' ');
            document.getElementById('user-avatar').textContent = initials(user.display_name);
            document.body.dataset.role = user.role.name;
            const adminModuleLinks = document.querySelector('[data-admin-module-links]');
            if (adminModuleLinks) {
                adminModuleLinks.hidden = user.role.name !== 'system_administrator';
            }
            document.querySelectorAll('.admin-only').forEach((link) => {
                link.hidden = user.role.name !== 'system_administrator';
            });
            document.querySelectorAll('.reception-only').forEach((link) => {
                link.hidden = !['receptionist', 'system_administrator'].includes(user.role.name);
            });
            document.querySelectorAll('.medical-aid-only').forEach((link) => {
                link.hidden = ![
                    'medical_aid_officer',
                    'cashier',
                    'receptionist',
                    'system_administrator',
                ].includes(user.role.name);
            });
            document.querySelectorAll('.nursing-only').forEach((link) => {
                link.hidden = !['nurse', 'system_administrator'].includes(user.role.name);
            });
            document.querySelectorAll('.doctor-only').forEach((link) => {
                link.hidden = !['general_doctor', 'system_administrator'].includes(user.role.name);
            });
            document.querySelectorAll('[data-module-link]').forEach((link) => {
                const roles = (link.dataset.roles || '').split(',').filter(Boolean);
                link.hidden = !roles.includes(user.role.name);
            });
            document.querySelectorAll('.side-nav .sidebar-group-title').forEach((heading) => {
                let sibling = heading.nextElementSibling;
                let hasVisibleLink = false;
                while (sibling && !sibling.classList.contains('sidebar-group-title')) {
                    if (sibling.matches('.side-link') && !sibling.hidden) {
                        hasVisibleLink = true;
                    }
                    sibling = sibling.nextElementSibling;
                }
                heading.hidden = !hasVisibleLink;
            });
            document.getElementById('dashboard-subtitle').textContent =
                `${user.role.name.replaceAll('_', ' ')} workspace overview and live queue totals.`;
        } catch (error) {
            window.location.replace(`${projectBase}auth/login.php?message=session-expired`);
            return;
        }

        void loadDashboardSummary(user);
        document.getElementById('logout-button').addEventListener('click', async (event) => {
            const button = event.currentTarget;
            button.disabled = true;
            try {
                if (!csrfToken) {
                    const user = await currentSession();
                    if (!user) {
                        window.location.replace(`${projectBase}auth/login.php`);
                        return;
                    }
                }

                const { response, payload } = await request('/api/auth/logout', { method: 'POST' });
                if (!response.ok || !payload.success) {
                    throw new Error(errorMessage(payload, 'Could not sign out. Please try again.'));
                }
                window.location.replace(`${projectBase}auth/login.php`);
            } catch (error) {
                showMessage(message, error.message);
                button.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        setupPasswordToggles();
        const page = document.body.dataset.page;
        if (page === 'login') initLogin();
        if (page === 'signup') initSignup();
        if (page === 'dashboard') initDashboard();
    });
})();
