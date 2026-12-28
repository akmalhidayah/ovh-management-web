(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sc]');
    let data = window.SC_DATA;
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
        year: find('[data-sc-year]')?.value || String(data.selectedYear ?? ''),
        plant: find('[data-sc-plant]')?.value || '',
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
    const approvalStyles = { Lanjut: 'approved', Pending: 'pending', Batal: 'cancelled' };
    const noteLabels = { Pending: 'Menunggu', 'In Progress': t('Diproses'), Selesai: 'Selesai', Penting: 'Penting' };
    const detailGroups = [
        ['BOM', [
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['plant_section', t('Unit Pabrik')],
            ['project', t('Judul Project')], ['functional_location', t('Lokasi Fungsional')],
            ['equipment_id', 'ID Equipment BOM'], ['qty_bom', 'Qty Equipment'], ['uom_bom', 'UoM'],
            ['mrp_type', 'MRP'], ['lifetime', t('Umur Pakai (Bulan)')], ['usage_plan', t('Estimasi Pemakaian')],
        ]],
        [t('Spesifikasi Teknis (Kajian Awal)'), [
            ['notification', t('Notifikasi')], ['order', 'Order'], ['reservation', t('No. Reservasi')],
            ['material_no', t('No. Material')], ['short_text', 'Short Text Material'], ['long_text', 'Long Text Material'],
            ['qty', 'Qty'], ['uom', 'UoM'], ['mat_group', 'Material Group'],
            ['delivery', t('Pengiriman (Bulan)')], ['warranty', t('Garansi (Bulan)')], ['warranty_type', t('Jenis Garansi')],
        ]],
        [t('Spesifikasi Lanjutan & Harga / PO'), [
            ['po_ref', 'PO Number'], ['po_date', t('Tanggal PO')], ['price', t('Harga Satuan')],
            ['total', t('Harga Total')], ['process', t('Proses Pengadaan')], ['coo', t('Bukti Asal Barang')], ['link', t('Tautan Pembelian')],
        ]],
        [t('Evaluasi Tim OVH (Fokus Utama)'), [
            ['pic', 'PIC Evaluator'], ['bom_status', t('Status BOM')], ['drawing', 'Drawing'], ['rif', 'RIF'],
            ['qty_approved', t('Qty Disetujui')], ['price_approved', t('Harga Satuan Disetujui')],
            ['approvedTotal', t('Total Disetujui')], ['status', t('Status Ajuan')], ['evaluation_note', t('Catatan Evaluasi')],
        ]],
    ];
    const detailColumns = detailGroups.flatMap(([, columns]) => columns);

    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'approvedTotal']);
    const detailWidths = {
        unit: 11, project: 13, short_text: 13, long_text: 15, evaluation_note: 13,
        process: 9, coo: 9, drawing: 8.5,
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    const money = value => 'Rp ' + amountFormatter.format(Number(value || 0));
    const compactMoney = value => 'Rp ' + compactFormatter.format(Number(value || 0));
    const sum = (items, value) => items.reduce((result, item) => result + Number(value(item) || 0), 0);
    const total = row => row.total_price != null ? Number(row.total_price) : Number(row.qty || 0) * Number(row.price || 0);
    const approvedTotal = row => row.approved_total_price != null
        ? Number(row.approved_total_price)
        : (row.status === 'Lanjut' && !row.draft ? Number(row.qty_approved || 0) * Number(row.price_approved ?? row.price ?? 0) : 0);
    const percent = value => amountFormatter.format(Math.round(Number(value) * 10) / 10) + '%';
    const statusLabel = row => row.draft ? t('Draf') : (approvalLabels[row.status] ?? row.status);

    function statusPill(label, style) {
        return '<span class="sc-pill sc-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sc-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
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

    // Katalog Equipment (MasterDataRecord) & Histori Material (schedule_capex_requests)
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

        const eqList = document.getElementById('sc-equipment-options');
        if (eqList) {
            eqList.innerHTML = (data.equipmentCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.equipment_id) + '" label="' + escapeHtml(item.equipment_description || '') + '"></option>')
                .join('');
        }
        const matList = document.getElementById('sc-material-options');
        if (matList) {
            matList.innerHTML = (data.materialCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.material_no) + '" label="' + escapeHtml(item.short_text || '') + '"></option>')
                .join('');
        }
        const unitList = document.getElementById('sc-unit-options');
        if (unitList && Array.isArray(data.units)) {
            unitList.innerHTML = data.units
                .map(unit => '<option value="' + escapeHtml(unit) + '"></option>')
                .join('');
        }
    }

    function syncPermissionsUi() {
        all('[data-sc-budget-open="edit"]').forEach(btn => { btn.hidden = !canManage; });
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
        window.SC_DATA = data;

        const updatedEl = find('[data-sc-updated]');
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
                row.unit, row.plant, row.project, row.short_text, row.material_no,
                row.mrp_type, row.rif, row.process, statusLabel(row), t(statusLabel(row)),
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
            empty: find('[data-sc-empty]', scope),
            summary: find('[data-sc-summary]', scope),
            pager: find('[data-sc-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['mrp_type', 'MRP'],
            ['material_no', t('No. Material')], ['short_text', 'Short Text Material'],
            [approved ? 'qty_approved' : 'qty', approved ? t('Qty Disetujui') : 'Qty'],
            ['uom', 'UoM'], [approved ? 'price_approved' : 'price', t('Harga Satuan')],
            [approved ? 'approvedTotal' : 'total', t('Harga Total')],
            ['bom_status', t('Status BOM')], ['drawing', 'Drawing'], ['rif', 'RIF'],
        ];
        if (key === 'rekap') columns.push(['status', t('Status Ajuan')]);
        return columns;
    }

    function requestValue(row, key) {
        if (key === 'total') return total(row);
        if (key === 'approvedTotal') return approvedTotal(row);
        if (key === 'price_approved') return row.price_approved ?? row.price;
        if (key === 'status') return statusLabel(row);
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
                return '<td>' + statusPill(value, row.draft ? 'pending' : (approvalStyles[row.status] ?? 'pending')) + '</td>';
            }
            if (key === 'bom_status') {
                const ok = String(value).toUpperCase() === 'OK';
                return '<td><span class="sc-bom sc-bom--' + (ok ? 'ok' : 'no') + '">' + escapeHtml(value || '—') + '</span></td>';
            }
            if (key === 'drawing') {
                if (value && value !== '-') {
                    if (row.drawing_url) {
                        return '<td><a class="sc-drawing-badge" href="' + escapeHtml(row.drawing_url) + '?inline=1" target="_blank" rel="noopener noreferrer" title="' + escapeHtml(value) + '"><i class="bi bi-file-earmark-text" aria-hidden="true"></i>' +
                            (detailed ? '<span>' + escapeHtml(value) + '</span>' : '<span class="visually-hidden">' + escapeHtml(value) + '</span>') + '</a></td>';
                    }
                    return '<td><span class="sc-drawing-badge" title="' + escapeHtml(value) + '"><i class="bi bi-file-earmark-text" aria-hidden="true"></i>' +
                        (detailed ? '<span>' + escapeHtml(value) + '</span>' : '<span class="visually-hidden">' + escapeHtml(value) + '</span>') + '</span></td>';
                }
                return '<td>—</td>';
            }
            if (currencyFields.has(key)) {
                value = money(value || 0);
                className = key === 'total' || key === 'approvedTotal' ? 'sc-number sc-strong' : 'sc-number';
            } else if (key.startsWith('qty')) {
                className = 'sc-number';
            } else if (key === 'plant') {
                className = 'sc-strong sc-uppercase';
            } else if (key === 'short_text') {
                className = 'sc-request-text';
            }
            const link = key === 'link' ? safeLink(value) : null;
            if (link) {
                return '<td><a href="' + escapeHtml(link) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(t('Buka tautan')) + '</a></td>';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && className.indexOf('sc-number') === -1
                ? '<span class="sc-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = Number(row.notes_count || 0);
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        const editBtn = canManage ? actionButton('data-sc-edit', row.id, 'pencil', 'Edit ' + material) : '';
        return '<tr><td>' + number + '</td>' + cells + '<td class="sc-row-actions"><div>' +
            actionButton('data-sc-note-open', 'request:' + row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            editBtn + '</div></td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sc-table="' + key + '"]');
        if (!box) return;
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
            cancelled: sum(items.filter(row => row.status === 'Batal' && !row.draft), total),
        };
        all('[data-sc-list-stat]', box).forEach(node => { node.textContent = money(totals[node.dataset.scListStat] || 0); });
        if (key === 'rekap') {
            const summaryTable = find('[data-sc-summary-table]', box);
            const detailTable = find('[data-sc-detail-table]', box);
            const detailTotals = find('[data-sc-detail-totals]', box);
            const toggle = find('[data-sc-detail]', box);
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
        const body = find(detailed ? '[data-sc-detail-body]' : '[data-sc-body]', box);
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sc-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sc-number">' + money(item.planned) + '</td><td class="sc-number">' + money(item.requested) + '</td><td class="sc-number">' + reqPct + '</td>' +
            '<td>' + status(item.requested_status) + '</td><td class="sc-number sc-strong">' + money(item.approved) + '</td>' +
            '<td class="sc-number">' + appPct + '</td><td>' + status(item.approved_status) + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sc-stat]', scope).forEach(node => { node.textContent = values[node.dataset.scStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sc-panel="anggaran"]');
        if (!panel) return;
        const items = filteredBudgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sc-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sc-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderDashboard() {
        const panel = find('[data-sc-panel="dashboard"]');
        if (!panel) return;
        const dash = dashboardData || {
            planned: 0, requested: 0, approved: 0, cancelled: 0,
            approved_percent: null, percent_source: 'requested',
            percent_label: 'Disetujui dari total ajuan (belum ada pagu anggaran)',
            items_count: 0, approved_count: 0, cancelled_count: 0, plants: [],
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
        });

        const percentSourceEl = find('[data-sc-percent-source]', panel);
        if (percentSourceEl && dash.percent_label) {
            percentSourceEl.textContent = t(dash.percent_label);
        }

        const donut = find('[data-sc-donut]', panel);
        if (donut) {
            donut.style.setProperty('--sc-progress', Math.min(Math.max(approvedPercent, 0), 100) + '%');
            donut.setAttribute('aria-label', dash.approved_percent != null
                ? (dash.percent_label || 'Persentase anggaran disetujui') + ' ' + percent(approvedPercent)
                : t('Belum ada data ajuan atau pagu anggaran'));
        }

        // Ajuan Tiap Pabrik = (Disetujui Pabrik / Ajuan Pabrik) * 100%.
        const plantTotal = find('[data-sc-plant-total]', panel);
        const plantBody = find('[data-sc-plant-body]', panel);
        if (plantTotal) plantTotal.textContent = compactMoney(dash.approved);
        if (plantBody) {
            plantBody.innerHTML = (dash.plants || []).map(entry =>
                '<tr><th scope="row">' + escapeHtml(entry.plant) + '</th><td>' + compactMoney(entry.approved) + '</td><td>' +
                (entry.percent != null ? percent(entry.percent) : '—') + '</td></tr>'
            ).join('');
        }

        // Top 5 Unit Kerja berdasarkan nilai disetujui.
        const unitSummary = [...budgetRecapData]
            .sort((first, second) => Number(second.approved || 0) - Number(first.approved || 0) || Number(second.approved_items || 0) - Number(first.approved_items || 0))
            .slice(0, 5);
        const unitTotal = find('[data-sc-unit-total]', panel);
        const unitBody = find('[data-sc-unit-body]', panel);
        if (unitTotal) unitTotal.textContent = compactMoney(dash.approved);
        if (unitBody) {
            unitBody.innerHTML = unitSummary.length
                ? unitSummary.map(item =>
                    '<tr><th scope="row">' + escapeHtml(item.unit) + '</th><td>' + compactMoney(item.approved) + '</td><td>' +
                    amountFormatter.format(item.approved_items || 0) + ' Item</td></tr>'
                ).join('')
                : '<tr><td colspan="3">' + escapeHtml(t('Belum ada ajuan untuk periode ini.')) + '</td></tr>';
        }

        // Rekap Ajuan Unit Kerja di Dashboard: terurut overrun tertinggi, 10 baris/halaman.
        const box = find('[data-sc-table="dashboard"]');
        if (box) renderPage('dashboard', budgetRecapData, find('[data-sc-body]', box), tableControls(box), renderBudgetRow, 10);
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
        all('[data-sc-tab]').forEach(button => {
            const active = button.dataset.scTab === key;
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            if (active && focus) button.focus();
        });
        all('[data-sc-panel]').forEach(panel => { panel.hidden = panel.dataset.scPanel !== key; });
        all('[data-sc-show]').forEach(control => { control.hidden = !control.dataset.scShow.split(' ').includes(mode); });
        const searchInput = find('[data-sc-search]');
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
        return find('[data-sc-modal="' + name + '"]');
    }

    function openDialog(name) {
        dialog(name)?.showModal();
    }

    // === MODAL EDIT AJUAN CAPEX (SINGLE & MULTI-ITEM + UPLOAD DRAWING) ===
    const editForm = find('[data-sc-edit-form]');
    const orderItemsBox = find('[data-sc-order-items]');
    const orderTemplate = find('[data-sc-order-template]');
    const drawingInput = find('[data-sc-drawing]');
    const drawingNameEl = find('[data-sc-drawing-name]');
    const drawingLinkEl = find('[data-sc-drawing-link]');
    const editField = key => editForm?.elements[key];
    const outputFields = new Set(['approved_total']);

    function orderRows() {
        return orderItemsBox ? all('[data-sc-order-row]', orderItemsBox) : [];
    }

    function readOrderRow(rowEl) {
        const read = field => find('[data-item-field="' + field + '"]', rowEl);
        const qtyVal = read('qty')?.value;
        const priceVal = read('price')?.value;
        return {
            material_no: read('material_no')?.value.trim() || '',
            short_text: read('short_text')?.value.trim() || '',
            qty: qtyVal === '' || qtyVal == null ? null : Number(qtyVal),
            uom: read('uom')?.value.trim() || '',
            price: priceVal === '' || priceVal == null ? null : Number(priceVal),
        };
    }

    function fillEquipmentFromCatalog() {
        const entry = equipmentMap.get((editField('equipment_id')?.value || '').trim().toUpperCase());
        if (!entry) return;
        if (entry.functional_location && editField('functional_location')) {
            editField('functional_location').value = entry.functional_location;
        }
    }

    function fillMaterialInRow(rowEl) {
        const matInput = find('[data-item-field="material_no"]', rowEl);
        const entry = materialMap.get((matInput?.value || '').trim().toUpperCase());
        if (!entry) return;
        const shortInput = find('[data-item-field="short_text"]', rowEl);
        const uomInput = find('[data-item-field="uom"]', rowEl);
        if (entry.short_text && shortInput) shortInput.value = entry.short_text;
        if (entry.uom && uomInput) uomInput.value = entry.uom;
        if (entry.long_text && editField('long_text') && !editField('long_text').value.trim()) {
            editField('long_text').value = entry.long_text;
        }
        if (entry.mat_group && editField('mat_group') && !editField('mat_group').value.trim()) {
            editField('mat_group').value = entry.mat_group;
        }
        if (entry.mrp_type && editField('mrp_type') && !editField('mrp_type').value.trim()) {
            editField('mrp_type').value = entry.mrp_type;
        }
    }

    function showDrawingPreview() {
        const existing = rows.find(row => String(row.id) === String(state.editId));
        const selectedFile = drawingInput?.files?.[0];
        if (drawingNameEl) {
            drawingNameEl.textContent = selectedFile?.name || existing?.drawing || '';
        }
        if (drawingLinkEl) {
            const hasSaved = !selectedFile && Boolean(existing?.drawing_url);
            drawingLinkEl.hidden = !hasSaved;
            if (hasSaved) drawingLinkEl.href = existing.drawing_url + '?inline=1';
        }
    }

    function syncRemoveButtons() {
        const list = orderRows();
        list.forEach(rowEl => {
            const button = find('[data-sc-remove-item]', rowEl);
            if (button) button.disabled = list.length <= 1;
        });
    }

    function syncBomPreview(firstQty) {
        const status = editField('status')?.value;
        const bomField = editField('bom_status');
        const qtyBomVal = editField('qty_bom')?.value;
        if (!bomField) return;
        if (status === 'Batal') {
            bomField.value = 'NO';
        } else if (qtyBomVal !== '' && qtyBomVal != null && firstQty != null) {
            bomField.value = Number(firstQty) <= Number(qtyBomVal) ? 'OK' : 'NO';
        }
    }

    function syncEditTotals() {
        if (!editForm) return;
        let combinedTotal = 0;
        let firstQty = null;
        let firstPrice = 0;
        orderRows().forEach((rowEl, index) => {
            const item = readOrderRow(rowEl);
            const rowTotal = Number(item.qty || 0) * Number(item.price || 0);
            combinedTotal += rowTotal;
            if (index === 0) {
                firstQty = item.qty;
                firstPrice = Number(item.price || 0);
            }
            const totalInput = find('[data-item-field="total"]', rowEl);
            if (totalInput) totalInput.value = amountFormatter.format(rowTotal);
        });

        const status = editField('status')?.value;
        const processField = editField('process');
        if (processField) {
            processField.disabled = status !== 'Lanjut';
            processField.required = status === 'Lanjut';
            if (status !== 'Lanjut') processField.value = '';
        }
        const approvedQty = editField('qty_approved')?.value !== '' ? Number(editField('qty_approved').value) : Number(firstQty || 0);
        const approvedPrice = editField('price_approved')?.value !== '' ? Number(editField('price_approved').value) : firstPrice;
        const approvedTotalField = editField('approved_total');
        if (approvedTotalField) {
            const estimated = orderRows().length > 1
                ? combinedTotal
                : approvedQty * approvedPrice;
            approvedTotalField.value = status === 'Lanjut' ? amountFormatter.format(estimated) : '0';
        }
        syncBomPreview(firstQty);
    }

    function addOrderRow(item = {}) {
        if (!orderItemsBox || !orderTemplate) return;
        const fragment = orderTemplate.content.cloneNode(true);
        const rowEl = fragment.querySelector('[data-sc-order-row]');
        const set = (field, value) => {
            const input = rowEl.querySelector('[data-item-field="' + field + '"]');
            if (input) input.value = value ?? '';
        };
        set('material_no', item.material_no ?? '');
        set('short_text', item.short_text ?? '');
        set('qty', item.qty ?? 1);
        set('uom', item.uom ?? 'EA');
        set('price', item.price ?? 0);
        orderItemsBox.appendChild(fragment);
        syncRemoveButtons();
        syncEditTotals();
    }

    function openEdit(id) {
        if (!editForm || !canManage) return;
        const row = rows.find(item => String(item.id) === String(id));
        state.editId = row?.id ?? null;
        const defaults = {
            year: state.year,
            plant: state.plant,
            status: 'Pending',
            process: '',
            bom_status: 'OK',
            mrp_type: 'M01',
            rif: 'R01',
            warranty: 12,
            warranty_type: 'Pabrikan',
        };
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (field.name && !field.dataset.itemField && field.type !== 'file') {
                field.value = (row ?? defaults)[field.name] ?? '';
            }
        });
        if (orderItemsBox) orderItemsBox.innerHTML = '';
        addOrderRow(row ?? { qty: 1, uom: 'EA', price: 0 });
        const mode = find('[data-sc-edit-mode]');
        const draftBtn = find('[data-sc-draft]');
        const error = find('[data-sc-edit-error]');
        const details = find('.sc-work-notes', editForm);
        if (mode) mode.textContent = row ? t('Mode Edit Ajuan') : t('Mode Tambah Ajuan');
        if (draftBtn) draftBtn.hidden = Boolean(row && !row.draft && row.status !== 'Pending');
        if (error) error.hidden = true;
        if (details) details.open = Boolean(row && (row.equipment_id || row.drawing || row.po_ref || row.long_text));
        showDrawingPreview();
        syncEditTotals();
        openDialog('edit');
    }

    async function saveEdit(asDraft) {
        if (!editForm || state.busy || !canManage) return;
        const error = find('[data-sc-edit-error]');
        const unit = editField('unit')?.value.trim() || '';
        const plant = editField('plant')?.value || '';
        const year = Number(editField('year')?.value || state.year);
        const status = asDraft ? 'Pending' : (editField('status')?.value || 'Pending');
        const items = orderRows().map(readOrderRow);

        let message = '';
        if (!plant || !unit) {
            message = t('Isi pabrik dan unit kerja.');
        } else if (!items.length) {
            message = t('Tambahkan minimal satu item order permintaan.');
        } else if (!asDraft && items.some(item => !item.material_no || !item.short_text || !item.uom || !(item.qty > 0) || item.price === null || item.price < 0)) {
            message = t('Lengkapi No. Item Master, Spesifikasi, Quantity (> 0), UoM, dan Harga pada seluruh baris order.');
        } else if (!asDraft && status === 'Lanjut' && !editField('process')?.value) {
            message = t('Pilih proses pengadaan untuk ajuan yang disetujui.');
        } else if (!asDraft && status === 'Lanjut' && items.length === 1) {
            const approvedQtyVal = editField('qty_approved')?.value;
            const approvedQty = approvedQtyVal !== '' && approvedQtyVal != null ? Number(approvedQtyVal) : Number(items[0].qty);
            if (approvedQty <= 0) message = t('Qty disetujui harus lebih dari 0.');
            else if (approvedQty > Number(items[0].qty)) message = t('Qty disetujui tidak boleh melebihi quantity permintaan.');
        }

        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const formData = new FormData();
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || field.dataset.itemField || outputFields.has(field.name) || field.type === 'file') return;
            const name = field.name === 'order' ? 'order_no' : field.name;
            formData.append(name, field.value.trim());
        });
        formData.set('year', String(year));
        formData.set('plant', plant);
        formData.set('unit', unit);
        formData.set('status', status);
        formData.set('is_draft', asDraft ? '1' : '0');
        formData.set('items', JSON.stringify(items));
        if (status !== 'Lanjut') {
            formData.set('process', status === 'Batal' ? 'Dibatalkan' : '');
        }
        if (state.plant) {
            formData.set('filter_plant', state.plant);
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

        const submitBtn = editForm.querySelector('button[type="submit"]:not([data-sc-draft])');
        const draftBtn = find('[data-sc-draft]', editForm);
        state.busy = true;
        setButtonBusy(submitBtn, true);
        setButtonBusy(draftBtn, true);

        try {
            const { payload } = await apiRequest(url, { method: 'POST', body: formData });
            if (payload?.data) applyState(payload.data);
            const primarySaved = payload?.record;
            dialog('edit')?.close();
            state.pages[state.tab] = 1;

            if (primarySaved && String(primarySaved.year) !== String(state.year)) {
                state.year = String(primarySaved.year);
                const yearSelect = find('[data-sc-year]');
                if (yearSelect) yearSelect.value = state.year;
            }
            if (primarySaved && state.plant && state.plant !== primarySaved.plant) {
                state.plant = primarySaved.plant;
                const plantSelect = find('[data-sc-plant]');
                if (plantSelect) plantSelect.value = state.plant;
                await fetchState(state.year, state.plant);
            }

            if (primarySaved && !listFor(state.tab).some(item => String(item.id) === String(primarySaved.id))) {
                const searchInput = find('[data-sc-search]');
                if (searchInput) searchInput.value = '';
                state.search = '';
                state.pages.rekap = 1;
                showTab('rekap', true);
            } else {
                renderActive();
                const button = all('[data-sc-panel]:not([hidden]) [data-sc-edit]')
                    .find(node => String(node.dataset.scEdit) === String(primarySaved?.id));
                (button ?? find('[data-sc-add]'))?.focus({ preventScroll: true });
            }
            toast(payload?.message || (asDraft ? t('Draf ajuan capex tersimpan.') : t('Ajuan capex tersimpan.')));
        } catch (err) {
            if (error) {
                error.textContent = err.message || 'Gagal menyimpan ajuan capex.';
                error.hidden = false;
            }
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
            setButtonBusy(draftBtn, false);
        }
    }

    // === MODAL KELOLA ANGGARAN CAPEX ===
    const budgetForm = find('[data-sc-budget-form]');
    const budgetYear = find('[data-sc-budget-year]');
    const budgetSearch = find('[data-sc-budget-search]');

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
        const totalEl = find('[data-sc-budget-total]');
        if (totalEl) totalEl.textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sc-budget-body]'), {
            empty: find('[data-sc-budget-empty]'), summary: find('[data-sc-budget-summary]'), pager: find('[data-sc-budget-pager]'),
        }, (item, index) => {
            const count = Number(item.notes_count || 0);
            const actions = [
                canManage ? actionButton('data-sc-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sc-action-edit') : '',
                actionButton('data-sc-note-open', 'budget:' + item.id, count ? 'chat-left-text-fill' : 'chat-left-text', 'Catatan anggaran ' + item.unit),
                canManage ? actionButton('data-sc-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sc-action-delete') : '',
            ].join('');
            return '<tr><td>' + index + '</td><td class="sc-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
                '<td class="sc-number sc-strong">' + money(item.amount) + '</td><td><div class="sc-action-group">' + actions + '</div></td></tr>';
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
        const title = find('[data-sc-budget-form-title]');
        const error = find('[data-sc-budget-error]');
        if (title) title.textContent = item ? t('Edit Anggaran') : t('Tambahkan Anggaran');
        if (error) error.hidden = true;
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
        const modeEl = find('[data-sc-budget-mode]');
        if (modeEl) modeEl.textContent = mode === 'add' ? t('Tambah rencana anggaran sesuai unit kerja') : t('Ubah rencana anggaran sesuai unit kerja');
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
        const error = find('[data-sc-budget-error]');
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
            toast(payload?.message || 'Rencana anggaran capex tersimpan.');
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
            toast('Rencana anggaran capex dihapus.');
            budgetSearch?.focus();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            state.busy = false;
        }
    }

    // === MODAL CATATAN CAPEX (DATABASE-BACKED, TANPA LOCALSTORAGE) ===
    const noteForm = find('[data-sc-note-form]');
    const noteSearch = find('[data-sc-note-search]');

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
        const preview = find('[data-sc-important-preview]');
        if (!preview) return;
        const latest = importantNotes[0];
        preview.textContent = latest?.text || latest?.content || t('Belum ada catatan penting.');
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sc-note-body]'), {
            empty: find('[data-sc-note-empty]'), summary: find('[data-sc-note-summary]'), pager: find('[data-sc-note-pager]'),
        }, (note, index) => {
            const actions = canManage
                ? actionButton('data-sc-note-edit', note.id, 'pencil', t('Edit catatan'), 'sc-action-edit') +
                  actionButton('data-sc-note-delete', note.id, 'trash3', t('Hapus catatan'), 'sc-action-delete')
                : '<span class="sc-muted">—</span>';
            return '<tr><td>' + index + '</td><td class="sc-nowrap">' + escapeHtml(displayDate(note.date || note.note_date)) +
                '</td><td class="sc-note-content">' + escapeHtml(note.text || note.content) + '</td><td>' +
                statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
                '</td><td><div class="sc-action-group">' + actions + '</div></td></tr>';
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
        const countEl = find('[data-sc-note-count]');
        const titleEl = find('[data-sc-note-form-title]');
        const errorEl = find('[data-sc-note-error]');
        if (countEl) countEl.textContent = noteForm.elements.text.value.length + ' / 500';
        if (titleEl) titleEl.textContent = note ? t('Edit Catatan') : t('Tambahkan Catatan');
        if (errorEl) errorEl.hidden = true;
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
        const contextEl = find('[data-sc-note-context]');
        if (contextEl) contextEl.textContent = row?.short_text || budget?.unit || t('Tambahkan informasi atau catatan penting');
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
        const error = find('[data-sc-note-error]');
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
        all('[data-sc-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sc-tab')) return showTab(button.dataset.scTab);
        if (button.hasAttribute('data-sc-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sc-add')) return openEdit(null);
        if (button.hasAttribute('data-sc-edit')) return openEdit(button.dataset.scEdit);
        if (button.hasAttribute('data-sc-note-open')) return openNotes(button.dataset.scNoteOpen);
        if (button.hasAttribute('data-sc-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sc-budget-open')) return openBudget(button.dataset.scBudgetOpen);
        if (button.hasAttribute('data-sc-add-item')) return addOrderRow({ qty: 1, uom: 'EA', price: 0 });
        if (button.hasAttribute('data-sc-remove-item')) {
            if (orderRows().length <= 1) return;
            button.closest('[data-sc-order-row]')?.remove();
            syncRemoveButtons();
            syncEditTotals();
            return;
        }

        if (button.hasAttribute('data-sc-refresh')) {
            setButtonBusy(button, true);
            fetchState(state.year, state.plant)
                .then(() => toast('Data diperbarui.'))
                .catch(err => toast(err.message, 'error'))
                .finally(() => setButtonBusy(button, false));
        } else if (button.hasAttribute('data-sc-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sc-xlsx') || button.hasAttribute('data-sc-csv')) {
            closeExportMenus();
            triggerDownload(exportUrl('excel', state.tab));
        } else if (button.hasAttribute('data-sc-pdf')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab));
        } else if (button.hasAttribute('data-sc-print')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab, { inline: true }), true);
        } else if (button.hasAttribute('data-sc-budget-excel')) {
            triggerDownload(exportUrl('excel', 'budget-manager', {
                year: budgetYear?.value || state.year,
                search: (budgetSearch?.value || '').trim(),
            }));
        } else if (button.hasAttribute('data-sc-budget-print')) {
            const inline = button.dataset.scBudgetPrint === 'print';
            triggerDownload(exportUrl('pdf', 'budget-manager', {
                year: budgetYear?.value || state.year,
                search: (budgetSearch?.value || '').trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sc-note-excel')) {
            triggerDownload(exportUrl('excel', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: (noteSearch?.value || '').trim(),
            }));
        } else if (button.hasAttribute('data-sc-note-print')) {
            const inline = button.dataset.scNotePrint === 'print';
            triggerDownload(exportUrl('pdf', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: (noteSearch?.value || '').trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sc-budget-edit')) {
            const item = managerBudgetsList.find(entry => String(entry.id) === String(button.dataset.scBudgetEdit));
            if (!item) return;
            setBudgetForm(item);
            budgetForm?.elements.amount.focus();
        } else if (button.hasAttribute('data-sc-budget-delete')) {
            deleteBudget(button.dataset.scBudgetDelete);
        } else if (button.hasAttribute('data-sc-note-edit')) {
            const note = currentNotes.find(item => String(item.id) === String(button.dataset.scNoteEdit));
            if (!note) return;
            resetNoteForm(note);
            noteForm?.elements.text.focus();
        } else if (button.hasAttribute('data-sc-note-delete')) {
            deleteNote(button.dataset.scNoteDelete);
        }
    });

    document.addEventListener('click', event => closeExportMenus(event.target.closest('[data-sc-export-menu]')));
    root.addEventListener('keydown', event => {
        const tab = event.target.closest('[data-sc-tab]');
        if (event.key === 'Escape') closeExportMenus();
        if (!tab || !['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
        const tabs = all('[data-sc-tab]');
        const index = tabs.indexOf(tab);
        const position = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
        showTab(tabs[(position + tabs.length) % tabs.length].dataset.scTab, true);
        event.preventDefault();
    });

    find('[data-sc-year]')?.addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sc-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sc-search]')?.addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm?.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(Boolean(event.submitter?.hasAttribute('data-sc-draft')));
    });
    editForm?.addEventListener('input', event => {
        const field = event.target;
        if (field.name === 'equipment_id') {
            fillEquipmentFromCatalog();
        }
        if (field.dataset?.itemField === 'material_no') {
            const rowEl = field.closest('[data-sc-order-row]');
            if (rowEl) fillMaterialInRow(rowEl);
        }
        if (field.dataset?.itemField || ['qty_bom', 'qty_approved', 'price_approved', 'status'].includes(field.name)) {
            syncEditTotals();
        }
    });
    editForm?.addEventListener('change', event => {
        if (event.target.name === 'status') syncEditTotals();
    });
    drawingInput?.addEventListener('change', showDrawingPreview);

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
        const countEl = find('[data-sc-note-count]');
        if (countEl) countEl.textContent = event.target.value.length + ' / 500';
    });
    noteSearch?.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

    // Render header tabel rincian 39 kolom data (+ No. + Aksi).
    const detailHead = find('[data-sc-detail-head]');
    if (detailHead) {
        const columnWidth = field => detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.5);
        const detailWidth = 8 + sum(detailColumns, ([field]) => columnWidth(field));
        detailHead.closest('table').style.setProperty('--sc-detail-width', detailWidth + 'rem');
        detailHead.insertAdjacentHTML('beforebegin', '<colgroup><col style="width:3rem"></colgroup>' + detailGroups.map(([, fields]) =>
            '<colgroup>' + fields.map(([field]) => '<col style="width:' + columnWidth(field) + 'rem">').join('') + '</colgroup>'
        ).join('') + '<colgroup><col style="width:5rem"></colgroup>');
        detailHead.innerHTML = '<tr><th rowspan="2" scope="col">No.</th>' +
            detailGroups.map(([label, fields]) => '<th colspan="' + fields.length + '" scope="colgroup">' + escapeHtml(label) + '</th>').join('') +
            '<th class="sc-row-actions" rowspan="2" scope="col">' + escapeHtml(t('Aksi')) + '</th></tr><tr>' +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }

    rebuildCatalogs();
    syncPermissionsUi();
    showTab(state.tab);
})();
