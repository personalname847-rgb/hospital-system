'use strict';

(() => {
    const body = document.body;
    const basePath = body.dataset.basePath || '';
    const message = document.querySelector('[data-medical-aid-message]');
    const content = document.querySelector('.medical-aid-content');
    const state = { csrfToken: '', providers: [], schemes: [], memberships: [] };

    async function request(route, options = {}) {
        const { response, payload } = await window.CareBridgeApi.request(
            route,
            options,
            state.csrfToken
        );
        if (response.status === 401) {
            window.location.replace(`${basePath}/auth/login.php?message=session-expired`);
            throw new Error('Your session expired. Sign in again.');
        }
        if (!response.ok || !payload.success) {
            const first = payload.errors && Object.values(payload.errors)
                .find((value) => typeof value === 'string');
            throw new Error(first || payload.message || 'The request could not be completed.');
        }
        return payload.data || {};
    }

    function showMessage(text, success = false, retry = null) {
        message.replaceChildren(document.createTextNode(text));
        message.classList.toggle('error', !success);
        message.classList.toggle('success', success);
        message.hidden = false;
        if (retry) {
            message.append(document.createTextNode(' '));
            const button = node('button', 'Retry', 'button button-outline button-small');
            button.type = 'button';
            button.addEventListener('click', retry);
            message.appendChild(button);
        }
        if (window.CareBridgeToast) {
            window.CareBridgeToast.show(text, success ? 'success' : 'error');
        }
        message.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    function showPendingLoadErrors(text, retry) {
        const bodyContent = document.querySelector('[data-medical-aid-body]');
        if (!bodyContent) return;
        bodyContent.querySelectorAll(
            'tbody, [data-dashboard-stats], [data-member-details], [data-claim-detail]'
        ).forEach((target) => {
            if (!/^Loading\b/i.test(target.textContent.trim())) return;
            const button = node('button', 'Retry', 'button button-outline button-small');
            button.type = 'button';
            button.addEventListener('click', retry);
            if (target.tagName === 'TBODY') {
                const firstCell = target.querySelector('td');
                const columns = firstCell ? firstCell.colSpan : 1;
                const row = node('tr');
                const errorCell = cell(row, text, { colSpan: columns });
                errorCell.append(document.createTextNode(' '), button);
                target.replaceChildren(row);
            } else {
                target.replaceChildren(node('p', text), button);
            }
        });
    }

    async function retryCurrentPage() {
        message.hidden = true;
        try {
            await initializePage();
        } catch (error) {
            showLoadError(error);
        }
    }

    function showLoadError(error) {
        const retry = () => retryCurrentPage();
        showMessage(error.message, false, retry);
        showPendingLoadErrors(error.message, retry);
    }

    function node(tag, value = '', className = '') {
        const result = document.createElement(tag);
        if (value !== null && value !== undefined) result.textContent = String(value);
        if (className) result.className = className;
        return result;
    }

    function cell(row, value, options = {}) {
        const td = node('td');
        if (options.node) td.appendChild(options.node);
        else td.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
        if (options.colSpan) td.colSpan = options.colSpan;
        row.appendChild(td);
        return td;
    }

    function replaceRows(selector, rows, columns, render) {
        const target = document.querySelector(selector);
        if (!target) return;
        target.replaceChildren();
        if (!rows.length) {
            const row = node('tr');
            cell(row, 'No records found.', { colSpan: columns, node: node('span', 'No records found.') });
            target.appendChild(row);
            return;
        }
        rows.forEach((item) => {
            const row = node('tr');
            render(row, item);
            target.appendChild(row);
        });
    }

    function actionLink(href, label) {
        const link = node('a', label, 'medical-aid-link');
        link.href = href;
        return link;
    }

    function detailsHref(page, id) {
        return `${page}?id=${encodeURIComponent(id)}`;
    }

    function setSelect(select, items, placeholder, idKey, labelFor) {
        if (!select) return;
        select.replaceChildren(new Option(placeholder, ''));
        items.forEach((item) => {
            select.add(new Option(labelFor(item), String(item[idKey])));
        });
    }

    function amount(value) {
        if (value === null || value === undefined) return '—';
        return String(value);
    }

    function statusBadge(value) {
        return node('span', String(value || 'unknown').replaceAll('_', ' '), 'medical-aid-status');
    }

    function formObject(form) {
        return Object.fromEntries(new FormData(form).entries());
    }

    async function submitForm(form, route, method, transform = (data) => data, successText = 'Saved.') {
        const button = form.querySelector('[type="submit"]');
        if (!form.reportValidity()) return;
        if (button) button.disabled = true;
        try {
            await request(route, {
                method,
                body: JSON.stringify(transform(formObject(form))),
            });
            form.reset();
            showMessage(successText, true);
            await initializePage();
        } catch (error) {
            showMessage(error.message);
        } finally {
            if (button) button.disabled = false;
        }
    }

    async function loadProviders() {
        const data = await request('/api/medical-aid/providers');
        state.providers = data.providers || [];
        document.querySelectorAll('[data-provider-select]').forEach((select) => {
            setSelect(
                select,
                state.providers.filter((provider) => Boolean(Number(provider.is_active))),
                'Choose an insurer',
                'provider_id',
                (provider) => provider.provider_name
            );
        });
        replaceRows('[data-provider-rows]', state.providers, 6, (row, provider) => {
            cell(row, provider.provider_name);
            cell(row, provider.contact_person);
            cell(row, [provider.phone, provider.email].filter(Boolean).join(' / '));
            cell(row, provider.scheme_count);
            cell(row, null, { node: statusBadge(Number(provider.is_active) ? 'active' : 'inactive') });
            if (content.dataset.canManage === 'true') {
                const edit = node('button', 'Edit', 'button button-outline button-small');
                edit.type = 'button';
                edit.addEventListener('click', () => openProviderEditor(provider));
                cell(row, null, { node: edit });
            } else {
                cell(row, 'View only');
            }
        });
    }

    async function loadSchemes() {
        const data = await request('/api/medical-aid/schemes');
        state.schemes = data.schemes || [];
        document.querySelectorAll('[data-scheme-select]').forEach((select) => {
            setSelect(
                select,
                state.schemes.filter((scheme) => Boolean(Number(scheme.is_active))),
                'Choose a scheme',
                'medical_aid_scheme_id',
                (scheme) => `${scheme.scheme_name} — ${scheme.provider_name || 'Provider not linked'}`
            );
        });
        replaceRows('[data-scheme-rows]', state.schemes, 4, (row, scheme) => {
            cell(row, scheme.scheme_name);
            cell(row, scheme.provider_name || 'Provider not linked');
            cell(row, null, { node: statusBadge(Number(scheme.is_active) ? 'active' : 'inactive') });
            if (content.dataset.canManage === 'true') {
                const toggle = node('button', Number(scheme.is_active) ? 'Deactivate' : 'Reactivate',
                    'button button-outline button-small');
                toggle.type = 'button';
                toggle.addEventListener('click', async () => {
                    try {
                        await request(`/api/medical-aid/schemes/${encodeURIComponent(scheme.medical_aid_scheme_id)}`, {
                            method: 'PATCH',
                            body: JSON.stringify({
                                scheme_name: scheme.scheme_name,
                                is_active: !Number(scheme.is_active),
                            }),
                        });
                        showMessage('Scheme status updated.', true);
                        await loadSchemes();
                    } catch (error) {
                        showMessage(error.message);
                    }
                });
                cell(row, null, { node: toggle });
            } else {
                cell(row, 'View only');
            }
        });
    }

    function openProviderEditor(provider) {
        const dialog = document.querySelector('[data-provider-dialog]');
        const target = dialog.querySelector('[data-provider-dialog-body]');
        target.replaceChildren(node('h2', `Edit ${provider.provider_name}`));
        const form = node('form', '', 'medical-aid-form');
        const fields = [
            ['provider_name', 'Provider name', provider.provider_name, true],
            ['contact_person', 'Contact person', provider.contact_person || '', false],
            ['email', 'Email', provider.email || '', false],
            ['phone', 'Phone', provider.phone || '', false],
            ['address', 'Address', provider.address || '', false],
        ];
        fields.forEach(([name, label, value, required]) => {
            const wrapper = node('label', label, 'medical-aid-field');
            const input = node('input');
            input.name = name;
            input.value = value;
            input.required = required;
            input.maxLength = name === 'address' ? 255 : (name === 'phone' ? 50 : 150);
            if (name === 'email') input.type = 'email';
            wrapper.appendChild(input);
            form.appendChild(wrapper);
        });
        const active = node('label', 'Provider active', 'medical-aid-field');
        const select = node('select');
        select.name = 'is_active';
        select.add(new Option('Active', '1', false, Boolean(Number(provider.is_active))));
        select.add(new Option('Inactive', '0', false, !Number(provider.is_active)));
        active.appendChild(select);
        form.appendChild(active);
        const save = node('button', 'Save provider', 'button button-primary');
        save.type = 'submit';
        form.appendChild(save);
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!form.reportValidity()) return;
            save.disabled = true;
            try {
                await request(`/api/medical-aid/providers/${encodeURIComponent(provider.provider_id)}`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        ...formObject(form),
                        is_active: form.elements.is_active.value === '1',
                    }),
                });
                dialog.close();
                showMessage('Provider details updated.', true);
                await loadProviders();
            } catch (error) {
                showMessage(error.message);
            } finally {
                save.disabled = false;
            }
        });
        target.appendChild(form);
        dialog.showModal();
    }

    async function loadDashboard() {
        const data = await request('/api/medical-aid/dashboard');
        const stats = data.statistics || {};
        const labels = [
            ['active_providers', 'Active insurers'],
            ['verified_members', 'Current verified memberships'],
            ['pending_claims', 'Pending claims'],
            ['rejected_claims', 'Rejected claims'],
            ['active_claim_amount', 'Open claim amount'],
            ['remittances_received', 'Remittances recorded'],
        ];
        const grid = document.querySelector('[data-dashboard-stats]');
        grid.replaceChildren();
        labels.forEach(([key, label]) => {
            const card = node('article', '', 'stat-card medical-aid-stat');
            card.append(node('p', label), node('strong', amount(stats[key])));
            grid.appendChild(card);
        });
    }

    async function loadMembers(search = '') {
        const patientId = body.dataset.patientId;
        const data = await request('/api/medical-aid/members', {
            query: {
                search,
                patient_id: /^[1-9][0-9]*$/.test(patientId) ? patientId : '',
            },
        });
        state.memberships = data.memberships || [];
        replaceRows('[data-member-rows]', state.memberships, 7, (row, member) => {
            cell(row, `${member.patient_name} (${member.patient_number})`);
            cell(row, `${member.member_name} / ${member.member_number}`);
            cell(row, `${member.scheme_name} / ${member.provider_name || 'Unlinked insurer'}`);
            cell(row, member.relationship);
            cell(row, member.expiry_date);
            cell(row, null, { node: statusBadge(member.coverage_status) });
            cell(row, null, {
                node: actionLink(detailsHref('member-details.php', member.membership_id), 'View'),
            });
        });
    }

    async function loadVerificationMembers() {
        const data = await request('/api/medical-aid/members');
        const memberships = data.memberships || [];
        replaceRows('[data-verification-rows]', memberships, 6, (row, member) => {
            cell(row, `${member.patient_name} (${member.patient_number})`);
            cell(row, `${member.member_number} / ${member.member_name}`);
            cell(row, member.scheme_name);
            cell(row, null, { node: statusBadge(member.coverage_status) });
            cell(row, member.expiry_date);
            const select = node('button', 'Select', 'button button-outline button-small');
            select.type = 'button';
            select.addEventListener('click', () => {
                document.querySelector('[data-form="verification"] [name="membership_id"]').value =
                    String(member.membership_id);
            });
            cell(row, null, { node: select });
        });
    }

    function renderDefinitionList(container, entries) {
        const dl = node('dl', '', 'medical-aid-details-grid');
        entries.forEach(([label, value]) => {
            const wrapper = node('div');
            wrapper.append(node('dt', label), node('dd', value || '—'));
            dl.appendChild(wrapper);
        });
        container.replaceChildren(dl);
    }

    async function loadMemberDetails() {
        const id = body.dataset.recordId;
        if (!/^[1-9][0-9]*$/.test(id)) throw new Error('Open this page with a membership ID.');
        const data = await request(`/api/medical-aid/members/${encodeURIComponent(id)}`);
        const member = data.membership;
        const details = document.querySelector('[data-member-details]');
        renderDefinitionList(details, [
            ['Patient', `${member.patient_name} (${member.patient_number})`],
            ['Scheme / insurer', `${member.scheme_name} / ${member.provider_name || 'Not linked'}`],
            ['Member name', member.member_name],
            ['Member number', member.member_number],
            ['Policy number', member.policy_number],
            ['Relationship', member.relationship],
            ['Expiry', member.expiry_date],
            ['Verification', member.verification_status],
            ['Active', Number(member.is_active) ? 'Yes' : 'No'],
        ]);
        if (content.dataset.canManage === 'true') {
            details.appendChild(buildMembershipEditForm(member));
        }
        renderHistory('[data-verification-history]', data.verifications || [], (item) => [
            item.status, item.method, item.reference_number, item.notes, item.verified_by, item.verified_at,
        ]);
        renderHistory('[data-member-history]', data.history || [], (item) => [
            `Prior member: ${item.old_member_name} (${item.old_member_number})`,
            `Prior policy: ${item.old_policy_number || '—'}`,
            `Prior relationship/expiry: ${item.old_relationship} / ${item.old_expiry_date || '—'}`,
            `Active: ${Number(item.old_is_active) ? 'Yes' : 'No'}`,
            item.changed_by,
            item.changed_at,
        ]);
    }

    function buildMembershipEditForm(member) {
        const form = node('form', '', 'medical-aid-form medical-aid-edit-form');
        form.dataset.form = 'membership-edit';
        form.dataset.membershipId = String(member.membership_id);
        const definitions = [
            ['member_number', 'Member number', 'text', member.member_number],
            ['policy_number', 'Policy number', 'text', member.policy_number || ''],
            ['member_name', 'Member name', 'text', member.member_name],
            ['expiry_date', 'Expiry date', 'date', member.expiry_date || ''],
        ];
        definitions.forEach(([name, label, type, value]) => {
            const wrapper = node('label', label, 'medical-aid-field');
            const input = node('input');
            input.name = name;
            input.type = type;
            input.value = value;
            input.required = name !== 'policy_number' && name !== 'expiry_date';
            if (type !== 'date') input.maxLength = name === 'member_name' ? 150 : 100;
            wrapper.appendChild(input);
            form.appendChild(wrapper);
        });
        const relationship = node('label', 'Relationship', 'medical-aid-field');
        const select = node('select');
        select.name = 'relationship';
        ['principal', 'spouse', 'child', 'dependent', 'other'].forEach((value) => {
            select.add(new Option(value.replaceAll('_', ' '), value, false, value === member.relationship));
        });
        relationship.appendChild(select);
        form.appendChild(relationship);
        const principal = node('label', 'Principal membership ID (required for dependants)', 'medical-aid-field');
        const principalInput = node('input');
        principalInput.name = 'principal_membership_id';
        principalInput.inputMode = 'numeric';
        principalInput.value = member.principal_membership_id || '';
        principal.appendChild(principalInput);
        form.appendChild(principal);
        const active = node('label', 'Membership active', 'medical-aid-field');
        const activeSelect = node('select');
        activeSelect.name = 'is_active';
        activeSelect.add(new Option('Active', '1', false, Boolean(Number(member.is_active))));
        activeSelect.add(new Option('Inactive', '0', false, !Number(member.is_active)));
        active.appendChild(activeSelect);
        form.appendChild(active);
        const save = node('button', 'Save membership changes', 'button button-primary');
        save.type = 'submit';
        form.appendChild(save);
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            submitForm(
                form,
                `/api/medical-aid/members/${encodeURIComponent(member.membership_id)}`,
                'PATCH',
                (values) => ({
                    ...values,
                    is_active: values.is_active === '1',
                    principal_membership_id: values.principal_membership_id
                        ? Number(values.principal_membership_id)
                        : null,
                }),
                'Membership changes saved; manual verification is required again.'
            );
        });
        return form;
    }

    function renderHistory(selector, rows, values) {
        const container = document.querySelector(selector);
        container.replaceChildren();
        if (!rows.length) {
            container.appendChild(node('p', 'No history recorded.', 'medical-aid-empty'));
            return;
        }
        rows.forEach((item) => {
            const card = node('article', '', 'medical-aid-history-card');
            values(item).forEach((value) => card.appendChild(node('p', value || '—')));
            container.appendChild(card);
        });
    }

    async function loadAuthorisations() {
        const data = await request('/api/medical-aid/authorisations');
        replaceRows('[data-authorisation-rows]', data.authorisations || [], 5, (row, auth) => {
            cell(row, `${auth.patient_name} / visit #${auth.visit_id}`);
            cell(row, auth.requested_services);
            cell(row, null, { node: statusBadge(auth.status) });
            cell(row, auth.status === 'rejected'
                ? auth.rejection_reason
                : `${auth.approved_services || '—'}${auth.approved_limit ? ` (limit ${auth.approved_limit})` : ''}`);
            const action = auth.status === 'pending'
                ? buildAuthorisationDecisionForm(auth.authorisation_id)
                : node('span', auth.external_reference || 'Recorded');
            cell(row, null, { node: action });
        });
    }

    function buildAuthorisationDecisionForm(id) {
        const form = node('form', '', 'medical-aid-inline-form');
        form.dataset.form = 'authorisation-decision';
        form.dataset.id = String(id);
        const status = node('select');
        status.name = 'status';
        status.add(new Option('Approved', 'approved'));
        status.add(new Option('Rejected', 'rejected'));
        const reference = node('input');
        reference.name = 'external_reference';
        reference.placeholder = 'Provider reference';
        reference.maxLength = 150;
        const services = node('input');
        services.name = 'approved_services';
        services.placeholder = 'Approved services';
        services.maxLength = 4000;
        const limit = node('input');
        limit.name = 'approved_limit';
        limit.type = 'number';
        limit.min = '0.01';
        limit.step = '0.01';
        limit.placeholder = 'Limit';
        const reason = node('input');
        reason.name = 'rejection_reason';
        reason.placeholder = 'Rejection reason';
        reason.maxLength = 2000;
        const submit = node('button', 'Save decision', 'button button-primary button-small');
        submit.type = 'submit';
        form.append(status, reference, services, limit, reason, submit);
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const values = formObject(form);
            const required = values.status === 'approved'
                ? [values.external_reference, values.approved_services, values.approved_limit]
                : [values.rejection_reason];
            if (required.some((value) => !value)) {
                showMessage('Complete the fields required for the selected authorisation decision.');
                return;
            }
            submitForm(
                form,
                `/api/medical-aid/authorisations/${encodeURIComponent(id)}/decision`,
                'POST',
                (data) => ({
                    ...data,
                    approved_limit: data.approved_limit || null,
                    approved_services: data.approved_services || null,
                }),
                'Staff-entered authorisation decision recorded.'
            );
        });
        return form;
    }

    async function loadInvoices() {
        const data = await request('/api/medical-aid/invoices');
        replaceRows('[data-invoice-rows]', data.invoices || [], 6, (row, invoice) => {
            cell(row, `${invoice.bill_number} (#${invoice.bill_id})`);
            cell(row, `${invoice.patient_name} (${invoice.patient_number})`);
            cell(row, `#${invoice.visit_id}`);
            cell(row, invoice.service_count);
            cell(row, amount(invoice.invoice_amount));
            const open = node('button', 'Prepare claim', 'button button-primary button-small');
            open.type = 'button';
            open.addEventListener('click', () => openInvoice(invoice.bill_id));
            cell(row, null, { node: open });
        });
    }

    async function openInvoice(billId) {
        const dialog = document.querySelector('[data-invoice-dialog]');
        const target = dialog.querySelector('[data-invoice-detail]');
        if (window.CareBridgeUI) {
            window.CareBridgeUI.showLoading(target, 'Loading invoice services');
        }
        dialog.showModal();
        try {
            const data = await request(`/api/medical-aid/invoices/${encodeURIComponent(billId)}`);
            target.replaceChildren(
                node('h2', `Prepare claim for ${data.invoice.bill_number}`),
                node('p', `${data.invoice.patient_name} (${data.invoice.patient_number}) · Visit #${data.invoice.visit_id}`)
            );
            if (!data.memberships.length) {
                target.appendChild(node('p', 'No current verified membership is available.', 'medical-aid-empty'));
                return;
            }
            const form = node('form', '', 'medical-aid-form');
            form.dataset.form = 'claim-create';
            form.dataset.billId = String(billId);
            const membership = node('label', 'Verified membership', 'medical-aid-field medical-aid-wide');
            const select = node('select');
            select.name = 'membership_id';
            select.required = true;
            data.memberships.forEach((item) => {
                select.add(new Option(
                    `${item.member_name} / ${item.member_number} — ${item.scheme_name}`,
                    String(item.membership_id)
                ));
            });
            membership.appendChild(select);
            form.appendChild(membership);
            form.appendChild(node('p', 'Select only invoice charges the insurer will be asked to consider. Eligibility is not inferred.', 'medical-aid-hint'));
            const list = node('div', '', 'medical-aid-claim-items');
            data.items.forEach((item) => {
                const label = node('label', '', 'medical-aid-claim-item');
                const checkbox = node('input');
                checkbox.type = 'checkbox';
                checkbox.dataset.billItemId = String(item.bill_item_id);
                const desc = node('span', `${item.description} · ${item.charge_type} · invoice ${item.invoice_amount}`);
                const claimAmount = node('input');
                claimAmount.type = 'number';
                claimAmount.min = '0.01';
                claimAmount.max = String(item.invoice_amount);
                claimAmount.step = '0.01';
                claimAmount.value = String(item.invoice_amount);
                claimAmount.disabled = true;
                checkbox.addEventListener('change', () => {
                    claimAmount.disabled = !checkbox.checked;
                    claimAmount.required = checkbox.checked;
                });
                label.append(checkbox, desc, claimAmount);
                list.appendChild(label);
            });
            form.appendChild(list);
            const submit = node('button', 'Create draft claim', 'button button-primary');
            submit.type = 'submit';
            form.appendChild(submit);
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const selected = [];
                form.querySelectorAll('[data-bill-item-id]:checked').forEach((checkbox) => {
                    const input = checkbox.closest('label').querySelector('input[type="number"]');
                    selected.push({
                        bill_item_id: Number(checkbox.dataset.billItemId),
                        claimed_amount: input.value,
                    });
                });
                if (!selected.length) {
                    showMessage('Select at least one invoice service.');
                    return;
                }
                await submitForm(
                    form,
                    '/api/medical-aid/claims',
                    'POST',
                    (values) => ({
                        bill_id: Number(billId),
                        membership_id: Number(values.membership_id),
                        items: selected,
                    }),
                    'Draft claim created.'
                );
                if (!message.classList.contains('error')) {
                    dialog.close();
                    await loadInvoices();
                    await loadClaims();
                }
            });
            target.appendChild(form);
        } catch (error) {
            target.replaceChildren(node('p', error.message, 'medical-aid-error'));
        }
    }

    async function loadClaims() {
        const data = await request('/api/medical-aid/claims');
        renderClaims('[data-claim-rows]', data.claims || [], 7);
    }

    function renderClaims(selector, claims, columns) {
        replaceRows(selector, claims, columns, (row, claim) => {
            cell(row, null, {
                node: actionLink(detailsHref('claim-details.php', claim.claim_id), `${claim.bill_number} / #${claim.claim_id}`),
            });
            cell(row, `${claim.patient_name} / ${claim.member_number}`);
            cell(row, claim.provider_name);
            cell(row, null, { node: statusBadge(claim.status) });
            cell(row, amount(claim.claimed_amount));
            cell(row, amount(claim.approved_amount));
            if (columns > 6) cell(row, amount(claim.remitted_amount));
        });
    }

    async function loadClaimDetails() {
        const id = body.dataset.recordId;
        if (!/^[1-9][0-9]*$/.test(id)) throw new Error('Open this page with a claim ID.');
        const data = await request(`/api/medical-aid/claims/${encodeURIComponent(id)}`);
        const claim = data.claim;
        const detail = document.querySelector('[data-claim-detail]');
        const heading = node('div', '', 'medical-aid-claim-summary');
        heading.append(node('h2', `Claim #${claim.claim_id} · ${claim.bill_number}`));
        heading.append(node('p', `${claim.patient_name} (${claim.patient_number}) · visit #${claim.visit_id}`));
        heading.append(node('p', `${claim.provider_name || 'Provider not linked'} · member ${claim.member_number} · reference ${claim.submission_reference || 'not submitted'}`));
        heading.append(node('p', `Status: ${claim.status.replaceAll('_', ' ')} · claimed ${claim.claimed_amount} · approved ${claim.approved_amount} · patient co-payment ${claim.patient_copayment}`));
        if (claim.rejection_reason) heading.append(node('p', `Rejection reason: ${claim.rejection_reason}`));
        if (claim.insurer_feedback) heading.append(node('p', `Feedback: ${claim.insurer_feedback}`));
        detail.replaceChildren(heading, buildClaimItemsTable(data.items || []));
        if (content.dataset.canBill === 'true') {
            detail.appendChild(buildClaimActionForm(claim, data.items || []));
        }
        renderHistory('[data-claim-history]', data.history || [], (item) => [
            `${item.event_type}: ${item.old_status || '—'} → ${item.new_status || '—'}`,
            item.details,
            item.actor_name,
            item.created_at,
        ]);
    }

    function buildClaimItemsTable(items) {
        const wrap = node('div', '', 'medical-aid-table-wrap');
        const table = node('table', '', 'admin-table medical-aid-table');
        const head = node('thead');
        const header = node('tr');
        ['Service', 'Invoice amount', 'Claimed', 'Approved', 'Co-payment', 'Reason'].forEach((label) => {
            header.appendChild(node('th', label));
        });
        head.appendChild(header);
        const body = node('tbody');
        items.forEach((item) => {
            const row = node('tr');
            cell(row, `${item.description} (${item.charge_type})`);
            cell(row, item.invoice_amount);
            cell(row, item.claimed_amount);
            cell(row, item.approved_amount);
            cell(row, item.patient_copayment);
            cell(row, item.rejection_reason);
            body.appendChild(row);
        });
        table.append(head, body);
        wrap.appendChild(table);
        return wrap;
    }

    function buildClaimActionForm(claim, items) {
        const container = node('div', '', 'medical-aid-action-area');
        if (claim.status === 'draft' || claim.status === 'rejected' || claim.status === 'partially_approved') {
            const form = node('form', '', 'medical-aid-form');
            form.dataset.form = claim.status === 'draft' ? 'claim-submit' : 'claim-resubmit';
            const reference = node('label', 'Submission reference', 'medical-aid-field');
            const input = node('input');
            input.name = 'submission_reference';
            input.maxLength = 150;
            input.required = true;
            reference.appendChild(input);
            form.appendChild(reference);
            const submit = node('button',
                claim.status === 'draft' ? 'Record submission' : 'Record resubmission',
                'button button-primary'
            );
            submit.type = 'submit';
            if (claim.status !== 'draft') {
                const list = node('div', '', 'medical-aid-claim-items');
                items.forEach((item) => {
                    const wrapper = node(
                        'label',
                        `${item.description} · invoice ${item.invoice_amount}`,
                        'medical-aid-field'
                    );
                    const amountInput = node('input');
                    amountInput.type = 'number';
                    amountInput.name = `item-${item.bill_item_id}`;
                    amountInput.dataset.billItemId = String(item.bill_item_id);
                    amountInput.min = '0.01';
                    amountInput.max = String(item.invoice_amount);
                    amountInput.step = '0.01';
                    amountInput.value = String(item.claimed_amount);
                    amountInput.required = true;
                    wrapper.appendChild(amountInput);
                    list.appendChild(wrapper);
                });
                form.appendChild(node('p', 'Correct service amounts if needed. The service set remains tied to the original invoice.', 'medical-aid-hint'));
                form.appendChild(list);
            }
            form.appendChild(submit);
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const resubmit = form.dataset.form === 'claim-resubmit';
                submitForm(
                    form,
                    `/api/medical-aid/claims/${encodeURIComponent(claim.claim_id)}/${resubmit ? 'resubmit' : 'submit'}`,
                    'POST',
                    (values) => ({
                        submission_reference: values.submission_reference,
                        ...(resubmit ? {
                            items: [...form.querySelectorAll('[data-bill-item-id]')].map((input) => ({
                                bill_item_id: Number(input.dataset.billItemId),
                                claimed_amount: input.value,
                            })),
                        } : {}),
                    }),
                    'Staff-entered claim submission recorded.'
                );
            });
            container.appendChild(form);
        } else if (['submitted', 'pending'].includes(claim.status)) {
            const form = node('form', '', 'medical-aid-form');
            form.dataset.form = 'claim-response';
            const fields = [
                ['response_status', 'Response type', 'select', false],
                ['approved_amount', 'Insurer approved amount', 'number', true],
                ['patient_copayment', 'Patient co-payment', 'number', false],
                ['response_reference', 'Insurer response reference', 'text', false],
                ['insurer_feedback', 'Insurer feedback', 'text', false],
                ['rejection_reason', 'Rejection reason (required if approval is zero)', 'text', false],
            ];
            fields.forEach(([name, label, type, required]) => {
                const wrapper = node('label', label, 'medical-aid-field');
                const input = type === 'select' ? node('select') : node('input');
                input.type = type;
                input.name = name;
                input.required = required;
                if (type === 'select') {
                    input.add(new Option('Decision received', 'decision'));
                    input.add(new Option('Still pending', 'pending'));
                }
                if (type === 'number') {
                    input.min = '0';
                    input.step = '0.01';
                }
                if (type === 'text') input.maxLength = name === 'insurer_feedback' || name === 'rejection_reason' ? 4000 : 150;
                wrapper.appendChild(input);
                form.appendChild(wrapper);
            });
            const submit = node('button', 'Record insurer response', 'button button-primary');
            submit.type = 'submit';
            form.appendChild(submit);
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm(
                    form,
                    `/api/medical-aid/claims/${encodeURIComponent(claim.claim_id)}/response`,
                    'POST',
                    (values) => ({
                        ...values,
                        response_status: values.response_status,
                        patient_copayment: values.patient_copayment || '0',
                        insurer_feedback: values.insurer_feedback || '',
                        rejection_reason: values.rejection_reason || '',
                        response_reference: values.response_reference || '',
                    }),
                    'Staff-entered insurer response recorded.'
                );
            });
            container.appendChild(form);
        }
        return container;
    }

    async function loadFilteredClaims(status) {
        const data = await request('/api/medical-aid/claims', { query: { status } });
        const claims = data.claims || [];
        replaceRows('[data-filtered-claim-rows]', claims, 8, (row, claim) => {
            cell(row, null, {
                node: actionLink(detailsHref('claim-details.php', claim.claim_id), `${claim.bill_number} / #${claim.claim_id}`),
            });
            cell(row, `${claim.patient_name} / ${claim.member_number}`);
            cell(row, claim.provider_name);
            cell(row, null, { node: statusBadge(claim.status) });
            cell(row, amount(claim.claimed_amount));
            cell(row, amount(claim.approved_amount));
            cell(row, amount(claim.patient_copayment));
            cell(row, claim.rejection_reason || claim.insurer_feedback);
        });
    }

    async function loadRemittances() {
        const data = await request('/api/medical-aid/remittances');
        replaceRows('[data-remittance-rows]', data.remittances || [], 5, (row, remittance) => {
            const reference = `${remittance.provider_name} / ${remittance.payment_reference} (#${remittance.remittance_id})`;
            const select = node('button', reference, 'medical-aid-link');
            select.type = 'button';
            select.addEventListener('click', () => {
                const input = document.querySelector('[data-form="allocation"] [name="remittance_id"]');
                if (input) input.value = String(remittance.remittance_id);
            });
            cell(row, null, { node: select });
            cell(row, remittance.received_at);
            cell(row, amount(remittance.amount));
            cell(row, amount(remittance.allocated_amount));
            cell(row, amount(remittance.unallocated_amount));
        });
    }

    async function loadApprovedClaims() {
        const [approved, partial] = await Promise.all([
            request('/api/medical-aid/claims', { query: { status: 'approved' } }),
            request('/api/medical-aid/claims', { query: { status: 'partially_approved' } }),
        ]);
        const claims = [...(approved.claims || []), ...(partial.claims || [])]
            .filter((claim) => Number(claim.remitted_amount) < Number(claim.approved_amount));
        replaceRows('[data-approved-claim-rows]', claims, 5, (row, claim) => {
            const select = node('button', `#${claim.claim_id}`, 'medical-aid-link');
            select.type = 'button';
            select.addEventListener('click', () => {
                const input = document.querySelector('[data-form="allocation"] [name="claim_id"]');
                if (input) input.value = String(claim.claim_id);
            });
            cell(row, null, { node: select });
            cell(row, claim.patient_name);
            cell(row, amount(claim.approved_amount));
            cell(row, amount(claim.remitted_amount));
            cell(row, null, { node: statusBadge(claim.status) });
        });
    }

    async function loadReports() {
        const data = await request('/api/medical-aid/reports');
        replaceRows('[data-report-rows]', data.statuses || [], 6, (row, report) => {
            cell(row, null, { node: statusBadge(report.status) });
            cell(row, report.claim_count);
            cell(row, amount(report.claimed_amount));
            cell(row, amount(report.approved_amount));
            cell(row, amount(report.patient_copayments));
            cell(row, amount(report.remitted_amount));
        });
    }

    function bindForms() {
        const providerForm = document.querySelector('[data-form="provider"]');
        if (providerForm) {
            providerForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm(providerForm, '/api/medical-aid/providers', 'POST');
            });
        }
        const schemeForm = document.querySelector('[data-form="scheme"]');
        if (schemeForm) {
            schemeForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm(schemeForm, '/api/medical-aid/schemes', 'POST', (values) => ({
                    ...values,
                    provider_id: Number(values.provider_id),
                }));
            });
        }
        const memberForm = document.querySelector('[data-form="member"]');
        if (memberForm) {
            const patientId = body.dataset.patientId;
            if (/^[1-9][0-9]*$/.test(patientId)) {
                memberForm.elements.patient_id.value = patientId;
            }
            memberForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm(memberForm, '/api/medical-aid/members', 'POST', (values) => ({
                    ...values,
                    patient_id: Number(values.patient_id),
                    medical_aid_scheme_id: Number(values.medical_aid_scheme_id),
                    principal_membership_id: values.principal_membership_id
                        ? Number(values.principal_membership_id)
                        : null,
                    expiry_date: values.expiry_date || null,
                }), 'Membership registered as unverified. Record a manual check before use.');
            });
        }
        const verificationForm = document.querySelector('[data-form="verification"]');
        if (verificationForm) {
            verificationForm.addEventListener('submit', (event) => {
                event.preventDefault();
                const id = formObject(verificationForm).membership_id;
                submitForm(
                    verificationForm,
                    `/api/medical-aid/members/${encodeURIComponent(id)}/verification`,
                    'POST',
                    (values) => values,
                    'Manual verification recorded.'
                );
            });
        }
        const authorisationForm = document.querySelector('[data-form="authorisation"]');
        if (authorisationForm) {
            authorisationForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm(authorisationForm, '/api/medical-aid/authorisations', 'POST', (values) => ({
                    ...values,
                    membership_id: Number(values.membership_id),
                    visit_id: Number(values.visit_id),
                }), 'Authorisation request recorded as pending.');
            });
        }
        const remittanceForm = document.querySelector('[data-form="remittance"]');
        if (remittanceForm) {
            remittanceForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitForm(remittanceForm, '/api/medical-aid/remittances', 'POST', (values) => ({
                    ...values,
                    provider_id: Number(values.provider_id),
                }), 'Received remittance recorded.');
            });
        }
        const allocationForm = document.querySelector('[data-form="allocation"]');
        if (allocationForm) {
            allocationForm.addEventListener('submit', (event) => {
                event.preventDefault();
                const values = formObject(allocationForm);
                submitForm(
                    allocationForm,
                    `/api/medical-aid/remittances/${encodeURIComponent(values.remittance_id)}/allocations`,
                    'POST',
                    (data) => ({
                        claim_id: Number(data.claim_id),
                        amount: data.amount,
                    }),
                    'Remittance allocation recorded against the existing invoice.'
                );
            });
        }
        const search = document.querySelector('[data-member-search]');
        if (search) {
            let timer;
            search.addEventListener('input', () => {
                window.clearTimeout(timer);
                timer = window.setTimeout(() => loadMembers(search.value.trim()), 250);
            });
        }
        document.querySelectorAll('[data-sign-out]').forEach((button) => {
            button.addEventListener('click', async () => {
                button.disabled = true;
                try {
                    await request('/api/auth/logout', { method: 'POST' });
                    window.location.replace(`${basePath}/auth/login.php`);
                } catch (error) {
                    button.disabled = false;
                    showMessage(error.message);
                }
            });
        });
    }

    async function initializePage() {
        const page = body.dataset.page;
        if (page === 'dashboard') return loadDashboard();
        if (page === 'providers') {
            await Promise.all([loadProviders(), loadSchemes()]);
            return;
        }
        if (page === 'members') {
            await loadSchemes();
            return loadMembers();
        }
        if (page === 'member-details') return loadMemberDetails();
        if (page === 'verification') return loadVerificationMembers();
        if (page === 'authorisations') return loadAuthorisations();
        if (page === 'claims') {
            await Promise.all([loadInvoices(), loadClaims()]);
            return;
        }
        if (page === 'claim-details') return loadClaimDetails();
        if (page === 'pending') {
            const [submitted, pending] = await Promise.all([
                request('/api/medical-aid/claims', { query: { status: 'submitted' } }),
                request('/api/medical-aid/claims', { query: { status: 'pending' } }),
            ]);
            const claims = [...(submitted.claims || []), ...(pending.claims || [])];
            return replaceRows('[data-filtered-claim-rows]', claims, 8, (row, claim) => {
                cell(row, null, { node: actionLink(detailsHref('claim-details.php', claim.claim_id), `${claim.bill_number} / #${claim.claim_id}`) });
                cell(row, `${claim.patient_name} / ${claim.member_number}`);
                cell(row, claim.provider_name);
                cell(row, null, { node: statusBadge(claim.status) });
                cell(row, amount(claim.claimed_amount));
                cell(row, amount(claim.approved_amount));
                cell(row, amount(claim.patient_copayment));
                cell(row, claim.insurer_feedback);
            });
        }
        if (page === 'rejected') return loadFilteredClaims('rejected');
        if (page === 'remittances') {
            await loadProviders();
            return loadRemittances();
        }
        if (page === 'reconciliation') {
            await Promise.all([loadRemittances(), loadApprovedClaims()]);
            return;
        }
        if (page === 'reports') return loadReports();
    }

    document.addEventListener('DOMContentLoaded', async () => {
        document.querySelectorAll('[data-manager-only]').forEach((element) => {
            element.hidden = content.dataset.canManage !== 'true';
        });
        try {
            const session = await request('/api/auth/me');
            state.csrfToken = session.csrf_token || '';
            bindForms();
            await initializePage();
        } catch (error) {
            showLoadError(error);
        }
    });
})();
