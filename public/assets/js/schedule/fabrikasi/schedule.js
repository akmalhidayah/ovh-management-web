(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sf]');
    let data = window.SF_DATA;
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
        year: find('[data-sf-year]')?.value || String(data.selectedYear ?? ''),
        plant: find('[data-sf-plant]')?.value || '',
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
            ['program', t('Program Kerja')], ['equipment_id', 'ID Equipment BOM'],
            ['qty_bom', 'Qty Equipment'], ['uom_bom', 'UoM'], ['mrp_type', 'MRP'],
            ['usage_plan', t('Estimasi Pemakaian')], ['executor', t('Dikerjakan Oleh')],
            ['pic_user', t('PIC User')], ['pic_phone', t('No. HP User')],
        ]],
        [t('Spesifikasi Teknis (Kajian Awal)'), [
            ['notification', t('Notifikasi')], ['order', 'Order'], ['reservation', t('No. Reservasi')],
            ['material_no', t('No. Material Master / MDDS')], ['short_text', 'Short Text Material'],
            ['long_text', 'Long Text Material'], ['scope_of_work', t('Scope Pekerjaan')],
            ['qty', 'Qty'], ['uom', 'UoM'], ['mat_group', 'Material Group'],
        ]],
        [t('Spesifikasi Lanjutan & Harga / PO'), [
            ['po_ref', 'PO Number'], ['po_date', t('Tanggal PO')], ['price', t('Harga Satuan')],
            ['total', t('Total Harga')], ['work_type', t('Jenis Ajuan')], ['stage', t('Tahap Pengerjaan')],
            ['materials_count', t('Rincian Material')],
        ]],
        [t('Evaluasi Tim OVH (Fokus Utama)'), [
            ['pic', 'PIC Evaluator'], ['bom_status', t('Status BOM')], ['drawing_status', t('Status Drawing')],
            ['drawing', 'Drawing'], ['rif', 'RIF'], ['qty_approved', t('Qty Disetujui')],
            ['price_approved', t('Harga Disetujui')], ['approvedTotal', t('Total Disetujui')],
            ['status', t('Status Ajuan')], ['evaluation_note', t('Catatan Evaluasi')],
        ]],
    ];
    const detailColumns = detailGroups.flatMap(([, columns]) => columns);

    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'approvedTotal']);
    const detailWidths = {
        unit: 11, program: 12, short_text: 14, long_text: 15, scope_of_work: 15,
        evaluation_note: 13, stage: 10, material_no: 8.5, drawing: 9, drawing_status: 8.5,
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
        return '<span class="sf-pill sf-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sf-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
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
    let materialMap = new Map();

    function rebuildCatalogs() {
        materialMap = new Map();
        (data.materialCatalog || []).forEach(item => {
            if (item.material_no) {
                materialMap.set(String(item.material_no).trim().toUpperCase(), item);
            }
        });

        const eqList = document.getElementById('sf-equipment-options');
        if (eqList) {
            eqList.innerHTML = (data.equipmentCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.equipment_id) + '" label="' + escapeHtml(item.equipment_description || '') + '"></option>')
                .join('');
        }
        const matList = document.getElementById('sf-material-options');
        if (matList) {
            matList.innerHTML = (data.materialCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.material_no) + '" label="' + escapeHtml(item.short_text || '') + '"></option>')
                .join('');
        }
        const unitList = document.getElementById('sf-unit-options');
        if (unitList && Array.isArray(data.units)) {
            unitList.innerHTML = data.units
                .map(unit => '<option value="' + escapeHtml(unit) + '"></option>')
                .join('');
        }
    }

    function syncPermissionsUi() {
        all('[data-sf-budget-open="edit"]').forEach(btn => { btn.hidden = !canManage; });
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
        window.SF_DATA = data;

        const updatedEl = find('[data-sf-updated]');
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
                row.unit, row.plant, row.notification, row.material_no, row.short_text,
                row.work_type, row.executor, row.stage, statusLabel(row), t(statusLabel(row)),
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
            empty: find('[data-sf-empty]', scope),
            summary: find('[data-sf-summary]', scope),
            pager: find('[data-sf-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['notification', t('Notifikasi')],
            ['material_no', t('No. Material Master / MDDS')], ['short_text', 'Short Text Material'],
            [approved ? 'qty_approved' : 'qty', approved ? t('Qty Disetujui') : 'Qty'],
            ['uom', 'UoM'], [approved ? 'price_approved' : 'price', t('Harga Satuan')],
            [approved ? 'approvedTotal' : 'total', t('Total Harga')], ['work_type', t('Ajuan')],
        ];
        if (key === 'rekap') columns.push(['status', t('Status Ajuan')]);
        return columns;
    }

    function requestValue(row, key) {
        if (key === 'total') return total(row);
        if (key === 'approvedTotal') return approvedTotal(row);
        if (key === 'price_approved') return row.price_approved ?? row.price;
        if (key === 'status') return statusLabel(row);
        if (key === 'materials_count') return Number(row.materials_count || 0) > 0 ? row.materials_count + ' item' : '—';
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
            if (key === 'work_type' && value) {
                return '<td>' + statusPill(value, value === 'Jasa Fabrikasi' ? 'service' : 'type') + '</td>';
            }
            if (key === 'drawing_status' && value) {
                return '<td>' + statusPill(value, value === 'Sudah Diunggah' ? 'approved' : 'pending') + '</td>';
            }
            if (key === 'drawing' && value && row.drawing_url) {
                return '<td><a href="' + escapeHtml(row.drawing_url) + '?inline=1" target="_blank" rel="noopener noreferrer">' + escapeHtml(value) + '</a></td>';
            }
            if (currencyFields.has(key)) {
                value = money(value || 0);
                className = key === 'total' || key === 'approvedTotal' ? 'sf-number sf-strong' : 'sf-number';
            } else if (key.startsWith('qty')) {
                className = 'sf-number';
            } else if (key === 'plant') {
                className = 'sf-strong sf-uppercase';
            } else if (key === 'short_text') {
                className = 'sf-request-text';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && className.indexOf('sf-number') === -1
                ? '<span class="sf-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = Number(row.notes_count || 0);
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        const editBtn = canManage ? actionButton('data-sf-edit', row.id, 'pencil', 'Edit ' + material) : '';
        return '<tr><td>' + number + '</td>' + cells + '<td class="sf-row-actions"><div>' +
            actionButton('data-sf-note-open', 'request:' + row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            editBtn + '</div></td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sf-table="' + key + '"]');
        if (!box) return;
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
            cancelled: sum(items.filter(row => row.status === 'Batal' && !row.draft), total),
        };
        all('[data-sf-list-stat]', box).forEach(node => { node.textContent = money(totals[node.dataset.sfListStat] || 0); });
        if (key === 'rekap') {
            const summaryTable = find('[data-sf-summary-table]', box);
            const detailTable = find('[data-sf-detail-table]', box);
            const detailTotals = find('[data-sf-detail-totals]', box);
            const toggle = find('[data-sf-detail]', box);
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
        const body = find(detailed ? '[data-sf-detail-body]' : '[data-sf-body]', box);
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sf-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sf-number">' + money(item.planned) + '</td><td class="sf-number">' + money(item.requested) + '</td><td class="sf-number">' + reqPct + '</td>' +
            '<td>' + status(item.requested_status) + '</td><td class="sf-number sf-strong">' + money(item.approved) + '</td>' +
            '<td class="sf-number">' + appPct + '</td><td>' + status(item.approved_status) + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sf-stat]', scope).forEach(node => { node.textContent = values[node.dataset.sfStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sf-panel="anggaran"]');
        if (!panel) return;
        const items = filteredBudgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sf-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sf-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderPlantSplit(body, entries) {
        if (!body) return;
        body.innerHTML = (entries || []).map(entry =>
            '<tr><th scope="row">' + escapeHtml(entry.plant) + '</th><td>' + compactMoney(entry.approved) + '</td><td>' +
            (entry.percent != null ? percent(entry.percent) : '—') + '</td></tr>'
        ).join('');
    }

    function renderDashboard() {
        const panel = find('[data-sf-panel="dashboard"]');
        if (!panel) return;
        const dash = dashboardData || {
            planned: 0, requested: 0, approved: 0, cancelled: 0,
            approved_percent: null, percent_source: 'requested',
            percent_label: 'Disetujui dari total ajuan (belum ada pagu anggaran)',
            items_count: 0, approved_count: 0, cancelled_count: 0,
            bms_count: 0, pkm_count: 0,
            executors: { BMS: { count: 0, approved: 0 }, PKM: { count: 0, approved: 0 } },
            plants_fabrikasi: [], plants_jasa: [], stages: [],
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
            bmsCount: amountFormatter.format(dash.bms_count ?? dash.executors?.BMS?.count ?? 0),
            bmsApproved: compactMoney(dash.executors?.BMS?.approved ?? 0),
            pkmCount: amountFormatter.format(dash.pkm_count ?? dash.executors?.PKM?.count ?? 0),
            pkmApproved: compactMoney(dash.executors?.PKM?.approved ?? 0),
        });

        const percentSourceEl = find('[data-sf-percent-source]', panel);
        if (percentSourceEl && dash.percent_label) {
            percentSourceEl.textContent = t(dash.percent_label);
        }

        const donut = find('[data-sf-donut]', panel);
        if (donut) {
            donut.style.setProperty('--sf-progress', Math.min(Math.max(approvedPercent, 0), 100) + '%');
            donut.setAttribute('aria-label', dash.approved_percent != null
                ? (dash.percent_label || 'Persentase anggaran disetujui') + ' ' + percent(approvedPercent)
                : t('Belum ada data ajuan atau pagu anggaran'));
        }

        const plantTotal = find('[data-sf-plant-total]', panel);
        if (plantTotal) plantTotal.textContent = compactMoney(dash.approved);
        renderPlantSplit(find('[data-sf-plant-fab-body]', panel), dash.plants_fabrikasi);
        renderPlantSplit(find('[data-sf-plant-service-body]', panel), dash.plants_jasa);

        const stages = dash.stages || [];
        const stageTotal = sum(stages, stage => stage.value);
        const maxStage = Math.max(...stages.map(stage => Number(stage.value || 0)), 0);
        const stagesEl = find('[data-sf-stages]', panel);
        if (stagesEl) {
            stagesEl.innerHTML = stages.map(stage =>
                '<li><span>' + escapeHtml(t(stage.stage)) + '</span><span class="sf-bar-track" aria-hidden="true"><i style="--sf-width:' +
                ratio(stage.value, state.stageMode === 'money' ? maxStage : stageTotal) + '%"></i></span><strong>' +
                (state.stageMode === 'money' ? compactMoney(stage.value) : percent(stage.percent)) + '</strong></li>'
            ).join('');
        }

        // Rekap Ajuan Unit Kerja di Dashboard: terurut overrun tertinggi, 10 baris/halaman.
        const box = find('[data-sf-table="dashboard"]');
        if (box) renderPage('dashboard', budgetRecapData, find('[data-sf-body]', box), tableControls(box), renderBudgetRow, 10);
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
        all('[data-sf-tab]').forEach(button => {
            const active = button.dataset.sfTab === key;
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            if (active && focus) button.focus();
        });
        all('[data-sf-panel]').forEach(panel => { panel.hidden = panel.dataset.sfPanel !== key; });
        all('[data-sf-show]').forEach(control => { control.hidden = !control.dataset.sfShow.split(' ').includes(mode); });
        const searchInput = find('[data-sf-search]');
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
        return find('[data-sf-modal="' + name + '"]');
    }

    function openDialog(name) {
        dialog(name)?.showModal();
    }

    // === MODAL EDIT AJUAN FABRIKASI (SCOPE PEKERJAAN + NESTED MATERIALS + DRAWING) ===
    const editForm = find('[data-sf-edit-form]');
    const materialsBox = find('[data-sf-materials]');
    const materialTemplate = find('[data-sf-material-template]');
    const materialsTotalEl = find('[data-sf-materials-total]');
    const drawingInput = find('[data-sf-drawing]');
    const drawingNameEl = find('[data-sf-drawing-name]');
    const drawingStatusEl = find('[data-sf-drawing-status]');
    const drawingLinkEl = find('[data-sf-drawing-link]');
    const scopeLockEl = find('[data-sf-scope-lock]');
    const editField = key => editForm?.elements[key];
    const outputFields = new Set(['total', 'approved_total']);

    function materialRows() {
        return materialsBox ? all('[data-sf-material-row]', materialsBox) : [];
    }

    function readMaterialRow(rowEl) {
        const read = field => find('[data-mat-field="' + field + '"]', rowEl);
        const qtyVal = read('qty')?.value;
        const unitPriceVal = read('unit_price')?.value;
        return {
            material_no: read('material_no')?.value.trim() || '',
            description: read('description')?.value.trim() || '',
            qty: qtyVal === '' || qtyVal == null ? null : Number(qtyVal),
            uom: read('uom')?.value.trim() || '',
            unit_price: unitPriceVal === '' || unitPriceVal == null ? 0 : Number(unitPriceVal),
        };
    }

    function nonEmptyMaterials() {
        return materialRows()
            .map(readMaterialRow)
            .filter(item => item.material_no || item.description || (item.qty !== null && item.qty > 0) || item.unit_price > 0);
    }

    function addMaterialRow(item = {}) {
        if (!materialsBox || !materialTemplate) return;
        const fragment = materialTemplate.content.cloneNode(true);
        const rowEl = fragment.querySelector('[data-sf-material-row]');
        const set = (field, value) => {
            const input = rowEl.querySelector('[data-mat-field="' + field + '"]');
            if (input) input.value = value ?? '';
        };
        set('material_no', item.material_no ?? '');
        set('description', item.description ?? '');
        set('qty', item.qty ?? 1);
        set('uom', item.uom ?? 'EA');
        set('unit_price', item.unit_price ?? 0);
        materialsBox.appendChild(fragment);
        syncEditTotals();
    }

    function fillMaterialFromCatalog() {
        const entry = materialMap.get((editField('material_no')?.value || '').trim().toUpperCase());
        if (!entry) return;
        if (entry.short_text && editField('short_text')) editField('short_text').value = entry.short_text;
        if (entry.uom && editField('uom')) editField('uom').value = entry.uom;
        if (entry.long_text && editField('long_text') && !editField('long_text').value.trim()) editField('long_text').value = entry.long_text;
        if (entry.mat_group && editField('mat_group') && !editField('mat_group').value.trim()) editField('mat_group').value = entry.mat_group;
        if (entry.mrp_type && editField('mrp_type') && !editField('mrp_type').value.trim()) editField('mrp_type').value = entry.mrp_type;
    }

    function fillNestedMaterialRow(rowEl) {
        const matInput = find('[data-mat-field="material_no"]', rowEl);
        const entry = materialMap.get((matInput?.value || '').trim().toUpperCase());
        if (!entry) return;
        const descInput = find('[data-mat-field="description"]', rowEl);
        const uomInput = find('[data-mat-field="uom"]', rowEl);
        if (entry.short_text && descInput) descInput.value = entry.short_text;
        if (entry.uom && uomInput) uomInput.value = entry.uom;
    }

    function showDrawingPreview() {
        const existing = rows.find(row => String(row.id) === String(state.editId));
        const selectedFile = drawingInput?.files?.[0];
        const hasDrawing = Boolean(selectedFile || existing?.drawing);

        if (drawingNameEl) {
            drawingNameEl.textContent = selectedFile?.name || existing?.drawing || '';
        }
        if (drawingStatusEl) {
            drawingStatusEl.textContent = hasDrawing ? t('Sudah Diunggah') : t('Belum Diunggah');
            drawingStatusEl.className = 'sf-pill sf-pill--' + (hasDrawing ? 'approved' : 'pending');
        }
        if (drawingLinkEl) {
            const hasSaved = !selectedFile && Boolean(existing?.drawing_url);
            drawingLinkEl.hidden = !hasSaved;
            if (hasSaved) drawingLinkEl.href = existing.drawing_url + '?inline=1';
        }
    }

    function syncBomPreview() {
        const status = editField('status')?.value;
        const bomField = editField('bom_status');
        const qtyBomVal = editField('qty_bom')?.value;
        const qtyVal = editField('qty')?.value;
        if (!bomField) return;
        if (status === 'Batal') {
            bomField.value = 'NO';
        } else if (qtyBomVal !== '' && qtyBomVal != null && qtyVal !== '' && qtyVal != null) {
            bomField.value = Number(qtyVal) <= Number(qtyBomVal) ? 'OK' : 'NO';
        }
    }

    function syncEditTotals() {
        if (!editForm) return;
        let materialsSum = 0;
        let hasMaterials = false;
        materialRows().forEach(rowEl => {
            const item = readMaterialRow(rowEl);
            const rowTotal = Number(item.qty || 0) * Number(item.unit_price || 0);
            const totalField = find('[data-mat-field="total"]', rowEl);
            if (totalField) totalField.value = amountFormatter.format(rowTotal);
            if (item.description || item.material_no || rowTotal > 0) {
                hasMaterials = true;
                materialsSum += rowTotal;
            }
        });
        if (materialsTotalEl) materialsTotalEl.textContent = money(materialsSum);

        const qty = Number(editField('qty')?.value || 0);
        const price = Number(editField('price')?.value || 0);
        const effectiveTotal = hasMaterials ? materialsSum : (qty * price);
        if (editField('total')) editField('total').value = amountFormatter.format(effectiveTotal);

        const hasExplicitApprovedQty = editField('qty_approved')?.value !== '' && editField('qty_approved')?.value != null;
        const hasExplicitApprovedPrice = editField('price_approved')?.value !== '' && editField('price_approved')?.value != null;
        const approvedQty = hasExplicitApprovedQty ? Number(editField('qty_approved').value) : qty;
        const approvedPrice = hasExplicitApprovedPrice ? Number(editField('price_approved').value) : price;
        const approvedEst = editField('status')?.value === 'Lanjut'
            ? (hasMaterials && !hasExplicitApprovedQty && !hasExplicitApprovedPrice ? effectiveTotal : approvedQty * approvedPrice)
            : 0;
        if (editField('approved_total')) {
            editField('approved_total').value = amountFormatter.format(approvedEst);
        }
        syncBomPreview();
    }

    function openEdit(id) {
        if (!editForm || !canManage) return;
        const row = rows.find(item => String(item.id) === String(id));
        state.editId = row?.id ?? null;
        state.editScopeLocked = Boolean(row && row.scope_locked);
        const defaults = {
            year: state.year,
            plant: state.plant,
            work_type: 'Fabrikasi',
            executor: '',
            stage: data.stages?.[0] || 'Material Plat & Profil',
            qty: 1,
            uom: 'EA',
            price: 0,
            status: 'Pending',
            bom_status: 'OK',
            mrp_type: 'M01',
            rif: 'R01',
        };
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (field.name && !field.dataset.matField && field.type !== 'file') {
                field.value = (row ?? defaults)[field.name] ?? '';
            }
        });

        // Kunci Scope Pekerjaan saat mode evaluasi (PDF hal. 107, 110).
        const scopeField = editField('scope_of_work');
        if (scopeField) {
            scopeField.readOnly = state.editScopeLocked;
        }
        if (scopeLockEl) {
            scopeLockEl.hidden = !state.editScopeLocked;
        }

        // Populate nested Rincian Kebutuhan Material.
        if (materialsBox) {
            materialsBox.innerHTML = '';
            (row?.materials || []).forEach(mat => addMaterialRow(mat));
        }

        const mode = find('[data-sf-edit-mode]');
        const draftBtn = find('[data-sf-draft]');
        const error = find('[data-sf-edit-error]');
        const details = find('.sf-work-notes', editForm);
        if (mode) mode.textContent = row ? t('Mode Edit Fabrikasi') : t('Mode Tambah Ajuan');
        if (draftBtn) draftBtn.hidden = Boolean(row && !row.draft && row.status !== 'Pending');
        if (error) error.hidden = true;
        if (details) details.open = Boolean(row && (row.equipment_id || row.po_ref || row.long_text));
        showDrawingPreview();
        syncEditTotals();
        openDialog('edit');
    }

    async function saveEdit(asDraft) {
        if (!editForm || state.busy || !canManage) return;
        const error = find('[data-sf-edit-error]');
        const unit = editField('unit')?.value.trim() || '';
        const plant = editField('plant')?.value || '';
        const year = Number(editField('year')?.value || state.year);
        const shortText = editField('short_text')?.value.trim() || '';
        const materialNo = editField('material_no')?.value.trim() || '';
        const qty = Number(editField('qty')?.value || 0);
        const approvedQtyVal = editField('qty_approved')?.value;
        const approvedQty = approvedQtyVal !== '' && approvedQtyVal != null ? Number(approvedQtyVal) : qty;
        const materials = nonEmptyMaterials();

        let message = '';
        if (!plant || !unit) {
            message = t('Isi pabrik dan unit kerja.');
        } else if (!asDraft && (!materialNo || !shortText || !(qty > 0))) {
            message = t('Isi nomor material Master/MDDS, deskripsi material, dan qty (> 0).');
        } else if (!asDraft && editField('status')?.value === 'Lanjut' && approvedQty > qty) {
            message = t('Qty disetujui tidak boleh melebihi qty permintaan.');
        } else if (materials.some(item => !item.description || !(item.qty > 0) || item.unit_price < 0)) {
            message = t('Lengkapi deskripsi, qty (> 0), dan harga pada setiap baris rincian material.');
        }

        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const formData = new FormData();
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || field.dataset.matField || outputFields.has(field.name) || field.type === 'file') return;
            const name = field.name === 'order' ? 'order_no' : field.name;
            formData.append(name, field.value.trim());
        });
        formData.set('year', String(year));
        formData.set('plant', plant);
        formData.set('unit', unit);
        formData.set('is_draft', asDraft ? '1' : '0');
        formData.set('evaluation_mode', state.editScopeLocked ? '1' : '0');
        formData.set('materials', JSON.stringify(materials));
        if (asDraft) formData.set('status', 'Pending');
        if (state.plant) formData.set('filter_plant', state.plant);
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

        const submitBtn = editForm.querySelector('button[type="submit"]:not([data-sf-draft])');
        const draftBtn = find('[data-sf-draft]', editForm);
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
                if (find('[data-sf-year]')) find('[data-sf-year]').value = state.year;
            }
            if (savedRecord && state.plant && state.plant !== savedRecord.plant) {
                state.plant = savedRecord.plant;
                if (find('[data-sf-plant]')) find('[data-sf-plant]').value = state.plant;
                await fetchState(state.year, state.plant);
            }

            if (savedRecord && !listFor(state.tab).some(item => String(item.id) === String(savedRecord.id))) {
                if (find('[data-sf-search]')) find('[data-sf-search]').value = '';
                state.search = '';
                state.pages.rekap = 1;
                showTab('rekap', true);
            } else {
                renderActive();
                const button = all('[data-sf-panel]:not([hidden]) [data-sf-edit]')
                    .find(node => String(node.dataset.sfEdit) === String(savedRecord?.id));
                (button ?? find('[data-sf-add]'))?.focus({ preventScroll: true });
            }
            toast(payload?.message || (asDraft ? t('Draf ajuan fabrikasi tersimpan.') : t('Ajuan fabrikasi tersimpan.')));
        } catch (err) {
            if (error) {
                error.textContent = err.message || 'Gagal menyimpan ajuan fabrikasi.';
                error.hidden = false;
            }
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
            setButtonBusy(draftBtn, false);
        }
    }

    // === MODAL KELOLA ANGGARAN FABRIKASI ===
    const budgetForm = find('[data-sf-budget-form]');
    const budgetYear = find('[data-sf-budget-year]');
    const budgetSearch = find('[data-sf-budget-search]');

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
        const totalEl = find('[data-sf-budget-total]');
        if (totalEl) totalEl.textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sf-budget-body]'), {
            empty: find('[data-sf-budget-empty]'), summary: find('[data-sf-budget-summary]'), pager: find('[data-sf-budget-pager]'),
        }, (item, index) => {
            const count = Number(item.notes_count || 0);
            const actions = [
                canManage ? actionButton('data-sf-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sf-action-edit') : '',
                actionButton('data-sf-note-open', 'budget:' + item.id, count ? 'chat-left-text-fill' : 'chat-left-text', 'Catatan anggaran ' + item.unit),
                canManage ? actionButton('data-sf-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sf-action-delete') : '',
            ].join('');
            return '<tr><td>' + index + '</td><td class="sf-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
                '<td class="sf-number sf-strong">' + money(item.amount) + '</td><td><div class="sf-action-group">' + actions + '</div></td></tr>';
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
        if (find('[data-sf-budget-form-title]')) find('[data-sf-budget-form-title]').textContent = item ? t('Edit Anggaran') : t('Tambahkan Anggaran');
        if (find('[data-sf-budget-error]')) find('[data-sf-budget-error]').hidden = true;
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
        if (find('[data-sf-budget-mode]')) {
            find('[data-sf-budget-mode]').textContent = mode === 'add' ? t('Tambah rencana anggaran sesuai unit kerja') : t('Ubah rencana anggaran sesuai unit kerja');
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
        const error = find('[data-sf-budget-error]');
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
            toast(payload?.message || 'Rencana anggaran fabrikasi tersimpan.');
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
            toast('Rencana anggaran fabrikasi dihapus.');
            budgetSearch?.focus();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            state.busy = false;
        }
    }

    // === MODAL CATATAN FABRIKASI (DATABASE-BACKED, TANPA LOCALSTORAGE) ===
    const noteForm = find('[data-sf-note-form]');
    const noteSearch = find('[data-sf-note-search]');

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
        const preview = find('[data-sf-important-preview]');
        if (!preview) return;
        const latest = importantNotes[0];
        preview.textContent = latest?.text || latest?.content || t('Belum ada catatan penting.');
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sf-note-body]'), {
            empty: find('[data-sf-note-empty]'), summary: find('[data-sf-note-summary]'), pager: find('[data-sf-note-pager]'),
        }, (note, index) => {
            const actions = canManage
                ? actionButton('data-sf-note-edit', note.id, 'pencil', t('Edit catatan'), 'sf-action-edit') +
                  actionButton('data-sf-note-delete', note.id, 'trash3', t('Hapus catatan'), 'sf-action-delete')
                : '<span class="sf-muted">—</span>';
            return '<tr><td>' + index + '</td><td class="sf-nowrap">' + escapeHtml(displayDate(note.date || note.note_date)) +
                '</td><td class="sf-note-content">' + escapeHtml(note.text || note.content) + '</td><td>' +
                statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
                '</td><td><div class="sf-action-group">' + actions + '</div></td></tr>';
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
        if (find('[data-sf-note-count]')) find('[data-sf-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        if (find('[data-sf-note-form-title]')) find('[data-sf-note-form-title]').textContent = note ? t('Edit Catatan') : t('Tambahkan Catatan');
        if (find('[data-sf-note-error]')) find('[data-sf-note-error]').hidden = true;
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
        if (find('[data-sf-note-context]')) {
            find('[data-sf-note-context]').textContent = row?.short_text || budget?.unit || t('Tambahkan informasi atau catatan penting');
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
        const error = find('[data-sf-note-error]');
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
        all('[data-sf-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sf-tab')) return showTab(button.dataset.sfTab);
        if (button.hasAttribute('data-sf-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sf-add')) return openEdit(null);
        if (button.hasAttribute('data-sf-edit')) return openEdit(button.dataset.sfEdit);
        if (button.hasAttribute('data-sf-note-open')) return openNotes(button.dataset.sfNoteOpen);
        if (button.hasAttribute('data-sf-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sf-budget-open')) return openBudget(button.dataset.sfBudgetOpen);
        if (button.hasAttribute('data-sf-add-material')) return addMaterialRow({ qty: 1, uom: 'EA', unit_price: 0 });
        if (button.hasAttribute('data-sf-remove-material')) {
            button.closest('[data-sf-material-row]')?.remove();
            syncEditTotals();
            return;
        }

        if (button.hasAttribute('data-sf-refresh')) {
            setButtonBusy(button, true);
            fetchState(state.year, state.plant)
                .then(() => toast('Data diperbarui.'))
                .catch(err => toast(err.message, 'error'))
                .finally(() => setButtonBusy(button, false));
        } else if (button.hasAttribute('data-sf-stage-mode')) {
            state.stageMode = button.dataset.sfStageMode;
            all('[data-sf-stage-mode]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            renderDashboard();
        } else if (button.hasAttribute('data-sf-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sf-xlsx') || button.hasAttribute('data-sf-csv')) {
            closeExportMenus();
            triggerDownload(exportUrl('excel', state.tab));
        } else if (button.hasAttribute('data-sf-pdf')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab));
        } else if (button.hasAttribute('data-sf-print')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab, { inline: true }), true);
        } else if (button.hasAttribute('data-sf-budget-excel')) {
            triggerDownload(exportUrl('excel', 'budget-manager', {
                year: budgetYear?.value || state.year,
                search: (budgetSearch?.value || '').trim(),
            }));
        } else if (button.hasAttribute('data-sf-budget-print')) {
            const inline = button.dataset.sfBudgetPrint === 'print';
            triggerDownload(exportUrl('pdf', 'budget-manager', {
                year: budgetYear?.value || state.year,
                search: (budgetSearch?.value || '').trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sf-note-excel')) {
            triggerDownload(exportUrl('excel', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: (noteSearch?.value || '').trim(),
            }));
        } else if (button.hasAttribute('data-sf-note-print')) {
            const inline = button.dataset.sfNotePrint === 'print';
            triggerDownload(exportUrl('pdf', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: (noteSearch?.value || '').trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sf-budget-edit')) {
            const item = managerBudgetsList.find(entry => String(entry.id) === String(button.dataset.sfBudgetEdit));
            if (!item) return;
            setBudgetForm(item);
            budgetForm?.elements.amount.focus();
        } else if (button.hasAttribute('data-sf-budget-delete')) {
            deleteBudget(button.dataset.sfBudgetDelete);
        } else if (button.hasAttribute('data-sf-note-edit')) {
            const note = currentNotes.find(item => String(item.id) === String(button.dataset.sfNoteEdit));
            if (!note) return;
            resetNoteForm(note);
            noteForm?.elements.text.focus();
        } else if (button.hasAttribute('data-sf-note-delete')) {
            deleteNote(button.dataset.sfNoteDelete);
        }
    });

    document.addEventListener('click', event => closeExportMenus(event.target.closest('[data-sf-export-menu]')));
    root.addEventListener('keydown', event => {
        const tab = event.target.closest('[data-sf-tab]');
        if (event.key === 'Escape') closeExportMenus();
        if (!tab || !['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
        const tabs = all('[data-sf-tab]');
        const index = tabs.indexOf(tab);
        const position = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 }[event.key];
        showTab(tabs[(position + tabs.length) % tabs.length].dataset.sfTab, true);
        event.preventDefault();
    });

    find('[data-sf-year]')?.addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sf-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sf-search]')?.addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm?.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(Boolean(event.submitter?.hasAttribute('data-sf-draft')));
    });
    editForm?.addEventListener('input', event => {
        const field = event.target;
        if (field.name === 'material_no') {
            fillMaterialFromCatalog();
        }
        if (field.dataset?.matField === 'material_no') {
            const rowEl = field.closest('[data-sf-material-row]');
            if (rowEl) fillNestedMaterialRow(rowEl);
        }
        if (field.dataset?.matField || ['qty', 'qty_bom', 'price', 'qty_approved', 'price_approved', 'status'].includes(field.name)) {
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
        if (find('[data-sf-note-count]')) find('[data-sf-note-count]').textContent = event.target.value.length + ' / 500';
    });
    noteSearch?.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

    // Render header tabel rincian lengkap (39 kolom data + No. + Aksi).
    const detailHead = find('[data-sf-detail-head]');
    if (detailHead) {
        const columnWidth = field => detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.5);
        const detailWidth = 8 + sum(detailColumns, ([field]) => columnWidth(field));
        detailHead.closest('table').style.setProperty('--sf-detail-width', detailWidth + 'rem');
        detailHead.insertAdjacentHTML('beforebegin', '<colgroup><col style="width:3rem"></colgroup>' + detailGroups.map(([, fields]) =>
            '<colgroup>' + fields.map(([field]) => '<col style="width:' + columnWidth(field) + 'rem">').join('') + '</colgroup>'
        ).join('') + '<colgroup><col style="width:5rem"></colgroup>');
        detailHead.innerHTML = '<tr><th rowspan="2" scope="col">No.</th>' +
            detailGroups.map(([label, fields]) => '<th colspan="' + fields.length + '" scope="colgroup">' + escapeHtml(label) + '</th>').join('') +
            '<th class="sf-row-actions" rowspan="2" scope="col">' + escapeHtml(t('Aksi')) + '</th></tr><tr>' +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }

    rebuildCatalogs();
    syncPermissionsUi();
    showTab(state.tab);
})();
