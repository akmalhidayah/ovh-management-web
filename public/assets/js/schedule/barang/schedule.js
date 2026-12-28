(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sb]');
    let data = window.SB_DATA;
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
        year: find('[data-sb-year]')?.value || String(data.selectedYear ?? ''),
        plant: find('[data-sb-plant]')?.value || '',
        search: '',
        detail: false,
        stageMode: 'money',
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
    const detailTable = find('[data-sb-detail-table] table');
    const detailHeaders = detailTable ? all('th[data-sb-detail-field]', detailTable) : [];
    const detailColumns = detailHeaders.map(cell => [cell.dataset.sbDetailField, cell.textContent.trim()]);
    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const billionFormatter = new Intl.NumberFormat('id-ID', { maximumSignificantDigits: 3 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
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

    const money = value => 'Rp ' + amountFormatter.format(Number(value || 0));
    const compactMoney = value => 'Rp ' + compactFormatter.format(Number(value || 0));
    const billionMoney = value => 'Rp ' + billionFormatter.format(Number(value || 0) / 1_000_000_000);
    const sum = (items, value) => items.reduce((result, item) => result + Number(value(item) || 0), 0);
    const total = row => row.total_price != null ? Number(row.total_price) : Number(row.qty || 0) * Number(row.price || 0);
    const approvedTotal = row => row.approved_total_price != null
        ? Number(row.approved_total_price)
        : (row.status === 'Lanjut' && !row.draft ? Number(row.qty_approved || 0) * Number(row.price_approved ?? row.price ?? 0) : 0);
    const ratio = (num, den) => den > 0 ? (num / den) * 100 : 0;
    const percent = value => amountFormatter.format(Math.round(Number(value) * 10) / 10) + '%';
    const statusLabel = row => row.draft ? t('Draf') : (approvalLabels[row.status] ?? row.status);

    function statusPill(label, style) {
        return '<span class="sb-pill sb-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sb-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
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

    // Catalogs (populated from server MasterDataRecord & schedule_barang_requests history)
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

        const eqList = document.getElementById('sb-equipment-options');
        if (eqList) {
            eqList.innerHTML = (data.equipmentCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.equipment_id) + '" label="' + escapeHtml(item.equipment_description || '') + '"></option>')
                .join('');
        }
        const matList = document.getElementById('sb-material-options');
        if (matList) {
            matList.innerHTML = (data.materialCatalog || [])
                .map(item => '<option value="' + escapeHtml(item.material_no) + '" label="' + escapeHtml(item.short_text || '') + '"></option>')
                .join('');
        }
        const unitList = document.getElementById('sb-unit-options');
        if (unitList && Array.isArray(data.units)) {
            unitList.innerHTML = data.units
                .map(unit => '<option value="' + escapeHtml(unit) + '"></option>')
                .join('');
        }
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
        window.SB_DATA = data;

        const updatedEl = find('[data-sb-updated]');
        if (updatedEl) {
            updatedEl.textContent = data.updatedAt || t('Belum ada data');
        }
        rebuildCatalogs();
        syncPermissionsUi();
    }

    function syncPermissionsUi() {
        all('[data-sb-budget-open="edit"]').forEach(btn => { btn.hidden = !canManage; });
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
            const text = [row.unit, row.plant, row.short_text, row.material_no, row.program, statusLabel(row), t(statusLabel(row)), row.stage, t(row.stage ?? '')];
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
            empty: find('[data-sb-empty]', scope),
            summary: find('[data-sb-summary]', scope),
            pager: find('[data-sb-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t('Unit Kerja')], ['material_no', t('No. Material Master')],
            ['short_text', t('Deskripsi Singkat Material')], [approved ? 'qty_approved' : 'qty', approved ? t('Jumlah Disetujui') : t('Jumlah')],
            ['uom', t('Satuan')], [approved ? 'price_approved' : 'price', t('Harga Satuan')], [approved ? 'approvedTotal' : 'total', t('Total Harga')],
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
            if (key === 'stage' && value) return '<td>' + statusPill(value, 'stage') + '</td>';
            if (key === 'drawing' && value && row.drawing_url) {
                return '<td><a href="' + escapeHtml(row.drawing_url) + '?inline=1" target="_blank" rel="noopener noreferrer">' + escapeHtml(value) + '</a></td>';
            }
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
                return '<td><a href="' + escapeHtml(link) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(t('Buka tautan')) + '</a></td>';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && className.indexOf('sb-number') === -1
                ? '<span class="sb-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = Number(row.notes_count || 0);
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        const editCell = canManage
            ? actionButton('data-sb-edit', row.id, 'pencil', 'Ubah ' + material)
            : '<span class="sb-muted">—</span>';
        return '<tr><td>' + number + '</td>' + cells + '<td class="sb-row-note">' +
            actionButton('data-sb-note-open', 'request:' + row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            '</td><td class="sb-row-edit">' + editCell + '</td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sb-table="' + key + '"]');
        if (!box) return;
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
            find('span', toggle).textContent = detailed ? t('Tampilkan Ringkasan') : t('Tampilkan Rincian');
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sb-detail-body]' : '[data-sb-body]', box);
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sb-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sb-number">' + money(item.planned) + '</td><td class="sb-number">' + money(item.requested) + '</td><td class="sb-number">' + reqPct + '</td>' +
            '<td>' + status(item.requested_status) + '</td><td class="sb-number sb-strong">' + money(item.approved) + '</td>' +
            '<td class="sb-number">' + appPct + '</td><td>' + status(item.approved_status) + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sb-stat]', scope).forEach(node => { node.textContent = values[node.dataset.sbStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sb-panel="anggaran"]');
        if (!panel) return;
        const items = filteredBudgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sb-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sb-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderDashboard() {
        const panel = find('[data-sb-panel="dashboard"]');
        if (!panel) return;
        const dash = dashboardData || {
            planned: 0, requested: 0, approved: 0, approved_percent: null,
            items_count: 0, approved_count: 0, cancelled_count: 0, plants: [], stages: [],
        };
        const approvedPercent = dash.approved_percent ?? 0;

        setStats(panel, {
            plannedBillion: billionMoney(dash.planned),
            requestedBillion: billionMoney(dash.requested),
            approvedBillion: billionMoney(dash.approved),
            requestedCompact: compactMoney(dash.requested),
            approvedCompact: compactMoney(dash.approved),
            approvedPercent: dash.planned > 0 && dash.approved_percent != null ? percent(dash.approved_percent) : '—',
            items: amountFormatter.format(dash.items_count),
            approvedCount: amountFormatter.format(dash.approved_count),
            cancelledCount: amountFormatter.format(dash.cancelled_count),
        });
        const donut = find('[data-sb-donut]');
        if (donut) {
            donut.style.setProperty('--sb-progress', Math.min(Math.max(approvedPercent, 0), 100) + '%');
            donut.setAttribute('aria-label', dash.planned > 0
                ? 'Persentase anggaran disetujui ' + percent(approvedPercent)
                : t('Belum ada rencana anggaran'));
        }

        find('[data-sb-plant-total]').textContent = compactMoney(dash.approved);
        find('[data-sb-plant-body]').innerHTML = (dash.plants || []).map(entry =>
            '<tr><th scope="row">' + escapeHtml(entry.plant) + '</th><td>' + compactMoney(entry.approved) + '</td><td>' +
            (entry.percent != null ? percent(entry.percent) : '—') + '</td></tr>'
        ).join('');

        const stages = dash.stages || [];
        const maxStage = Math.max(...stages.map(stage => Number(stage.value || 0)), 0);
        const stageTotal = sum(stages, stage => stage.value);
        find('[data-sb-stages]').innerHTML = stages.map(stage =>
            '<li><strong class="sb-stage-label">' + escapeHtml(t(stage.stage)) + '</strong><span class="sb-bar-track" aria-hidden="true"><i style="--sb-width:' +
            ratio(stage.value, state.stageMode === 'money' ? maxStage : stageTotal) + '%"></i></span><strong class="sb-stage-value">' +
            (state.stageMode === 'money' ? compactMoney(stage.value) : percent(stage.percent)) + '</strong></li>'
        ).join('');

        // Rekap Ajuan Unit Kerja di Dashboard: terurut overrun tertinggi, 10 baris/halaman.
        const box = find('[data-sb-table="dashboard"]');
        renderPage('dashboard', budgetRecapData, find('[data-sb-body]', box), tableControls(box), renderBudgetRow, 10);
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
        const searchInput = find('[data-sb-search]');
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
        return find('[data-sb-modal="' + name + '"]');
    }

    function openDialog(name) {
        dialog(name)?.showModal();
    }

    // === MODAL EDIT AJUAN ===
    const editDialog = dialog('edit');
    const editForm = find('[data-sb-edit-form]', editDialog);
    const editField = key => editForm.elements[key];
    const editCopy = JSON.parse(find('[data-sb-edit-copy]', editDialog).textContent);
    const englishAmount = new Intl.NumberFormat('en', { maximumFractionDigits: 2 });
    const editIsEnglish = editDialog.lang === 'en';
    const editText = key => editCopy[key]?.[editIsEnglish ? 1 : 0] ?? key;
    const editError = find('[data-sb-edit-error]', editForm);
    const drawingInput = find('[data-sb-drawing]', editForm);
    const drawingName = find('[data-sb-drawing-name]', editForm);
    const drawingLink = find('[data-sb-drawing-link]', editForm);
    const documentList = find('[data-sb-documents]', editForm);
    const documentChoices = all('[data-sb-document]', documentList);
    const outputFields = new Set(['qty_price', 'total', 'approved_total']);
    let editIssue = null;
    let editServerError = '';

    function fillEquipmentFromCatalog() {
        const entry = equipmentMap.get(editField('equipment_id').value.trim().toUpperCase());
        if (!entry) return;
        if (entry.functional_location) editField('functional_location').value = entry.functional_location;
        if (entry.equipment_description) editField('equipment_description').value = entry.equipment_description;
    }

    function fillMaterialFromCatalog() {
        const entry = materialMap.get(editField('material_no').value.trim().toUpperCase());
        if (!entry) return;
        ['short_text', 'long_text', 'uom', 'mat_group', 'mat_group_description', 'mrp_type', 'equipment_type'].forEach(field => {
            if (entry[field]) editField(field).value = entry[field];
        });
    }

    function showDrawingName() {
        const existing = rows.find(row => String(row.id) === String(state.editId));
        const selectedFile = drawingInput.files[0];
        drawingName.textContent = selectedFile?.name || existing?.drawing || editText('empty_file');
        if (drawingLink) {
            const hasSaved = !selectedFile && Boolean(existing?.drawing_url);
            drawingLink.hidden = !hasSaved;
            if (hasSaved) drawingLink.href = existing.drawing_url + '?inline=1';
        }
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
        selected.forEach(item => {
            const label = document.createElement('label');
            label.dataset.sbOtherDocument = '';
            const option = document.createElement('input');
            option.type = 'checkbox';
            option.dataset.sbDocument = '';
            option.value = item;
            option.checked = true;
            label.append(option, ' ' + item);
            find('fieldset', documentList).append(label);
        });
        documentList.open = false;
        updateDocumentSelection();
    }

    function renderEditError() {
        if (editServerError) {
            editError.textContent = editServerError;
            editError.hidden = false;
            return;
        }
        editError.textContent = editIssue
            ? editText(editIssue.key).replace('{field}', editIssue.field ? editText(editIssue.field.name) : '')
            : '';
        editError.hidden = !editIssue;
    }

    function setEditError(key, field) {
        editServerError = '';
        editIssue = { key, field };
        renderEditError();
        field?.focus();
    }

    function syncBomPreview() {
        const status = editField('status').value;
        const qtyVal = editField('qty').value;
        const qtyBomVal = editField('qty_bom').value;
        if (status === 'Batal') {
            editField('bom_status').value = 'NO';
        } else if (qtyBomVal !== '' && qtyVal !== '') {
            editField('bom_status').value = Number(qtyVal) <= Number(qtyBomVal) ? 'OK' : 'NO';
        }
    }

    function syncEditTotals() {
        const formatter = editIsEnglish ? englishAmount : amountFormatter;
        const qty = editField('qty').value;
        const price = editField('price').value;
        const approvedQty = editField('qty_approved').value;
        const approvedPrice = editField('price_approved').value;
        editField('qty_price').value = qty ? formatter.format(qty) : '';
        editField('total').value = qty && price !== '' ? formatter.format(Number(qty) * Number(price)) : '';
        const approved = editField('status').value === 'Lanjut' && approvedQty !== '' && (approvedPrice !== '' || price !== '');
        const effectiveApprovedPrice = approvedPrice !== '' ? Number(approvedPrice) : Number(price || 0);
        editField('approved_total').value = approved ? formatter.format(Number(approvedQty) * effectiveApprovedPrice) : '';
        syncBomPreview();
    }

    function openEdit(id) {
        if (!canManage) return;
        const row = rows.find(item => String(item.id) === String(id));
        const values = row ?? { year: state.year, plant: state.plant, status: 'Pending', bom_status: 'OK' };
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
        find('[data-sb-edit-mode]', editDialog).textContent = editText(row ? 'edit' : 'add');
        find('[data-sb-draft]').hidden = Boolean(row && !row.draft && row.status !== 'Pending');
        editIssue = null;
        editServerError = '';
        fillDocumentSelection(row?.documents);
        showDrawingName();
        renderEditError();
        syncEditTotals();
        openDialog('edit');
    }

    async function saveEdit(asDraft) {
        if (state.busy || !canManage) return;
        const missingLocation = ['unit', 'plant'].map(editField).find(field => !field.value);
        if (missingLocation) return setEditError('required', missingLocation);

        if (!asDraft) {
            if (!editField('short_text').value.trim()) return setEditError('material_missing', editField('short_text'));
            const invalid = Array.from(editForm.elements).find(field => field.name && field.willValidate && !field.validity.valid);
            if (invalid) return setEditError(invalid.validity.valueMissing ? 'required' : 'invalid', invalid);

            if (editField('status').value === 'Lanjut') {
                const missingEvaluation = ['qty_approved', 'price_approved'].map(editField).find(field => field.value === '');
                if (missingEvaluation) return setEditError('required', missingEvaluation);
                if (Number(editField('qty_approved').value) <= 0) return setEditError('invalid', editField('qty_approved'));
                if (Number(editField('qty_approved').value) > Number(editField('qty').value)) return setEditError('qty_exceeded', editField('qty_approved'));
            }
        }

        const formData = new FormData();
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || outputFields.has(field.name) || field.type === 'file') return;
            const name = field.name === 'order' ? 'order_no' : field.name;
            formData.append(name, field.value.trim());
        });
        formData.set('year', editField('year').value || state.year);
        formData.set('is_draft', asDraft ? '1' : '0');
        if (asDraft) formData.set('status', 'Pending');
        if (state.plant) formData.set('filter_plant', state.plant);
        if (drawingInput.files[0]) {
            formData.append('drawing', drawingInput.files[0]);
        }

        const isUpdate = state.editId !== null;
        const url = isUpdate
            ? endpoints.requestsBase + '/' + encodeURIComponent(state.editId)
            : endpoints.requestsStore;
        if (isUpdate) {
            formData.append('_method', 'PUT');
        }

        const submitBtn = editForm.querySelector('button[type="submit"]');
        const draftBtn = find('[data-sb-draft]', editForm);
        state.busy = true;
        setButtonBusy(submitBtn, true);
        setButtonBusy(draftBtn, true);

        try {
            const { payload } = await apiRequest(url, { method: 'POST', body: formData });
            if (payload?.data) applyState(payload.data);
            const savedRecord = payload?.record;
            dialog('edit').close();
            state.pages[state.tab] = 1;

            if (savedRecord && !listFor(state.tab).some(item => String(item.id) === String(savedRecord.id))) {
                find('[data-sb-search]').value = '';
                state.search = '';
                state.pages.rekap = 1;
                showTab('rekap', true);
            } else {
                renderActive();
                const button = all('[data-sb-panel]:not([hidden]) [data-sb-edit]')
                    .find(node => String(node.dataset.sbEdit) === String(savedRecord?.id));
                (button ?? find('[data-sb-add]'))?.focus({ preventScroll: true });
            }
            toast(payload?.message || editText(asDraft ? 'draft_saved' : 'request_saved'));
        } catch (error) {
            editIssue = null;
            editServerError = error.message || editText('save_failed');
            renderEditError();
        } finally {
            state.busy = false;
            setButtonBusy(submitBtn, false);
            setButtonBusy(draftBtn, false);
        }
    }

    // === MODAL KELOLA ANGGARAN ===
    const budgetForm = find('[data-sb-budget-form]');
    const budgetYear = find('[data-sb-budget-year]');
    const budgetSearch = find('[data-sb-budget-search]');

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
        find('[data-sb-budget-total]').textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sb-budget-body]'), {
            empty: find('[data-sb-budget-empty]'), summary: find('[data-sb-budget-summary]'), pager: find('[data-sb-budget-pager]'),
        }, (item, index) => {
            const count = Number(item.notes_count || 0);
            const actions = [
                canManage ? actionButton('data-sb-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sb-action-edit') : '',
                actionButton('data-sb-note-open', 'budget:' + item.id, count ? 'chat-left-text-fill' : 'chat-left-text', 'Catatan anggaran ' + item.unit),
                canManage ? actionButton('data-sb-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sb-action-delete') : '',
            ].join('');
            return '<tr><td>' + index + '</td><td class="sb-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
                '<td class="sb-number sb-strong">' + money(item.amount) + '</td><td><div class="sb-action-group">' + actions + '</div></td></tr>';
        }, 8);
    }

    function setBudgetForm(item = null, show = true) {
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !canManage || !show;
        budgetForm.elements.year.value = budgetYear.value;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        find('[data-sb-budget-form-title]').textContent = item ? t('Edit Anggaran') : t('Tambahkan Anggaran');
        find('[data-sb-budget-error]').hidden = true;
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
        } catch (error) {
            toast(error.message, 'error');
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
        find('[data-sb-budget-mode]').textContent = mode === 'add'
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
        const error = find('[data-sb-budget-error]');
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
            toast(payload?.message || 'Rencana anggaran tersimpan.');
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
            toast('Rencana anggaran dihapus.');
            budgetSearch.focus();
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            state.busy = false;
        }
    }

    // === MODAL CATATAN (DATABASE-BACKED, TANPA LOCALSTORAGE) ===
    const noteForm = find('[data-sb-note-form]');
    const noteSearch = find('[data-sb-note-search]');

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
        const preview = find('[data-sb-important-preview]');
        if (preview) {
            preview.textContent = latest?.text || latest?.content || t('Belum ada catatan penting.');
        }
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sb-note-body]'), {
            empty: find('[data-sb-note-empty]'), summary: find('[data-sb-note-summary]'), pager: find('[data-sb-note-pager]'),
        }, (note, index) => {
            const actions = canManage
                ? actionButton('data-sb-note-edit', note.id, 'pencil', t('Edit catatan'), 'sb-action-edit') +
                  actionButton('data-sb-note-delete', note.id, 'trash3', t('Hapus catatan'), 'sb-action-delete')
                : '<span class="sb-muted">—</span>';
            return '<tr><td>' + index + '</td><td class="sb-nowrap">' + escapeHtml(displayDate(note.date || note.note_date)) +
                '</td><td class="sb-note-content">' + escapeHtml(note.text || note.content) + '</td><td>' +
                statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
                '</td><td><div class="sb-action-group">' + actions + '</div></td></tr>';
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
        find('[data-sb-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        find('[data-sb-note-form-title]').textContent = note ? t('Edit Catatan') : t('Tambahkan Catatan');
        find('[data-sb-note-error]').hidden = true;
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
        find('[data-sb-note-context]').textContent = row?.short_text || budget?.unit || t('Tambahkan informasi atau catatan penting');
        noteSearch.value = '';
        state.pages['manage-note'] = 1;
        currentNotes = [];
        resetNoteForm();
        renderNoteManager();
        openDialog('note');

        try {
            await fetchNotesForCurrentContext();
        } catch (error) {
            toast(error.message, 'error');
        }
    }

    async function submitNote() {
        if (state.busy || !canManage) return;
        const fields = noteForm.elements;
        const content = fields.text.value.trim();
        const error = find('[data-sb-note-error]');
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
        all('[data-sb-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sb-tab')) return showTab(button.dataset.sbTab);
        if (button.hasAttribute('data-sb-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sb-add')) return openEdit(null);
        if (button.hasAttribute('data-sb-edit')) return openEdit(button.dataset.sbEdit);
        if (button.hasAttribute('data-sb-note-open')) return openNotes(button.dataset.sbNoteOpen);
        if (button.hasAttribute('data-sb-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sb-budget-open')) return openBudget(button.dataset.sbBudgetOpen);

        if (button.hasAttribute('data-sb-refresh')) {
            setButtonBusy(button, true);
            fetchState(state.year, state.plant)
                .then(() => toast('Data diperbarui.'))
                .catch(err => toast(err.message, 'error'))
                .finally(() => setButtonBusy(button, false));
        } else if (button.hasAttribute('data-sb-stage-mode')) {
            state.stageMode = button.dataset.sbStageMode;
            all('[data-sb-stage-mode]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            renderDashboard();
        } else if (button.hasAttribute('data-sb-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sb-xlsx') || button.hasAttribute('data-sb-csv')) {
            closeExportMenus();
            triggerDownload(exportUrl('excel', state.tab));
        } else if (button.hasAttribute('data-sb-pdf')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab));
        } else if (button.hasAttribute('data-sb-print')) {
            closeExportMenus();
            triggerDownload(exportUrl('pdf', state.tab, { inline: true }), true);
        } else if (button.hasAttribute('data-sb-budget-excel')) {
            triggerDownload(exportUrl('excel', 'budget-manager', { year: budgetYear.value, search: budgetSearch.value.trim() }));
        } else if (button.hasAttribute('data-sb-budget-print')) {
            const inline = button.dataset.sbBudgetPrint === 'print';
            triggerDownload(exportUrl('pdf', 'budget-manager', { year: budgetYear.value, search: budgetSearch.value.trim(), inline }), inline);
        } else if (button.hasAttribute('data-sb-note-excel')) {
            triggerDownload(exportUrl('excel', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: noteSearch.value.trim(),
            }));
        } else if (button.hasAttribute('data-sb-note-print')) {
            const inline = button.dataset.sbNotePrint === 'print';
            triggerDownload(exportUrl('pdf', 'notes', {
                scope: state.noteScope,
                reference_id: state.noteReferenceId,
                search: noteSearch.value.trim(),
                inline,
            }), inline);
        } else if (button.hasAttribute('data-sb-budget-edit')) {
            const item = managerBudgetsList.find(entry => String(entry.id) === String(button.dataset.sbBudgetEdit));
            if (!item) return;
            setBudgetForm(item);
            budgetForm.elements.amount.focus();
        } else if (button.hasAttribute('data-sb-budget-delete')) {
            deleteBudget(button.dataset.sbBudgetDelete);
        } else if (button.hasAttribute('data-sb-note-edit')) {
            const note = currentNotes.find(item => String(item.id) === String(button.dataset.sbNoteEdit));
            if (!note) return;
            resetNoteForm(note);
            noteForm.elements.text.focus();
        } else if (button.hasAttribute('data-sb-note-delete')) {
            deleteNote(button.dataset.sbNoteDelete);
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

    find('[data-sb-year]')?.addEventListener('change', event => {
        state.year = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sb-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        fetchState(state.year, state.plant).catch(err => toast(err.message, 'error'));
    });
    find('[data-sb-search]')?.addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.pages[state.tab] = 1;
        renderActive();
    });

    editForm.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(false);
    });
    editForm.addEventListener('input', event => {
        if (editServerError || editIssue?.field === event.target) {
            editIssue = null;
            editServerError = '';
            renderEditError();
        }
    });
    find('[data-sb-draft]', editForm)?.addEventListener('click', () => saveEdit(true));
    documentList.addEventListener('change', updateDocumentSelection);
    editField('equipment_id')?.addEventListener('input', fillEquipmentFromCatalog);
    editField('material_no')?.addEventListener('input', fillMaterialFromCatalog);
    ['qty', 'qty_bom', 'price', 'qty_approved', 'price_approved', 'status'].forEach(field => {
        editField(field)?.addEventListener('input', syncEditTotals);
        editField(field)?.addEventListener('change', syncEditTotals);
    });
    drawingInput.addEventListener('change', showDrawingName);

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
        find('[data-sb-note-count]').textContent = event.target.value.length + ' / 500';
    });
    noteSearch.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

    if (detailTable) {
        const detailWidth = sum(all('[data-sb-detail-col]', detailTable), column => {
            const field = column.dataset.sbDetailCol;
            const width = detailWidths[field] ?? (currencyFields.has(field) ? 8.5 : 6.25);
            column.style.width = width + 'rem';
            return width;
        });
        detailTable.style.setProperty('--sb-detail-data-width', detailWidth + 'rem');
    }

    rebuildCatalogs();
    syncPermissionsUi();
    showTab(state.tab);
})();
