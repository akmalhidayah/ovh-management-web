(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sp]');
    let data = window.SP_DATA;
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
        year: find('[data-sp-year]')?.value || String(data.selectedYear ?? ''),
        plant: find('[data-sp-plant]')?.value || '',
        search: '',
        detail: false,
        stageMode: 'money',
        pages: {},
        editId: null,
        editScopeLocked: false,
        budgetId: null,
        noteScope: 'important',
        noteReferenceId: null,
        noteId: null,
        busy: false,
    };

    const approvalLabels = { Lanjut: 'Disetujui', Pending: 'Menunggu', Batal: 'Dibatalkan' };
    const approvalStyles = { Lanjut: 'approved', Pending: 'pending', Batal: 'cancelled' };
    const noteLabels = { Pending: 'Menunggu', 'In Progress': t('Diproses'), Selesai: 'Selesai', Penting: 'Penting' };
    const detailGroups = [
        [t('BOM & Identitas'), [
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['plant_section', t('Unit Pabrik')],
            ['functional_location', t('Lokasi Fungsional')], ['equipment_id', 'ID Equipment BOM'],
            ['program', t('Program Kerja')], ['mrp_type', 'MRP'], ['usage_plan', t('Estimasi Pemakaian')],
            ['executor', t('Eksekutor')],
        ]],
        [t('Spesifikasi Teknis & Pekerjaan'), [
            ['notification', t('Notifikasi')], ['order', 'Order'], ['reservation', t('No. Reservasi')],
            ['material_no', t('No. Material')], ['short_text', 'Short Text Material / Pekerjaan'],
            ['long_text', 'Long Text Material'], ['scope_of_work', t('Scope Pekerjaan')],
            ['days', t('Hari')], ['qty', 'Qty'], ['uom', 'UoM'],
        ]],
        [t('Harga / PO & Tahap'), [
            ['po_ref', 'PO Number'], ['po_date', t('Tanggal PO')], ['price', t('Harga Satuan')],
            ['total', t('Total Harga')], ['stage', t('Tahap Ajuan')], ['location_photo', t('Foto Lokasi')],
        ]],
        [t('Evaluasi Tim PGO / OVH'), [
            ['pic', 'PIC Evaluator'], ['bom_status', t('Status BOM')], ['drawing', 'Drawing'],
            ['qty_approved', t('Qty Disetujui')], ['price_approved', t('Harga Disetujui')],
            ['approvedTotal', t('Total Disetujui')], ['status', t('Status Ajuan')], ['evaluation_note', t('Catatan Evaluasi')],
        ]],
    ];
    const detailColumns = detailGroups.flatMap(([, columns]) => columns);

    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'approvedTotal']);
    const detailWidths = {
        unit: 11, program: 13, short_text: 14, long_text: 15, scope_of_work: 15,
        evaluation_note: 13, stage: 8.5, location_photo: 9, drawing: 9,
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    const money = value => 'Rp ' + amountFormatter.format(Number(value || 0));
    const compactMoney = value => 'Rp ' + compactFormatter.format(Number(value || 0));
    const sum = (items, value) => items.reduce((result, item) => result + Number(value(item) || 0), 0);
    const ratio = (num, den) => den > 0 ? (num / den) * 100 : 0;
    const total = row => row.total_price != null ? Number(row.total_price) : Number(row.qty || 0) * Number(row.price || 0);
    const approvedTotal = row => row.approved_total_price != null
        ? Number(row.approved_total_price)
        : (row.status === 'Lanjut' && !row.draft ? Number(row.qty_approved || 0) * Number(row.price_approved ?? row.price ?? 0) : 0);
    const percent = value => amountFormatter.format(Math.round(Number(value) * 10) / 10) + '%';
    const statusLabel = row => row.draft ? t('Draf') : (approvalLabels[row.status] ?? row.status);

    function statusPill(label, style) {
        return '<span class="sp-pill sp-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sp-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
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

    // Katalog Equipment (MasterDataRecord) & Histori Material (DB)
    let equipmentMap = new Map();
    let materialMap = new Map();

    function rebuildCatalogs() {
        equipmentMap = new Map();
        (data.equipmentCatalog || []).forEach(item => {
            if (item.equipment_id) {
                equipmentMap.set(String(item.equipment_id).trim().toUpperCase(), item);
            }
        });
        materialMap = new Map();
        (data.materialCatalog || []).forEach(item => {
            if (item.material_no) {
                materialMap.set(String(item.material_no).trim().toUpperCase(), item);
            }
        });

        const eqList = document.getElementById('sp-equipment-options');
        if (eqList) {
            eqList.innerHTML = (data.equipmentCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.equipment_id) + '" label="' + escapeHtml(item.equipment_description || '') + '"></option>')
                .join('');
        }
        const matList = document.getElementById('sp-material-options');
        if (matList) {
            matList.innerHTML = (data.materialCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.material_no) + '" label="' + escapeHtml(item.short_text || '') + '"></option>')
                .join('');
        }
        const unitList = document.getElementById('sp-unit-options');
        if (unitList && Array.isArray(data.units)) {
            unitList.innerHTML = data.units
                .map(unit => '<option value="' + escapeHtml(unit) + '"></option>')
                .join('');
        }
    }

    function syncPermissionsUi() {
        all('[data-sp-budget-open="edit"]').forEach(btn => { btn.hidden = !canManage; });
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
        window.SP_DATA = data;

        const updatedEl = find('[data-sp-updated]');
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
            if (!state.search) return true;
            const text = [
                row.unit, row.plant, row.executor, row.notification, row.material_no,
                row.short_text, row.stage, statusLabel(row), t(statusLabel(row)),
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
            empty: find('[data-sp-empty]', scope),
            summary: find('[data-sp-summary]', scope),
            pager: find('[data-sp-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['executor', t('Eksekutor')],
            ['notification', t('Notifikasi')], ['material_no', t('No. Material')],
            ['short_text', 'Short Text Material / Pekerjaan'], ['days', t('Hari')],
            [approved ? 'qty_approved' : 'qty', approved ? t('Qty Disetujui') : 'Qty'],
            ['uom', 'UoM'], [approved ? 'price_approved' : 'price', t('Harga Satuan')],
            [approved ? 'approvedTotal' : 'total', t('Total Harga')],
        ];
        if (key === 'rekap') columns.push(['status', t('Status Ajuan')]);
        if (key !== 'dibatalkan') columns.push(['stage', t('Tahap Ajuan')]);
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

    function renderRequest(row, number, columns, detailed = false) {
        const material = row.short_text || row.unit;
        const cells = columns.map(([key]) => {
            let value = requestValue(row, key);
            let className = '';
            if (key === 'status') {
                return '<td>' + statusPill(value, row.draft ? 'pending' : (approvalStyles[row.status] ?? 'pending')) + '</td>';
            }
            if (key === 'executor' && value) {
                return '<td>' + statusPill(value, value === 'TS' ? 'pending' : 'stage') + '</td>';
            }
            if (key === 'stage' && value) {
                return '<td>' + statusPill(value, 'stage') + '</td>';
            }
            if (key === 'location_photo' && value && row.location_photo_url) {
                return '<td><a href="' + escapeHtml(row.location_photo_url) + '?inline=1" target="_blank" rel="noopener noreferrer">' + escapeHtml(value) + '</a></td>';
            }
            if (key === 'drawing' && value && row.drawing_url) {
                return '<td><a href="' + escapeHtml(row.drawing_url) + '?inline=1" target="_blank" rel="noopener noreferrer">' + escapeHtml(value) + '</a></td>';
            }
            if (currencyFields.has(key)) {
                value = money(value || 0);
                className = key === 'total' || key === 'approvedTotal' ? 'sp-number sp-strong' : 'sp-number';
            } else if (key.startsWith('qty') || key === 'days') {
                className = 'sp-number';
            } else if (key === 'plant') {
                className = 'sp-strong sp-uppercase';
            } else if (key === 'short_text') {
                className = 'sp-request-text';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && className.indexOf('sp-number') === -1
                ? '<span class="sp-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = Number(row.notes_count || 0);
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        const editBtn = canManage ? actionButton('data-sp-edit', row.id, 'pencil', 'Edit ' + material) : '';
        return '<tr><td>' + number + '</td>' + cells + '<td class="sp-row-actions"><div>' +
            actionButton('data-sp-note-open', 'request:' + row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            editBtn + '</div></td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sp-table="' + key + '"]');
        if (!box) return;
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
            pgoApproved: sum(items.filter(row => (row.executor || 'PGO') === 'PGO'), approvedTotal),
            tsApproved: sum(items.filter(row => row.executor === 'TS'), approvedTotal),
            cancelled: sum(items.filter(row => row.status === 'Batal' && !row.draft), total),
        };
        all('[data-sp-list-stat]', box).forEach(node => { node.textContent = money(totals[node.dataset.spListStat] || 0); });
        if (key === 'rekap') {
            const summaryTable = find('[data-sp-summary-table]', box);
            const detailTable = find('[data-sp-detail-table]', box);
            const detailTotals = find('[data-sp-detail-totals]', box);
            const toggle = find('[data-sp-detail]', box);
            if (summaryTable) summaryTable.hidden = detailed;
            if (detailTable) detailTable.hidden = !detailed;
            if (detailTotals) detailTotals.hidden = !detailed;
            if (toggle) {
                toggle.setAttribute('aria-expanded', String(detailed));
                const label = find('span', toggle);
                if (label) label.textContent = detailed ? t('Tampilkan Ringkasan') : t('Tampilkan Rincian');
            }
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sp-detail-body]' : '[data-sp-body]', box);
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sp-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sp-number">' + money(item.planned) + '</td><td class="sp-number">' + money(item.requested) + '</td><td class="sp-number">' + reqPct + '</td>' +
            '<td>' + status(item.requested_status) + '</td><td class="sp-number sp-strong">' + money(item.approved) + '</td>' +
            '<td class="sp-number">' + appPct + '</td><td>' + status(item.approved_status) + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sp-stat]', scope).forEach(node => { node.textContent = values[node.dataset.spStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sp-panel="anggaran"]');
        if (!panel) return;
        const items = filteredBudgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sp-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sp-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderDashboard() {
        const panel = find('[data-sp-panel="dashboard"]');
        if (!panel) return;
        const dash = dashboardData || {
            planned: 0, requested: 0, approved: 0, cancelled: 0,
            approved_percent: null, percent_source: 'requested',
            percent_label: 'Disetujui dari total ajuan (belum ada pagu anggaran)',
            items_count: 0, approved_count: 0, cancelled_count: 0,
            pgo_count: 0, ts_count: 0, pgo_approved: 0, ts_approved: 0,
            executors: { PGO: { count: 0, approved: 0 }, TS: { count: 0, approved: 0 } },
            plants: [], stages: [],
        };
        const approvedPercent = dash.approved_percent ?? 0;

        setStats(panel, {
            plannedCompact: compactMoney(dash.planned),
            requestedCompact: compactMoney(dash.requested),
            approvedCompact: compactMoney(dash.approved),
            approvedPercent: dash.approved_percent != null ? percent(dash.approved_percent) : '—',
            items: amountFormatter.format(dash.items_count),
            approvedCount: amountFormatter.format(dash.approved_count),
            cancelledCount: amountFormatter.format(dash.cancelled_count),
            pgoCount: amountFormatter.format(dash.pgo_count ?? dash.executors?.PGO?.count ?? 0),
            pgoApproved: compactMoney(dash.pgo_approved ?? dash.executors?.PGO?.approved ?? 0),
            tsCount: amountFormatter.format(dash.ts_count ?? dash.executors?.TS?.count ?? 0),
            tsApproved: compactMoney(dash.ts_approved ?? dash.executors?.TS?.approved ?? 0),
        });

        const percentSourceEl = find('[data-sp-percent-source]', panel);
        if (percentSourceEl && dash.percent_label) {
            percentSourceEl.textContent = t(dash.percent_label);
        }

        const donut = find('[data-sp-donut]', panel);
        if (donut) {
            donut.style.setProperty('--sp-progress', Math.min(Math.max(approvedPercent, 0), 100) + '%');
            donut.setAttribute('aria-label', dash.approved_percent != null
                ? (dash.percent_label || 'Persentase anggaran disetujui') + ' ' + percent(approvedPercent)
                : t('Belum ada data ajuan atau pagu anggaran'));
        }

        const plantTotal = find('[data-sp-plant-total]', panel);
        const plantBody = find('[data-sp-plant-body]', panel);
        if (plantTotal) plantTotal.textContent = compactMoney(dash.approved);
        if (plantBody) {
            plantBody.innerHTML = (dash.plants || []).map(entry =>
                '<tr><th scope="row">' + escapeHtml(entry.plant) + '</th><td>' + compactMoney(entry.approved) + '</td><td>' +
                (entry.percent != null ? percent(entry.percent) : '—') + '</td></tr>'
            ).join('');
        }

        const stages = dash.stages || [];
        const stageTotal = sum(stages, stage => stage.value);
        const maxStage = Math.max(...stages.map(stage => Number(stage.value || 0)), 0);
        const stagesEl = find('[data-sp-stages]', panel);
        if (stagesEl) {
            stagesEl.innerHTML = stages.map(stage =>
                '<li><span>' + escapeHtml(t(stage.stage)) + '</span><span class="sp-bar-track" aria-hidden="true"><i style="--sp-width:' +
                ratio(stage.value, state.stageMode === 'money' ? maxStage : stageTotal) + '%"></i></span><strong>' +
                (state.stageMode === 'money' ? compactMoney(stage.value) : percent(stage.percent)) + '</strong></li>'
            ).join('');
        }

        // Rekap Ajuan Unit Kerja di Dashboard: terurut overrun tertinggi, 10 baris/halaman.
        const box = find('[data-sp-table="dashboard"]');
        if (box) renderPage('dashboard', budgetRecapData, find('[data-sp-body]', box), tableControls(box), renderBudgetRow, 10);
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
        all('[data-sp-tab]').forEach(button => {
            const active = button.dataset.spTab === key;
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            if (active && focus) button.focus();
        });
        all('[data-sp-panel]').forEach(panel => { panel.hidden = panel.dataset.spPanel !== key; });
        all('[data-sp-show]').forEach(control => { control.hidden = !control.dataset.spShow.split(' ').includes(mode); });
        const searchInput = find('[data-sp-search]');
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
        return find('[data-sp-modal="' + name + '"]');
    }

    function openDialog(name) {
        dialog(name)?.showModal();
    }

    // === MODAL EDIT AJUAN PGO & TS ===
    const editForm = find('[data-sp-edit-form]');
    const photoInput = find('[data-sp-location-photo]');
    const photoNameEl = find('[data-sp-location-photo-name]');
    const photoLinkEl = find('[data-sp-location-photo-link]');
    const drawingInput = find('[data-sp-drawing]');
    const drawingNameEl = find('[data-sp-drawing-name]');
    const drawingLinkEl = find('[data-sp-drawing-link]');
    const scopeLockEl = find('[data-sp-scope-lock]');
    const editField = key => editForm?.elements[key];
    const outputFields = new Set(['total', 'approved_total']);

    function fillEquipmentFromCatalog() {
        const entry = equipmentMap.get((editField('equipment_id')?.value || '').trim().toUpperCase());
        if (!entry) return;
        if (entry.functional_location && editField('functional_location')) {
            editField('functional_location').value = entry.functional_location;
        }
    }

    function fillMaterialFromCatalog() {
        const entry = materialMap.get((editField('material_no')?.value || '').trim().toUpperCase());
        if (!entry) return;
        if (entry.short_text && editField('short_text')) editField('short_text').value = entry.short_text;
        if (entry.uom && editField('uom')) editField('uom').value = entry.uom;
        if (entry.long_text && editField('long_text') && !editField('long_text').value.trim()) editField('long_text').value = entry.long_text;
        if (entry.mrp_type && editField('mrp_type') && !editField('mrp_type').value.trim()) editField('mrp_type').value = entry.mrp_type;
    }

    function showAttachmentPreviews() {
        const existing = rows.find(row => String(row.id) === String(state.editId));

        const selectedPhoto = photoInput?.files?.[0];
        if (photoNameEl) photoNameEl.textContent = selectedPhoto?.name || existing?.location_photo || '';
        if (photoLinkEl) {
            const hasSavedPhoto = !selectedPhoto && Boolean(existing?.location_photo_url);
            photoLinkEl.hidden = !hasSavedPhoto;
            if (hasSavedPhoto) photoLinkEl.href = existing.location_photo_url + '?inline=1';
        }

        const selectedDrawing = drawingInput?.files?.[0];
        if (drawingNameEl) drawingNameEl.textContent = selectedDrawing?.name || existing?.drawing || '';
        if (drawingLinkEl) {
            const hasSavedDrawing = !selectedDrawing && Boolean(existing?.drawing_url);
            drawingLinkEl.hidden = !hasSavedDrawing;
            if (hasSavedDrawing) drawingLinkEl.href = existing.drawing_url + '?inline=1';
        }
    }

    function syncEditTotals() {
        if (!editForm) return;
        const qty = Number(editField('qty')?.value || 0);
        const price = Number(editField('price')?.value || 0);
        const approvedQty = editField('qty_approved')?.value !== '' ? Number(editField('qty_approved').value) : qty;
        const approvedPrice = editField('price_approved')?.value !== '' ? Number(editField('price_approved').value) : price;
        if (editField('total')) editField('total').value = amountFormatter.format(qty * price);
        if (editField('approved_total')) {
            editField('approved_total').value = amountFormatter.format(editField('status')?.value === 'Lanjut' ? approvedQty * approvedPrice : 0);
        }
        if (editField('status')?.value === 'Batal' && editField('bom_status')) {
            editField('bom_status').value = 'NO';
        }
    }

    function openEdit(id) {
        if (!editForm || !canManage) return;
        const row = rows.find(item => String(item.id) === String(id));
        state.editId = row?.id ?? null;
        state.editScopeLocked = Boolean(row && row.scope_locked);
        const defaults = {
            year: state.year,
            plant: state.plant,
            executor: 'PGO',
            stage: data.stages?.[0] || 'Tahap 1',
            qty: 1,
            uom: 'SET',
            price: 0,
            status: 'Pending',
            bom_status: 'OK',
            mrp_type: 'M01',
        };
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (field.name && field.type !== 'file') {
                field.value = (row ?? defaults)[field.name] ?? '';
            }
        });

        const scopeField = editField('scope_of_work');
        if (scopeField) scopeField.readOnly = state.editScopeLocked;
        if (scopeLockEl) scopeLockEl.hidden = !state.editScopeLocked;

        const mode = find('[data-sp-edit-mode]');
        const draftBtn = find('[data-sp-draft]');
        const error = find('[data-sp-edit-error]');
        const details = find('.sp-work-notes', editForm);
        if (mode) mode.textContent = row ? t('Mode Edit Ajuan PGO') : t('Mode Tambah Ajuan');
        if (draftBtn) draftBtn.hidden = Boolean(row && !row.draft && row.status !== 'Pending');
        if (error) error.hidden = true;
        if (details) details.open = Boolean(row && (row.equipment_id || row.po_ref || row.long_text));
        showAttachmentPreviews();
        syncEditTotals();
        openDialog('edit');
    }

    async function saveEdit(asDraft) {
        if (!editForm || state.busy || !canManage) return;
        const error = find('[data-sp-edit-error]');
        const unit = editField('unit')?.value.trim() || '';
        const plant = editField('plant')?.value || '';
        const year = Number(editField('year')?.value || state.year);
        const materialNo = editField('material_no')?.value.trim() || '';
        const shortText = editField('short_text')?.value.trim() || '';
        const qty = Number(editField('qty')?.value || 0);
        const approvedQtyVal = editField('qty_approved')?.value;
        const approvedQty = approvedQtyVal !== '' && approvedQtyVal != null ? Number(approvedQtyVal) : qty;

        let message = '';
        if (!plant || !unit) {
            message = t('Isi pabrik dan unit kerja.');
        } else if (!asDraft && (!materialNo || !shortText || !(qty > 0))) {
            message = t('Isi nomor material, deskripsi pekerjaan/material, dan qty (> 0).');
        } else if (!asDraft && editField('status')?.value === 'Lanjut' && approvedQty > qty) {
            message = t('Qty disetujui tidak boleh melebihi qty permintaan.');
        }

        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const formData = new FormData();
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || outputFields.has(field.name) || field.type === 'file') return;
            const name = field.name === 'order' ? 'order_no' : field.name;
            formData.append(name, field.value.trim());
        });
        formData.set('year', String(year));
        formData.set('plant', plant);
        formData.set('unit', unit);
        formData.set('is_draft', asDraft ? '1' : '0');
        formData.set('evaluation_mode', state.editScopeLocked ? '1' : '0');
        if (asDraft) formData.set('status', 'Pending');
        if (state.plant) formData.set('filter_plant', state.plant);
        if (photoInput?.files?.[0]) {
            formData.append('location_photo', photoInput.files[0]);
        }
        if (drawingInput?.files?.[0]) {
            formData.append('drawing', drawingInput.files[0]);
        }

        const isUpdate = state.editId !== null;
        const url = isUpdate
            ? endpoints.requestsBase + '/' + encodeURIComponent(state.editId)
            : endpoints.requestsStore;
        if (isUpdate) {
            formData.append('_method', 'PUT');
        }

        const submitBtn = editForm.querySelector('button[type="submit"]:not([data-sp-draft])');
        const draftBtn = find('[data-sp-draft]', editForm);
        state.busy = true;
        setButtonBusy(submitBtn, true);
        setButtonBusy(draftBtn, true);

        try {
            const { payload } = await apiRequest(url, { method: 'POST', body: formData });
            if (payload?.data) applyState(payload.data);
            const savedRecord = payload?.record;
            dialog('edit')?.close();
            state.pages[state.tab] = 1;

            if (savedRecord && String(savedRecord.year) !== String(state.year)) {
                state.year = String(savedRecord.year);
                if (find('[data-sp-year]')) find('[data-sp-year]').value = state.year;
            }
            if (savedRecord && state.plant && state.plant !== savedRecord.plant) {
                state.plant = savedRecord.plant;
                if (find('[data-sp-plant]')) find('[data-sp-plant]').value = state.plant;
                await fetchState(state.year, state.plant);
            }

            if (savedRecord && !listFor(state.tab).some(item => String(item.id) === String(savedRecord.id))) {
                if (find('[data-sp-search]')) find('[data-sp-search]').value = '';
                state.search = '';
                state.pages.rekap = 1;
                showTab('rekap', true);
            } else {
                renderActive();
                const button = all('[data-sp-panel]:not([hidden]) [data-sp-edit]')
                    .find(node => String(node.dataset.spEdit) === String(savedRecord?.id));
                (button ?? find('[data-sp-add]'))?.focus({ preventScroll: true });
            }
            toast(payload?.message || (asDraft ? t('Draf ajuan PGO & TS tersimpan.') : t('Ajuan PGO & TS tersimpan.')));
        } catch (err) {
            if (error) {
                error.textContent = err.message || 'Gagal menyimpan ajuan PGO & TS.';
                error.hidden = false;
            }
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
            setButtonBusy(draftBtn, false);
        }
    }

    // === MODAL KELOLA ANGGARAN PGO & TS ===
    const budgetForm = find('[data-sp-budget-form]');
    const budgetYear = find('[data-sp-budget-year]');
    const budgetSearch = find('[data-sp-budget-search]');

    function managerBudgets() {
        const query = (budgetSearch?.value || '').trim().toLowerCase();
        const yearValue = budgetYear?.value || state.year;
        return managerBudgetsList.filter(item =>
            String(item.year) === yearValue
            && (!state.plant || item.plant === state.plant)
            && (item.unit + ' ' + item.plant).toLowerCase().includes(query)
        );
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        const totalEl = find('[data-sp-budget-total]');
        if (totalEl) totalEl.textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sp-budget-body]'), {
            empty: find('[data-sp-budget-empty]'), summary: find('[data-sp-budget-summary]'), pager: find('[data-sp-budget-pager]'),
        }, (item, index) => {
            const count = Number(item.notes_count || 0);
            const actions = [
                canManage ? actionButton('data-sp-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sp-action-edit') : '',
                actionButton('data-sp-note-open', 'budget:' + item.id, count ? 'chat-left-text-fill' : 'chat-left-text', 'Catatan anggaran ' + item.unit),
                canManage ? actionButton('data-sp-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sp-action-delete') : '',
            ].join('');
            return '<tr><td>' + index + '</td><td class="sp-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
                '<td class="sp-number sp-strong">' + money(item.amount) + '</td><td><div class="sp-action-group">' + actions + '</div></td></tr>';
        }, 8);
    }

    function setBudgetForm(item = null, show = true) {
        if (!budgetForm) return;
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !canManage || !show;
        budgetForm.elements.year.value = budgetYear?.value || state.year;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        if (find('[data-sp-budget-form-title]')) find('[data-sp-budget-form-title]').textContent = item ? t('Edit Anggaran') : t('Tambahkan Anggaran');
        if (find('[data-sp-budget-error]')) find('[data-sp-budget-error]').hidden = true;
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
        if (!budgetForm) return;
        if (budgetYear) budgetYear.value = state.year;
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        managerBudgetsList = [...budgets];
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        if (find('[data-sp-budget-mode]')) {
            find('[data-sp-budget-mode]').textContent = mode === 'add' ? t('Tambah rencana anggaran sesuai unit kerja') : t('Ubah rencana anggaran sesuai unit kerja');
        }
        setBudgetForm(null, mode === 'add');
        renderBudgetManager();
        openDialog('budget');
    }

    async function saveBudget() {
        if (!budgetForm || state.busy || !canManage) return;
        const form = budgetForm.elements;
        const unit = form.unit.value.trim();
        const plant = form.plant.value;
        const year = Number(budgetYear?.value || state.year);
        const amount = Number(form.amount.value);
        const error = find('[data-sp-budget-error]');
        if (!unit || !plant || !(amount > 0)) {
            if (error) {
                error.textContent = !unit ? t('Isi nama unit kerja.') : 'Lengkapi pabrik dan nominal anggaran yang valid.';
                error.hidden = false;
            }
            return;
        }
        if (error) error.hidden = true;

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
            if (budgetSearch) budgetSearch.value = '';
            state.pages['manage-budget'] = 1;
            setBudgetForm();
            renderBudgetManager();
            renderActive();
            toast(payload?.message || 'Rencana anggaran PGO & TS tersimpan.');
        } catch (err) {
            if (error) {
                error.textContent = err.message;
                error.hidden = false;
            }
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
            await loadManagerBudgetsForYear(budgetYear?.value || state.year);
            toast('Rencana anggaran PGO & TS dihapus.');
            budgetSearch?.focus();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            state.busy = false;
        }
    }

    // === MODAL CATATAN PGO & TS (DATABASE-BACKED, TANPA LOCALSTORAGE) ===
    const noteForm = find('[data-sp-note-form]');
    const noteSearch = find('[data-sp-note-search]');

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
        const query = (noteSearch?.value || '').trim().toLowerCase();
        return currentNotes.filter(note => String(note.text || note.content || '').toLowerCase().includes(query));
    }

    function renderImportantPreview() {
        const preview = find('[data-sp-important-preview]');
        if (!preview) return;
        const latest = importantNotes[0];
        preview.textContent = latest?.text || latest?.content || t('Belum ada catatan penting.');
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sp-note-body]'), {
            empty: find('[data-sp-note-empty]'), summary: find('[data-sp-note-summary]'), pager: find('[data-sp-note-pager]'),
        }, (note, index) => {
            const actions = canManage
                ? actionButton('data-sp-note-edit', note.id, 'pencil', t('Edit catatan'), 'sp-action-edit') +
                  actionButton('data-sp-note-delete', note.id, 'trash3', t('Hapus catatan'), 'sp-action-delete')
                : '<span class="sp-muted">—</span>';
            return '<tr><td>' + index + '</td><td class="sp-nowrap">' + escapeHtml(displayDate(note.date || note.note_date)) +
                '</td><td class="sp-note-content">' + escapeHtml(note.text || note.content) + '</td><td>' +
                statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
                '</td><td><div class="sp-action-group">' + actions + '</div></td></tr>';
        }, 5);
    }

    function resetNoteForm(note = null) {
        if (!noteForm) return;
        noteForm.hidden = !canManage;
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? note?.note_date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteScope === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? note?.content ?? '';
        if (find('[data-sp-note-count]')) find('[data-sp-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        if (find('[data-sp-note-form-title]')) find('[data-sp-note-form-title]').textContent = note ? t('Edit Catatan') : t('Tambahkan Catatan');
        if (find('[data-sp-note-error]')) find('[data-sp-note-error]').hidden = true;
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
        if (find('[data-sp-note-context]')) {
            find('[data-sp-note-context]').textContent = row?.short_text || budget?.unit || t('Tambahkan informasi atau catatan penting');
        }
        if (noteSearch) noteSearch.value = '';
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
        if (!noteForm || state.busy || !canManage) return;
        const fields = noteForm.elements;
        const content = fields.text.value.trim();
        const error = find('[data-sp-note-error]');
        if (!content) {
            if (error) {
                error.textContent = t('Isi informasi atau catatan.');
                error.hidden = false;
            }
            return;
        }
        if (content.length > 500) {
            if (error) {
                error.textContent = 'Isi informasi atau catatan maksimal 500 karakter.';
                error.hidden = false;
            }
            return;
        }
        if (error) error.hidden = true;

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
            if (noteSearch) noteSearch.value = '';
            state.pages['manage-note'] = 1;
            resetNoteForm();
            renderNoteManager();
            await fetchState(state.year, state.plant);
            if (dialog('budget')?.open) {
                await loadManagerBudgetsForYear(budgetYear?.value || state.year);
            }
            toast(payload?.message || 'Catatan tersimpan.');
        } catch (err) {
            if (error) {
                error.textContent = err.message;
                error.hidden = false;
            }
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
                await loadManagerBudgetsForYear(budgetYear?.value || state.year);
            }
            toast('Catatan dihapus.');
            noteSearch?.focus();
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
        all('[data-sp-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sp-tab')) return showTab(button.dataset.spTab);
        if (button.hasAttribute('data-sp-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sp-add')) return openEdit(null);
        if (button.hasAttribute('data-sp-edit')) return openEdit(button.dataset.spEdit);
        if (button.hasAttribute('data-sp-note-open')) return openNotes(button.dataset.spNoteOpen);
        if (button.hasAttribute('data-sp-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sp-budget-open')) return openBudget(button.dataset.spBudgetOpen);

        if (button.hasAttribute('data-sp-refresh')) {
            setButtonBusy(button, true);
            fetchState(state.year, state.plant)
                .then(() => toast('Data diperbarui.'))
                .catch(err => toast(err.message, 'error'))
                .finally(() => setButtonBusy(button, false));
        } else if (button.hasAttribute('data-sp-stage-mode')) {
            state.stageMode = button.dataset.spStageMode;
            all('[data-sp-stage-mode]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            renderDashboard();
        } else if (button.hasAttribute('data-sp-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sp-xlsx') || button.hasAttribute('data-sp-csv')) {
            closeExportMenus();
            triggerDownload(exportUrl('excel', state.tab));
        } else if (button.hasAttribute('data-sp-pdf')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab));
        } else if (button.hasAttribute('data-sp-print')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab, { inline: true }), true);
        } else if (button.hasAttribute('data-sp-budget-excel')) {
            triggerDownload(exportUrl('excel', 'budget-manager', {
                year: budgetYear?.value || state.year,
                search: (budgetSearch?.value || '').trim(),
            }));
        } else if (button.hasAttribute('data-sp-budget-print')) {
            const inline = button.dataset.spBudgetPrint === 'print';
            triggerDownload(exportUrl('pdf', 'budget-manager', {
                year: budgetYear?.value || state.year,
                search: (budgetSearch?.value || '').trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sp-note-excel')) {
            triggerDownload(exportUrl('excel', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: (noteSearch?.value || '').trim(),
            }));
        } else if (button.hasAttribute('data-sp-note-print')) {
            const inline = button.dataset.spNotePrint === 'print';
            triggerDownload(exportUrl('pdf', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: (noteSearch?.value || '').trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sp-budget-edit')) {
            const item = managerBudgetsList.find(entry => String(entry.id) === String(button.dataset.spBudgetEdit));
            if (!item) return;
            setBudgetForm(item);
            budgetForm?.elements.amount.focus();
        } else if (button.hasAttribute('data-sp-budget-delete')) {
            deleteBudget(button.dataset.spBudgetDelete);
        } else if (button.hasAttribute('data-sp-note-edit')) {
            const note = currentNotes.find(item => String(item.id) === String(button.dataset.spNoteEdit));
            if (!note) return;
            resetNoteForm(note);
            noteForm?.elements.text.focus();
        } else if (button.hasAttribute('data-sp-note-delete')) {
            deleteNote(button.dataset.spNoteDelete);
        }
    });

    document.addEventListener('click', event => closeExportMenus(event.target.closest('[data-sp-export-menu]')));
    root.addEventListener('keydown', event => {
        const tab = event.target.closest('[data-sp-tab]');
        if (event.key === 'Escape') closeExportMenus();
        if (!tab || !['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
        const tabs = all('[data-sp-tab]');
        const index = tabs.indexOf(tab);
        const position = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
        showTab(tabs[(position + tabs.length) % tabs.length].dataset.spTab, true);
        event.preventDefault();
    });

    find('[data-sp-year]')?.addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sp-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sp-search]')?.addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm?.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(Boolean(event.submitter?.hasAttribute('data-sp-draft')));
    });
    editField('equipment_id')?.addEventListener('input', fillEquipmentFromCatalog);
    editField('material_no')?.addEventListener('input', fillMaterialFromCatalog);
    ['qty', 'price', 'qty_approved', 'price_approved', 'status'].forEach(field => {
        editField(field)?.addEventListener('input', syncEditTotals);
        editField(field)?.addEventListener('change', syncEditTotals);
    });
    photoInput?.addEventListener('change', showAttachmentPreviews);
    drawingInput?.addEventListener('change', showAttachmentPreviews);

    budgetForm?.addEventListener('submit', event => { event.preventDefault(); saveBudget(); });
    budgetForm?.addEventListener('reset', event => { event.preventDefault(); setBudgetForm(); });
    budgetYear?.addEventListener('change', () => {
        state.pages['manage-budget'] = 1;
        setBudgetForm(null, !budgetForm.hidden);
        loadManagerBudgetsForYear(budgetYear.value);
    });
    budgetSearch?.addEventListener('input', () => {
        state.pages['manage-budget'] = 1;
        renderBudgetManager();
    });

    noteForm?.addEventListener('submit', event => { event.preventDefault(); submitNote(); });
    noteForm?.addEventListener('reset', event => { event.preventDefault(); resetNoteForm(); });
    noteForm?.elements.text?.addEventListener('input', event => {
        if (find('[data-sp-note-count]')) find('[data-sp-note-count]').textContent = event.target.value.length + ' / 500';
    });
    noteSearch?.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

    // Render header tabel rincian lengkap (33 kolom data + No. + Aksi).
    const detailHead = find('[data-sp-detail-head]');
    if (detailHead) {
        const columnWidth = field => detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.5);
        const detailWidth = 8 + sum(detailColumns, ([field]) => columnWidth(field));
        detailHead.closest('table').style.setProperty('--sp-detail-width', detailWidth + 'rem');
        detailHead.insertAdjacentHTML('beforebegin', '<colgroup><col style="width:3rem"></colgroup>' + detailGroups.map(([, fields]) =>
            '<colgroup>' + fields.map(([field]) => '<col style="width:' + columnWidth(field) + 'rem">').join('') + '</colgroup>'
        ).join('') + '<colgroup><col style="width:5rem"></colgroup>');
        detailHead.innerHTML = '<tr><th rowspan="2" scope="col">No.</th>' +
            detailGroups.map(([label, fields]) => '<th colspan="' + fields.length + '" scope="colgroup">' + escapeHtml(label) + '</th>').join('') +
            '<th class="sp-row-actions" rowspan="2" scope="col">' + escapeHtml(t('Aksi')) + '</th></tr><tr>' +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }

    rebuildCatalogs();
    syncPermissionsUi();
    showTab(state.tab);
})();
