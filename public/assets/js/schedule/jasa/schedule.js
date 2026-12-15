(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sj]');
    const data = window.SJ_DATA;
    if (!root || !Array.isArray(data?.rows)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const rows = data.rows;
    const budgets = data.budgets;
    const state = {
        tab: root.dataset.initialTab,
        year: find('[data-sj-year]').value,
        plant: find('[data-sj-plant]').value,
        search: '',
        detail: false,
        pages: {},
        editId: null,
        budgetId: null,
        noteContext: null,
        noteId: null,
    };

    const approvalLabels = { Lanjut: 'Disetujui', Pending: 'Menunggu', Batal: 'Dibatalkan' };
    const internalStatuses = new Set(data.internalStatuses);
    const approvalStyles = { Lanjut: 'approved', Pending: 'pending', Batal: 'cancelled' };
    const noteLabels = { Pending: 'Menunggu', 'In Progress': t("Diproses"), Selesai: 'Selesai', Penting: 'Penting' };
    const budgetColumns = [
        ['unit', t("Unit Kerja")], ['planned', t("Rencana Anggaran")], ['requested', t("Ajuan")],
        ['requestedPercent', t("Persentase Ajuan")], ['requestedStatus', t("Status Ajuan")],
        ['approved', 'Disetujui'], ['approvedPercent', t("Persentase Disetujui")], ['approvedStatus', t("Status Disetujui")],
    ];
    const detailGroups = [
        [t("Lokasi & Unit Kerja"), [
            ['year', t("Tahun")], ['plant', 'Pabrik'], ['area', 'Area'],
            ['functional_location', 'Functional Location'], ['equipment_name', t("Nama Peralatan")],
            ['equipment_id', t("ID Peralatan")], ['unit', t("Unit Kerja")],
        ]],
        [t("Order Permintaan"), [
            ['notification', t("Notifikasi")], ['description', t("Program Kerja")],
            ['duration', t("Durasi")], ['uom_duration', t("UoM Durasi")], ['qty', 'Quantity'], ['uom_qty', t("UoM Qty")],
            ['price', t("Harga Satuan")], ['total', t("Total Harga")],
        ]],
        [t("Evaluasi"), [
            ['duration_approved', t("Durasi Disetujui")], ['uom_duration_approved', t("UoM Durasi")],
            ['qty_approved', t("Qty Disetujui")], ['uom_qty_approved', t("UoM Qty")],
            ['price_approved', t("Harga Satuan Disetujui")], ['evaluatedTotal', t("Total Harga Disetujui")],
            ['status', t("Status Ajuan")], ['process', t("Proses Pengadaan")],
        ]],
    ];
    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const timestampFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'short', timeStyle: 'short' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'evaluatedTotal']);
    const quantityFields = new Set(['qty', 'qty_approved', 'duration', 'duration_approved']);
    const detailWidths = {
        unit: 10, functional_location: 10, equipment_name: 10, description: 14, status: 8, process: 10,
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    const money = value => 'Rp ' + amountFormatter.format(value);
    const compactMoney = value => 'Rp ' + compactFormatter.format(value);
    const sum = (items, value) => items.reduce((result, item) => result + value(item), 0);
    const total = row => Number(row.qty || 0) * Number(row.price || 0);
    const hasEvaluation = status => status === 'Lanjut' || internalStatuses.has(status);
    const evaluatedTotal = row => !row.draft && hasEvaluation(row.status)
        ? Number(row.qty_approved ?? row.qty ?? 0) * Number(row.price_approved ?? row.price ?? 0)
        : 0;
    const approvedTotal = row => row.status === 'Lanjut' ? evaluatedTotal(row) : 0;
    const ratio = (num, den) => den > 0 ? num / den * 100 : 0;
    const percent = value => amountFormatter.format(Math.round(value * 10) / 10) + '%';
    const statusLabel = row => row.draft ? t("Draf") : (approvalLabels[row.status] ?? row.status);
    const unitKey = (plant, unit) => JSON.stringify([plant, unit.trim().toLocaleLowerCase('id-ID')]);
    const newId = prefix => prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9);
    const detailColumns = detailGroups.flatMap(([, columns]) => columns);

    function statusPill(label, style) {
        return '<span class="sj-pill sj-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sj-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
            '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="bi bi-' + icon + '" aria-hidden="true"></i></button>';
    }

    function periodMatches(item) {
        return String(item.year) === state.year && (!state.plant || item.plant === state.plant);
    }

    function listFor(key) {
        const requestedStatus = { disetujui: 'Lanjut', dibatalkan: 'Batal' }[key];
        return rows.filter(row => {
            if (!periodMatches(row)) return false;
            if (requestedStatus && (row.draft || row.status !== requestedStatus)) return false;
            if (key === 'intern' && (row.draft || !internalStatuses.has(row.status))) return false;
            const text = [row.unit, row.plant, row.description, row.notification, row.equipment_name, statusLabel(row), row.process];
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
            ? t('Menampilkan :start–:end dari :total data', { start: start + 1, end: start + slice.length, total: items.length })
            : t("0 data");
        const pages = Array.from({ length: max }, (_, index) => index + 1).filter(number => number === 1 || number === max || Math.abs(number - page) <= 1);
        const makeButton = (number, label, disabled = false, current = false) =>
            '<button type="button" data-page="' + number + '"' + (disabled ? ' disabled' : '') +
            (current ? ' aria-current="page"' : '') + '>' + label + '</button>';
        controls.pager.innerHTML = makeButton(page - 1, t("Sebelumnya"), page === 1) +
            pages.map((number, index) => (index && number > pages[index - 1] + 1 ? '<span aria-hidden="true">…</span>' : '') + makeButton(number, number, false, number === page)).join('') +
            makeButton(page + 1, t("Berikutnya"), page === max);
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
            empty: find('[data-sj-empty]', scope),
            summary: find('[data-sj-summary]', scope),
            pager: find('[data-sj-pager]', scope),
        };
    }

    function requestColumns(key) {
        const evaluated = key === 'disetujui' || key === 'intern';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['notification', t("Notifikasi")], ['description', t("Program Kerja")],
            [evaluated ? 'duration_approved' : 'duration', evaluated ? t("Durasi Disetujui") : t("Durasi")],
            [evaluated ? 'uom_duration_approved' : 'uom_duration', t("UoM Durasi")],
            [evaluated ? 'qty_approved' : 'qty', evaluated ? t("Qty Disetujui") : 'Qty'],
            [evaluated ? 'uom_qty_approved' : 'uom_qty', t("UoM Qty")],
            [evaluated ? 'price_approved' : 'price', t("Harga Satuan")],
            [evaluated ? 'evaluatedTotal' : 'total', t("Total Harga")],
        ];
        if (key === 'intern' || key === 'rekap') columns.push(['status', t("Status Ajuan")]);
        if (key === 'disetujui' || key === 'rekap') columns.push(['process', t("Proses Pengadaan")]);
        return columns;
    }

    function requestValue(row, key) {
        if (key === 'total') return row.qty != null && row.price != null ? total(row) : null;
        if (key === 'evaluatedTotal') return hasEvaluation(row.status) ? evaluatedTotal(row) : null;
        if (key === 'status') return statusLabel(row);
        return row[key];
    }

    function renderRequest(row, number, columns, detailed = false) {
        const subject = row.description || row.unit;
        const cells = columns.map(([key]) => {
            let value = requestValue(row, key);
            let className = '';
            if (key === 'status') {
                return '<td>' + statusPill(value, row.draft ? 'pending' : (approvalStyles[row.status] ?? 'internal')) + '</td>';
            }
            if (key === 'process' && value) {
                return '<td>' + statusPill(value, row.status === 'Batal' ? 'cancelled' : 'process') + '</td>';
            }
            if (currencyFields.has(key)) {
                if (value != null) value = money(value);
                className = key === 'total' || key === 'evaluatedTotal' ? 'sj-number sj-strong' : 'sj-number';
            } else if (quantityFields.has(key)) {
                className = 'sj-number';
            } else if (key === 'plant') {
                className = 'sj-strong sj-uppercase';
            } else if (key === 'description') {
                className = 'sj-request-text';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && !className.includes('sj-number')
                ? '<span class="sj-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = loadNotes(row.id).length;
        const notes = 'Catatan ' + subject + (count ? ' (' + count + ')' : '');
        return '<tr><td>' + number + '</td>' + cells + '<td class="sj-row-actions"><div>' +
            actionButton('data-sj-note-open', row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            actionButton('data-sj-edit', row.id, 'pencil', 'Edit ' + subject) + '</div></td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sj-table="' + key + '"]');
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
            internal: sum(items.filter(row => internalStatuses.has(row.status)), evaluatedTotal),
            cancelled: sum(items.filter(row => row.status === 'Batal' && !row.draft), total),
        };
        all('[data-sj-list-stat]', box).forEach(node => { node.textContent = money(totals[node.dataset.sjListStat]); });
        if (key === 'rekap') {
            find('[data-sj-summary-table]', box).hidden = detailed;
            find('[data-sj-detail-table]', box).hidden = !detailed;
            all('[data-sj-detail-stat]', box).forEach(stat => { stat.hidden = !detailed; });
            const toggle = find('[data-sj-detail]', box);
            toggle.setAttribute('aria-expanded', String(detailed));
            find('span', toggle).textContent = detailed ? t("Tampilkan Ringkasan") : t("Tampilkan Rincian");
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sj-detail-body]' : '[data-sj-body]', box);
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
        if (planned === 0) return t("Belum Dianggarkan");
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sj-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sj-number">' + values.planned + '</td><td class="sj-number">' + values.requested + '</td><td class="sj-number">' + values.requestedPercent + '</td>' +
            '<td>' + status('requestedStatus') + '</td><td class="sj-number sj-strong">' + values.approved + '</td>' +
            '<td class="sj-number">' + values.approvedPercent + '</td><td>' + status('approvedStatus') + '</td></tr>';
    }

    function setStats(scope, values) {
        all('[data-sj-stat]', scope).forEach(node => { node.textContent = values[node.dataset.sjStat]; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sj-panel="anggaran"]');
        const items = budgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sj-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sj-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderDashboard() {
        const items = rows.filter(row => periodMatches(row) && !row.draft);
        const planned = sum(budgets.filter(periodMatches), item => item.amount);
        const requested = sum(items, total);
        const approved = sum(items, approvedTotal);
        const approvedPercent = ratio(approved, planned);

        setStats(find('[data-sj-panel="dashboard"]'), {
            plannedCompact: compactMoney(planned),
            requestedCompact: compactMoney(requested),
            approvedCompact: compactMoney(approved),
            approvedPercent: planned ? percent(approvedPercent) : '—',
            items: amountFormatter.format(items.length),
            approvedCount: amountFormatter.format(items.filter(row => row.status === 'Lanjut').length),
            internalCount: amountFormatter.format(items.filter(row => internalStatuses.has(row.status)).length),
            cancelledCount: amountFormatter.format(items.filter(row => row.status === 'Batal').length),
        });
        const donut = find('[data-sj-donut]');
        donut.style.setProperty('--sj-progress', Math.min(approvedPercent, 100) + '%');
        donut.setAttribute('aria-label', planned ? 'Persentase anggaran disetujui ' + percent(approvedPercent) : t("Belum ada rencana anggaran"));

        const plants = state.plant ? [state.plant] : data.plants;
        find('[data-sj-plant-total]').textContent = compactMoney(approved);
        find('[data-sj-plant-body]').innerHTML = plants.map(plant => {
            const amount = sum(items.filter(row => row.plant === plant), approvedTotal);
            return '<tr><th scope="row">' + escapeHtml(plant) + '</th><td>' + compactMoney(amount) + '</td><td>' +
                (approved ? percent(ratio(amount, approved)) : '—') + '</td></tr>';
        }).join('');

        const processes = data.processes.map(label => ({ label, amount: sum(items.filter(row => row.process === label), approvedTotal) }));
        const procurementTotal = sum(processes, process => process.amount);
        find('[data-sj-process-total]').textContent = compactMoney(procurementTotal);
        find('[data-sj-process-body]').innerHTML = processes.filter((process, index) => index < 5 || process.amount > 0).map(process =>
            '<tr><th scope="row">' + escapeHtml(process.label) + '</th><td>' + compactMoney(process.amount) +
            '</td><td>' + (procurementTotal ? percent(ratio(process.amount, procurementTotal)) : '—') + '</td></tr>'
        ).join('');

        const box = find('[data-sj-table="dashboard"]');
        renderPage('dashboard', budgetRecap(), find('[data-sj-body]', box), tableControls(box), renderBudgetRow, 5);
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
        all('[data-sj-tab]').forEach(button => {
            const active = button.dataset.sjTab === key;
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            if (active && focus) button.focus();
        });
        all('[data-sj-panel]').forEach(panel => { panel.hidden = panel.dataset.sjPanel !== key; });
        all('[data-sj-show]').forEach(control => { control.hidden = !control.dataset.sjShow.split(' ').includes(mode); });
        const searchInput = find('[data-sj-search]');
        searchInput.placeholder = mode === 'anggaran' ? searchInput.dataset.budgetPlaceholder : searchInput.dataset.listPlaceholder;
        closeExportMenus();
        renderActive();
        const url = new URL(window.location.href);
        url.searchParams.set('tab', key);
        window.history.replaceState(window.history.state, '', url);
    }

    function dialog(name) {
        return find('[data-sj-modal="' + name + '"]');
    }

    function openDialog(name) {
        dialog(name).showModal();
    }

    const editForm = find('[data-sj-edit-form]');
    const editField = key => editForm.elements[key];
    const outputFields = new Set(['total', 'approved_total']);

    function syncEvaluation() {
        const approved = editField('status').value === 'Lanjut';
        editField('process').disabled = !approved;
        editField('process').required = approved;
        syncEditTotals();
    }

    function syncEditTotals() {
        const qty = Number(editField('qty').value);
        const price = Number(editField('price').value);
        const approvedQuantity = Number(editField('qty_approved').value || qty);
        const approvedPrice = Number(editField('price_approved').value || price);
        editField('total').value = amountFormatter.format(qty * price);
        editField('approved_total').value = hasEvaluation(editField('status').value)
            ? amountFormatter.format(approvedQuantity * approvedPrice)
            : '—';
    }

    function openEdit(id) {
        const row = rows.find(item => item.id === id);
        state.editId = row?.id ?? null;
        const defaults = { year: state.year, plant: state.plant, qty: 1, uom_duration: t("Hari"), uom_qty: 'LOT', status: 'Pending' };
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (field.name) field.value = (row ?? defaults)[field.name] ?? '';
        });
        find('[data-sj-edit-mode]').textContent = row ? t("Mode Edit Ajuan") : t("Mode Tambah Ajuan");
        find('[data-sj-draft]').hidden = Boolean(row && row.status !== 'Pending');
        find('[data-sj-edit-error]').hidden = true;
        find('.sj-work-notes', editForm).open = false;
        syncEvaluation();
        openDialog('edit');
    }

    function saveEdit(asDraft) {
        const error = find('[data-sj-edit-error]');
        const record = {};
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || outputFields.has(field.name)) return;
            record[field.name] = field.type === 'number' ? (field.value === '' ? null : Number(field.value)) : field.value.trim();
        });
        record.year = Number(record.year);
        if (asDraft) record.status = 'Pending';
        record.draft = asDraft;

        if (hasEvaluation(record.status)) {
            record.duration_approved ??= record.duration;
            record.uom_duration_approved ||= record.uom_duration;
            record.qty_approved ??= record.qty;
            record.uom_qty_approved ||= record.uom_qty;
            record.price_approved ??= record.price;
        } else {
            record.duration_approved = null;
            record.uom_duration_approved = '';
            record.qty_approved = null;
            record.uom_qty_approved = '';
            record.price_approved = null;
        }

        let message = '';
        if (!record.plant || !record.unit) message = t("Isi pabrik dan unit kerja.");
        else if (!asDraft && [record.area, record.functional_location, record.equipment_name, record.equipment_id, record.notification, record.description, record.uom_duration, record.uom_qty].some(value => !value)) {
            message = t("Lengkapi lokasi, peralatan, notifikasi, program kerja, dan satuan yang wajib diisi.");
        }
        else if (record.uom_duration_approved.toLowerCase() === record.uom_duration.toLowerCase() && record.duration_approved > record.duration) {
            message = t("Durasi disetujui tidak boleh melebihi durasi permintaan untuk satuan yang sama.");
        } else if (record.uom_qty_approved.toLowerCase() === record.uom_qty.toLowerCase() && record.qty_approved > record.qty) {
            message = t("Qty disetujui tidak boleh melebihi qty permintaan untuk satuan yang sama.");
        }
        error.textContent = message;
        error.hidden = !message;
        if (message) return;

        if (record.status !== 'Lanjut') record.process = record.status === 'Batal' ? 'Dibatalkan' : '';
        const previous = rows.find(item => item.id === state.editId);
        const saved = previous
            ? Object.assign(previous, record)
            : { ...record, id: newId('sj-new'), notes: [] };
        if (!previous) rows.unshift(saved);
        dialog('edit').close();
        state.pages[state.tab] = 1;

        if (!listFor(state.tab).includes(saved)) {
            state.year = String(saved.year);
            find('[data-sj-year]').value = state.year;
            if (state.plant && state.plant !== saved.plant) {
                state.plant = saved.plant;
                find('[data-sj-plant]').value = state.plant;
            }
            find('[data-sj-search]').value = '';
            state.search = '';
            state.pages.rekap = 1;
            showTab('rekap', true);
        } else {
            renderActive();
            const button = all('[data-sj-panel]:not([hidden]) [data-sj-edit]').find(node => node.dataset.sjEdit === saved.id);
            (button ?? find('[data-sj-add]')).focus({ preventScroll: true });
        }
        toast(asDraft ? t("Draf disimpan di halaman ini.") : t("Ajuan disimpan di halaman ini."));
    }

    function toast(message) {
        window.Swal?.fire({ toast: true, position: 'top-end', icon: 'success', title: message, timer: 2000, showConfirmButton: false });
    }

    const budgetForm = find('[data-sj-budget-form]');
    const budgetYear = find('[data-sj-budget-year]');
    const budgetSearch = find('[data-sj-budget-search]');

    function managerBudgets() {
        const query = budgetSearch.value.trim().toLowerCase();
        return budgets.filter(item => String(item.year) === budgetYear.value && (!state.plant || item.plant === state.plant) &&
            (item.unit + ' ' + item.plant).toLowerCase().includes(query));
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        find('[data-sj-budget-total]').textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sj-budget-body]'), {
            empty: find('[data-sj-budget-empty]'), summary: find('[data-sj-budget-summary]'), pager: find('[data-sj-budget-pager]'),
        }, (item, index) => '<tr><td>' + index + '</td><td class="sj-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
            '<td class="sj-number sj-strong">' + money(item.amount) + '</td><td><div class="sj-action-group">' +
            actionButton('data-sj-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sj-action-edit') +
            actionButton('data-sj-note-open', 'budget:' + item.id, 'chat-left-text', 'Catatan anggaran ' + item.unit) +
            actionButton('data-sj-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sj-action-delete') + '</div></td></tr>', 8);
    }

    function setBudgetForm(item = null, show = true) {
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !show;
        budgetForm.elements.year.value = budgetYear.value;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        find('[data-sj-budget-form-title]').textContent = item ? t("Edit Anggaran") : t("Tambahkan Anggaran");
        find('[data-sj-budget-error]').hidden = true;
    }

    function openBudget(mode) {
        budgetYear.value = state.year;
        budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        find('[data-sj-budget-mode]').textContent = mode === 'add' ? t("Tambah rencana anggaran sesuai unit kerja") : t("Ubah rencana anggaran sesuai unit kerja");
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
        const error = find('[data-sj-budget-error]');
        const message = !unit ? t("Isi nama unit kerja.") : duplicate ? t("Anggaran unit kerja ini sudah ada untuk pabrik dan tahun yang dipilih.") : '';
        error.textContent = message;
        error.hidden = !message;
        if (message) return;
        if (existing) Object.assign(existing, { year, unit, plant, amount });
        else budgets.unshift({ id: newId('sj-budget'), year, unit, plant, amount });
        budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        setBudgetForm();
        renderBudgetManager();
        renderActive();
    }

    const noteForm = find('[data-sj-note-form]');
    const noteSearch = find('[data-sj-note-search]');
    const noteCache = new Map();

    function loadNotes(id) {
        if (noteCache.has(id)) return noteCache.get(id);
        const defaults = id === 'important' ? data.importantNotes : rows.find(item => item.id === id)?.notes ?? [];
        let saved;
        try { saved = JSON.parse(window.localStorage.getItem('sj-notes:' + id)); } catch { saved = null; }
        const notes = Array.isArray(saved) ? saved : defaults;
        noteCache.set(id, notes.map(note => ({ ...note })));
        return noteCache.get(id);
    }

    function saveNotes(notes) {
        noteCache.set(state.noteContext, notes);
        try { window.localStorage.setItem('sj-notes:' + state.noteContext, JSON.stringify(notes)); } catch { /* Catatan tetap tersedia di halaman ini. */ }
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
        find('[data-sj-important-preview]').textContent = latest?.text ?? t("Belum ada catatan penting.");
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sj-note-body]'), {
            empty: find('[data-sj-note-empty]'), summary: find('[data-sj-note-summary]'), pager: find('[data-sj-note-pager]'),
        }, (note, index) => '<tr><td>' + index + '</td><td class="sj-nowrap">' + escapeHtml(displayDate(note.date)) + '</td><td class="sj-note-content">' +
            escapeHtml(note.text) + '</td><td>' + statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
            '</td><td><div class="sj-action-group">' +
            actionButton('data-sj-note-edit', note.id, 'pencil', t("Edit catatan"), 'sj-action-edit') +
            actionButton('data-sj-note-delete', note.id, 'trash3', t("Hapus catatan"), 'sj-action-delete') + '</div></td></tr>', 5);
    }

    function resetNoteForm(note = null) {
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteContext === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? '';
        find('[data-sj-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        find('[data-sj-note-form-title]').textContent = note ? t("Edit Catatan") : t("Tambahkan Catatan");
        find('[data-sj-note-error]').hidden = true;
    }

    function openNotes(id) {
        state.noteContext = id;
        const row = rows.find(item => item.id === id);
        const budget = budgets.find(item => 'budget:' + item.id === id);
        find('[data-sj-note-context]').textContent = row?.description || budget?.unit || t("Tambahkan informasi atau catatan penting");
        noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        renderNoteManager();
        openDialog('note');
    }

    function submitNote() {
        const fields = noteForm.elements;
        const text = fields.text.value.trim();
        const error = find('[data-sj-note-error]');
        error.textContent = t("Isi informasi atau catatan.");
        error.hidden = Boolean(text);
        if (!text) return;
        const notes = loadNotes(state.noteContext);
        const note = { id: state.noteId ?? newId('sj-note'), date: fields.date.value, status: fields.status.value, text };
        const updated = state.noteId ? notes.map(item => item.id === note.id ? note : item) : [...notes, note];
        noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        saveNotes(updated);
    }

    function report(key, useDetail = false) {
        if (key === 'budget-manager') {
            return {
                title: 'Rencana Anggaran Jasa ' + budgetYear.value,
                headers: ['No.', t("Unit Kerja"), 'Pabrik', t("Rencana Anggaran (Rp)")],
                entries: managerBudgets().map((item, index) => [index + 1, item.unit, item.plant, item.amount]),
            };
        }
        if (key === 'notes') {
            return {
                title: t("Catatan Rencana Kerja Jasa"),
                headers: ['No.', t("Tanggal"), t("Informasi / Catatan"), 'Status'],
                entries: matchingNotes().map((note, index) => [index + 1, displayDate(note.date), note.text, t(noteLabels[note.status] ?? note.status)]),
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
        const labels = {
            disetujui: t("Ajuan Jasa Disetujui"), intern: t("Ajuan Jasa PGO dan TS"),
            dibatalkan: t("Ajuan Jasa Dibatalkan"), rekap: t("Rekap Ajuan Jasa"),
        };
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
        printable.className = 'sj-print-sheet';
        printable.innerHTML = '<h1>' + escapeHtml(sheet.title) + '</h1><p>PT Semen Tonasa · Data contoh</p><table><thead><tr>' +
            sheet.headers.map(label => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr></thead><tbody>' +
            sheet.entries.map(line => '<tr>' + line.map(value => '<td>' + escapeHtml(value ?? '—') + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
        document.body.appendChild(printable);
        document.body.classList.add('sj-printing');
        const cleanup = () => {
            window.removeEventListener('afterprint', cleanup);
            printable.remove();
            document.body.classList.remove('sj-printing');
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
        all('[data-sj-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sj-tab')) return showTab(button.dataset.sjTab);
        if (button.hasAttribute('data-sj-close')) return button.closest('dialog').close();
        if (button.hasAttribute('data-sj-add')) return openEdit(null);
        if (button.hasAttribute('data-sj-draft')) return saveEdit(true);
        if (button.hasAttribute('data-sj-edit')) return openEdit(button.dataset.sjEdit);
        if (button.hasAttribute('data-sj-note-open')) return openNotes(button.dataset.sjNoteOpen);
        if (button.hasAttribute('data-sj-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sj-budget-open')) return openBudget(button.dataset.sjBudgetOpen);

        if (button.hasAttribute('data-sj-refresh')) {
            find('[data-sj-updated]').textContent = timestampFormatter.format(new Date());
            renderActive();
        } else if (button.hasAttribute('data-sj-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sj-csv')) {
            closeExportMenus();
            downloadCsv(report(state.tab, state.tab === 'rekap' && state.detail));
        } else if (button.hasAttribute('data-sj-pdf') || button.hasAttribute('data-sj-print')) {
            closeExportMenus();
            printReport(report(state.tab));
        } else if (button.hasAttribute('data-sj-budget-print')) {
            printReport(report('budget-manager'));
        } else if (button.hasAttribute('data-sj-note-print')) {
            printReport(report('notes'));
        } else if (button.hasAttribute('data-sj-budget-edit')) {
            const item = budgets.find(item => item.id === button.dataset.sjBudgetEdit);
            if (!item) return;
            setBudgetForm(item);
            budgetForm.elements.amount.focus();
        } else if (button.hasAttribute('data-sj-budget-delete')) {
            const index = budgets.findIndex(item => item.id === button.dataset.sjBudgetDelete);
            if (index < 0 || !window.confirm('Hapus rencana anggaran untuk ' + budgets[index].unit + '?')) return;
            if (state.budgetId === budgets[index].id) setBudgetForm();
            budgets.splice(index, 1);
            renderBudgetManager();
            renderActive();
            budgetSearch.focus();
        } else if (button.hasAttribute('data-sj-note-edit')) {
            const note = loadNotes(state.noteContext).find(item => item.id === button.dataset.sjNoteEdit);
            if (!note) return;
            resetNoteForm(note);
            noteForm.elements.text.focus();
        } else if (button.hasAttribute('data-sj-note-delete')) {
            if (!window.confirm(t("Hapus catatan ini dari perangkat?"))) return;
            if (state.noteId === button.dataset.sjNoteDelete) resetNoteForm();
            saveNotes(loadNotes(state.noteContext).filter(note => note.id !== button.dataset.sjNoteDelete));
            noteSearch.focus();
        }
    });

    document.addEventListener('click', event => closeExportMenus(event.target.closest('[data-sj-export-menu]')));
    root.addEventListener('keydown', event => {
        const tab = event.target.closest('[data-sj-tab]');
        if (event.key === 'Escape') closeExportMenus();
        if (!tab || !['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
        const tabs = all('[data-sj-tab]');
        const index = tabs.indexOf(tab);
        const position = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
        showTab(tabs[(position + tabs.length) % tabs.length].dataset.sjTab, true);
        event.preventDefault();
    });

    find('[data-sj-year]').addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        renderActive();
    });
    find('[data-sj-plant]').addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        renderActive();
    });
    find('[data-sj-search]').addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(false);
    });
    ['qty', 'price', 'qty_approved', 'price_approved'].forEach(field => editField(field).addEventListener('input', syncEditTotals));
    editField('status').addEventListener('change', syncEvaluation);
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
        find('[data-sj-note-count]').textContent = event.target.value.length + ' / 500';
    });
    noteSearch.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

    const detailHead = find('[data-sj-detail-head]');
    const columnWidth = field => detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.25);
    const detailWidth = 8 + sum(detailColumns, ([field]) => columnWidth(field));
    detailHead.closest('table').style.setProperty('--sj-detail-width', detailWidth + 'rem');
    detailHead.insertAdjacentHTML('beforebegin', '<colgroup><col style="width:3rem"></colgroup>' + detailGroups.map(([, fields]) =>
        '<colgroup>' + fields.map(([field]) => '<col style="width:' + columnWidth(field) + 'rem">').join('') + '</colgroup>'
    ).join('') + '<colgroup><col style="width:5rem"></colgroup>');
    detailHead.innerHTML = '<tr><th rowspan="2" scope="col">No.</th>' +
        detailGroups.map(([label, fields]) => '<th colspan="' + fields.length + '" scope="colgroup">' + escapeHtml(label) + '</th>').join('') +
        ("<th class=\"sj-row-actions\" rowspan=\"2\" scope=\"col\">" + t("Aksi") + "</th></tr><tr>") +
        detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    showTab(state.tab);
})();
