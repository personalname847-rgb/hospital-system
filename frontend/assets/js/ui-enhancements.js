'use strict';

(() => {
    const enhancementScript = document.querySelector('script[src*="ui-enhancements.js"]');
    const projectBase = (document.body.dataset.basePath
        || (enhancementScript ? new URL('../../../', enhancementScript.src).pathname : ''))
        .replace(/\/$/, '');
    const visitStatuses = new Set([
        'awaiting_ticket_payment',
        'awaiting_nurse',
        'awaiting_tests',
        'awaiting_doctor',
        'awaiting_specialist',
        'awaiting_therapy',
        'awaiting_pharmacy',
        'awaiting_payment',
        'emergency_in_progress',
        'completed',
        'cancelled',
    ]);
    const tablePageSize = 25;
    let fieldId = 0;
    let pendingForm = null;

    function normalizeStatus(value) {
        return String(value || '').trim().toLowerCase().replace(/[\s-]+/g, '_');
    }

    function appendHighlightedText(target, text, query) {
        const value = String(text ?? '');
        const term = String(query ?? '').trim();
        target.replaceChildren();
        if (!term) {
            target.textContent = value;
            return;
        }

        const foldedValue = value.toLocaleLowerCase();
        const foldedTerm = term.toLocaleLowerCase();
        let start = 0;
        let index = foldedValue.indexOf(foldedTerm, start);
        while (index !== -1) {
            target.appendChild(document.createTextNode(value.slice(start, index)));
            const mark = document.createElement('mark');
            mark.textContent = value.slice(index, index + term.length);
            target.appendChild(mark);
            start = index + term.length;
            index = foldedValue.indexOf(foldedTerm, start);
        }
        target.appendChild(document.createTextNode(value.slice(start)));
    }

    const existingUi = window.CareBridgeUI || {};
    window.CareBridgeUI = Object.assign(existingUi, { appendHighlightedText });

    function labelFor(control) {
        if (control.labels && control.labels.length) return control.labels[0];
        return control.closest('label');
    }

    function fieldName(control) {
        const label = labelFor(control);
        const text = label ? label.textContent : control.name || control.id || 'this field';
        return text.replace(/\*/g, '').replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim() || 'this field';
    }

    function applyInputConventions(control) {
        if (!(control instanceof HTMLInputElement)) return;
        const name = String(control.name || '').toLowerCase();
        const page = document.body.dataset.page || '';
        const form = control.form;

        if (control.type === 'text') {
            if (name === 'password' || name === 'new_password' || name === 'current_password'
                || name === 'confirm_password' || name === 'password_confirmation') {
                control.type = 'password';
            } else if (name === 'email' || name.endsWith('_email')) control.type = 'email';
            else if (name === 'phone' || name.endsWith('_phone') || name === 'telephone'
                || name === 'phone_number' || name === 'mobile_number') {
                control.type = 'tel';
            } else if (name === 'search' || name.endsWith('_search')) control.type = 'search';
            else if (name === 'date_of_birth' || name === 'birth_date' || name === 'from' || name === 'to') {
                control.type = 'date';
            } else if (name === 'scheduled_at' || name === 'received_at') {
                control.type = 'datetime-local';
            } else if (name === 'amount' || name === 'unit_amount' || name === 'price') {
                control.type = 'number';
                if (!control.hasAttribute('step')) control.step = '0.01';
            } else if (name === 'quantity') {
                control.type = 'number';
                if (!control.hasAttribute('step')) control.step = '1';
            } else if (/(^|_)id$/.test(name) && name !== 'national_id') {
                control.type = 'number';
                control.step = '1';
                control.min = '1';
            }
        }

        if (!control.hasAttribute('autocomplete')) {
            if (name === 'username') control.autocomplete = 'username';
            else if (name === 'password') {
                control.autocomplete = page === 'login' || form?.dataset.form === 'login'
                    ? 'current-password'
                    : 'new-password';
            } else if (name === 'confirm_password' || name === 'password_confirmation') {
                control.autocomplete = 'new-password';
            } else if (name === 'first_name') control.autocomplete = 'given-name';
            else if (name === 'last_name') control.autocomplete = 'family-name';
            else if (name === 'display_name' || name === 'full_name') control.autocomplete = 'name';
            else if (name === 'email' || name.endsWith('_email')) control.autocomplete = 'email';
            else if (name === 'phone' || name.endsWith('_phone')) control.autocomplete = 'tel';
            else if (name === 'address') control.autocomplete = 'street-address';
            else if (name === 'date_of_birth' || name === 'birth_date') control.autocomplete = 'bday';
            else if (name === 'national_id' || name.includes('patient') || name === 'search') {
                control.autocomplete = 'off';
            }
        }

        if (!labelFor(control) && !control.hasAttribute('aria-label')) {
            control.setAttribute('aria-label', fieldName(control));
        }
        if (control.required) control.setAttribute('aria-required', 'true');
        if (control.placeholder || !['text', 'search', 'email', 'tel', 'number', 'url', 'password'].includes(control.type)
            || control.disabled || control.readOnly) return;

        if (control.type === 'search') {
            control.placeholder = control.form?.matches('[data-patient-search-form], [data-arrival-search], [data-appointment-search]')
                ? 'Search by patient number or name'
                : `Search ${fieldName(control).toLowerCase()}`;
        } else {
            control.placeholder = `Enter ${fieldName(control).toLowerCase()}`;
        }
    }

    function addRequiredMarker(control) {
        if (!control.required || control.type === 'hidden') return;
        if (control.type === 'radio') {
            const legend = control.closest('fieldset')?.querySelector('legend');
            if (!legend || legend.querySelector('.field-required-marker') || /\*\s*$/.test(legend.textContent.trim())) {
                return;
            }
            const marker = document.createElement('span');
            marker.className = 'field-required-marker';
            marker.setAttribute('aria-hidden', 'true');
            marker.textContent = ' *';
            legend.appendChild(marker);
            return;
        }
        const label = labelFor(control);
        if (!label || label.querySelector('.field-required-marker') || /\*\s*$/.test(label.textContent.trim())) {
            return;
        }
        const marker = document.createElement('span');
        marker.className = 'field-required-marker';
        marker.setAttribute('aria-hidden', 'true');
        marker.textContent = ' *';
        label.appendChild(marker);
    }

    function ensureErrorElement(control) {
        if (!control.id) {
            fieldId += 1;
            control.id = `carebridge-field-${fieldId}`;
        }
        const id = `${control.id}-error`;
        let error = document.getElementById(id);
        if (!error) {
            error = document.createElement('span');
            error.className = 'field-error';
            error.id = id;
            error.hidden = true;
            error.setAttribute('aria-live', 'polite');
            control.insertAdjacentElement('afterend', error);
        }
        const describedBy = new Set((control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        describedBy.add(id);
        control.setAttribute('aria-describedby', Array.from(describedBy).join(' '));
        return error;
    }

    function clearFieldError(control) {
        const error = control.id ? document.getElementById(`${control.id}-error`) : null;
        if (!error) return;
        error.hidden = true;
        error.textContent = '';
        control.removeAttribute('aria-invalid');
    }

    function showFieldError(control) {
        if (control.disabled || control.type === 'hidden') return;
        const error = ensureErrorElement(control);
        if (control.validity.valid) {
            clearFieldError(control);
            return;
        }
        error.textContent = control.validationMessage || `Check ${fieldName(control).toLowerCase()}.`;
        error.hidden = false;
        control.setAttribute('aria-invalid', 'true');
    }

    function enhanceControl(control) {
        if (!(control instanceof HTMLElement) || !control.matches('input, select, textarea')) return;
        applyInputConventions(control);
        addRequiredMarker(control);
        ensureErrorElement(control);
        if (control.dataset.uiControlEnhanced) return;
        control.dataset.uiControlEnhanced = 'true';
        control.addEventListener('input', () => {
            if (control.validity.valid) clearFieldError(control);
            else if (!document.getElementById(`${control.id}-error`)?.hidden) showFieldError(control);
        });
        control.addEventListener('change', () => {
            if (control.validity.valid) clearFieldError(control);
            else if (!document.getElementById(`${control.id}-error`)?.hidden) showFieldError(control);
        });
        control.addEventListener('blur', () => {
            if (control.value && !control.validity.valid) showFieldError(control);
        });
    }

    function enhanceForm(form) {
        if (form.dataset.uiFormEnhanced) return;
        form.dataset.uiFormEnhanced = 'true';
        form.querySelectorAll('input, select, textarea').forEach(enhanceControl);
        const observer = new MutationObserver((records) => {
            records.forEach((record) => {
                record.addedNodes.forEach((node) => {
                    if (!(node instanceof HTMLElement)) return;
                    if (node.matches('input, select, textarea')) enhanceControl(node);
                    node.querySelectorAll?.('input, select, textarea').forEach(enhanceControl);
                });
            });
        });
        observer.observe(form, { childList: true, subtree: true });
    }

    function formControls(form) {
        return Array.from(form.elements).filter((control) =>
            control.matches && control.matches('input, select, textarea')
        );
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        enhanceForm(form);
        const controls = formControls(form);
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopImmediatePropagation();
            const invalid = controls.filter((control) => !control.validity.valid);
            invalid.forEach(showFieldError);
            invalid[0]?.focus();
            return;
        }
        controls.forEach(clearFieldError);
        const message = event.submitter?.dataset.confirm || form.dataset.confirm;
        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        pendingForm = form;
        form.__careBridgeSubmitter = event.submitter || form.querySelector(
            'button[type="submit"], input[type="submit"]'
        );
        window.setTimeout(() => {
            if (pendingForm === form && !form.__careBridgeBusy) pendingForm = null;
        }, 0);
    }, true);

    document.addEventListener('invalid', (event) => {
        const control = event.target;
        if (!control.matches || !control.matches('input, select, textarea')) return;
        event.preventDefault();
        showFieldError(control);
    }, true);

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest?.('[data-confirm]');
        if (!trigger) return;
        const submitter = event.target.closest?.('button[type="submit"], input[type="submit"]');
        if (submitter && (submitter.hasAttribute('data-confirm')
            || submitter.form?.hasAttribute('data-confirm'))) return;
        if (trigger instanceof HTMLFormElement) return;
        if (!window.confirm(trigger.dataset.confirm)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    function setFormBusy(form, busy) {
        const button = form.__careBridgeSubmitter || form.querySelector(
            'button[type="submit"], input[type="submit"]'
        );
        if (busy) {
            form.__careBridgeBusy = true;
            form.__careBridgeButtonState = button
                ? { button, disabled: button.disabled, ariaBusy: button.getAttribute('aria-busy') }
                : null;
            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }
            return;
        }

        const previous = form.__careBridgeButtonState;
        if (previous) {
            previous.button.disabled = previous.disabled;
            if (previous.ariaBusy === null) previous.button.removeAttribute('aria-busy');
            else previous.button.setAttribute('aria-busy', previous.ariaBusy);
        }
        form.__careBridgeBusy = false;
        form.__careBridgeButtonState = null;
        if (pendingForm === form) pendingForm = null;
    }

    window.addEventListener('carebridge:request-start', () => {
        if (!pendingForm) return;
        const form = pendingForm;
        form.__careBridgeRequestCount = (form.__careBridgeRequestCount || 0) + 1;
        if (form.__careBridgeRequestCount === 1) setFormBusy(form, true);
    });
    window.addEventListener('carebridge:request-complete', () => {
        if (!pendingForm) return;
        const form = pendingForm;
        form.__careBridgeRequestCount = Math.max(0, (form.__careBridgeRequestCount || 1) - 1);
        if (form.__careBridgeRequestCount === 0) setFormBusy(form, false);
    });
    window.addEventListener('carebridge:request-result', (event) => {
        const form = pendingForm;
        const errors = event.detail && event.detail.errors;
        if (!form || event.detail.success || !errors || typeof errors !== 'object') return;
        Object.entries(errors).forEach(([name, message]) => {
            if (typeof message !== 'string') return;
            const control = form.elements.namedItem(name);
            const field = control instanceof RadioNodeList ? control[0] : control;
            if (!(field instanceof HTMLElement) || !field.matches('input, select, textarea')) return;
            const error = ensureErrorElement(field);
            error.textContent = message;
            error.hidden = false;
            field.setAttribute('aria-invalid', 'true');
        });
    });

    function sortValue(cell) {
        return cell ? cell.textContent.trim() : '';
    }

    function decorateVisitStatus(cell) {
        if (!cell || cell.querySelector('.visit-status-badge')) return;
        const value = normalizeStatus(cell.textContent);
        if (!visitStatuses.has(value)) return;
        const badge = document.createElement('span');
        badge.className = `visit-status-badge visit-status-${value}`;
        badge.textContent = value.replaceAll('_', ' ');
        cell.replaceChildren(badge);
    }

    function compareCellValues(left, right) {
        const leftText = sortValue(left);
        const rightText = sortValue(right);
        const leftNumber = Number(leftText.replace(/[^\d.-]/g, ''));
        const rightNumber = Number(rightText.replace(/[^\d.-]/g, ''));
        if (leftText !== '' && rightText !== ''
            && Number.isFinite(leftNumber) && Number.isFinite(rightNumber)) {
            return leftNumber - rightNumber;
        }
        return leftText.localeCompare(rightText, undefined, { numeric: true, sensitivity: 'base' });
    }

    function enhanceTable(table) {
        if (table.dataset.uiTableEnhanced) return;
        const head = table.tHead;
        const body = table.tBodies[0];
        if (!head || !body) return;
        table.dataset.uiTableEnhanced = 'true';
        table.classList.add('table-responsive-cards');

        const tools = document.createElement('div');
        tools.className = 'table-tools';
        const filter = document.createElement('input');
        filter.type = 'search';
        filter.className = 'table-filter';
        filter.placeholder = 'Filter this list…';
        filter.setAttribute('aria-label', `Filter ${table.getAttribute('aria-label') || 'table'} rows`);
        tools.append(filter);

        const pager = document.createElement('div');
        pager.className = 'table-pagination';
        pager.setAttribute('aria-live', 'polite');
        const pageText = document.createElement('span');
        const previous = document.createElement('button');
        previous.type = 'button';
        previous.className = 'button button-outline button-small';
        previous.textContent = 'Previous';
        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'button button-outline button-small';
        next.textContent = 'Next';
        pager.append(previous, pageText, next);
        tools.appendChild(pager);

        const host = table.parentElement;
        if (host) host.parentNode.insertBefore(tools, host);
        else table.before(tools);

        let currentPage = 1;
        let sortColumn = -1;
        let sortDirection = 1;
        let applying = false;
        let refreshTimer;
        let observer;

        const headers = Array.from(head.rows[0].cells);
        headers.forEach((header, index) => {
            const label = header.textContent.trim();
            if (!label || /^(actions?|select)$/i.test(label) || header.querySelector('input, select, button')) {
                return;
            }
            const sortButton = document.createElement('button');
            sortButton.type = 'button';
            sortButton.className = 'table-sort-button';
            while (header.firstChild) sortButton.appendChild(header.firstChild);
            const indicator = document.createElement('span');
            indicator.className = 'table-sort-indicator';
            indicator.setAttribute('aria-hidden', 'true');
            sortButton.appendChild(indicator);
            header.appendChild(sortButton);
            sortButton.addEventListener('click', () => {
                if (sortColumn === index) sortDirection *= -1;
                else {
                    sortColumn = index;
                    sortDirection = 1;
                }
                headers.forEach((item) => {
                    item.removeAttribute('aria-sort');
                    const icon = item.querySelector('.table-sort-indicator');
                    if (icon) icon.textContent = '';
                });
                header.setAttribute('aria-sort', sortDirection === 1 ? 'ascending' : 'descending');
                indicator.textContent = sortDirection === 1 ? ' ↑' : ' ↓';
                currentPage = 1;
                refresh();
            });
        });

        function dataRows() {
            return Array.from(body.rows).filter((row) =>
                !row.querySelector('td[colspan]')
            );
        }

        function refreshLabels(rows) {
            const labels = headers.map((header) =>
                header.textContent.replace(/[↑↓]/g, '').trim()
            );
            rows.forEach((row) => {
                Array.from(row.cells).forEach((cell, index) => {
                    if (labels[index]) cell.dataset.label = labels[index];
                    decorateVisitStatus(cell);
                });
            });
        }

        function refresh() {
            if (applying) return;
            const rows = dataRows();
            refreshLabels(rows);
            const query = filter.value.trim().toLocaleLowerCase();
            let visible = rows.filter((row) => !query || row.textContent.toLocaleLowerCase().includes(query));
            if (sortColumn >= 0) {
                visible.sort((left, right) => compareCellValues(
                    left.cells[sortColumn],
                    right.cells[sortColumn]
                ) * sortDirection);
            }

            const pages = Math.max(1, Math.ceil(visible.length / tablePageSize));
            currentPage = Math.min(currentPage, pages);
            const pageStart = (currentPage - 1) * tablePageSize;
            const visibleOnPage = new Set(visible.slice(pageStart, pageStart + tablePageSize));
            applying = true;
            rows.forEach((row) => row.classList.toggle('ui-table-hidden', !visibleOnPage.has(row)));
            if (sortColumn >= 0) {
                const hasPlaceholder = Array.from(body.rows).some((row) =>
                    row.querySelector('td[colspan]')
                );
                if (!hasPlaceholder) {
                    observer?.disconnect();
                    body.append(...visible);
                    observer?.observe(body, { childList: true });
                }
            }
            applying = false;

            pageText.textContent = `${visible.length ? currentPage : 0} / ${pages} · ${visible.length} rows`;
            pager.hidden = visible.length <= tablePageSize;
            previous.disabled = currentPage <= 1;
            next.disabled = currentPage >= pages;
            if (filter.value) tools.classList.add('has-filter');
            else tools.classList.remove('has-filter');
        }

        filter.addEventListener('input', () => {
            currentPage = 1;
            refresh();
        });
        previous.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage -= 1;
                refresh();
            }
        });
        next.addEventListener('click', () => {
            currentPage += 1;
            refresh();
        });

        observer = new MutationObserver(() => {
            if (applying) return;
            window.clearTimeout(refreshTimer);
            refreshTimer = window.setTimeout(refresh, 0);
        });
        observer.observe(body, { childList: true });
        refresh();
    }

    function staffRole() {
        const roleText = document.body.dataset.role
            || document.querySelector('.user-summary .role-badge')?.textContent
            || document.querySelector('#header-user-role')?.textContent
            || '';
        return roleText.trim().toLowerCase().replace(/\s+/g, '_');
    }

    function quickSearchResult(result, query, role, basePath) {
        const link = document.createElement('a');
        link.className = 'quick-search-result';
        link.setAttribute('role', 'option');
        link.tabIndex = -1;
        const name = document.createElement('strong');
        const number = document.createElement('span');
        const label = result.patient_name
            || [result.first_name, result.last_name].filter(Boolean).join(' ')
            || 'Unknown patient';
        appendHighlightedText(name, label, query);
        appendHighlightedText(number, `${result.patient_number || 'No patient number'}${result.visit_id ? ` · Visit #${result.visit_id}` : ''}`, query);
        link.append(name, number);
        if (role === 'cashier') {
            link.href = `${basePath}/frontend/billing/find.php?search=${encodeURIComponent(result.patient_number || query)}`;
        } else {
            link.href = `${basePath}/frontend/reception/patient-records.php?patient_id=${encodeURIComponent(result.patient_id)}`;
        }
        return link;
    }

    function initQuickSearch() {
        const role = staffRole();
        if (!['system_administrator', 'receptionist', 'cashier'].includes(role)) return;
        if (document.querySelector('[data-quick-search]')) return;
        const topbar = document.querySelector('.topbar');
        const actions = topbar?.querySelector('.topbar-actions');
        if (!topbar || !actions) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'quick-search';
        wrapper.dataset.quickSearch = '';
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'button button-outline quick-search-trigger';
        trigger.setAttribute('aria-expanded', 'false');
        trigger.textContent = 'Find patient /';
        const panel = document.createElement('div');
        panel.className = 'quick-search-panel';
        panel.hidden = true;
        const label = document.createElement('label');
        label.className = 'visually-hidden';
        label.textContent = 'Search patient by number or name';
        const input = document.createElement('input');
        input.type = 'search';
        input.autocomplete = 'off';
        input.placeholder = 'Patient number or name';
        input.setAttribute('aria-label', label.textContent);
        input.setAttribute('aria-controls', 'quick-search-results');
        const results = document.createElement('div');
        results.id = 'quick-search-results';
        results.className = 'quick-search-results';
        results.setAttribute('role', 'listbox');
        const status = document.createElement('p');
        status.className = 'quick-search-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        panel.append(label, input, status, results);
        wrapper.append(trigger, panel);
        topbar.insertBefore(wrapper, actions);

        function close() {
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }

        function open() {
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            input.focus();
        }

        trigger.addEventListener('click', () => panel.hidden ? open() : close());
        document.addEventListener('keydown', (event) => {
            const target = event.target;
            const editing = target instanceof HTMLElement
                && (target.isContentEditable || target.matches('input, textarea, select'));
            if (!editing && !event.ctrlKey && !event.metaKey && event.key === '/') {
                event.preventDefault();
                open();
            } else if (event.key === 'Escape' && !panel.hidden) {
                close();
                trigger.focus();
            } else if (!panel.hidden && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
                const links = Array.from(results.querySelectorAll('.quick-search-result'));
                if (!links.length) return;
                event.preventDefault();
                const current = links.indexOf(document.activeElement);
                const direction = event.key === 'ArrowDown' ? 1 : -1;
                links[(current + direction + links.length) % links.length].focus();
            }
        });

        let timer;
        let requestId = 0;
        input.addEventListener('input', () => {
            window.clearTimeout(timer);
            const query = input.value.trim();
            results.replaceChildren();
            if (query.length < 2) {
                status.textContent = 'Type at least two characters to search.';
                return;
            }
            status.textContent = 'Searching…';
            const currentRequest = ++requestId;
            timer = window.setTimeout(async () => {
                if (!window.CareBridgeApi) {
                    status.textContent = 'Patient search is unavailable on this page.';
                    return;
                }
                const route = role === 'cashier' ? '/api/billing/patients' : '/api/reception/patients';
                try {
                    const { response, payload } = await window.CareBridgeApi.request(
                        route,
                        { query: { search: query } }
                    );
                    if (currentRequest !== requestId) return;
                    if (!response.ok || !payload.success) {
                        throw new Error(payload.message || 'Could not search patient records.');
                    }
                    const matches = role === 'cashier'
                        ? payload.data.visits || []
                        : payload.data.patients || [];
                    results.replaceChildren();
                    if (!matches.length) {
                        status.textContent = 'No matching patient records.';
                        return;
                    }
                    status.textContent = `${matches.length} matching record(s). Use the arrow keys to navigate.`;
                    matches.slice(0, 10).forEach((result) => {
                        results.appendChild(quickSearchResult(result, query, role, basePath));
                    });
                } catch (error) {
                    if (currentRequest !== requestId) return;
                    status.textContent = error.message || 'Could not search patient records.';
                }
            }, 250);
        });
    }

    function filterStorageKey() {
        const username = document.querySelector('.user-summary strong, #header-user-name')?.textContent.trim()
            || 'staff';
        const role = staffRole() || 'staff';
        return `carebridge-filters:${role}:${username}:${location.pathname}`;
    }

    function persistPageFilters() {
        const key = filterStorageKey();
        const controls = Array.from(document.querySelectorAll(
            '[data-status-filter], [data-department-filter], #queue-status, [data-date-range] input[type="date"]'
        ));
        const restoredDateForms = new Set();
        controls.forEach((control) => {
            const controlKey = control.name || control.id || control.dataset.statusFilter || control.dataset.departmentFilter;
            if (!controlKey) return;
            let restored = false;
            try {
                const saved = window.localStorage.getItem(`${key}:${controlKey}`);
                if (saved !== null && control.tagName === 'SELECT'
                    && !Array.from(control.options).some((option) => option.value === saved)) {
                    return;
                }
                if (saved !== null) {
                    control.value = saved;
                    restored = true;
                }
            } catch (error) {
                return;
            }
            const save = () => {
                try {
                    window.localStorage.setItem(`${key}:${controlKey}`, control.value);
                } catch (error) {
                    return;
                }
            };
            control.addEventListener('change', save);
            if (control.type === 'date') control.addEventListener('input', save);
            if (control.value) save();
            if (restored) {
                if (control.closest('[data-date-range]')) {
                    restoredDateForms.add(control.closest('[data-date-range]'));
                } else {
                    control.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });
        restoredDateForms.forEach((form) => {
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        });
    }

    function setPrintMode(trigger) {
        const scope = trigger.dataset.printScope;
        if (!scope) return;
        document.body.dataset.printScope = scope;
        if (trigger.dataset.printSize) document.body.dataset.printSize = trigger.dataset.printSize;
        else delete document.body.dataset.printSize;
        window.print();
    }

    document.addEventListener('click', (event) => {
        const printButton = event.target.closest?.('[data-print-scope]');
        if (!printButton) return;
        event.preventDefault();
        setPrintMode(printButton);
    });
    window.addEventListener('afterprint', () => {
        delete document.body.dataset.printScope;
        delete document.body.dataset.printSize;
    });

    function initialize() {
        document.querySelectorAll('form').forEach(enhanceForm);
        document.querySelectorAll('table').forEach(enhanceTable);
        persistPageFilters();
        initQuickSearch();
        const tableObserver = new MutationObserver((records) => {
            records.forEach((record) => {
                record.addedNodes.forEach((node) => {
                    if (!(node instanceof HTMLElement)) return;
                    if (node.matches('table')) enhanceTable(node);
                    node.querySelectorAll('table').forEach(enhanceTable);
                });
            });
        });
        tableObserver.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'complete') initialize();
    else window.addEventListener('load', initialize, { once: true });

    const roleObserver = new MutationObserver(initQuickSearch);
    roleObserver.observe(document.body, { attributes: true, attributeFilter: ['data-role'] });
})();
