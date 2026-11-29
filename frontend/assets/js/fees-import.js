'use strict';

(() => {
    const api = window.CareBridgeApi;
    const projectBase = document.body.dataset.basePath || '';
    const scriptUrl = document.currentScript ? document.currentScript.src : window.location.href;
    const maxFileBytes = 1024 * 1024;
    const maxRows = 500;
    const protectedCodes = new Set([
        'TICKET_DEMO',
        'TEST_BLOOD_DEMO',
        'TEST_GLUCOSE_DEMO',
        'TEST_URINE_DEMO',
        'TEST_PREGNANCY_DEMO',
        'TEST_PAP_SMEAR_DEMO',
        'TEST_X_RAY_DEMO',
        'TEST_ECG_DEMO',
        'THERAPY_SESSION_DEMO',
        'EMERGENCY_CARE_DEMO',
        'MINOR_TREATMENT_DEMO',
        'OUTSIDE_TESTS_MANUAL',
    ]);
    const fields = [
        {
            key: 'fee_code',
            label: 'Fee code',
            required: true,
            aliases: ['feecode', 'code', 'servicecode'],
        },
        {
            key: 'description',
            label: 'Description',
            required: true,
            aliases: ['description', 'feedescription', 'servicename', 'feename', 'name'],
        },
        {
            key: 'amount',
            label: 'Amount',
            required: true,
            aliases: ['amount', 'defaultamount', 'price', 'feeamount'],
        },
        {
            key: 'currency_code',
            label: 'Currency code',
            required: false,
            aliases: ['currencycode', 'currency'],
        },
        {
            key: 'is_active',
            label: 'Active (0 or 1)',
            required: false,
            aliases: ['isactive', 'active'],
        },
        {
            key: 'cashier_addable',
            label: 'Cashier addable (0 or 1)',
            required: false,
            aliases: ['cashieraddable', 'cashieradd', 'cashierallowed'],
        },
        {
            key: 'category',
            label: 'Category (preview only)',
            required: false,
            aliases: ['category'],
        },
    ];
    const sampleFees = [
        ['TICKET_DEMO', 'DEMO - Ticket fee', 'Registration', '10.00', 'SZL', '1', '0'],
        ['TEST_BLOOD_DEMO', 'DEMO - Blood test', 'Laboratory and imaging', '5.00', 'SZL', '1', '0'],
        ['TEST_GLUCOSE_DEMO', 'DEMO - Glucose test', 'Laboratory and imaging', '5.00', 'SZL', '1', '0'],
        ['TEST_URINE_DEMO', 'DEMO - Urine test', 'Laboratory and imaging', '5.00', 'SZL', '1', '0'],
        ['TEST_PREGNANCY_DEMO', 'DEMO - Pregnancy test', 'Laboratory and imaging', '5.00', 'SZL', '1', '0'],
        ['TEST_PAP_SMEAR_DEMO', 'DEMO - Pap smear test', 'Laboratory and imaging', '5.00', 'SZL', '1', '0'],
        ['TEST_X_RAY_DEMO', 'DEMO - X-ray', 'Laboratory and imaging', '8.00', 'SZL', '1', '0'],
        ['TEST_ECG_DEMO', 'DEMO - ECG', 'Laboratory and imaging', '8.00', 'SZL', '1', '0'],
        ['THERAPY_SESSION_DEMO', 'DEMO - Therapy session', 'Therapy', '10.00', 'SZL', '1', '0'],
        ['OUTSIDE_TESTS_MANUAL', 'Outside tests - enter amount manually', 'Outside referral', '0.00', 'SZL', '1', '0'],
        ['EMERGENCY_CARE_DEMO', 'DEMO - Emergency care charge', 'Emergency', '10.00', 'SZL', '1', '0'],
        ['MINOR_TREATMENT_DEMO', 'DEMO - Minor illness treatment charge', 'Minor treatment', '5.00', 'SZL', '1', '0'],
    ];
    const state = {
        headers: [],
        records: [],
        mappings: {},
        existingFees: [],
        feesLoaded: false,
        fileName: '',
        previewRows: [],
        mappingConflict: false,
        isImporting: false,
    };

    function showMessage(message, type = 'error') {
        const notice = document.querySelector('[data-import-message]');
        notice.textContent = message;
        notice.classList.toggle('error', type === 'error');
        notice.classList.toggle('success', type === 'success');
        notice.hidden = false;
        if (window.CareBridgeToast) window.CareBridgeToast.show(message, type);
    }

    function clearMessage() {
        const notice = document.querySelector('[data-import-message]');
        notice.hidden = true;
        notice.textContent = '';
        notice.classList.remove('error', 'success');
    }

    function showRetryMessage(message, retry) {
        const notice = document.querySelector('[data-import-message]');
        notice.replaceChildren(document.createTextNode(`${message} `));
        const button = document.createElement('button');
        button.className = 'button button-outline button-small';
        button.type = 'button';
        button.textContent = 'Retry';
        button.addEventListener('click', retry);
        notice.appendChild(button);
        notice.classList.add('error');
        notice.classList.remove('success');
        notice.hidden = false;
        if (window.CareBridgeToast) window.CareBridgeToast.show(message, 'error');
    }

    function csvCell(value) {
        const text = String(value ?? '');
        return `"${text.replaceAll('"', '""')}"`;
    }

    function csvText(rows) {
        return rows.map((row) => row.map(csvCell).join(',')).join('\r\n') + '\r\n';
    }

    function downloadText(fileName, text) {
        const blob = new Blob([text], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = fileName;
        link.hidden = true;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 0);
    }

    function sampleCsv() {
        return csvText([
            ['fee_code', 'description', 'category', 'amount', 'currency_code', 'is_active', 'cashier_addable'],
            ...sampleFees,
        ]);
    }

    async function downloadSample() {
        const sampleUrl = new URL(
            '../../../database/samples/eswatini_hospital_fees_sample.csv',
            scriptUrl
        );
        let content = '';
        try {
            const response = await fetch(sampleUrl.href, {
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (response.ok) {
                const text = await response.text();
                if (text.trim() !== '' && !text.trimStart().startsWith('<')) {
                    content = text;
                }
            }
        } catch (error) {
            content = '';
        }
        downloadText('eswatini_hospital_fees_sample.csv', content || sampleCsv());
    }

    function downloadTemplate() {
        downloadText('hospital_fees_template.csv', csvText([
            ['fee_code', 'description', 'category', 'amount', 'currency_code', 'is_active', 'cashier_addable'],
            ['EXAMPLE_SERVICE_1', 'Example service description', 'Cashier services', '0.00', 'SZL', '1', '0'],
            ['EXAMPLE_SERVICE_2', 'Another example service', 'Cashier services', '0.00', 'SZL', '1', '0'],
        ]));
    }

    async function loadCurrentFees() {
        const fees = [];
        for (let offset = 0; ; offset += 250) {
            const { response, payload } = await api.request('/api/admin/fees', {
                query: { offset: String(offset) },
            });
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Configured fees could not be loaded.');
            }
            const page = payload.data.fees;
            fees.push(...page);
            if (page.length < 250) break;
        }
        state.existingFees = fees;
        state.feesLoaded = true;
    }

    async function exportCurrentFees() {
        try {
            await loadCurrentFees();
            const rows = state.existingFees.map((fee) => [
                fee.fee_code,
                fee.description,
                categoryForFee(fee.fee_code),
                fee.amount,
                fee.currency,
                fee.is_active ? '1' : '0',
                fee.cashier_addable ? '1' : '0',
            ]);
            downloadText('current_hospital_fees.csv', csvText([
                ['fee_code', 'description', 'category', 'amount', 'currency_code', 'is_active', 'cashier_addable'],
                ...rows,
            ]));
            clearMessage();
        } catch (error) {
            showRetryMessage('Current fees could not be loaded.', exportCurrentFees);
        }
    }

    function detectDelimiter(text) {
        let commas = 0;
        let semicolons = 0;
        let quoted = false;
        for (let index = 0; index < text.length; index += 1) {
            const character = text[index];
            if (character === '"') {
                if (quoted && text[index + 1] === '"') {
                    index += 1;
                } else {
                    quoted = !quoted;
                }
            } else if (!quoted && (character === '\r' || character === '\n')) {
                break;
            } else if (!quoted && character === ',') {
                commas += 1;
            } else if (!quoted && character === ';') {
                semicolons += 1;
            }
        }
        return semicolons > commas ? ';' : ',';
    }

    function parseCsv(source) {
        const text = source.replace(/^\uFEFF/, '');
        const delimiter = detectDelimiter(text);
        const records = [];
        let cells = [];
        let value = '';
        let quoted = false;
        let quoteClosed = false;
        let line = 1;
        let recordLine = 1;

        const finishCell = () => {
            cells.push(value);
            value = '';
            quoteClosed = false;
        };
        const finishRecord = () => {
            finishCell();
            if (cells.some((cell) => cell.trim() !== '')) {
                records.push({ cells, line: recordLine });
            }
            cells = [];
            recordLine = line;
        };

        for (let index = 0; index < text.length; index += 1) {
            const character = text[index];
            if (quoted) {
                if (character === '"') {
                    if (text[index + 1] === '"') {
                        value += '"';
                        index += 1;
                    } else {
                        quoted = false;
                        quoteClosed = true;
                    }
                } else if (character === '\r' || character === '\n') {
                    value += '\n';
                    if (character === '\r' && text[index + 1] === '\n') index += 1;
                    line += 1;
                } else {
                    value += character;
                }
                continue;
            }

            if (quoteClosed) {
                if (character === delimiter) {
                    finishCell();
                } else if (character === '\r' || character === '\n') {
                    finishRecord();
                    if (character === '\r' && text[index + 1] === '\n') index += 1;
                    line += 1;
                    recordLine = line;
                } else if (character !== ' ' && character !== '\t') {
                    throw new Error(`Unexpected text after a closing quote on line ${line}.`);
                }
                continue;
            }

            if (character === '"') {
                if (value !== '') {
                    throw new Error(`Unexpected quote inside an unquoted field on line ${line}.`);
                }
                quoted = true;
            } else if (character === delimiter) {
                finishCell();
            } else if (character === '\r' || character === '\n') {
                finishRecord();
                if (character === '\r' && text[index + 1] === '\n') index += 1;
                line += 1;
                recordLine = line;
            } else {
                value += character;
            }
        }

        if (quoted) {
            throw new Error('The CSV has an unclosed quoted field.');
        }
        if (value !== '' || cells.length > 0 || quoteClosed) {
            finishRecord();
        }
        return records;
    }

    function normalizeHeader(header) {
        return header.toLowerCase().replace(/[^a-z0-9]/g, '');
    }

    function initializeMappings(headers) {
        const knownIndexes = new Set();
        state.mappings = {};
        fields.forEach((field) => {
            const index = headers.findIndex((header) =>
                field.aliases.includes(normalizeHeader(header))
            );
            state.mappings[field.key] = index < 0 ? null : index;
            if (index >= 0) knownIndexes.add(index);
        });
        const requiredMissing = fields.some((field) =>
            field.required && state.mappings[field.key] === null
        );
        const hasUnrecognized = headers.some((header, index) =>
            header.trim() === '' || !knownIndexes.has(index)
        );
        const mappingPanel = document.querySelector('[data-column-mapping]');
        mappingPanel.hidden = !requiredMissing && !hasUnrecognized;
        if (!mappingPanel.hidden) renderMappingFields();
    }

    function renderMappingFields() {
        const container = document.querySelector('[data-mapping-fields]');
        container.replaceChildren();
        fields.forEach((field) => {
            const wrapper = document.createElement('label');
            wrapper.className = 'fee-import-map-field';
            const label = document.createElement('span');
            label.textContent = field.label;
            const select = document.createElement('select');
            select.dataset.mappingField = field.key;
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = field.required ? 'Choose a column' : 'Not mapped';
            select.appendChild(defaultOption);
            state.headers.forEach((header, index) => {
                const option = document.createElement('option');
                option.value = String(index);
                option.textContent = `Column ${index + 1}: ${header || '(blank header)'}`;
                select.appendChild(option);
            });
            if (state.mappings[field.key] !== null) {
                select.value = String(state.mappings[field.key]);
            }
            select.addEventListener('change', () => {
                state.mappings[field.key] = select.value === '' ? null : Number(select.value);
                renderPreview();
            });
            wrapper.append(label, select);
            container.appendChild(wrapper);
        });
    }

    function mappedCell(record, fieldName, fallback = '') {
        const index = state.mappings[fieldName];
        if (index === null || index === undefined) return fallback;
        return typeof record.cells[index] === 'string' ? record.cells[index].trim() : fallback;
    }

    function normalizeAmount(value) {
        const trimmed = value.trim();
        const match = trimmed.match(/^([0-9]+)(?:\.([0-9]{1,2}))?$/);
        if (!match) return null;
        const whole = match[1].replace(/^0+/, '') || '0';
        if (whole.length > 8) return null;
        return `${whole}.${(match[2] || '').padEnd(2, '0')}`;
    }

    function categoryForFee(feeCode) {
        const categories = [
            ['TICKET', 'Registration'],
            ['TEST', 'Laboratory and imaging'],
            ['THERAPY', 'Therapy'],
            ['EMERGENCY', 'Emergency'],
            ['MINOR', 'Minor treatment'],
            ['OUTSIDE', 'Outside referral'],
        ];
        const match = categories.find(([prefix]) => feeCode.startsWith(prefix));
        return match ? match[1] : 'Cashier services';
    }

    function cashierManagedFee(feeCode) {
        return ['TICKET', 'TEST', 'THERAPY', 'MEDICATION', 'MINOR', 'EMERGENCY', 'OUTSIDE']
            .some((prefix) => feeCode.startsWith(prefix));
    }

    function mappedColumnConflict() {
        const used = new Map();
        let conflict = false;
        fields.forEach((field) => {
            const index = state.mappings[field.key];
            if (index === null || field.key === 'category') return;
            if (used.has(index)) conflict = true;
            used.set(index, field.key);
        });
        return conflict;
    }

    function normalizedPreviewRow(record, index, markDemo) {
        const errors = [];
        const warnings = [];
        let feeCode = mappedCell(record, 'fee_code').trim();
        const description = mappedCell(record, 'description').trim();
        const rawAmount = mappedCell(record, 'amount');
        const amount = normalizeAmount(rawAmount);
        let currency = mappedCell(record, 'currency_code', 'SZL').trim().toUpperCase() || 'SZL';
        const activeText = mappedCell(record, 'is_active', '1');
        const cashierText = mappedCell(record, 'cashier_addable', '0');
        const category = mappedCell(record, 'category') || categoryForFee(feeCode);
        const active = parseFlag(
            activeText,
            state.mappings.is_active === null ? 1 : null
        );
        let cashierAddable = parseFlag(
            cashierText,
            state.mappings.cashier_addable === null ? 0 : null
        );

        if (record.cells.length > state.headers.length) {
            errors.push('This row contains more values than the CSV header.');
        }
        if (state.mappings.fee_code === null) errors.push('Map a column to Fee code.');
        if (!/^[A-Z0-9_]{3,60}$/.test(feeCode)) {
            errors.push('Fee code must use 3-60 uppercase letters, numbers or underscores.');
        }
        if (state.mappings.description === null) errors.push('Map a column to Description.');
        if (!description || Array.from(description).length > 180) {
            errors.push('Description is required and must be 1-180 characters.');
        }
        if (state.mappings.amount === null) errors.push('Map a column to Amount.');
        if (amount === null) errors.push('Amount must be non-negative with up to two decimals and no more than 99,999,999.99.');
        if (!/^[A-Z]{3}$/.test(currency)) errors.push('Currency code must contain three letters.');
        if (active === null) errors.push('Active must be 0 or 1.');
        if (cashierAddable === null) errors.push('Cashier addable must be 0 or 1.');
        if (state.mappingConflict) {
            errors.push('A CSV column is mapped to more than one required field.');
        }

        const isProtected = protectedCodes.has(feeCode);
        if (isProtected && active !== null && active !== 1) {
            errors.push('Protected system fees cannot be deactivated.');
        }
        if (feeCode === 'OUTSIDE_TESTS_MANUAL' && amount !== null && amount !== '0.00') {
            errors.push('OUTSIDE_TESTS_MANUAL must remain at 0.00 for manual entry.');
        }
        if (cashierAddable === 1 && cashierManagedFee(feeCode)) {
            warnings.push('Cashier addable will be forced to 0 for this department-managed code.');
            cashierAddable = 0;
        }

        const existing = state.existingFees.find((fee) => fee.fee_code === feeCode) || null;
        if (isProtected && existing) {
            if (String(existing.currency).toUpperCase() !== currency) {
                errors.push('The currency of a protected system fee cannot be changed.');
            }
            if (!existing.is_active) {
                errors.push('This protected system fee is inactive and must be reviewed by an administrator.');
            }
        }

        let kind = 'New';
        if (existing) {
            kind = 'Update';
            if (isProtected) {
                kind = 'Protected';
            } else if (amount !== null
                && existing.description === description
                && normalizeAmount(String(existing.amount)) === amount
                && String(existing.currency).toUpperCase() === currency
                && Boolean(existing.is_active) === Boolean(active)
                && Boolean(existing.cashier_addable) === Boolean(cashierAddable)
                && Boolean(existing.is_demo) === markDemo) {
                kind = 'Unchanged';
            }
        } else if (isProtected) {
            kind = 'Protected';
        }
        if (errors.length > 0) kind = 'Error';

        return {
            row_number: record.line || index + 2,
            fee_code: feeCode,
            description,
            category,
            amount: amount || rawAmount,
            existing,
            kind,
            errors,
            warnings,
            normalized: {
                row_number: record.line || index + 2,
                fee_code: feeCode,
                description,
                amount: rawAmount,
                currency_code: currency,
                is_active: active === null ? activeText : active,
                cashier_addable: cashierAddable === null ? cashierText : cashierAddable,
                category,
                parse_error: record.cells.length > state.headers.length
                    ? 'extra CSV fields'
                    : '',
            },
        };
    }

    function renderPreview() {
        const panel = document.querySelector('[data-import-preview-panel]');
        const body = document.querySelector('[data-preview-rows]');
        const markDemo = document.querySelector('[data-mark-demo]').checked;
        state.mappingConflict = mappedColumnConflict();
        state.previewRows = state.records.map((record, index) =>
            normalizedPreviewRow(record, index, markDemo)
        );
        const codeCounts = new Map();
        state.previewRows.forEach((row) => {
            if (/^[A-Z0-9_]{3,60}$/.test(row.fee_code)) {
                codeCounts.set(row.fee_code, (codeCounts.get(row.fee_code) || 0) + 1);
            }
        });
        state.previewRows.forEach((row) => {
            if ((codeCounts.get(row.fee_code) || 0) > 1) {
                row.errors.push('Fee code is duplicated in this file.');
                row.kind = 'Error';
            }
        });
        body.replaceChildren();

        if (state.mappingConflict) {
            showMessage('Map each fee field to a different CSV column.', 'error');
        } else if (document.querySelector('[data-import-message]').textContent
            === 'Map each fee field to a different CSV column.') {
            clearMessage();
        }
        state.previewRows.forEach((row) => {
            const tableRow = document.createElement('tr');
            appendPreviewCell(tableRow, String(row.row_number));
            appendPreviewCell(tableRow, row.fee_code);
            appendPreviewCell(tableRow, row.description, 'fee-import-description');
            appendPreviewCell(tableRow, row.category);
            appendPreviewCell(tableRow, row.amount, 'is-numeric');
            const statusCell = appendPreviewCell(tableRow, '');
            const badge = document.createElement('span');
            badge.className = `fee-import-status fee-import-status-${row.kind.toLowerCase()}`;
            badge.textContent = row.kind;
            statusCell.appendChild(badge);
            if (row.warnings.length > 0) {
                const warningBadge = document.createElement('span');
                warningBadge.className = 'fee-import-status fee-import-status-warning';
                warningBadge.textContent = 'Warning';
                statusCell.appendChild(warningBadge);
            }
            const notes = [...row.errors, ...row.warnings];
            if (row.kind === 'Protected' && row.existing) {
                notes.push('Code and active status are protected; only description and amount may change.');
                if (Boolean(row.existing.is_demo) !== markDemo) {
                    notes.push('Existing DEMO status is retained.');
                }
            }
            appendPreviewCell(tableRow, notes.length ? notes.join(' ') : 'Ready to import.');
            if (row.kind === 'Error') tableRow.classList.add('fee-import-row-error');
            body.appendChild(tableRow);
        });

        const readyRows = state.previewRows.filter((row) => row.kind !== 'Error').length;
        const errorRows = state.previewRows.length - readyRows;
        document.querySelector('[data-preview-summary]').textContent =
            `${state.fileName} · ${state.previewRows.length} rows · ${readyRows} ready · ${errorRows} errors`;
        document.querySelector('[data-preview-count]').textContent =
            state.feesLoaded ? `${state.existingFees.length} current fee records loaded.` : 'Current fees are unavailable.';
        panel.hidden = false;
        updateDeactivationSummary();
        updateApplyButton();
    }

    function appendPreviewCell(row, value, className = '') {
        const cell = document.createElement('td');
        cell.textContent = value;
        if (className) cell.className = className;
        row.appendChild(cell);
        return cell;
    }

    function updateDeactivationSummary() {
        const note = document.querySelector('[data-deactivation-summary]');
        const enabled = document.querySelector('[data-deactivate-missing]').checked;
        const hasErrors = state.previewRows.some((row) => row.kind === 'Error');
        if (!enabled) {
            note.hidden = true;
            note.textContent = '';
            return;
        }
        const includedCodes = new Set(state.previewRows
            .filter((row) => row.kind !== 'Error')
            .map((row) => row.fee_code));
        const deactivated = state.existingFees
            .filter((fee) => fee.is_active
                && !protectedCodes.has(fee.fee_code)
                && !includedCodes.has(fee.fee_code))
            .map((fee) => fee.fee_code);
        note.hidden = false;
        note.textContent = hasErrors
            ? 'Correct or remove every error row before enabling deactivation. No fee will be deactivated while errors remain.'
            : `${deactivated.length} active non-protected fee(s) will be deactivated: ${deactivated.join(', ') || 'none'}.`;
    }

    function updateApplyButton() {
        const button = document.querySelector('[data-apply-import]');
        const readyRows = state.previewRows.filter((row) => row.kind !== 'Error').length;
        const hasErrors = state.previewRows.some((row) => row.kind === 'Error');
        const skipErrors = document.querySelector('[data-skip-errors]').checked;
        const deactivateMissing = document.querySelector('[data-deactivate-missing]').checked;
        button.textContent = readyRows > 0 ? `Import ${readyRows} valid row(s)` : 'Import fees';
        button.disabled = state.isImporting
            || !state.feesLoaded
            || readyRows === 0
            || state.mappingConflict
            || (hasErrors && (!skipErrors || deactivateMissing));
    }

    function parseFlag(value, defaultValue) {
        if (value === '') return defaultValue;
        return value === '0' || value === '1' ? Number(value) : null;
    }

    function handleFile(file) {
        clearMessage();
        if (!file) return;
        state.headers = [];
        state.records = [];
        state.previewRows = [];
        state.fileName = '';
        document.querySelector('[data-import-preview-panel]').hidden = true;
        document.querySelector('[data-import-result]').hidden = true;
        if (file.size > maxFileBytes) {
            showMessage('The CSV is larger than 1 MB. Choose a smaller file.');
            return;
        }
        const reader = new FileReader();
        reader.onerror = () => showMessage('The selected CSV could not be read in this browser.');
        reader.onabort = () => showMessage('Reading the selected CSV was cancelled.');
        reader.onload = () => {
            try {
                const parsed = parseCsv(String(reader.result || ''));
                if (parsed.length < 2) {
                    throw new Error('The CSV needs a header row and at least one fee row.');
                }
                if (parsed.length - 1 > maxRows) {
                    throw new Error('Import no more than 500 data rows at a time.');
                }
                state.headers = parsed[0].cells.map((header) => header.trim());
                state.records = parsed.slice(1);
                state.fileName = file.name;
                initializeMappings(state.headers);
                document.querySelector('[data-fee-file-status]').textContent =
                    `${file.name} · ${(file.size / 1024).toFixed(1)} KB · read in memory only`;
                document.querySelector('[data-import-result]').hidden = true;
                renderPreview();
            } catch (error) {
                state.headers = [];
                state.records = [];
                state.previewRows = [];
                document.querySelector('[data-import-preview-panel]').hidden = true;
                showMessage(error.message || 'The selected CSV could not be parsed.');
            }
        };
        reader.readAsText(file, 'UTF-8');
    }

    function renderServerRowErrors(errors) {
        if (!Array.isArray(errors)) return;
        const messages = new Map(errors.map((entry) => [
            Number(entry.row),
            Array.isArray(entry.messages) ? entry.messages.join(' ') : 'This row was rejected.',
        ]));
        state.previewRows.forEach((row) => {
            const message = messages.get(Number(row.row_number));
            if (message) {
                row.kind = 'Error';
                row.errors.push(message);
            }
        });
        renderPreview();
    }

    async function applyImport() {
        if (!state.feesLoaded) {
            showMessage('Current fees could not be loaded. Retry.');
            return;
        }
        if (document.querySelector('[data-deactivate-missing]').checked
            && !window.confirm('Deactivate active, non-protected fees that are missing from this CSV?')) {
            return;
        }
        state.isImporting = true;
        updateApplyButton();
        clearMessage();
        const body = {
            file_name: state.fileName,
            rows: state.previewRows.map((row) => row.normalized),
            mark_demo: document.querySelector('[data-mark-demo]').checked,
            deactivate_missing: document.querySelector('[data-deactivate-missing]').checked,
            skip_errors: document.querySelector('[data-skip-errors]').checked,
        };
        try {
            const { response, payload } = await api.request('/api/admin/fees/import', {
                method: 'POST',
                body: JSON.stringify(body),
            });
            if (!response.ok || !payload.success) {
                renderServerRowErrors(payload.errors && payload.errors.rows);
                throw new Error(payload.message || 'Fee import could not be completed.');
            }
            const counts = payload.data.counts;
            const summary = [
                `${counts.created} created`,
                `${counts.updated} updated`,
                `${counts.unchanged} unchanged`,
                `${counts.skipped} skipped`,
                `${counts.rejected} rejected`,
                `${counts.deactivated} deactivated`,
            ].join(' · ');
            document.querySelector('[data-import-result-summary]').textContent = summary;
            document.querySelector('[data-import-result]').hidden = false;
            const reportButton = document.querySelector('[data-download-error-report]');
            reportButton.hidden = !Array.isArray(payload.data.row_errors)
                || payload.data.row_errors.length === 0;
            showMessage(payload.message || 'Fee import completed.', 'success');
            try {
                await loadCurrentFees();
                renderPreview();
            } catch (error) {
                state.feesLoaded = false;
                showRetryMessage(
                    'Import completed, but current fees could not be refreshed.',
                    async () => {
                        try {
                            await loadCurrentFees();
                            renderPreview();
                            clearMessage();
                        } catch (refreshError) {
                            showRetryMessage(
                                'Current fees could not be loaded.',
                                async () => {
                                    await loadCurrentFees();
                                    renderPreview();
                                    clearMessage();
                                }
                            );
                        }
                    }
                );
            }
            document.querySelector('[data-import-result]').scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        } catch (error) {
            if (!window.navigator.onLine
                || /could not confirm this action|server is unreachable/i.test(error.message || '')) {
                showMessage('Needs a connection to import fees. Nothing was queued.');
            } else {
                showMessage(error.message || 'Fee import could not be completed.');
            }
        } finally {
            state.isImporting = false;
            updateApplyButton();
        }
    }

    function downloadErrorReport() {
        const errors = state.previewRows.filter((row) => row.kind === 'Error');
        if (errors.length === 0) return;
        downloadText('fee_import_errors.csv', csvText([
            ['row_number', 'fee_code', 'description', 'errors'],
            ...errors.map((row) => [
                row.row_number,
                row.fee_code,
                row.description,
                row.errors.join(' '),
            ]),
        ]));
    }

    function resetImport() {
        document.querySelector('[data-fee-file]').value = '';
        document.querySelector('[data-fee-file-status]').textContent =
            'No file is selected. Imports are never queued while offline.';
        document.querySelector('[data-import-preview-panel]').hidden = true;
        document.querySelector('[data-import-result]').hidden = true;
        document.querySelector('[data-mark-demo]').checked = true;
        document.querySelector('[data-deactivate-missing]').checked = false;
        document.querySelector('[data-skip-errors]').checked = false;
        state.headers = [];
        state.records = [];
        state.mappings = {};
        state.fileName = '';
        state.previewRows = [];
        clearMessage();
    }

    async function initializePage() {
        if (!api) {
            showMessage('The application API is not ready. Reload the page.');
            return;
        }
        try {
            const { response, payload } = await api.request('/api/auth/me');
            if (response.status === 401) {
                window.location.replace(`${projectBase}/auth/login.php?message=session-expired`);
                return;
            }
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Administrator access could not be verified.');
            }
            if (payload.data.user.role.name !== 'system_administrator') {
                window.location.replace(`${projectBase}/frontend/dashboard.php`);
                return;
            }
            await loadCurrentFees();
            document.querySelector('[data-preview-count]').textContent =
                `${state.existingFees.length} current fee records loaded.`;
        } catch (error) {
            state.feesLoaded = false;
            showRetryMessage('Current fees could not be loaded.', async () => {
                try {
                    await loadCurrentFees();
                    if (state.records.length > 0) renderPreview();
                    clearMessage();
                } catch (retryError) {
                    showRetryMessage('Current fees could not be loaded.', initializePage);
                }
            });
        }
    }

    function bindEvents() {
        document.querySelector('[data-fee-file]').addEventListener('change', (event) => {
            handleFile(event.currentTarget.files[0]);
        });
        document.querySelector('[data-download-sample]').addEventListener('click', downloadSample);
        document.querySelector('[data-download-template]').addEventListener('click', downloadTemplate);
        document.querySelector('[data-export-fees]').addEventListener('click', exportCurrentFees);
        document.querySelector('[data-apply-import]').addEventListener('click', applyImport);
        document.querySelector('[data-download-error-report]').addEventListener('click', downloadErrorReport);
        document.querySelector('[data-import-another]').addEventListener('click', resetImport);
        document.querySelector('[data-mark-demo]').addEventListener('change', renderPreview);
        document.querySelector('[data-deactivate-missing]').addEventListener('change', () => {
            updateDeactivationSummary();
            updateApplyButton();
        });
        document.querySelector('[data-skip-errors]').addEventListener('change', updateApplyButton);
        document.querySelectorAll('[data-admin-logout]').forEach((button) => {
            button.addEventListener('click', async () => {
                try {
                    const { response, payload } = await api.request('/api/auth/logout', {
                        method: 'POST',
                    });
                    if (response.ok && payload.success) {
                        window.location.replace(`${projectBase}/auth/login.php`);
                    } else {
                        showMessage(payload.message || 'Could not sign out.');
                    }
                } catch (error) {
                    showMessage(error.message || 'Could not sign out.');
                }
            });
        });
    }

    function initialize() {
        bindEvents();
        document.querySelector('[data-fee-file]').value = '';
        initializePage();
    }

    function pageReady() {
        if (document.body.dataset.page === 'admin-fees-import') initialize();
    }
    document.addEventListener('DOMContentLoaded', pageReady);
})();
