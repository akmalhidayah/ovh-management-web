(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sp]');
    const data = window.SP_DATA;
    if (!root || !Array.isArray(data?.rows)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const rows = data.rows;
    const budgets = Array.isArray(data.budgets) ? data.budgets : [];
    const state = {
        tab: root.dataset.initialTab || 'dashboard',
        year: find('[data-sp-year]')?.value || String(data.years?.[0] ?? ''),
        plant: find('[data-sp-plant]')?.value || '',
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
    const noteLabels = { Pending: 'Menunggu', 'In Progress': t("Diproses"), Selesai: 'Selesai', Penting: 'Penting' };
    const budgetColumns = [
        ['unit', t("Unit Kerja")], ['planned', t("Rencana Anggaran")], ['requested', t("Ajuan")],
        ['requestedPercent', t("Persentase Ajuan")], ['requestedStatus', t("Status Ajuan")],
        ['approved', 'Disetujui'], ['approvedPercent', t("Persentase Disetujui")], ['approvedStatus', t("Status Disetujui")],
    ];
    const detailGroups = [
        [t("BOM & Lokasi Kerja"), [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['plant_section', t("Unit Pabrik")],
            ['program', t("Program Kerja")], ['functional_location', t("Lokasi Fungsional")],
            ['equipment_id', 'ID Equipment BOM'], ['mrp_type', 'MRP'], ['usage_plan', t("Estimasi Pemakaian")],
        ]],
        [t("Spesifikasi Teknis PGO"), [
            ['notification', t("Notifikasi")], ['order', 'Order'], ['reservation', t("No. Reservasi")],
            ['material_no', t("No. Material")], ['short_text', 'Short Text Material / Pekerjaan'],
            ['long_text', 'Long Text Material'], ['qty', 'Qty'], ['uom', 'UoM'], ['drawing', 'Drawing'],
        ]],
        [t("Sumber Harga & PO"), [
            ['po_ref', 'PO Number'], ['po_date', t("Tanggal PO")], ['price', t("Harga Satuan")], ['total', t("Total Harga")],
        ]],
        [t("Evaluasi Tim PGO / OVH"), [
            ['pic', 'PIC Evaluator'], ['bom_status', t("Status BOM")], ['qty_approved', t("Qty Disetujui")],
            ['price_approved', t("Harga Disetujui")], ['approvedTotal', t("Total Disetujui")],
            ['status', t("Status Ajuan")], ['stage', t("Tahap Ajuan")], ['evaluation_note', t("Catatan Evaluasi")],
        ]],
    ];

    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const timestampFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'short', timeStyle: 'short' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'approvedTotal']);
    const detailWidths = {
        unit: 11, program: 13, short_text: 14, long_text: 15, evaluation_note: 13,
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
    const approvedTotal = row => row.status === 'Lanjut' && !row.draft
        ? Number(row.qty_approved || 0) * Number(row.price_approved ?? row.price ?? 0)
        : 0;
    const ratio = (num, den) => den > 0 ? num / den * 100 : 0;
    const percent = value => amountFormatter.format(Math.round(value * 10) / 10) + '%';
    const statusLabel = row => row.draft ? t("Draf") : (approvalLabels[row.status] ?? row.status);
    const unitKey = (plant, unit) => JSON.stringify([plant, unit.trim().toLocaleLowerCase('id-ID')]);
    const newId = prefix => prefix + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9);
    const detailColumns = detailGroups.flatMap(([, columns]) => columns);

    function statusPill(label, style) {
        return '<span class="sp-pill sp-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sp-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
            '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="bi bi-' + icon + '" aria-hidden="true"></i></button>';
    }

    function periodMatches(item) {
        return String(item.year) === state.year && (!state.plant || item.plant === state.plant);
    }

    function listFor(key) {
        const requestedStatus = { disetujui: 'Lanjut', dibatalkan: 'Batal' }[key];
        return rows.filter(row => {
            if (!periodMatches(row) || (requestedStatus && (row.draft || row.status !== requestedStatus))) return false;
            const text = [row.unit, row.plant, row.notification, row.material_no, row.short_text, row.stage, statusLabel(row)];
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
                : t("0 data");
        }
        if (!controls.pager) return;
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
            empty: find('[data-sp-empty]', scope),
            summary: find('[data-sp-summary]', scope),
            pager: find('[data-sp-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['notification', t("Notifikasi")],
            ['material_no', t("No. Material")], ['short_text', 'Short Text Material / Pekerjaan'],
            [approved ? 'qty_approved' : 'qty', approved ? t("Qty Disetujui") : 'Qty'],
            ['uom', 'UoM'], [approved ? 'price_approved' : 'price', t("Harga Satuan")],
            [approved ? 'approvedTotal' : 'total', t("Total Harga")],
        ];
        if (key === 'rekap') columns.push(['status', t("Status Ajuan")]);
        if (key !== 'dibatalkan') columns.push(['stage', t("Tahap Ajuan")]);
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
            if (key === 'stage' && value) return '<td>' + statusPill(value, 'stage') + '</td>';
            if (currencyFields.has(key)) {
                value = money(value || 0);
                className = key === 'total' || key === 'approvedTotal' ? 'sp-number sp-strong' : 'sp-number';
            } else if (key.startsWith('qty')) {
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
        const count = loadNotes(row.id).length;
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        return '<tr><td>' + number + '</td>' + cells + '<td class="sp-row-actions"><div>' +
            actionButton('data-sp-note-open', row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            actionButton('data-sp-edit', row.id, 'pencil', 'Edit ' + material) + '</div></td></tr>';
    }

    function renderList(key) {
        const box = find('[data-sp-table="' + key + '"]');
        if (!box) return;
        const items = listFor(key);
        const detailed = key === 'rekap' && state.detail;
        const totals = {
            requested: sum(items.filter(row => !row.draft), total),
            approved: sum(items, approvedTotal),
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
                if (label) label.textContent = detailed ? t("Tampilkan Ringkasan") : t("Tampilkan Rincian");
            }
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sp-detail-body]' : '[data-sp-body]', box);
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sp-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sp-number">' + values.planned + '</td><td class="sp-number">' + values.requested + '</td><td class="sp-number">' + values.requestedPercent + '</td>' +
            '<td>' + status('requestedStatus') + '</td><td class="sp-number sp-strong">' + values.approved + '</td>' +
            '<td class="sp-number">' + values.approvedPercent + '</td><td>' + status('approvedStatus') + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sp-stat]', scope).forEach(node => { node.textContent = values[node.dataset.spStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sp-panel="anggaran"]');
        if (!panel) return;
        const items = budgetRecap(state.search);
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
        const items = rows.filter(row => periodMatches(row) && !row.draft);
        const planned = sum(budgets.filter(periodMatches), item => item.amount);
        const requested = sum(items, total);
        const approved = sum(items, approvedTotal);
        const approvedPercent = ratio(approved, planned);

        setStats(panel, {
            plannedCompact: compactMoney(planned),
            requestedCompact: compactMoney(requested),
            approvedCompact: compactMoney(approved),
            approvedPercent: planned ? percent(approvedPercent) : '—',
            items: amountFormatter.format(items.length),
            approvedCount: amountFormatter.format(items.filter(row => row.status === 'Lanjut').length),
            cancelledCount: amountFormatter.format(items.filter(row => row.status === 'Batal').length),
        });
        const donut = find('[data-sp-donut]');
        if (donut) {
            donut.style.setProperty('--sp-progress', Math.min(approvedPercent, 100) + '%');
            donut.setAttribute('aria-label', planned ? 'Persentase anggaran disetujui ' + percent(approvedPercent) : t("Belum ada rencana anggaran"));
        }

        const plants = state.plant ? [state.plant] : data.plants;
        const plantTotal = find('[data-sp-plant-total]');
        const plantBody = find('[data-sp-plant-body]');
        if (plantTotal) plantTotal.textContent = compactMoney(approved);
        if (plantBody) {
            plantBody.innerHTML = plants.map(plant => {
                const amount = sum(items.filter(row => row.plant === plant), approvedTotal);
                return '<tr><th scope="row">' + escapeHtml(plant) + '</th><td>' + compactMoney(amount) + '</td><td>' +
                    (approved ? percent(ratio(amount, approved)) : '—') + '</td></tr>';
            }).join('');
        }

        const staged = items.filter(row => row.status !== 'Batal' && data.stages.includes(row.stage));
        const stages = data.stages.map(label => ({ label, value: sum(staged.filter(row => row.stage === label), total) }));
        const stageTotal = sum(stages, stage => stage.value);
        const max = Math.max(...stages.map(stage => stage.value), 0);
        const stagesEl = find('[data-sp-stages]');
        if (stagesEl) {
            stagesEl.innerHTML = stages.map(stage =>
                '<li><span>' + escapeHtml(t(stage.label)) + '</span><span class="sp-bar-track" aria-hidden="true"><i style="--sp-width:' +
                ratio(stage.value, state.stageMode === 'money' ? max : stageTotal) + '%"></i></span><strong>' +
                (state.stageMode === 'money' ? compactMoney(stage.value) : percent(ratio(stage.value, stageTotal))) + '</strong></li>'
            ).join('');
        }

        const box = find('[data-sp-table="dashboard"]');
        if (box) renderPage('dashboard', budgetRecap(), find('[data-sp-body]', box), tableControls(box), renderBudgetRow, 5);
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

    const editForm = find('[data-sp-edit-form]');
    const editField = key => editForm?.elements[key];
    const outputFields = new Set(['total', 'approved_total']);

    function syncEditTotals() {
        if (!editForm) return;
        const qty = Number(editField('qty')?.value || 0);
        const price = Number(editField('price')?.value || 0);
        const approvedQty = Number(editField('qty_approved')?.value || qty);
        const approvedPrice = Number(editField('price_approved')?.value || price);
        if (editField('total')) editField('total').value = amountFormatter.format(qty * price);
        if (editField('approved_total')) {
            editField('approved_total').value = amountFormatter.format(editField('status')?.value === 'Lanjut' ? approvedQty * approvedPrice : 0);
        }
    }

    function openEdit(id) {
        if (!editForm) return;
        const row = rows.find(item => item.id === id);
        state.editId = row?.id ?? null;
        const defaults = {
            year: state.year,
            plant: state.plant,
            stage: data.stages[0],
            qty: 1,
            uom: 'SET',
            price: 0,
            status: 'Pending',
            bom_status: 'OK',
            mrp_type: 'M01',
        };
        editForm.reset();
        Array.from(editForm.elements).forEach(field => {
            if (field.name) field.value = (row ?? defaults)[field.name] ?? '';
        });
        if (find('[data-sp-edit-mode]')) find('[data-sp-edit-mode]').textContent = row ? t("Mode Edit PGO") : t("Mode Tambah Ajuan");
        if (find('[data-sp-draft]')) find('[data-sp-draft]').hidden = Boolean(row && row.status !== 'Pending');
        if (find('[data-sp-edit-error]')) find('[data-sp-edit-error]').hidden = true;
        if (find('[data-sp-drawing-name]')) find('[data-sp-drawing-name]').textContent = row?.drawing || '';
        const details = find('.sp-work-notes', editForm);
        if (details) details.open = false;
        syncEditTotals();
        openDialog('edit');
    }

    function saveEdit(asDraft) {
        if (!editForm) return;
        const error = find('[data-sp-edit-error]');
        const unit = editField('unit')?.value.trim() || '';
        const plant = editField('plant')?.value || '';
        const shortText = editField('short_text')?.value.trim() || '';
        const materialNo = editField('material_no')?.value.trim() || '';
        const qty = Number(editField('qty')?.value || 0);
        const approvedQty = Number(editField('qty_approved')?.value || qty);
        let message = '';
        if (!plant || !unit) message = t("Isi pabrik dan unit kerja.");
        else if (!asDraft && (!materialNo || !shortText)) message = t("Isi nomor material dan deskripsi pekerjaan PGO.");
        else if (!asDraft && editField('status')?.value === 'Lanjut' && approvedQty > qty) message = t("Qty disetujui tidak boleh melebihi qty permintaan.");
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const previous = rows.find(item => item.id === state.editId);
        const record = previous ?? { id: newId('sp-new'), notes: [] };
        Array.from(editForm.elements).forEach(field => {
            if (field.name && !outputFields.has(field.name)) {
                record[field.name] = field.type === 'number' ? (field.value === '' ? null : Number(field.value)) : field.value.trim();
            }
        });
        record.year = Number(record.year || state.year);
        record.draft = asDraft;
        record.status = asDraft ? 'Pending' : editField('status').value;
        record.qty_approved = record.status === 'Lanjut' ? approvedQty : 0;
        record.price_approved = record.price_approved ?? record.price;
        if (record.status === 'Batal') record.bom_status = 'NO';
        if (find('[data-sp-drawing]')?.files?.[0]) record.drawing = find('[data-sp-drawing]').files[0].name;
        if (!previous) rows.unshift(record);
        dialog('edit')?.close();
        state.pages[state.tab] = 1;
        if (!listFor(state.tab).includes(record)) {
            state.year = String(record.year);
            if (find('[data-sp-year]')) find('[data-sp-year]').value = state.year;
            if (state.plant && state.plant !== record.plant) {
                state.plant = record.plant;
                if (find('[data-sp-plant]')) find('[data-sp-plant]').value = state.plant;
            }
            if (find('[data-sp-search]')) find('[data-sp-search]').value = '';
            state.search = '';
            state.pages.rekap = 1;
            showTab('rekap', true);
        } else {
            renderActive();
            const button = all('[data-sp-panel]:not([hidden]) [data-sp-edit]').find(node => node.dataset.spEdit === record.id);
            (button ?? find('[data-sp-add]'))?.focus({ preventScroll: true });
        }
        toast(asDraft ? t("Draf disimpan di halaman ini.") : t("Ajuan disimpan di halaman ini."));
    }

    function toast(message) {
        window.Swal?.fire({ toast: true, position: 'top-end', icon: 'success', title: message, timer: 2000, showConfirmButton: false });
    }

    const budgetForm = find('[data-sp-budget-form]');
    const budgetYear = find('[data-sp-budget-year]');
    const budgetSearch = find('[data-sp-budget-search]');

    function managerBudgets() {
        const query = (budgetSearch?.value || '').trim().toLowerCase();
        const yearValue = budgetYear?.value || state.year;
        return budgets.filter(item => String(item.year) === yearValue && (!state.plant || item.plant === state.plant) &&
            (item.unit + ' ' + item.plant).toLowerCase().includes(query));
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        if (find('[data-sp-budget-total]')) find('[data-sp-budget-total]').textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sp-budget-body]'), {
            empty: find('[data-sp-budget-empty]'), summary: find('[data-sp-budget-summary]'), pager: find('[data-sp-budget-pager]'),
        }, (item, index) => '<tr><td>' + index + '</td><td class="sp-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
            '<td class="sp-number sp-strong">' + money(item.amount) + '</td><td><div class="sp-action-group">' +
            actionButton('data-sp-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sp-action-edit') +
            actionButton('data-sp-note-open', 'budget:' + item.id, 'chat-left-text', 'Catatan anggaran ' + item.unit) +
            actionButton('data-sp-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sp-action-delete') + '</div></td></tr>', 8);
    }

    function setBudgetForm(item = null, show = true) {
        if (!budgetForm) return;
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !show;
        budgetForm.elements.year.value = budgetYear?.value || state.year;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        if (find('[data-sp-budget-form-title]')) find('[data-sp-budget-form-title]').textContent = item ? t("Edit Anggaran") : t("Tambahkan Anggaran");
        if (find('[data-sp-budget-error]')) find('[data-sp-budget-error]').hidden = true;
    }

    function openBudget(mode) {
        if (!budgetForm) return;
        if (budgetYear) budgetYear.value = state.year;
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        if (find('[data-sp-budget-mode]')) {
            find('[data-sp-budget-mode]').textContent = mode === 'add' ? t("Tambah rencana anggaran sesuai unit kerja") : t("Ubah rencana anggaran sesuai unit kerja");
        }
        setBudgetForm(null, mode === 'add');
        renderBudgetManager();
        openDialog('budget');
    }

    function saveBudget() {
        if (!budgetForm) return;
        const form = budgetForm.elements;
        const unit = form.unit.value.trim();
        const plant = form.plant.value;
        const year = Number(budgetYear?.value || state.year);
        const amount = Number(form.amount.value);
        const existing = budgets.find(item => item.id === state.budgetId);
        const duplicate = budgets.some(item => item.id !== state.budgetId && item.year === year && unitKey(item.plant, item.unit) === unitKey(plant, unit));
        const error = find('[data-sp-budget-error]');
        const message = !unit ? t("Isi nama unit kerja.") : duplicate ? t("Anggaran unit kerja ini sudah ada untuk pabrik dan tahun yang dipilih.") : '';
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;
        if (existing) Object.assign(existing, { year, unit, plant, amount });
        else budgets.unshift({ id: newId('sp-budget'), year, unit, plant, amount });
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        setBudgetForm();
        renderBudgetManager();
        renderActive();
    }

    const noteForm = find('[data-sp-note-form]');
    const noteSearch = find('[data-sp-note-search]');
    const noteCache = new Map();

    function loadNotes(id) {
        if (noteCache.has(id)) return noteCache.get(id);
        const defaults = id === 'important' ? (data.importantNotes ?? []) : (rows.find(item => item.id === id)?.notes ?? []);
        let saved;
        try { saved = JSON.parse(window.localStorage.getItem('sp-notes:' + id)); } catch { saved = null; }
        const notes = Array.isArray(saved) ? saved : defaults;
        noteCache.set(id, notes.map(note => ({ ...note })));
        return noteCache.get(id);
    }

    function saveNotes(notes) {
        noteCache.set(state.noteContext, notes);
        try { window.localStorage.setItem('sp-notes:' + state.noteContext, JSON.stringify(notes)); } catch { /* Catatan tetap tersedia di halaman ini. */ }
        renderNoteManager();
        if (dialog('budget')?.open) renderBudgetManager();
        renderActive();
    }

    function latestNotes(notes) {
        return [...notes].reverse().sort((first, second) => String(second.date).localeCompare(String(first.date)));
    }

    function matchingNotes() {
        const query = (noteSearch?.value || '').trim().toLowerCase();
        return latestNotes(loadNotes(state.noteContext)).filter(note => note.text.toLowerCase().includes(query));
    }

    function renderImportantPreview() {
        const preview = find('[data-sp-important-preview]');
        if (!preview) return;
        const latest = latestNotes(loadNotes('important'))[0];
        preview.textContent = latest?.text ?? t("Belum ada catatan penting.");
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sp-note-body]'), {
            empty: find('[data-sp-note-empty]'), summary: find('[data-sp-note-summary]'), pager: find('[data-sp-note-pager]'),
        }, (note, index) => '<tr><td>' + index + '</td><td class="sp-nowrap">' + escapeHtml(displayDate(note.date)) + '</td><td class="sp-note-content">' +
            escapeHtml(note.text) + '</td><td>' + statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
            '</td><td><div class="sp-action-group">' +
            actionButton('data-sp-note-edit', note.id, 'pencil', t("Edit catatan"), 'sp-action-edit') +
            actionButton('data-sp-note-delete', note.id, 'trash3', t("Hapus catatan"), 'sp-action-delete') + '</div></td></tr>', 5);
    }

    function resetNoteForm(note = null) {
        if (!noteForm) return;
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteContext === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? '';
        if (find('[data-sp-note-count]')) find('[data-sp-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        if (find('[data-sp-note-form-title]')) find('[data-sp-note-form-title]').textContent = note ? t("Edit Catatan") : t("Tambahkan Catatan");
        if (find('[data-sp-note-error]')) find('[data-sp-note-error]').hidden = true;
    }

    function openNotes(id) {
        state.noteContext = id;
        const row = rows.find(item => item.id === id);
        const budget = budgets.find(item => 'budget:' + item.id === id);
        if (find('[data-sp-note-context]')) {
            find('[data-sp-note-context]').textContent = row?.short_text || budget?.unit || t("Tambahkan informasi atau catatan penting");
        }
        if (noteSearch) noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        renderNoteManager();
        openDialog('note');
    }

    function submitNote() {
        if (!noteForm) return;
        const fields = noteForm.elements;
        const text = fields.text.value.trim();
        const error = find('[data-sp-note-error]');
        if (error) {
            error.textContent = t("Isi informasi atau catatan.");
            error.hidden = Boolean(text);
        }
        if (!text) return;
        const notes = loadNotes(state.noteContext);
        const note = { id: state.noteId ?? newId('sp-note'), date: fields.date.value, status: fields.status.value, text };
        const updated = state.noteId ? notes.map(item => item.id === note.id ? note : item) : [...notes, note];
        if (noteSearch) noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        saveNotes(updated);
    }

    function report(key, useDetail = false) {
        if (key === 'budget-manager') {
            return {
                title: 'Rencana Anggaran PGO ' + (budgetYear?.value || state.year),
                headers: ['No.', t("Unit Kerja"), 'Pabrik', t("Rencana Anggaran (Rp)")],
                entries: managerBudgets().map((item, index) => [index + 1, item.unit, item.plant, item.amount]),
            };
        }
        if (key === 'notes') {
            return {
                title: t("Catatan Rencana Kerja PGO"),
                headers: ['No.', t("Tanggal"), t("Informasi / Catatan"), 'Status'],
                entries: matchingNotes().map((note, index) => [index + 1, displayDate(note.date), note.text, t(noteLabels[note.status] ?? note.status)]),
            };
        }
        if (key === 'anggaran') {
            return {
                title: 'Rencana Anggaran PGO Unit Kerja ' + state.year,
                headers: ['No.', 'Pabrik', ...budgetColumns.map(([, label]) => label)],
                entries: budgetRecap(state.search).map((item, index) => {
                    const values = budgetRecord(item);
                    return [index + 1, item.plant, ...budgetColumns.map(([field]) => item[field] ?? values[field])];
                }),
            };
        }
        const labels = { disetujui: t("Ajuan PGO Disetujui"), dibatalkan: t("Ajuan PGO Dibatalkan"), rekap: t("Rekap Ajuan PGO") };
        const columns = useDetail ? detailColumns : requestColumns(key);
        return {
            title: (labels[key] || t("Daftar Ajuan PGO")) + ' ' + state.year,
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
        printable.className = 'sp-print-sheet';
        printable.innerHTML = '<h1>' + escapeHtml(sheet.title) + '</h1><p>PT Semen Tonasa · Data contoh</p><table><thead><tr>' +
            sheet.headers.map(label => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr></thead><tbody>' +
            sheet.entries.map(line => '<tr>' + line.map(value => '<td>' + escapeHtml(value ?? '—') + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
        document.body.appendChild(printable);
        document.body.classList.add('sp-printing');
        const cleanup = () => {
            window.removeEventListener('afterprint', cleanup);
            printable.remove();
            document.body.classList.remove('sp-printing');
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
        all('[data-sp-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sp-tab')) return showTab(button.dataset.spTab);
        if (button.hasAttribute('data-sp-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sp-add')) return openEdit(null);
        if (button.hasAttribute('data-sp-edit')) return openEdit(button.dataset.spEdit);
        if (button.hasAttribute('data-sp-note-open')) return openNotes(button.dataset.spNoteOpen);
        if (button.hasAttribute('data-sp-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sp-budget-open')) return openBudget(button.dataset.spBudgetOpen);

        if (button.hasAttribute('data-sp-refresh')) {
            if (find('[data-sp-updated]')) find('[data-sp-updated]').textContent = timestampFormatter.format(new Date());
            renderActive();
        } else if (button.hasAttribute('data-sp-stage-mode')) {
            state.stageMode = button.dataset.spStageMode;
            all('[data-sp-stage-mode]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            renderDashboard();
        } else if (button.hasAttribute('data-sp-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sp-csv')) {
            closeExportMenus();
            downloadCsv(report(state.tab, state.tab === 'rekap' && state.detail));
        } else if (button.hasAttribute('data-sp-pdf') || button.hasAttribute('data-sp-print')) {
            closeExportMenus();
            printReport(report(state.tab));
        } else if (button.hasAttribute('data-sp-budget-print')) {
            printReport(report('budget-manager'));
        } else if (button.hasAttribute('data-sp-note-print')) {
            printReport(report('notes'));
        } else if (button.hasAttribute('data-sp-budget-edit')) {
            const item = budgets.find(entry => entry.id === button.dataset.spBudgetEdit);
            if (!item) return;
            setBudgetForm(item);
            budgetForm?.elements.amount.focus();
        } else if (button.hasAttribute('data-sp-budget-delete')) {
            const index = budgets.findIndex(item => item.id === button.dataset.spBudgetDelete);
            if (index < 0 || !window.confirm('Hapus rencana anggaran untuk ' + budgets[index].unit + '?')) return;
            if (state.budgetId === budgets[index].id) setBudgetForm();
            budgets.splice(index, 1);
            renderBudgetManager();
            renderActive();
            budgetSearch?.focus();
        } else if (button.hasAttribute('data-sp-note-edit')) {
            const note = loadNotes(state.noteContext).find(item => item.id === button.dataset.spNoteEdit);
            if (!note) return;
            resetNoteForm(note);
            noteForm?.elements.text.focus();
        } else if (button.hasAttribute('data-sp-note-delete')) {
            if (!window.confirm(t("Hapus catatan ini dari perangkat?"))) return;
            if (state.noteId === button.dataset.spNoteDelete) resetNoteForm();
            saveNotes(loadNotes(state.noteContext).filter(note => note.id !== button.dataset.spNoteDelete));
            noteSearch?.focus();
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
        renderActive();
    });
    find('[data-sp-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        renderActive();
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
    ['qty', 'price', 'qty_approved', 'price_approved', 'status'].forEach(field => editField(field)?.addEventListener('input', syncEditTotals));
    editField('status')?.addEventListener('change', syncEditTotals);
    find('[data-sp-drawing]')?.addEventListener('change', event => {
        const existing = rows.find(row => row.id === state.editId)?.drawing;
        if (find('[data-sp-drawing-name]')) find('[data-sp-drawing-name]').textContent = event.target.files[0]?.name ?? existing ?? '';
    });
    budgetForm?.addEventListener('submit', event => { event.preventDefault(); saveBudget(); });
    budgetForm?.addEventListener('reset', event => { event.preventDefault(); setBudgetForm(); });
    budgetYear?.addEventListener('change', () => {
        state.pages['manage-budget'] = 1;
        setBudgetForm(null, !budgetForm.hidden);
        renderBudgetManager();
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
            ("<th class=\"sp-row-actions\" rowspan=\"2\" scope=\"col\">" + t("Aksi") + "</th></tr><tr>") +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }
    showTab(state.tab);
})();
