(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sj]');
    let data = window.SJ_DATA;
    if (!root || !data || !Array.isArray(data.rows)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let rows = data.rows;
    let budgets = Array.isArray(data.budgets) ? data.budgets : [];
    let importantNotes = Array.isArray(data.importantNotes) ? data.importantNotes : [];
    let dashboardData = data.dashboard ?? null;
    let budgetRecapData = Array.isArray(data.budgetRecap) ? data.budgetRecap : [];
    let managerBudgetsList = [...budgets];
    let currentNotes = [];
    let canManage = Boolean(data.canManage);
    const endpoints = data.endpoints || {};

    const state = {
        tab: root.dataset.initialTab || 'dashboard',
        year: find('[data-sj-year]')?.value || String(data.selectedYear ?? ''),
        plant: find('[data-sj-plant]')?.value || '',
        search: '',
        detail: false,
        pages: {},
        editId: null,
        budgetId: null,
        noteScope: 'important',
        noteReferenceId: null,
        noteId: null,
        busy: false,
    };

    const approvalLabels = { Lanjut: 'Disetujui', Pending: 'Menunggu', Batal: 'Dibatalkan' };
    const internalStatuses = new Set(Array.isArray(data.internalStatuses) ? data.internalStatuses : ['PGO', 'TS', 'BMS']);
    const approvalStyles = { Lanjut: 'approved', Pending: 'pending', Batal: 'cancelled' };
    const noteLabels = { Pending: 'Menunggu', 'In Progress': t('Diproses'), Selesai: 'Selesai', Penting: 'Penting' };
    const detailGroups = [
        [t('Lokasi & Unit Kerja'), [
            ['year', t('Tahun')], ['plant', 'Pabrik'], ['area', 'Area'],
            ['functional_location', 'Functional Location'], ['equipment_name', t('Nama Peralatan')],
            ['equipment_id', t('ID Peralatan')], ['unit', t('Unit Kerja')],
        ]],
        [t('Order Permintaan'), [
            ['notification', t('Notifikasi')], ['description', t('Program Kerja')],
            ['duration', t('Durasi')], ['uom_duration', t('UoM Durasi')], ['qty', 'Quantity'], ['uom_qty', t('UoM Qty')],
            ['price', t('Harga Satuan')], ['total', t('Total Harga')],
        ]],
        [t('Evaluasi'), [
            ['duration_approved', t('Durasi Disetujui')], ['uom_duration_approved', t('UoM Durasi')],
            ['qty_approved', t('Qty Disetujui')], ['uom_qty_approved', t('UoM Qty')],
            ['price_approved', t('Harga Satuan Disetujui')], ['evaluatedTotal', t('Total Harga Disetujui')],
            ['status', t('Status Ajuan')], ['process', t('Proses Pengadaan')],
            ['detail', t('Rincian Lingkup Pekerjaan')], ['evaluation_note', t('Catatan Evaluasi')],
        ]],
    ];
    const detailColumns = detailGroups.flatMap(([, columns]) => columns);
    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'evaluatedTotal']);
    const quantityFields = new Set(['qty', 'qty_approved', 'duration', 'duration_approved']);
    const detailWidths = {
        unit: 10, functional_location: 10, equipment_name: 10, description: 14, status: 8, process: 10, detail: 14, evaluation_note: 14,
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    const money = value => 'Rp ' + amountFormatter.format(Number(value || 0));
    const compactMoney = value => 'Rp ' + compactFormatter.format(Number(value || 0));
    const sum = (items, value) => items.reduce((result, item) => result + Number(value(item) || 0), 0);
    const hasEvaluation = status => status === 'Lanjut' || internalStatuses.has(status);
    const total = row => row.total_price != null ? Number(row.total_price) : Number(row.qty || 0) * Number(row.price || 0);
    const evaluatedTotal = row => row.evaluated_total_price != null
        ? Number(row.evaluated_total_price)
        : (!row.draft && hasEvaluation(row.status)
            ? Number(row.qty_approved ?? row.qty ?? 0) * Number(row.price_approved ?? row.price ?? 0)
            : 0);
    const approvedTotal = row => row.approved_total_price != null
        ? Number(row.approved_total_price)
        : (row.status === 'Lanjut' && !row.draft ? evaluatedTotal(row) : 0);
    const percent = value => amountFormatter.format(Math.round(Number(value) * 10) / 10) + '%';
    const statusLabel = row => row.draft ? t('Draf') : (approvalLabels[row.status] ?? row.status);

    function statusPill(label, style) {
        return '<span class="sj-pill sj-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sj-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
            '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="bi bi-' + icon + '" aria-hidden="true"></i></button>';
    }

    function toast(message, icon = 'success') {
        if (window.Swal?.fire) {
            window.Swal.fire({ toast: true, position: 'top-end', icon, title: message, timer: 2400, showConfirmButton: false });
        }
    }

    function buildQueryUrl(base, params) {
        if (!base) return '#';
        const url = new URL(base, window.location.origin);
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                url.searchParams.set(key, String(value));
            }
        });
        return url.toString();
    }

    async function apiRequest(url, options = {}) {
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };
        const method = (options.method || 'GET').toUpperCase();
        if (method !== 'GET' && method !== 'HEAD') {
            headers['X-CSRF-TOKEN'] = csrfToken();
        }
        const isFormData = options.body instanceof FormData;
        if (options.body && !isFormData && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(url, {
            method,
            headers,
            body: options.body && !isFormData && typeof options.body !== 'string'
                ? JSON.stringify(options.body)
                : options.body,
            credentials: 'same-origin',
        });

        if (response.status === 204) {
            return { ok: true, status: 204, payload: null };
        }

        let payload = null;
        try {
            payload = await response.json();
        } catch {
            payload = null;
        }

        if (!response.ok) {
            const firstFieldError = payload?.errors
                ? Object.values(payload.errors).flat().find(Boolean)
                : null;
            const message = firstFieldError
                || payload?.message
                || (response.status === 419
                    ? 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                    : response.status === 403
                        ? 'Anda tidak memiliki hak akses untuk mengubah data ini.'
                        : 'Permintaan gagal diproses oleh server.');
            const error = new Error(message);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return { ok: true, status: response.status, payload };
    }

    function setButtonBusy(button, busy) {
        if (!button) return;
        button.disabled = busy;
        button.setAttribute('aria-busy', String(busy));
    }

    // Katalog peralatan dari MasterDataRecord & daftar Unit Kerja dari WOMS + OrganizationSection.
    let equipmentMap = new Map();

    function rebuildCatalogs() {
        equipmentMap = new Map();
        (data.equipmentCatalog || []).forEach(item => {
            if (item.equipment_id) {
                equipmentMap.set(String(item.equipment_id).trim().toUpperCase(), item);
            }
        });

        const eqList = document.getElementById('sj-equipment-options');
        if (eqList) {
            eqList.innerHTML = (data.equipmentCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.equipment_id) + '" label="' + escapeHtml(item.equipment_name || '') + '"></option>')
                .join('');
        }
        const unitList = document.getElementById('sj-unit-options');
        if (unitList && Array.isArray(data.units)) {
            unitList.innerHTML = data.units
                .map(unit => '<option value="' + escapeHtml(unit) + '"></option>')
                .join('');
        }
    }

    function syncPermissionsUi() {
        all('[data-sj-budget-open="edit"]').forEach(btn => { btn.hidden = !canManage; });
    }

    function applyState(nextData) {
        if (!nextData) return;
        data = nextData;
        rows = Array.isArray(data.rows) ? data.rows : [];
        budgets = Array.isArray(data.budgets) ? data.budgets : [];
        importantNotes = Array.isArray(data.importantNotes) ? data.importantNotes : [];
        dashboardData = data.dashboard ?? null;
        budgetRecapData = Array.isArray(data.budgetRecap) ? data.budgetRecap : [];
        canManage = Boolean(data.canManage);
        window.SJ_DATA = data;

        const updatedEl = find('[data-sj-updated]');
        if (updatedEl) {
            updatedEl.textContent = data.updatedAt || t('Belum ada data');
        }
        rebuildCatalogs();
        syncPermissionsUi();
    }

    async function fetchState(year = state.year, plant = state.plant) {
        if (!endpoints.data) {
            renderActive();
            return;
        }
        const url = buildQueryUrl(endpoints.data, { year, plant });
        const { payload } = await apiRequest(url);
        if (payload?.data) {
            applyState(payload.data);
            renderActive();
        }
    }

    function listFor(key) {
        const requestedStatus = { disetujui: 'Lanjut', dibatalkan: 'Batal' }[key];
        return rows.filter(row => {
            if (requestedStatus && (row.draft || row.status !== requestedStatus)) return false;
            if (key === 'intern' && (row.draft || !internalStatuses.has(row.status))) return false;
            if (!state.search) return true;
            const text = [
                row.unit, row.plant, row.description, row.notification,
                row.equipment_name, row.equipment_id, statusLabel(row), t(statusLabel(row)), row.process,
            ];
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
        if (controls.empty) controls.empty.hidden = items.length > 0;
        if (controls.summary) {
            controls.summary.textContent = items.length
                ? t('Menampilkan :start–:end dari :total data', { start: start + 1, end: start + slice.length, total: items.length })
                : t('0 data');
        }
        if (!controls.pager) return;
        const pages = Array.from({ length: max }, (_, index) => index + 1).filter(number => number === 1 || number === max || Math.abs(number - page) <= 1);
        const makeButton = (number, label, disabled = false, current = false) =>
            '<button type="button" data-page="' + number + '"' + (disabled ? ' disabled' : '') +
            (current ? ' aria-current="page"' : '') + '>' + label + '</button>';
        controls.pager.innerHTML = makeButton(page - 1, t('Sebelumnya'), page === 1) +
            pages.map((number, index) => (index && number > pages[index - 1] + 1 ? '<span aria-hidden="true">…</span>' : '') + makeButton(number, number, false, number === page)).join('') +
            makeButton(page + 1, t('Berikutnya'), page === max);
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
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['notification', t('Notifikasi')], ['description', t('Program Kerja')],
            [evaluated ? 'duration_approved' : 'duration', evaluated ? t('Durasi Disetujui') : t('Durasi')],
            [evaluated ? 'uom_duration_approved' : 'uom_duration', t('UoM Durasi')],
            [evaluated ? 'qty_approved' : 'qty', evaluated ? t('Qty Disetujui') : 'Qty'],
            [evaluated ? 'uom_qty_approved' : 'uom_qty', t('UoM Qty')],
            [evaluated ? 'price_approved' : 'price', t('Harga Satuan')],
            [evaluated ? 'evaluatedTotal' : 'total', t('Total Harga')],
        ];
        if (key === 'intern' || key === 'rekap') columns.push(['status', t('Status Ajuan')]);
        if (key === 'disetujui' || key === 'rekap') columns.push(['process', t('Proses Pengadaan')]);
        return columns;
    }

    function requestValue(row, key) {
        if (key === 'total') return row.qty != null && row.price != null ? total(row) : null;
        if (key === 'evaluatedTotal') return !row.draft && hasEvaluation(row.status) ? evaluatedTotal(row) : null;
        if (key === 'price_approved') return !row.draft && hasEvaluation(row.status) ? (row.price_approved ?? row.price) : row.price_approved;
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
        const count = Number(row.notes_count || 0);
        const notes = 'Catatan ' + subject + (count ? ' (' + count + ')' : '');
        const editBtn = canManage ? actionButton('data-sj-edit', row.id, 'pencil', 'Edit ' + subject) : '';
        return '<tr><td>' + number + '</td>' + cells + '<td class="sj-row-actions"><div>' +
            actionButton('data-sj-note-open', 'request:' + row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            editBtn + '</div></td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sj-table="' + key + '"]');
        if (!box) return;
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
            internal: sum(items.filter(row => !row.draft && internalStatuses.has(row.status)), evaluatedTotal),
            cancelled: sum(items.filter(row => row.status === 'Batal' && !row.draft), total),
        };
        all('[data-sj-list-stat]', box).forEach(node => { node.textContent = money(totals[node.dataset.sjListStat]); });
        if (key === 'rekap') {
            find('[data-sj-summary-table]', box).hidden = detailed;
            find('[data-sj-detail-table]', box).hidden = !detailed;
            all('[data-sj-detail-stat]', box).forEach(stat => { stat.hidden = !detailed; });
            const toggle = find('[data-sj-detail]', box);
            toggle.setAttribute('aria-expanded', String(detailed));
            find('span', toggle).textContent = detailed ? t('Tampilkan Ringkasan') : t('Tampilkan Rincian');
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sj-detail-body]' : '[data-sj-body]', box);
        renderPage(key, items, body, tableControls(box), (row, index) => renderRequest(row, index, columns, detailed));
    }

    function filteredBudgetRecap(search = '') {
        if (!search) return budgetRecapData;
        return budgetRecapData.filter(item => (item.unit + ' ' + item.plant).toLowerCase().includes(search));
    }

    function renderBudgetRow(item, index) {
        const status = label => label === '—' ? '—'
            : statusPill(label, label === 'Sesuai' ? 'approved' : (label === 'Melebihi' ? 'cancelled' : 'pending'));
        const reqPct = item.requested_percent != null ? percent(item.requested_percent) : '—';
        const appPct = item.approved_percent != null ? percent(item.approved_percent) : '—';
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sj-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sj-number">' + money(item.planned) + '</td><td class="sj-number">' + money(item.requested) + '</td><td class="sj-number">' + reqPct + '</td>' +
            '<td>' + status(item.requested_status) + '</td><td class="sj-number sj-strong">' + money(item.approved) + '</td>' +
            '<td class="sj-number">' + appPct + '</td><td>' + status(item.approved_status) + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sj-stat]', scope).forEach(node => { node.textContent = values[node.dataset.sjStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sj-panel="anggaran"]');
        if (!panel) return;
        const items = filteredBudgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sj-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sj-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderDashboard() {
        const panel = find('[data-sj-panel="dashboard"]');
        if (!panel) return;
        const dash = dashboardData || {
            planned: 0, requested: 0, approved: 0, internal_total: 0, cancelled: 0, approved_percent: null,
            items_count: 0, approved_count: 0, internal_count: 0, cancelled_count: 0, plants: [], processes: [],
        };
        const approvedPercent = dash.approved_percent ?? 0;

        setStats(panel, {
            plannedCompact: compactMoney(dash.planned),
            requestedCompact: compactMoney(dash.requested),
            approvedCompact: compactMoney(dash.approved),
            approvedPercent: dash.planned > 0 && dash.approved_percent != null ? percent(dash.approved_percent) : '—',
            items: amountFormatter.format(dash.items_count),
            approvedCount: amountFormatter.format(dash.approved_count),
            internalCount: amountFormatter.format(dash.internal_count),
            cancelledCount: amountFormatter.format(dash.cancelled_count),
        });

        const donut = find('[data-sj-donut]');
        if (donut) {
            donut.style.setProperty('--sj-progress', Math.min(Math.max(approvedPercent, 0), 100) + '%');
            donut.setAttribute('aria-label', dash.planned > 0
                ? 'Persentase anggaran disetujui ' + percent(approvedPercent)
                : t('Belum ada rencana anggaran'));
        }

        // Ajuan Tiap Pabrik = (Disetujui Pabrik / Ajuan Pabrik) * 100% sesuai PDF.
        find('[data-sj-plant-total]').textContent = compactMoney(dash.approved);
        find('[data-sj-plant-body]').innerHTML = (dash.plants || []).map(entry =>
            '<tr><th scope="row">' + escapeHtml(entry.plant) + '</th><td>' + compactMoney(entry.approved) + '</td><td>' +
            (entry.percent != null ? percent(entry.percent) : '—') + '</td></tr>'
        ).join('');

        // Proses Pengadaan = (Total Disetujui per Proses / Total Disetujui) * 100%.
        const processes = dash.processes || [];
        find('[data-sj-process-total]').textContent = compactMoney(dash.approved);
        find('[data-sj-process-body]').innerHTML = processes
            .filter((entry, index) => index < 5 || Number(entry.approved || 0) > 0)
            .map(entry =>
                '<tr><th scope="row">' + escapeHtml(entry.process) + '</th><td>' + compactMoney(entry.approved) +
                '</td><td>' + (entry.percent != null ? percent(entry.percent) : '—') + '</td></tr>'
            ).join('');

        // Rekap Ajuan Unit Kerja di Dashboard: terurut overrun tertinggi, 10 baris/halaman.
        const box = find('[data-sj-table="dashboard"]');
        renderPage('dashboard', budgetRecapData, find('[data-sj-body]', box), tableControls(box), renderBudgetRow, 10);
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
        if (searchInput) {
            searchInput.placeholder = mode === 'anggaran' ? searchInput.dataset.budgetPlaceholder : searchInput.dataset.listPlaceholder;
        }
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
        dialog(name)?.showModal();
    }

    // === MODAL EDIT AJUAN JASA ===
    const editForm = find('[data-sj-edit-form]');
    const editField = key => editForm.elements[key];
    const outputFields = new Set(['total', 'approved_total']);

    function fillEquipmentFromCatalog() {
        const entry = equipmentMap.get(editField('equipment_id').value.trim().toUpperCase());
        if (!entry) return;
        if (entry.functional_location) editField('functional_location').value = entry.functional_location;
        if (entry.equipment_name) editField('equipment_name').value = entry.equipment_name;
        if (entry.area && !editField('area').value.trim()) editField('area').value = entry.area;
    }

    function syncEvaluation() {
        const approved = editField('status').value === 'Lanjut';
        editField('process').disabled = !approved;
        editField('process').required = approved;
        if (!approved) editField('process').value = '';
        syncEditTotals();
    }

    function syncEditTotals() {
        const qty = Number(editField('qty').value || 0);
        const price = Number(editField('price').value || 0);
        const approvedQuantity = Number(editField('qty_approved').value || qty);
        const approvedPrice = Number(editField('price_approved').value !== '' ? editField('price_approved').value : price);
        editField('total').value = editField('qty').value && editField('price').value !== ''
            ? amountFormatter.format(qty * price)
            : '';
        editField('approved_total').value = hasEvaluation(editField('status').value)
            ? amountFormatter.format(approvedQuantity * approvedPrice)
            : '—';
    }

    function openEdit(id) {
        if (!canManage) return;
        const row = rows.find(item => String(item.id) === String(id));
        state.editId = row?.id ?? null;
        const defaults = { year: state.year, plant: state.plant, qty: 1, uom_duration: t('Hari'), uom_qty: 'LOT', status: 'Pending' };
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (!field.name) return;
            const value = (row ?? defaults)[field.name];
            field.value = value ?? '';
        });
        find('[data-sj-edit-mode]').textContent = row ? t('Mode Edit Ajuan') : t('Mode Tambah Ajuan');
        find('[data-sj-draft]').hidden = Boolean(row && !row.draft && row.status !== 'Pending');
        find('[data-sj-edit-error]').hidden = true;
        const workNotes = find('.sj-work-notes', editForm);
        if (workNotes) workNotes.open = Boolean(row && (row.detail || row.evaluation_note));
        syncEvaluation();
        openDialog('edit');
    }

    async function saveEdit(asDraft) {
        if (state.busy || !canManage) return;
        const error = find('[data-sj-edit-error]');
        const record = {};
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || outputFields.has(field.name)) return;
            record[field.name] = field.type === 'number' ? (field.value === '' ? null : Number(field.value)) : field.value.trim();
        });
        record.year = Number(record.year || state.year);
        record.is_draft = Boolean(asDraft);
        if (asDraft) record.status = 'Pending';

        if (!asDraft && hasEvaluation(record.status)) {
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
        if (!record.plant || !record.unit) {
            message = t('Isi pabrik dan unit kerja.');
        } else if (!asDraft && [
            record.area, record.functional_location, record.equipment_name,
            record.equipment_id, record.notification, record.description,
            record.uom_duration, record.uom_qty,
        ].some(value => !value)) {
            message = t('Lengkapi lokasi, peralatan, notifikasi, program kerja, dan satuan yang wajib diisi.');
        } else if (!asDraft && (!(record.duration > 0) || !(record.qty > 0) || record.price === null || record.price < 0)) {
            message = t('Isi durasi, quantity (> 0), dan harga satuan yang valid.');
        } else if (!asDraft && record.status === 'Lanjut' && !record.process) {
            message = t('Proses pengadaan wajib dipilih saat status Disetujui.');
        } else if (
            !asDraft
            && hasEvaluation(record.status)
            && record.uom_duration_approved.toLowerCase() === record.uom_duration.toLowerCase()
            && record.duration_approved > record.duration
        ) {
            message = t('Durasi disetujui tidak boleh melebihi durasi permintaan untuk satuan yang sama.');
        } else if (
            !asDraft
            && hasEvaluation(record.status)
            && record.uom_qty_approved.toLowerCase() === record.uom_qty.toLowerCase()
            && record.qty_approved > record.qty
        ) {
            message = t('Qty disetujui tidak boleh melebihi qty permintaan untuk satuan yang sama.');
        }

        error.textContent = message;
        error.hidden = !message;
        if (message) return;

        if (record.status !== 'Lanjut') {
            record.process = record.status === 'Batal' ? 'Dibatalkan' : '';
        }
        if (state.plant) {
            record.filter_plant = state.plant;
        }

        const isUpdate = state.editId !== null;
        const url = isUpdate
            ? endpoints.requestsBase + '/' + encodeURIComponent(state.editId)
            : endpoints.requestsStore;
        const submitBtn = editForm.querySelector('button[type="submit"]');
        const draftBtn = find('[data-sj-draft]', editForm);

        state.busy = true;
        setButtonBusy(submitBtn, true);
        setButtonBusy(draftBtn, true);

        try {
            const { payload } = await apiRequest(url, {
                method: isUpdate ? 'PUT' : 'POST',
                body: record,
            });
            if (payload?.data) applyState(payload.data);
            const savedRecord = payload?.record;
            dialog('edit').close();
            state.pages[state.tab] = 1;

            if (savedRecord && String(savedRecord.year) !== String(state.year)) {
                state.year = String(savedRecord.year);
                const yearSelect = find('[data-sj-year]');
                if (yearSelect) yearSelect.value = state.year;
            }
            if (savedRecord && state.plant && state.plant !== savedRecord.plant) {
                state.plant = savedRecord.plant;
                const plantSelect = find('[data-sj-plant]');
                if (plantSelect) plantSelect.value = state.plant;
                await fetchState(state.year, state.plant);
            }

            if (savedRecord && !listFor(state.tab).some(item => String(item.id) === String(savedRecord.id))) {
                const searchInput = find('[data-sj-search]');
                if (searchInput) searchInput.value = '';
                state.search = '';
                state.pages.rekap = 1;
                showTab('rekap', true);
            } else {
                renderActive();
                const button = all('[data-sj-panel]:not([hidden]) [data-sj-edit]')
                    .find(node => String(node.dataset.sjEdit) === String(savedRecord?.id));
                (button ?? find('[data-sj-add]'))?.focus({ preventScroll: true });
            }
            toast(payload?.message || (asDraft ? t('Draf ajuan jasa tersimpan.') : t('Ajuan jasa tersimpan.')));
        } catch (err) {
            error.textContent = err.message || 'Gagal menyimpan ajuan jasa.';
            error.hidden = false;
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
            setButtonBusy(draftBtn, false);
        }
    }

    // === MODAL KELOLA ANGGARAN JASA ===
    const budgetForm = find('[data-sj-budget-form]');
    const budgetYear = find('[data-sj-budget-year]');
    const budgetSearch = find('[data-sj-budget-search]');

    function managerBudgets() {
        const query = budgetSearch.value.trim().toLowerCase();
        return managerBudgetsList.filter(item =>
            String(item.year) === budgetYear.value
            && (!state.plant || item.plant === state.plant)
            && (item.unit + ' ' + item.plant).toLowerCase().includes(query)
        );
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        find('[data-sj-budget-total]').textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sj-budget-body]'), {
            empty: find('[data-sj-budget-empty]'), summary: find('[data-sj-budget-summary]'), pager: find('[data-sj-budget-pager]'),
        }, (item, index) => {
            const count = Number(item.notes_count || 0);
            const actions = [
                canManage ? actionButton('data-sj-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sj-action-edit') : '',
                actionButton('data-sj-note-open', 'budget:' + item.id, count ? 'chat-left-text-fill' : 'chat-left-text', 'Catatan anggaran ' + item.unit),
                canManage ? actionButton('data-sj-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sj-action-delete') : '',
            ].join('');
            return '<tr><td>' + index + '</td><td class="sj-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
                '<td class="sj-number sj-strong">' + money(item.amount) + '</td><td><div class="sj-action-group">' + actions + '</div></td></tr>';
        }, 8);
    }

    function setBudgetForm(item = null, show = true) {
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !canManage || !show;
        budgetForm.elements.year.value = budgetYear.value;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        find('[data-sj-budget-form-title]').textContent = item ? t('Edit Anggaran') : t('Tambahkan Anggaran');
        find('[data-sj-budget-error]').hidden = true;
    }

    async function loadManagerBudgetsForYear(yearValue) {
        if (String(yearValue) === String(state.year)) {
            managerBudgetsList = [...budgets];
            renderBudgetManager();
            return;
        }
        if (!endpoints.data) {
            renderBudgetManager();
            return;
        }
        try {
            const url = buildQueryUrl(endpoints.data, { year: yearValue, plant: state.plant });
            const { payload } = await apiRequest(url);
            managerBudgetsList = Array.isArray(payload?.data?.budgets) ? payload.data.budgets : [];
            renderBudgetManager();
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    function openBudget(mode) {
        budgetYear.value = state.year;
        budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        managerBudgetsList = [...budgets];
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        find('[data-sj-budget-mode]').textContent = mode === 'add'
            ? t('Tambah rencana anggaran sesuai unit kerja')
            : t('Ubah rencana anggaran sesuai unit kerja');
        setBudgetForm(null, mode === 'add');
        renderBudgetManager();
        openDialog('budget');
    }

    async function saveBudget() {
        if (state.busy || !canManage) return;
        const form = budgetForm.elements;
        const unit = form.unit.value.trim();
        const plant = form.plant.value;
        const year = Number(budgetYear.value);
        const amount = Number(form.amount.value);
        const error = find('[data-sj-budget-error]');
        if (!unit || !plant || !(amount > 0)) {
            error.textContent = !unit ? t('Isi nama unit kerja.') : 'Lengkapi pabrik dan nominal anggaran yang valid.';
            error.hidden = false;
            return;
        }
        error.hidden = true;

        const isUpdate = state.budgetId !== null;
        const url = isUpdate
            ? endpoints.budgetsBase + '/' + encodeURIComponent(state.budgetId)
            : endpoints.budgetsStore;
        const submitBtn = budgetForm.querySelector('button[type="submit"]');
        state.busy = true;
        setButtonBusy(submitBtn, true);

        try {
            const { payload } = await apiRequest(url, {
                method: isUpdate ? 'PUT' : 'POST',
                body: { year, plant, unit, amount, filter_plant: state.plant },
            });
            if (payload?.data) {
                if (String(year) === String(state.year)) {
                    applyState(payload.data);
                }
                managerBudgetsList = Array.isArray(payload.data.budgets) ? payload.data.budgets : [];
            }
            budgetSearch.value = '';
            state.pages['manage-budget'] = 1;
            setBudgetForm();
            renderBudgetManager();
            renderActive();
            toast(payload?.message || 'Rencana anggaran jasa tersimpan.');
        } catch (err) {
            error.textContent = err.message;
            error.hidden = false;
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
        }
    }

    async function deleteBudget(id) {
        if (state.busy || !canManage) return;
        const item = managerBudgetsList.find(entry => String(entry.id) === String(id));
        if (!item || !window.confirm('Hapus rencana anggaran untuk ' + item.unit + '?')) return;

        state.busy = true;
        try {
            await apiRequest(endpoints.budgetsBase + '/' + encodeURIComponent(item.id), { method: 'DELETE' });
            if (String(state.budgetId) === String(item.id)) setBudgetForm();
            await fetchState(state.year, state.plant);
            await loadManagerBudgetsForYear(budgetYear.value);
            toast('Rencana anggaran jasa dihapus.');
            budgetSearch.focus();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            state.busy = false;
        }
    }

    // === MODAL CATATAN JASA (DATABASE-BACKED, TANPA LOCALSTORAGE) ===
    const noteForm = find('[data-sj-note-form]');
    const noteSearch = find('[data-sj-note-search]');

    function parseNoteTarget(target) {
        if (target === 'important') {
            return { scope: 'important', referenceId: null };
        }
        if (String(target).startsWith('budget:')) {
            return { scope: 'budget', referenceId: Number(String(target).slice(7)) };
        }
        if (String(target).startsWith('request:')) {
            return { scope: 'request', referenceId: Number(String(target).slice(8)) };
        }
        return { scope: 'request', referenceId: Number(target) };
    }

    function matchingNotes() {
        const query = noteSearch.value.trim().toLowerCase();
        return currentNotes.filter(note => String(note.text || note.content || '').toLowerCase().includes(query));
    }

    function renderImportantPreview() {
        const latest = importantNotes[0];
        const preview = find('[data-sj-important-preview]');
        if (preview) {
            preview.textContent = latest?.text || latest?.content || t('Belum ada catatan penting.');
        }
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sj-note-body]'), {
            empty: find('[data-sj-note-empty]'), summary: find('[data-sj-note-summary]'), pager: find('[data-sj-note-pager]'),
        }, (note, index) => {
            const actions = canManage
                ? actionButton('data-sj-note-edit', note.id, 'pencil', t('Edit catatan'), 'sj-action-edit') +
                  actionButton('data-sj-note-delete', note.id, 'trash3', t('Hapus catatan'), 'sj-action-delete')
                : '<span class="sj-muted">—</span>';
            return '<tr><td>' + index + '</td><td class="sj-nowrap">' + escapeHtml(displayDate(note.date || note.note_date)) +
                '</td><td class="sj-note-content">' + escapeHtml(note.text || note.content) + '</td><td>' +
                statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
                '</td><td><div class="sj-action-group">' + actions + '</div></td></tr>';
        }, 5);
    }

    function resetNoteForm(note = null) {
        noteForm.hidden = !canManage;
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? note?.note_date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteScope === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? note?.content ?? '';
        find('[data-sj-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        find('[data-sj-note-form-title]').textContent = note ? t('Edit Catatan') : t('Tambahkan Catatan');
        find('[data-sj-note-error]').hidden = true;
    }

    async function fetchNotesForCurrentContext() {
        if (!endpoints.notesIndex) {
            currentNotes = state.noteScope === 'important' ? [...importantNotes] : [];
            renderNoteManager();
            return;
        }
        const url = buildQueryUrl(endpoints.notesIndex, {
            scope: state.noteScope,
            reference_id: state.noteReferenceId,
        });
        const { payload } = await apiRequest(url);
        currentNotes = Array.isArray(payload?.notes) ? payload.notes : [];
        renderNoteManager();
    }

    async function openNotes(target) {
        const parsed = parseNoteTarget(target);
        state.noteScope = parsed.scope;
        state.noteReferenceId = parsed.referenceId;
        const row = parsed.scope === 'request' ? rows.find(item => Number(item.id) === parsed.referenceId) : null;
        const budget = parsed.scope === 'budget'
            ? managerBudgetsList.find(item => Number(item.id) === parsed.referenceId)
              || budgets.find(item => Number(item.id) === parsed.referenceId)
            : null;
        find('[data-sj-note-context]').textContent = row?.description || budget?.unit || t('Tambahkan informasi atau catatan penting');
        noteSearch.value = '';
        state.pages['manage-note'] = 1;
        currentNotes = [];
        resetNoteForm();
        renderNoteManager();
        openDialog('note');

        try {
            await fetchNotesForCurrentContext();
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    async function submitNote() {
        if (state.busy || !canManage) return;
        const fields = noteForm.elements;
        const content = fields.text.value.trim();
        const error = find('[data-sj-note-error]');
        if (!content) {
            error.textContent = t('Isi informasi atau catatan.');
            error.hidden = false;
            return;
        }
        if (content.length > 500) {
            error.textContent = 'Isi informasi atau catatan maksimal 500 karakter.';
            error.hidden = false;
            return;
        }
        error.hidden = true;

        const isUpdate = state.noteId !== null;
        const url = isUpdate
            ? endpoints.notesBase + '/' + encodeURIComponent(state.noteId)
            : endpoints.notesStore;
        const submitBtn = noteForm.querySelector('button[type="submit"]');
        state.busy = true;
        setButtonBusy(submitBtn, true);

        try {
            const { payload } = await apiRequest(url, {
                method: isUpdate ? 'PUT' : 'POST',
                body: {
                    scope: state.noteScope,
                    reference_id: state.noteReferenceId,
                    note_date: fields.date.value,
                    status: fields.status.value,
                    content,
                },
            });
            currentNotes = Array.isArray(payload?.notes) ? payload.notes : currentNotes;
            noteSearch.value = '';
            state.pages['manage-note'] = 1;
            resetNoteForm();
            renderNoteManager();
            await fetchState(state.year, state.plant);
            if (dialog('budget')?.open) {
                await loadManagerBudgetsForYear(budgetYear.value);
            }
            toast(payload?.message || 'Catatan tersimpan.');
        } catch (err) {
            error.textContent = err.message;
            error.hidden = false;
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
        }
    }

    async function deleteNote(id) {
        if (state.busy || !canManage) return;
        if (!window.confirm(t('Hapus catatan ini secara permanen?'))) return;

        state.busy = true;
        try {
            await apiRequest(endpoints.notesBase + '/' + encodeURIComponent(id), { method: 'DELETE' });
            if (String(state.noteId) === String(id)) resetNoteForm();
            await fetchNotesForCurrentContext();
            await fetchState(state.year, state.plant);
            if (dialog('budget')?.open) {
                await loadManagerBudgetsForYear(budgetYear.value);
            }
            toast('Catatan dihapus.');
            noteSearch.focus();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            state.busy = false;
        }
    }

    // === EXPORTS (REAL EXCEL .XLSX & DOMPDF) ===
    function exportUrl(format, tab, extra = {}) {
        const base = format === 'excel' ? endpoints.exportExcel : endpoints.exportPdf;
        return buildQueryUrl(base, {
            tab,
            year: extra.year ?? state.year,
            plant: extra.plant !== undefined ? extra.plant : state.plant,
            search: extra.search !== undefined ? extra.search : state.search,
            mode: extra.mode ?? (tab === 'rekap' && state.detail ? 'detail' : 'summary'),
            scope: extra.scope,
            reference_id: extra.reference_id,
            inline: extra.inline ? 1 : undefined,
        });
    }

    function triggerDownload(url, openNewTab = false) {
        if (!url || url === '#') return;
        if (openNewTab) {
            window.open(url, '_blank', 'noopener');
            return;
        }
        window.location.assign(url);
    }

    function closeExportMenus(except = null) {
        all('[data-sj-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
    }

    // === EVENT LISTENERS ===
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
        if (button.hasAttribute('data-sj-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sj-add')) return openEdit(null);
        if (button.hasAttribute('data-sj-draft')) return saveEdit(true);
        if (button.hasAttribute('data-sj-edit')) return openEdit(button.dataset.sjEdit);
        if (button.hasAttribute('data-sj-note-open')) return openNotes(button.dataset.sjNoteOpen);
        if (button.hasAttribute('data-sj-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sj-budget-open')) return openBudget(button.dataset.sjBudgetOpen);

        if (button.hasAttribute('data-sj-refresh')) {
            setButtonBusy(button, true);
            fetchState(state.year, state.plant)
                .then(() => toast('Data diperbarui.'))
                .catch(err => toast(err.message, 'error'))
                .finally(() => setButtonBusy(button, false));
        } else if (button.hasAttribute('data-sj-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sj-xlsx') || button.hasAttribute('data-sj-csv')) {
            closeExportMenus();
            triggerDownload(exportUrl('excel', state.tab));
        } else if (button.hasAttribute('data-sj-pdf')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab));
        } else if (button.hasAttribute('data-sj-print')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab, { inline: true }), true);
        } else if (button.hasAttribute('data-sj-budget-excel')) {
            triggerDownload(exportUrl('excel', 'budget-manager', { year: budgetYear.value, search: budgetSearch.value.trim() }));
        } else if (button.hasAttribute('data-sj-budget-print')) {
            const inline = button.dataset.sjBudgetPrint === 'print';
            triggerDownload(exportUrl('pdf', 'budget-manager', { year: budgetYear.value, search: budgetSearch.value.trim(), inline }), inline);
        } else if (button.hasAttribute('data-sj-note-excel')) {
            triggerDownload(exportUrl('excel', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: noteSearch.value.trim(),
            }));
        } else if (button.hasAttribute('data-sj-note-print')) {
            const inline = button.dataset.sjNotePrint === 'print';
            triggerDownload(exportUrl('pdf', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: noteSearch.value.trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sj-budget-edit')) {
            const item = managerBudgetsList.find(entry => String(entry.id) === String(button.dataset.sjBudgetEdit));
            if (!item) return;
            setBudgetForm(item);
            budgetForm.elements.amount.focus();
        } else if (button.hasAttribute('data-sj-budget-delete')) {
            deleteBudget(button.dataset.sjBudgetDelete);
        } else if (button.hasAttribute('data-sj-note-edit')) {
            const note = currentNotes.find(item => String(item.id) === String(button.dataset.sjNoteEdit));
            if (!note) return;
            resetNoteForm(note);
            noteForm.elements.text.focus();
        } else if (button.hasAttribute('data-sj-note-delete')) {
            deleteNote(button.dataset.sjNoteDelete);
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

    find('[data-sj-year]')?.addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sj-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sj-search]')?.addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(false);
    });
    editField('equipment_id')?.addEventListener('input', fillEquipmentFromCatalog);
    ['qty', 'price', 'qty_approved', 'price_approved'].forEach(field => editField(field)?.addEventListener('input', syncEditTotals));
    editField('status')?.addEventListener('change', syncEvaluation);

    budgetForm.addEventListener('submit', event => { event.preventDefault(); saveBudget(); });
    budgetForm.addEventListener('reset', event => { event.preventDefault(); setBudgetForm(); });
    budgetYear.addEventListener('change', () => {
        state.pages['manage-budget'] = 1;
        setBudgetForm(null, !budgetForm.hidden);
        loadManagerBudgetsForYear(budgetYear.value);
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

    // Render header tabel rincian 26 kolom (No. + 7 Lokasi + 8 Order + 10 Evaluasi + Aksi).
    const detailHead = find('[data-sj-detail-head]');
    if (detailHead) {
        const columnWidth = field => detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.25);
        const detailWidth = 8 + sum(detailColumns, ([field]) => columnWidth(field));
        detailHead.closest('table').style.setProperty('--sj-detail-width', detailWidth + 'rem');
        detailHead.insertAdjacentHTML('beforebegin', '<colgroup><col style="width:3rem"></colgroup>' + detailGroups.map(([, fields]) =>
            '<colgroup>' + fields.map(([field]) => '<col style="width:' + columnWidth(field) + 'rem">').join('') + '</colgroup>'
        ).join('') + '<colgroup><col style="width:5rem"></colgroup>');
        detailHead.innerHTML = '<tr><th rowspan="2" scope="col">No.</th>' +
            detailGroups.map(([label, fields]) => '<th colspan="' + fields.length + '" scope="colgroup">' + escapeHtml(label) + '</th>').join('') +
            '<th class="sj-row-actions" rowspan="2" scope="col">' + escapeHtml(t('Aksi')) + '</th></tr><tr>' +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }

    rebuildCatalogs();
    syncPermissionsUi();
    showTab(state.tab);
})();
