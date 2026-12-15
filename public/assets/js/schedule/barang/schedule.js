(function () {
    'use strict';

    const root = document.querySelector('[data-sb]');
    const data = window.SB_DATA;
    if (!root || !Array.isArray(data?.rows)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const rows = data.rows;
    const budgets = data.budgets;
    const state = {
        tab: root.dataset.initialTab,
        year: find('[data-sb-year]').value,
        plant: find('[data-sb-plant]').value,
        search: '',
        detail: false,
        stageMode: 'money',
        pages: {},
        editId: null,
        budgetId: null,
        noteContext: null,
        noteId: null,
    };

    const approvalLabels = { Lanjut: 'Disetujui', Pending: 'Menunggu', Batal: 'Dibatalkan' };
    const approvalStyles = { Lanjut: 'approved', Pending: 'pending', Batal: 'cancelled' };
    const noteLabels = { Pending: 'Menunggu', 'In Progress': 'Diproses', Selesai: 'Selesai', Penting: 'Penting' };
    const budgetColumns = [
        ['unit', 'Unit Kerja'], ['planned', 'Rencana Anggaran'], ['requested', 'Ajuan'],
        ['requestedPercent', 'Persentase Ajuan'], ['requestedStatus', 'Status Ajuan'],
        ['approved', 'Disetujui'], ['approvedPercent', 'Persentase Disetujui'], ['approvedStatus', 'Status Disetujui'],
    ];
    const detailTable = find('[data-sb-detail-table] table');
    const detailHeaders = all('th[data-sb-detail-field]', detailTable);
    const detailColumns = detailHeaders.map(cell => [cell.dataset.sbDetailField, cell.textContent.trim()]);
    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const billionFormatter = new Intl.NumberFormat('id-ID', { maximumSignificantDigits: 3 });
    const dateFormatter = new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' });
    const timestampFormatter = new Intl.DateTimeFormat('id-ID', { dateStyle: 'short', timeStyle: 'short' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'approvedTotal']);
    const detailWidths = {
        unit: 10, program: 12, short_text: 12, long_text: 15, mat_group_description: 9,
        equipment_description: 9, usage_plan: 10, link: 9, coo: 9, documents: 10,
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    const money = value => 'Rp ' + amountFormatter.format(value);
    const compactMoney = value => 'Rp ' + compactFormatter.format(value);
    const billionMoney = value => 'Rp ' + billionFormatter.format(value / 1_000_000_000);
    const sum = (items, value) => items.reduce((result, item) => result + value(item), 0);
    const total = row => Number(row.qty || 0) * Number(row.price || 0);
    const approvedTotal = row => row.status === 'Lanjut' && !row.draft
        ? Number(row.qty_approved || 0) * Number(row.price_approved ?? row.price ?? 0)
        : 0;
    const ratio = (num, den) => den > 0 ? num / den * 100 : 0;
    const percent = value => amountFormatter.format(Math.round(value * 10) / 10) + '%';
    const statusLabel = row => row.draft ? 'Draf' : approvalLabels[row.status];
    const unitKey = (plant, unit) => JSON.stringify([plant, unit.trim().toLocaleLowerCase('id-ID')]);
    const newId = prefix => prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9);

    function statusPill(label, style) {
        return '<span class="sb-pill sb-pill--' + style + '">' + escapeHtml(label) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sb-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
            '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="bi bi-' + icon + '" aria-hidden="true"></i></button>';
    }

    function periodMatches(item) {
        return String(item.year) === state.year && (!state.plant || item.plant === state.plant);
    }

    function listFor(key) {
        const requestedStatus = { disetujui: 'Lanjut', dibatalkan: 'Batal' }[key];
        return rows.filter(row => {
            if (!periodMatches(row) || (requestedStatus && (row.draft || row.status !== requestedStatus))) return false;
            const text = [row.unit, row.plant, row.short_text, row.material_no, row.program, statusLabel(row), row.stage];
            return text.join(' ').toLowerCase().includes(state.search);
        });
    }

    function renderPage(key, items, body, controls, renderRow, size = 15) {
        if (!body) return;
        const max = Math.max(1, Math.ceil(items.length / size));
        const page = Math.min(state.pages[key] || 1, max);
        state.pages[key] = page;
        const start = (page - 1) * size;
        const slice = items.slice(start, start + size);
        body.innerHTML = slice.map((row, index) => renderRow(row, start + index + 1)).join('');
        controls.empty.hidden = items.length > 0;
        controls.summary.textContent = items.length
            ? 'Menampilkan ' + (start + 1) + '–' + (start + slice.length) + ' dari ' + items.length + ' data'
            : '0 data';
        const pages = Array.from({ length: max }, (_, index) => index + 1).filter(number => number === 1 || number === max || Math.abs(number - page) <= 1);
        const makeButton = (number, label, disabled = false, current = false) =>
            '<button type="button" data-page="' + number + '"' + (disabled ? ' disabled' : '') +
            (current ? ' aria-current="page"' : '') + '>' + label + '</button>';
        controls.pager.innerHTML = makeButton(page - 1, 'Sebelumnya', page === 1) +
            pages.map((number, index) => (index && number > pages[index - 1] + 1 ? '<span aria-hidden="true">…</span>' : '') + makeButton(number, number, false, number === page)).join('') +
            makeButton(page + 1, 'Berikutnya', page === max);
        controls.pager.onclick = event => {
            const button = event.target.closest('button[data-page]');
            if (!button || button.disabled) return;
            state.pages[key] = Number(button.dataset.page);
            renderPage(key, items, body, controls, renderRow, size);
            find('[aria-current="page"]', controls.pager)?.focus();
        };
    }

    function tableControls(scope) {
        return {
            empty: find('[data-sb-empty]', scope),
            summary: find('[data-sb-summary]', scope),
            pager: find('[data-sb-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', 'Unit Kerja'], ['material_no', 'No. Material Master'],
            ['short_text', 'Deskripsi Singkat Material'], [approved ? 'qty_approved' : 'qty', approved ? 'Jumlah Disetujui' : 'Jumlah'],
            ['uom', 'Satuan'], [approved ? 'price_approved' : 'price', 'Harga Satuan'], [approved ? 'approvedTotal' : 'total', 'Total Harga'],
        ];
        if (key === 'rekap') columns.push(['status', 'Status Ajuan']);
        if (key !== 'dibatalkan') columns.push(['stage', 'Tahap Ajuan']);
        return columns;
    }

    function requestValue(row, key) {
        if (key === 'total') return total(row);
        if (key === 'approvedTotal') return approvedTotal(row);
        if (key === 'price_approved') return row.price_approved ?? row.price;
        if (key === 'status') return statusLabel(row);
        if (key === 'stage' && (row.draft || row.status === 'Batal')) return '';
        return row[key];
    }

    function safeLink(value) {
        try {
            const url = new URL(value);
            if (url.protocol === 'http:' || url.protocol === 'https:') return url.href;
        } catch {
            return null;
        }
        return null;
    }

    function renderRequest(row, number, columns, detailed = false) {
        const material = row.short_text || row.unit;
        const cells = columns.map(([key]) => {
            let value = requestValue(row, key);
            let className = '';
            if (key === 'status') {
                return '<td>' + statusPill(value, row.draft ? 'pending' : approvalStyles[row.status]) + '</td>';
            }
            if (key === 'stage' && value) return '<td>' + statusPill(value, 'stage') + '</td>';
            if (currencyFields.has(key)) {
                value = money(value || 0);
                className = key === 'total' || key === 'approvedTotal' ? 'sb-number sb-strong' : 'sb-number';
            } else if (key === 'plant') {
                className = 'sb-strong sb-uppercase';
            } else if (key === 'short_text') {
                className = 'sb-request-text';
            }
            const link = key === 'link' ? safeLink(value) : null;
            if (link) {
                return '<td><a href="' + escapeHtml(link) + '" target="_blank" rel="noopener noreferrer">Buka tautan</a></td>';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && className.indexOf('sb-number') === -1
                ? '<span class="sb-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = loadNotes(row.id).length;
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        return '<tr><td>' + number + '</td>' + cells + '<td class="sb-row-note">' +
            actionButton('data-sb-note-open', row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            '</td><td class="sb-row-edit">' + actionButton('data-sb-edit', row.id, 'pencil', 'Ubah ' + material) + '</td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sb-table="' + key + '"]');
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
            cancelled: sum(items.filter(row => row.status === 'Batal' && !row.draft), total),
        };
        all('[data-sb-list-stat]', box).forEach(node => { node.textContent = money(totals[node.dataset.sbListStat]); });
        if (key === 'rekap') {
            find('[data-sb-summary-table]', box).hidden = detailed;
            find('[data-sb-detail-table]', box).hidden = !detailed;
            find('[data-sb-detail-totals]', box).hidden = !detailed;
            const toggle = find('[data-sb-detail]', box);
            toggle.setAttribute('aria-expanded', String(detailed));
            find('span', toggle).textContent = detailed ? 'Tampilkan Ringkasan' : 'Tampilkan Rincian';
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sb-detail-body]' : '[data-sb-body]', box);
        renderPage(key, items, body, tableControls(box), (row, index) => renderRequest(row, index, columns, detailed));
    }

    function budgetRecap(search = '') {
        const units = new Map();
        function getUnit(item) {
            const key = unitKey(item.plant, item.unit);
            if (!units.has(key)) units.set(key, { unit: item.unit, plant: item.plant, planned: 0, requested: 0, approved: 0 });
            return units.get(key);
        }
        budgets.filter(periodMatches).forEach(item => { getUnit(item).planned += item.amount; });
        rows.filter(row => periodMatches(row) && !row.draft).forEach(row => {
            const unit = getUnit(row);
            unit.requested += total(row);
            unit.approved += approvedTotal(row);
        });
        return Array.from(units.values()).filter(item => (item.unit + ' ' + item.plant).toLowerCase().includes(search));
    }

    function budgetStatus(planned, amount) {
        if (planned === 0 && amount === 0) return '—';
        if (planned === 0) return 'Belum Dianggarkan';
        return amount > planned ? 'Melebihi' : 'Sesuai';
    }

    function budgetRecord(item) {
        return {
            unit: item.unit,
            planned: money(item.planned),
            requested: money(item.requested),
            requestedPercent: item.planned ? percent(ratio(item.requested, item.planned)) : '—',
            requestedStatus: budgetStatus(item.planned, item.requested),
            approved: money(item.approved),
            approvedPercent: item.planned ? percent(ratio(item.approved, item.planned)) : '—',
            approvedStatus: budgetStatus(item.planned, item.approved),
        };
    }

    function renderBudgetRow(item, index) {
        const values = budgetRecord(item);
        const status = key => values[key] === '—' ? '—'
            : statusPill(values[key], values[key] === 'Sesuai' ? 'approved' : (values[key] === 'Melebihi' ? 'cancelled' : 'pending'));
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sb-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sb-number">' + values.planned + '</td><td class="sb-number">' + values.requested + '</td><td class="sb-number">' + values.requestedPercent + '</td>' +
            '<td>' + status('requestedStatus') + '</td><td class="sb-number sb-strong">' + values.approved + '</td>' +
            '<td class="sb-number">' + values.approvedPercent + '</td><td>' + status('approvedStatus') + '</td></tr>';
    }

    function setStats(scope, values) {
        all('[data-sb-stat]', scope).forEach(node => { node.textContent = values[node.dataset.sbStat]; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sb-panel="anggaran"]');
        const items = budgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sb-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sb-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderDashboard() {
        const items = rows.filter(row => periodMatches(row) && !row.draft);
        const planned = sum(budgets.filter(periodMatches), item => item.amount);
        const requested = sum(items, total);
        const approved = sum(items, approvedTotal);
        const approvedPercent = ratio(approved, planned);

        setStats(find('[data-sb-panel="dashboard"]'), {
            plannedBillion: billionMoney(planned),
            requestedBillion: billionMoney(requested),
            approvedBillion: billionMoney(approved),
            requestedCompact: compactMoney(requested),
            approvedCompact: compactMoney(approved),
            approvedPercent: planned ? percent(approvedPercent) : '—',
            items: amountFormatter.format(items.length),
            approvedCount: amountFormatter.format(items.filter(row => row.status === 'Lanjut').length),
            cancelledCount: amountFormatter.format(items.filter(row => row.status === 'Batal').length),
        });
        const donut = find('[data-sb-donut]');
        donut.style.setProperty('--sb-progress', Math.min(approvedPercent, 100) + '%');
        donut.setAttribute('aria-label', planned ? 'Persentase anggaran disetujui ' + percent(approvedPercent) : 'Belum ada rencana anggaran');

        const plants = state.plant ? [state.plant] : data.plants;
        find('[data-sb-plant-total]').textContent = compactMoney(approved);
        find('[data-sb-plant-body]').innerHTML = plants.map(plant => {
            const amount = sum(items.filter(row => row.plant === plant), approvedTotal);
            return '<tr><th scope="row">' + escapeHtml(plant) + '</th><td>' + compactMoney(amount) + '</td><td>' +
                (approved ? percent(ratio(amount, approved)) : '—') + '</td></tr>';
        }).join('');

        const staged = items.filter(row => row.status !== 'Batal' && data.stages.includes(row.stage));
        const stages = data.stages.map(label => ({ label, value: sum(staged.filter(row => row.stage === label), total) }));
        const stageTotal = sum(stages, stage => stage.value);
        const max = Math.max(...stages.map(stage => stage.value), 0);
        find('[data-sb-stages]').innerHTML = stages.map(stage =>
            '<li><strong class="sb-stage-label">' + escapeHtml(stage.label) + '</strong><span class="sb-bar-track" aria-hidden="true"><i style="--sb-width:' +
            ratio(stage.value, state.stageMode === 'money' ? max : stageTotal) + '%"></i></span><strong class="sb-stage-value">' +
            (state.stageMode === 'money' ? compactMoney(stage.value) : percent(ratio(stage.value, stageTotal))) + '</strong></li>'
        ).join('');

        const box = find('[data-sb-table="dashboard"]');
        renderPage('dashboard', budgetRecap(), find('[data-sb-body]', box), tableControls(box), renderBudgetRow, 5);
        renderImportantPreview();
    }

    function renderActive() {
        if (state.tab === 'dashboard') renderDashboard();
        else if (state.tab === 'anggaran') renderBudgetTab();
        else renderList(state.tab);
    }

    function showTab(key, focus = false) {
        state.tab = key;
        const mode = ['dashboard', 'anggaran'].includes(key) ? key : 'list';
        all('[data-sb-tab]').forEach(button => {
            const active = button.dataset.sbTab === key;
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            if (active && focus) button.focus();
        });
        all('[data-sb-panel]').forEach(panel => { panel.hidden = panel.dataset.sbPanel !== key; });
        all('[data-sb-show]').forEach(control => { control.hidden = !control.dataset.sbShow.split(' ').includes(mode); });
        find('[data-sb-search]').placeholder = mode === 'anggaran' ? 'Cari unit kerja atau pabrik' : 'Unit kerja, material, atau status';
        closeExportMenus();
        renderActive();
        const url = new URL(window.location.href);
        url.searchParams.set('tab', key);
        window.history.replaceState(window.history.state, '', url);
    }

    function dialog(name) {
        return find('[data-sb-modal="' + name + '"]');
    }

    function openDialog(name) {
        dialog(name).showModal();
    }

    const editDialog = dialog('edit');
    const editForm = find('[data-sb-edit-form]', editDialog);
    const editField = key => editForm.elements[key];
    const editLanguage = find('[data-sb-edit-language]', editDialog);
    const editLanguageError = find('[data-sb-edit-language-error]', editDialog);
    const editCopy = JSON.parse(find('[data-sb-edit-copy]', editDialog).textContent);
    const englishAmount = new Intl.NumberFormat('en', { maximumFractionDigits: 2 });
    const editText = key => editCopy[key][editLanguage.value === 'en' ? 1 : 0];
    const editError = find('[data-sb-edit-error]', editForm);
    const drawingInput = find('[data-sb-drawing]', editForm);
    const drawingName = find('[data-sb-drawing-name]', editForm);
    const documentList = find('[data-sb-documents]', editForm);
    const documentChoices = all('[data-sb-document]', documentList);
    const outputFields = new Set(['year', 'qty_price', 'total', 'approved_total']);
    let editIssue = null;

    const catalogFields = {
        equipment_id: ['functional_location', 'equipment_description', 'uom_bom'],
        material_no: ['mat_group', 'mat_group_description', 'mrp_type', 'equipment_type', 'short_text', 'long_text', 'uom'],
    };
    const catalog = Object.fromEntries(Object.entries(catalogFields).map(([key, fields]) => [key, new Map(rows.map(row => [
        String(row[key] ?? '').toUpperCase(), Object.fromEntries(fields.map(field => [field, row[field] ?? ''])),
    ]))]));

    function fillCatalogFields(key) {
        const entry = catalog[key].get(editField(key).value.trim().toUpperCase());
        catalogFields[key].forEach(field => { editField(field).value = entry?.[field] ?? ''; });
    }

    function showDrawingName() {
        const existing = rows.find(row => row.id === state.editId)?.drawing;
        drawingName.textContent = drawingInput.files[0]?.name || existing || editText('empty_file');
    }

    function updateDocumentSelection() {
        const selected = all('[data-sb-document]:checked', documentList);
        editField('documents').value = selected.map(option => option.value).join(', ');
        const labels = selected.map(option => option.labels[0].textContent.trim());
        find('[data-sb-document-summary]', documentList).textContent = labels.join(', ') || editText('pick_documents');
    }

    function fillDocumentSelection(value) {
        all('[data-sb-other-document]', documentList).forEach(label => label.remove());
        const selected = new Set(String(value ?? '').split(',').map(item => item.trim()).filter(Boolean));
        documentChoices.forEach(option => { option.checked = selected.delete(option.value); });
        selected.forEach(value => {
            const label = document.createElement('label');
            label.dataset.sbOtherDocument = '';
            const option = document.createElement('input');
            option.type = 'checkbox';
            option.dataset.sbDocument = '';
            option.value = value;
            option.checked = true;
            label.append(option, ' ' + value);
            find('fieldset', documentList).append(label);
        });
        documentList.open = false;
        updateDocumentSelection();
    }

    function renderEditError() {
        editError.textContent = editIssue ? editText(editIssue.key).replace('{field}', editIssue.field ? editText(editIssue.field.name) : '') : '';
        editError.hidden = !editIssue;
    }

    function setEditError(key, field) {
        editIssue = { key, field };
        renderEditError();
        field?.focus();
    }

    function applyEditLanguage() {
        editDialog.lang = editLanguage.value;
        all('[data-sb-edit-text]', editDialog).forEach(node => { node.textContent = editText(node.dataset.sbEditText); });
        all('[data-sb-edit-label]', editDialog).forEach(node => { node.setAttribute('aria-label', editText(node.dataset.sbEditLabel)); });
        updateDocumentSelection();
        showDrawingName();
        renderEditError();
        syncEditTotals();
    }

    async function saveEditLanguage() {
        const previousLocale = editDialog.lang;
        const locale = editLanguage.value;
        editLanguageError.hidden = true;
        editLanguage.disabled = true;
        applyEditLanguage();

        try {
            const response = await fetch(editLanguage.dataset.saveUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({ locale }),
            });

            if (response.status !== 204) throw new Error('Form language was not saved');
        } catch {
            editLanguage.value = previousLocale;
            applyEditLanguage();
            editLanguageError.textContent = editText('language_error');
            editLanguageError.hidden = false;
        } finally {
            editLanguage.disabled = false;
        }
    }

    function syncEditTotals() {
        const formatter = editLanguage.value === 'en' ? englishAmount : amountFormatter;
        const qty = editField('qty').value;
        const price = editField('price').value;
        const approvedQty = editField('qty_approved').value;
        const approvedPrice = editField('price_approved').value;
        editField('qty_price').value = qty ? formatter.format(qty) : '';
        editField('total').value = qty && price ? formatter.format(qty * price) : '';
        const approved = editField('status').value === 'Lanjut' && approvedQty && approvedPrice;
        editField('approved_total').value = approved ? formatter.format(approvedQty * approvedPrice) : '';
    }

    function openEdit(id) {
        const row = rows.find(item => item.id === id);
        const values = row ?? { year: state.year };
        state.editId = row?.id ?? null;
        all('[data-sb-legacy-option]', editForm).forEach(option => option.remove());
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (!field.name) return;
            const value = String(values[field.name] ?? '');
            if (field instanceof HTMLSelectElement && value && !Array.from(field.options).some(option => option.value === value)) {
                const option = new Option(value, value);
                option.dataset.sbLegacyOption = '';
                field.add(option);
            }
            field.value = value;
        });
        find('[data-sb-edit-mode]', editDialog).dataset.sbEditText = row ? 'edit' : 'add';
        find('[data-sb-draft]').hidden = Boolean(row && row.status !== 'Pending');
        editIssue = null;
        fillDocumentSelection(row?.documents);
        applyEditLanguage();
        openDialog('edit');
    }

    function saveEdit(asDraft) {
        const missingLocation = ['unit', 'plant'].map(editField).find(field => !field.value);
        if (missingLocation) return setEditError('required', missingLocation);
        if (!asDraft) {
            const invalid = Array.from(editForm.elements).find(field => field.name && field.willValidate && !field.validity.valid);
            if (invalid) return setEditError(invalid.validity.valueMissing ? 'required' : 'invalid', invalid);
            if (!editField('short_text').value.trim()) return setEditError('material_missing', editField('material_no'));

            if (editField('status').value === 'Lanjut') {
                const missingEvaluation = ['qty_approved', 'price_approved'].map(editField).find(field => !field.value);
                if (missingEvaluation) return setEditError('required', missingEvaluation);
                if (Number(editField('qty_approved').value) > Number(editField('qty').value)) return setEditError('qty_exceeded', editField('qty_approved'));
            }
        }

        const previous = rows.find(item => item.id === state.editId);
        const record = previous ?? { id: newId('sb-new'), year: Number(state.year), notes: [] };
        Array.from(editForm.elements).forEach(field => {
            if (field.name && !outputFields.has(field.name)) {
                record[field.name] = field.type === 'number' ? (field.value === '' ? null : Number(field.value)) : field.value.trim();
            }
        });
        record.draft = asDraft;
        record.status = asDraft ? 'Pending' : (record.status || 'Pending');
        if (record.status === 'Batal') record.bom_status = 'NO';
        if (drawingInput.files[0]) record.drawing = drawingInput.files[0].name;
        if (!previous) rows.unshift(record);
        dialog('edit').close();
        state.pages[state.tab] = 1;
        if (!listFor(state.tab).includes(record)) {
            find('[data-sb-search]').value = '';
            state.search = '';
            state.pages.rekap = 1;
            showTab('rekap', true);
        } else {
            renderActive();
            const button = all('[data-sb-panel]:not([hidden]) [data-sb-edit]').find(node => node.dataset.sbEdit === record.id);
            (button ?? find('[data-sb-add]')).focus({ preventScroll: true });
        }
        toast(editText(asDraft ? 'draft_saved' : 'request_saved'));
    }

    function toast(message) {
        window.Swal?.fire({ toast: true, position: 'top-end', icon: 'success', title: message, timer: 2000, showConfirmButton: false });
    }

    const budgetForm = find('[data-sb-budget-form]');
    const budgetYear = find('[data-sb-budget-year]');
    const budgetSearch = find('[data-sb-budget-search]');

    function managerBudgets() {
        const query = budgetSearch.value.trim().toLowerCase();
        return budgets.filter(item => String(item.year) === budgetYear.value && (!state.plant || item.plant === state.plant) &&
            (item.unit + ' ' + item.plant).toLowerCase().includes(query));
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        find('[data-sb-budget-total]').textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sb-budget-body]'), {
            empty: find('[data-sb-budget-empty]'), summary: find('[data-sb-budget-summary]'), pager: find('[data-sb-budget-pager]'),
        }, (item, index) => '<tr><td>' + index + '</td><td class="sb-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
            '<td class="sb-number sb-strong">' + money(item.amount) + '</td><td><div class="sb-action-group">' +
            actionButton('data-sb-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sb-action-edit') +
            actionButton('data-sb-note-open', 'budget:' + item.id, 'chat-left-text', 'Catatan anggaran ' + item.unit) +
            actionButton('data-sb-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sb-action-delete') + '</div></td></tr>', 8);
    }

    function setBudgetForm(item = null, show = true) {
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !show;
        budgetForm.elements.year.value = budgetYear.value;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        find('[data-sb-budget-form-title]').textContent = item ? 'Edit Anggaran' : 'Tambahkan Anggaran';
        find('[data-sb-budget-error]').hidden = true;
    }

    function openBudget(mode) {
        budgetYear.value = state.year;
        budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        find('[data-sb-budget-mode]').textContent = mode === 'add' ? 'Tambah rencana anggaran sesuai unit kerja' : 'Ubah rencana anggaran sesuai unit kerja';
        setBudgetForm(null, mode === 'add');
        renderBudgetManager();
        openDialog('budget');
    }

    function saveBudget() {
        const form = budgetForm.elements;
        const unit = form.unit.value.trim();
        const plant = form.plant.value;
        const year = Number(budgetYear.value);
        const amount = Number(form.amount.value);
        const existing = budgets.find(item => item.id === state.budgetId);
        const duplicate = budgets.some(item => item.id !== state.budgetId && item.year === year && unitKey(item.plant, item.unit) === unitKey(plant, unit));
        const error = find('[data-sb-budget-error]');
        const message = !unit ? 'Isi nama unit kerja.' : duplicate ? 'Anggaran unit kerja ini sudah ada untuk pabrik dan tahun yang dipilih.' : '';
        error.textContent = message;
        error.hidden = !message;
        if (message) return;
        if (existing) Object.assign(existing, { year, unit, plant, amount });
        else budgets.unshift({ id: newId('sb-budget'), year, unit, plant, amount });
        budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        setBudgetForm();
        renderBudgetManager();
        renderActive();
    }

    const noteForm = find('[data-sb-note-form]');
    const noteSearch = find('[data-sb-note-search]');
    const noteCache = new Map();

    function loadNotes(id) {
        if (noteCache.has(id)) return noteCache.get(id);
        const defaults = id === 'important' ? data.importantNotes : rows.find(item => item.id === id)?.notes ?? [];
        let saved;
        try { saved = JSON.parse(window.localStorage.getItem('sb-notes:' + id)); } catch { saved = null; }
        const notes = Array.isArray(saved) ? saved : defaults;
        noteCache.set(id, notes.map(note => ({ ...note })));
        return noteCache.get(id);
    }

    function saveNotes(notes) {
        noteCache.set(state.noteContext, notes);
        try { window.localStorage.setItem('sb-notes:' + state.noteContext, JSON.stringify(notes)); } catch { /* Catatan tetap tersedia di halaman ini. */ }
        renderNoteManager();
        if (dialog('budget').open) renderBudgetManager();
        renderActive();
    }

    function latestNotes(notes) {
        return [...notes].reverse().sort((first, second) => String(second.date).localeCompare(String(first.date)));
    }

    function matchingNotes() {
        const query = noteSearch.value.trim().toLowerCase();
        return latestNotes(loadNotes(state.noteContext)).filter(note => note.text.toLowerCase().includes(query));
    }

    function renderImportantPreview() {
        const latest = latestNotes(loadNotes('important'))[0];
        find('[data-sb-important-preview]').textContent = latest?.text ?? 'Belum ada catatan penting.';
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sb-note-body]'), {
            empty: find('[data-sb-note-empty]'), summary: find('[data-sb-note-summary]'), pager: find('[data-sb-note-pager]'),
        }, (note, index) => '<tr><td>' + index + '</td><td class="sb-nowrap">' + escapeHtml(displayDate(note.date)) + '</td><td class="sb-note-content">' +
            escapeHtml(note.text) + '</td><td>' + statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
            '</td><td><div class="sb-action-group">' +
            actionButton('data-sb-note-edit', note.id, 'pencil', 'Edit catatan', 'sb-action-edit') +
            actionButton('data-sb-note-delete', note.id, 'trash3', 'Hapus catatan', 'sb-action-delete') + '</div></td></tr>', 5);
    }

    function resetNoteForm(note = null) {
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteContext === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? '';
        find('[data-sb-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        find('[data-sb-note-form-title]').textContent = note ? 'Edit Catatan' : 'Tambahkan Catatan';
        find('[data-sb-note-error]').hidden = true;
    }

    function openNotes(id) {
        state.noteContext = id;
        const row = rows.find(item => item.id === id);
        const budget = budgets.find(item => 'budget:' + item.id === id);
        find('[data-sb-note-context]').textContent = row?.short_text || budget?.unit || 'Tambahkan informasi atau catatan penting';
        noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        renderNoteManager();
        openDialog('note');
    }

    function submitNote() {
        const fields = noteForm.elements;
        const text = fields.text.value.trim();
        const error = find('[data-sb-note-error]');
        error.textContent = 'Isi informasi atau catatan.';
        error.hidden = Boolean(text);
        if (!text) return;
        const notes = loadNotes(state.noteContext);
        const note = { id: state.noteId ?? newId('sb-note'), date: fields.date.value, status: fields.status.value, text };
        const updated = state.noteId ? notes.map(item => item.id === note.id ? note : item) : [...notes, note];
        noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        saveNotes(updated);
    }

    function report(key, useDetail = false) {
        if (key === 'budget-manager') {
            return {
                title: 'Rencana Anggaran Barang ' + budgetYear.value,
                headers: ['No.', 'Unit Kerja', 'Pabrik', 'Rencana Anggaran (Rp)'],
                entries: managerBudgets().map((item, index) => [index + 1, item.unit, item.plant, item.amount]),
            };
        }
        if (key === 'notes') {
            return {
                title: 'Catatan Rencana Kerja Barang',
                headers: ['No.', 'Tanggal', 'Informasi / Catatan', 'Status'],
                entries: matchingNotes().map((note, index) => [index + 1, displayDate(note.date), note.text, noteLabels[note.status] ?? note.status]),
            };
        }
        if (key === 'anggaran') {
            return {
                title: 'Rencana Anggaran Unit Kerja ' + state.year,
                headers: ['No.', 'Pabrik', ...budgetColumns.map(([, label]) => label)],
                entries: budgetRecap(state.search).map((item, index) => {
                    const values = budgetRecord(item);
                    return [index + 1, item.plant, ...budgetColumns.map(([field]) => item[field] ?? values[field])];
                }),
            };
        }
        const labels = { disetujui: 'Ajuan Barang Disetujui', dibatalkan: 'Ajuan Barang Dibatalkan', rekap: 'Rekap Ajuan Barang' };
        const columns = useDetail ? detailColumns : requestColumns(key);
        return {
            title: labels[key] + ' ' + state.year,
            headers: ['No.', ...columns.map(([, label]) => label)],
            entries: listFor(key).map((row, index) => [index + 1, ...columns.map(([field]) => requestValue(row, field))]),
        };
    }

    function downloadCsv(sheet) {
        const csvCell = value => {
            let text = String(value ?? '');
            if (typeof value === 'string' && /^\s*[=+\-@]/.test(text)) text = "'" + text;
            return '"' + text.replaceAll('"', '""') + '"';
        };
        const content = [sheet.headers, ...sheet.entries].map(line => line.map(csvCell).join(';')).join('\r\n');
        const url = URL.createObjectURL(new Blob(['\uFEFF', content], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = sheet.title.toLowerCase().replaceAll(' ', '-') + '.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    let clearPrintSheet = null;

    function printReport(sheet) {
        clearPrintSheet?.();
        const printable = document.createElement('section');
        printable.className = 'sb-print-sheet';
        printable.innerHTML = '<h1>' + escapeHtml(sheet.title) + '</h1><p>PT Semen Tonasa · Data contoh</p><table><thead><tr>' +
            sheet.headers.map(label => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr></thead><tbody>' +
            sheet.entries.map(line => '<tr>' + line.map(value => '<td>' + escapeHtml(value ?? '—') + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
        document.body.appendChild(printable);
        document.body.classList.add('sb-printing');
        const cleanup = () => {
            window.removeEventListener('afterprint', cleanup);
            printable.remove();
            document.body.classList.remove('sb-printing');
            clearPrintSheet = null;
        };
        clearPrintSheet = cleanup;
        window.addEventListener('afterprint', cleanup, { once: true });
        try {
            window.print();
        } catch (error) {
            cleanup();
            throw error;
        }
    }

    function closeExportMenus(except = null) {
        all('[data-sb-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
    }

    root.addEventListener('click', event => {
        const target = event.target;
        const button = target.closest('button');
        if (target instanceof HTMLDialogElement) {
            const rect = target.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) target.close();
            return;
        }
        if (!button) return;

        if (button.hasAttribute('data-sb-tab')) return showTab(button.dataset.sbTab);
        if (button.hasAttribute('data-sb-close')) return button.closest('dialog').close();
        if (button.hasAttribute('data-sb-add')) return openEdit(null);
        if (button.hasAttribute('data-sb-edit')) return openEdit(button.dataset.sbEdit);
        if (button.hasAttribute('data-sb-note-open')) return openNotes(button.dataset.sbNoteOpen);
        if (button.hasAttribute('data-sb-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sb-budget-open')) return openBudget(button.dataset.sbBudgetOpen);

        if (button.hasAttribute('data-sb-refresh')) {
            find('[data-sb-updated]').textContent = timestampFormatter.format(new Date());
            renderActive();
        } else if (button.hasAttribute('data-sb-stage-mode')) {
            state.stageMode = button.dataset.sbStageMode;
            all('[data-sb-stage-mode]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            renderDashboard();
        } else if (button.hasAttribute('data-sb-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sb-csv')) {
            closeExportMenus();
            downloadCsv(report(state.tab, state.tab === 'rekap' && state.detail));
        } else if (button.hasAttribute('data-sb-pdf') || button.hasAttribute('data-sb-print')) {
            closeExportMenus();
            printReport(report(state.tab));
        } else if (button.hasAttribute('data-sb-budget-print')) {
            printReport(report('budget-manager'));
        } else if (button.hasAttribute('data-sb-note-print')) {
            printReport(report('notes'));
        } else if (button.hasAttribute('data-sb-budget-edit')) {
            const item = budgets.find(item => item.id === button.dataset.sbBudgetEdit);
            if (!item) return;
            setBudgetForm(item);
            budgetForm.elements.amount.focus();
        } else if (button.hasAttribute('data-sb-budget-delete')) {
            const index = budgets.findIndex(item => item.id === button.dataset.sbBudgetDelete);
            if (index < 0 || !window.confirm('Hapus rencana anggaran untuk ' + budgets[index].unit + '?')) return;
            if (state.budgetId === budgets[index].id) setBudgetForm();
            budgets.splice(index, 1);
            renderBudgetManager();
            renderActive();
            budgetSearch.focus();
        } else if (button.hasAttribute('data-sb-note-edit')) {
            const note = loadNotes(state.noteContext).find(item => item.id === button.dataset.sbNoteEdit);
            if (!note) return;
            resetNoteForm(note);
            noteForm.elements.text.focus();
        } else if (button.hasAttribute('data-sb-note-delete')) {
            if (!window.confirm('Hapus catatan ini dari perangkat?')) return;
            if (state.noteId === button.dataset.sbNoteDelete) resetNoteForm();
            saveNotes(loadNotes(state.noteContext).filter(note => note.id !== button.dataset.sbNoteDelete));
            noteSearch.focus();
        }
    });

    document.addEventListener('click', event => closeExportMenus(event.target.closest('[data-sb-export-menu]')));
    root.addEventListener('keydown', event => {
        const tab = event.target.closest('[data-sb-tab]');
        if (event.key === 'Escape') closeExportMenus();
        if (!tab || !['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
        const tabs = all('[data-sb-tab]');
        const index = tabs.indexOf(tab);
        const position = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
        showTab(tabs[(position + tabs.length) % tabs.length].dataset.sbTab, true);
        event.preventDefault();
    });

    find('[data-sb-year]').addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        renderActive();
    });
    find('[data-sb-plant]').addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        renderActive();
    });
    find('[data-sb-search]').addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(false);
    });
    editForm.addEventListener('input', event => {
        if (editIssue?.field !== event.target) return;
        editIssue = null;
        renderEditError();
    });
    find('[data-sb-draft]', editForm).addEventListener('click', () => saveEdit(true));
    editLanguage.addEventListener('change', saveEditLanguage);
    documentList.addEventListener('change', updateDocumentSelection);
    Object.keys(catalogFields).forEach(key => editField(key).addEventListener('input', () => fillCatalogFields(key)));
    ['qty', 'price', 'qty_approved', 'price_approved', 'status'].forEach(field => editField(field).addEventListener('input', syncEditTotals));
    drawingInput.addEventListener('change', showDrawingName);
    budgetForm.addEventListener('submit', event => { event.preventDefault(); saveBudget(); });
    budgetForm.addEventListener('reset', event => { event.preventDefault(); setBudgetForm(); });
    budgetYear.addEventListener('change', () => {
        state.pages['manage-budget'] = 1;
        setBudgetForm(null, !budgetForm.hidden);
        renderBudgetManager();
    });
    budgetSearch.addEventListener('input', () => {
        state.pages['manage-budget'] = 1;
        renderBudgetManager();
    });
    noteForm.addEventListener('submit', event => { event.preventDefault(); submitNote(); });
    noteForm.addEventListener('reset', event => { event.preventDefault(); resetNoteForm(); });
    noteForm.elements.text.addEventListener('input', event => {
        find('[data-sb-note-count]').textContent = event.target.value.length + ' / 500';
    });
    noteSearch.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

    const detailWidth = sum(all('[data-sb-detail-col]', detailTable), column => {
        const field = column.dataset.sbDetailCol;
        const width = detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.25);
        column.style.width = width + 'rem';
        return width;
    });
    detailTable.style.setProperty('--sb-detail-data-width', detailWidth + 'rem');
    showTab(state.tab);
})();
