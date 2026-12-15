(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sc]');
    const data = window.SC_DATA;
    if (!root || !Array.isArray(data?.rows)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const rows = data.rows;
    const budgets = Array.isArray(data.budgets) ? data.budgets : [];
    const state = {
        tab: root.dataset.initialTab || 'dashboard',
        year: find('[data-sc-year]')?.value || String(data.years?.[0] ?? ''),
        plant: find('[data-sc-plant]')?.value || '',
        search: '',
        detail: false,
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
        ['BOM', [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['plant_section', t("Unit Pabrik")],
            ['project', t("Judul Project")], ['functional_location', t("Lokasi Fungsional")],
            ['equipment_id', 'ID Equipment BOM'], ['qty_bom', 'Qty Equipment'], ['uom_bom', 'UoM'],
            ['mrp_type', 'MRP'], ['lifetime', t("Umur Pakai (Bulan)")], ['usage_plan', t("Estimasi Pemakaian")],
        ]],
        [t("Spesifikasi Teknis (Kajian Awal)"), [
            ['notification', t("Notifikasi")], ['order', 'Order'], ['reservation', t("No. Reservasi")],
            ['material_no', t("No. Material")], ['short_text', 'Short Text Material'], ['long_text', 'Long Text Material'],
            ['qty', 'Qty'], ['uom', 'UoM'], ['mat_group', 'Material Group'],
            ['delivery', t("Pengiriman (Bulan)")], ['warranty', t("Garansi (Bulan)")], ['warranty_type', t("Jenis Garansi")],
        ]],
        [t("Spesifikasi Lanjutan & Harga / PO"), [
            ['po_ref', 'PO Number'], ['po_date', t("Tanggal PO")], ['price', t("Harga Satuan")],
            ['total', t("Harga Total")], ['process', t("Proses Pengadaan")], ['coo', t("Bukti Asal Barang")], ['link', t("Tautan Pembelian")],
        ]],
        [t("Evaluasi Tim OVH (Fokus Utama)"), [
            ['pic', 'PIC Evaluator'], ['bom_status', t("Status BOM")], ['drawing', 'Drawing'], ['rif', 'RIF'],
            ['qty_approved', t("Qty Disetujui")], ['price_approved', t("Harga Satuan Disetujui")],
            ['approvedTotal', t("Total Disetujui")], ['status', t("Status Ajuan")], ['evaluation_note', t("Catatan Evaluasi")],
        ]],
    ];

    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const timestampFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'short', timeStyle: 'short' });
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
        return '<span class="sc-pill sc-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sc-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
            '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="bi bi-' + icon + '" aria-hidden="true"></i></button>';
    }

    function periodMatches(item) {
        return String(item.year) === state.year && (!state.plant || item.plant === state.plant);
    }

    function listFor(key) {
        const requestedStatus = { disetujui: 'Lanjut', dibatalkan: 'Batal' }[key];
        return rows.filter(row => {
            if (!periodMatches(row) || (requestedStatus && (row.draft || row.status !== requestedStatus))) return false;
            const text = [row.unit, row.plant, row.project, row.short_text, row.material_no, row.mrp_type, row.rif, row.process, statusLabel(row)];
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
            empty: find('[data-sc-empty]', scope),
            summary: find('[data-sc-summary]', scope),
            pager: find('[data-sc-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['mrp_type', 'MRP'],
            ['material_no', t("No. Material")], ['short_text', 'Short Text Material'],
            [approved ? 'qty_approved' : 'qty', approved ? t("Qty Disetujui") : 'Qty'],
            ['uom', 'UoM'], [approved ? 'price_approved' : 'price', t("Harga Satuan")],
            [approved ? 'approvedTotal' : 'total', t("Harga Total")],
            ['bom_status', t("Status BOM")], ['drawing', 'Drawing'], ['rif', 'RIF'],
        ];
        if (key === 'rekap') columns.push(['status', t("Status Ajuan")]);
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
                return '<td><a href="' + escapeHtml(link) + '" target="_blank" rel="noopener noreferrer">Buka tautan</a></td>';
            }
            const text = escapeHtml(value === '' || value == null ? '—' : value);
            return '<td class="' + className + '">' + (detailed && className.indexOf('sc-number') === -1
                ? '<span class="sc-detail-cell" title="' + text + '">' + text + '</span>' : text) + '</td>';
        }).join('');
        const count = loadNotes(row.id).length;
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        return '<tr><td>' + number + '</td>' + cells + '<td class="sc-row-actions"><div>' +
            actionButton('data-sc-note-open', row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            actionButton('data-sc-edit', row.id, 'pencil', 'Edit ' + material) + '</div></td></tr>';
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
                if (label) label.textContent = detailed ? t("Tampilkan Ringkasan") : t("Tampilkan Rincian");
            }
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sc-detail-body]' : '[data-sc-body]', box);
        renderPage(key, items, body, tableControls(box), (row, index) => renderRequest(row, index, columns, detailed));
    }

    function budgetRecap(search = '') {
        const units = new Map();
        function getUnit(item) {
            const key = unitKey(item.plant, item.unit);
            if (!units.has(key)) units.set(key, { unit: item.unit, plant: item.plant, planned: 0, requested: 0, approved: 0, approvedItems: 0 });
            return units.get(key);
        }
        budgets.filter(periodMatches).forEach(item => { getUnit(item).planned += item.amount; });
        rows.filter(row => periodMatches(row) && !row.draft).forEach(row => {
            const unit = getUnit(row);
            unit.requested += total(row);
            unit.approved += approvedTotal(row);
            if (row.status === 'Lanjut') unit.approvedItems += 1;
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sc-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sc-number">' + values.planned + '</td><td class="sc-number">' + values.requested + '</td><td class="sc-number">' + values.requestedPercent + '</td>' +
            '<td>' + status('requestedStatus') + '</td><td class="sc-number sc-strong">' + values.approved + '</td>' +
            '<td class="sc-number">' + values.approvedPercent + '</td><td>' + status('approvedStatus') + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sc-stat]', scope).forEach(node => { node.textContent = values[node.dataset.scStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sc-panel="anggaran"]');
        if (!panel) return;
        const items = budgetRecap(state.search);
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
        const donut = find('[data-sc-donut]');
        if (donut) {
            donut.style.setProperty('--sc-progress', Math.min(approvedPercent, 100) + '%');
            donut.setAttribute('aria-label', planned ? 'Persentase anggaran disetujui ' + percent(approvedPercent) : t("Belum ada rencana anggaran"));
        }

        const plants = state.plant ? [state.plant] : data.plants;
        const plantTotal = find('[data-sc-plant-total]');
        const plantBody = find('[data-sc-plant-body]');
        if (plantTotal) plantTotal.textContent = compactMoney(approved);
        if (plantBody) {
            plantBody.innerHTML = plants.map(plant => {
                const amount = sum(items.filter(row => row.plant === plant), approvedTotal);
                return '<tr><th scope="row">' + escapeHtml(plant) + '</th><td>' + compactMoney(amount) + '</td><td>' +
                    (approved ? percent(ratio(amount, approved)) : '—') + '</td></tr>';
            }).join('');
        }

        const unitSummary = budgetRecap()
            .sort((first, second) => second.approved - first.approved || second.approvedItems - first.approvedItems)
            .slice(0, 5);
        const unitTotal = find('[data-sc-unit-total]');
        const unitBody = find('[data-sc-unit-body]');
        if (unitTotal) unitTotal.textContent = compactMoney(approved);
        if (unitBody) {
            unitBody.innerHTML = unitSummary.length
                ? unitSummary.map(item =>
                    '<tr><th scope="row">' + escapeHtml(item.unit) + '</th><td>' + compactMoney(item.approved) + '</td><td>' +
                    amountFormatter.format(item.approvedItems) + ' Item</td></tr>'
                ).join('')
                : '<tr><td colspan="3">Belum ada ajuan untuk periode ini.</td></tr>';
        }

        const box = find('[data-sc-table="dashboard"]');
        if (box) renderPage('dashboard', budgetRecap(), find('[data-sc-body]', box), tableControls(box), renderBudgetRow, 5);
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

    const editForm = find('[data-sc-edit-form]');
    const orderItemsBox = find('[data-sc-order-items]');
    const orderTemplate = find('[data-sc-order-template]');
    const editField = key => editForm?.elements[key];
    const outputFields = new Set(['approved_total']);

    function orderRows() {
        return orderItemsBox ? all('[data-sc-order-row]', orderItemsBox) : [];
    }

    function readOrderRow(rowEl) {
        const read = field => find('[data-item-field="' + field + '"]', rowEl);
        return {
            material_no: read('material_no')?.value.trim() || '',
            short_text: read('short_text')?.value.trim() || '',
            qty: Number(read('qty')?.value || 0),
            uom: read('uom')?.value.trim() || '',
            price: Number(read('price')?.value || 0),
        };
    }

    function syncRemoveButtons() {
        const list = orderRows();
        list.forEach(rowEl => {
            const button = find('[data-sc-remove-item]', rowEl);
            if (button) button.disabled = list.length <= 1;
        });
    }

    function syncEditTotals() {
        if (!editForm) return;
        let combinedTotal = 0;
        let firstQty = 0;
        let firstPrice = 0;
        orderRows().forEach((rowEl, index) => {
            const item = readOrderRow(rowEl);
            const rowTotal = item.qty * item.price;
            combinedTotal += rowTotal;
            if (index === 0) {
                firstQty = item.qty;
                firstPrice = item.price;
            }
            const totalInput = find('[data-item-field="total"]', rowEl);
            if (totalInput) totalInput.value = amountFormatter.format(rowTotal);
        });

        const status = editField('status')?.value;
        const processField = editField('process');
        if (processField) {
            processField.disabled = status === 'Batal';
            processField.required = status === 'Lanjut';
        }
        const approvedQty = Number(editField('qty_approved')?.value || firstQty);
        const approvedPrice = Number(editField('price_approved')?.value || firstPrice);
        const approvedTotalField = editField('approved_total');
        if (approvedTotalField) {
            const estimated = orderRows().length > 1
                ? combinedTotal
                : approvedQty * approvedPrice;
            approvedTotalField.value = status === 'Lanjut' ? amountFormatter.format(estimated) : '0';
        }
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
        if (!editForm) return;
        const row = rows.find(item => item.id === id);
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
            if (field.name && !field.dataset.itemField) {
                field.value = (row ?? defaults)[field.name] ?? '';
            }
        });
        if (orderItemsBox) orderItemsBox.innerHTML = '';
        addOrderRow(row ?? { qty: 1, uom: 'EA', price: 0 });
        const mode = find('[data-sc-edit-mode]');
        const draftBtn = find('[data-sc-draft]');
        const error = find('[data-sc-edit-error]');
        const drawingName = find('[data-sc-drawing-name]');
        const details = find('.sc-work-notes', editForm);
        if (mode) mode.textContent = row ? t("Mode Edit Ajuan") : t("Mode Tambah Ajuan");
        if (draftBtn) draftBtn.hidden = Boolean(row && row.status !== 'Pending');
        if (error) error.hidden = true;
        if (drawingName) drawingName.textContent = row?.drawing || '';
        if (details) details.open = false;
        syncEditTotals();
        openDialog('edit');
    }

    function saveEdit(asDraft) {
        if (!editForm) return;
        const error = find('[data-sc-edit-error]');
        const unit = editField('unit')?.value.trim() || '';
        const plant = editField('plant')?.value || '';
        const year = Number(editField('year')?.value || state.year);
        const status = asDraft ? 'Pending' : (editField('status')?.value || 'Pending');
        const items = orderRows().map(readOrderRow);

        let message = '';
        if (!plant || !unit) {
            message = t("Isi pabrik dan unit kerja.");
        } else if (!items.length) {
            message = t("Tambahkan minimal satu item order permintaan.");
        } else if (!asDraft && items.some(item => !item.material_no || !item.short_text || !item.uom || item.qty <= 0)) {
            message = t("Lengkapi No. Item Master, Spesifikasi, Quantity, dan UoM pada seluruh baris order.");
        } else if (!asDraft && status === 'Lanjut' && !editField('process')?.value) {
            message = t("Pilih proses pengadaan untuk ajuan yang disetujui.");
        } else if (!asDraft && status === 'Lanjut' && items.length === 1) {
            const approvedQty = Number(editField('qty_approved')?.value || items[0].qty);
            if (approvedQty > items[0].qty) message = t("Qty disetujui tidak boleh melebihi quantity permintaan.");
        }

        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const base = {};
        Array.from(editForm.elements).forEach(field => {
            if (!field.name || field.dataset.itemField || outputFields.has(field.name)) return;
            base[field.name] = field.type === 'number' ? (field.value === '' ? null : Number(field.value)) : field.value.trim();
        });
        base.year = year;
        base.plant = plant;
        base.unit = unit;
        base.status = status;
        base.draft = asDraft;
        if (status === 'Batal') {
            base.bom_status = 'NO';
            base.process = 'Dibatalkan';
        }
        const uploadedDrawing = find('[data-sc-drawing]')?.files?.[0]?.name;

        const previous = rows.find(item => item.id === state.editId);
        let primarySaved = null;
        items.forEach((item, index) => {
            const target = index === 0 ? previous : null;
            const approvedQty = status === 'Lanjut'
                ? (items.length === 1 && base.qty_approved != null ? base.qty_approved : item.qty)
                : 0;
            const approvedPrice = items.length === 1 && base.price_approved != null ? base.price_approved : item.price;
            const record = target ?? { id: newId('sc-new'), notes: [] };
            Object.assign(record, base, {
                material_no: item.material_no,
                short_text: item.short_text,
                qty: item.qty,
                uom: item.uom,
                price: item.price,
                qty_approved: approvedQty,
                price_approved: approvedPrice,
                qty_bom: base.qty_bom ?? item.qty,
                uom_bom: base.uom_bom || item.uom,
                drawing: uploadedDrawing || record.drawing || '',
            });
            if (!target) rows.unshift(record);
            if (index === 0) primarySaved = record;
        });

        dialog('edit')?.close();
        state.pages[state.tab] = 1;
        if (primarySaved && !listFor(state.tab).includes(primarySaved)) {
            state.year = String(primarySaved.year);
            const yearSelect = find('[data-sc-year]');
            if (yearSelect) yearSelect.value = state.year;
            if (state.plant && state.plant !== primarySaved.plant) {
                state.plant = primarySaved.plant;
                const plantSelect = find('[data-sc-plant]');
                if (plantSelect) plantSelect.value = state.plant;
            }
            const searchInput = find('[data-sc-search]');
            if (searchInput) searchInput.value = '';
            state.search = '';
            state.pages.rekap = 1;
            showTab('rekap', true);
        } else {
            renderActive();
            const button = all('[data-sc-panel]:not([hidden]) [data-sc-edit]').find(node => node.dataset.scEdit === primarySaved?.id);
            (button ?? find('[data-sc-add]'))?.focus({ preventScroll: true });
        }
        toast(asDraft ? t("Draf disimpan di halaman ini.") : t("Ajuan disimpan di halaman ini."));
    }

    function toast(message) {
        window.Swal?.fire({ toast: true, position: 'top-end', icon: 'success', title: message, timer: 2000, showConfirmButton: false });
    }

    const budgetForm = find('[data-sc-budget-form]');
    const budgetYear = find('[data-sc-budget-year]');
    const budgetSearch = find('[data-sc-budget-search]');

    function managerBudgets() {
        const query = (budgetSearch?.value || '').trim().toLowerCase();
        const yearValue = budgetYear?.value || state.year;
        return budgets.filter(item => String(item.year) === yearValue && (!state.plant || item.plant === state.plant) &&
            (item.unit + ' ' + item.plant).toLowerCase().includes(query));
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        const totalEl = find('[data-sc-budget-total]');
        if (totalEl) totalEl.textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sc-budget-body]'), {
            empty: find('[data-sc-budget-empty]'), summary: find('[data-sc-budget-summary]'), pager: find('[data-sc-budget-pager]'),
        }, (item, index) => '<tr><td>' + index + '</td><td class="sc-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
            '<td class="sc-number sc-strong">' + money(item.amount) + '</td><td><div class="sc-action-group">' +
            actionButton('data-sc-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sc-action-edit') +
            actionButton('data-sc-note-open', 'budget:' + item.id, 'chat-left-text', 'Catatan anggaran ' + item.unit) +
            actionButton('data-sc-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sc-action-delete') + '</div></td></tr>', 8);
    }

    function setBudgetForm(item = null, show = true) {
        if (!budgetForm) return;
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !show;
        budgetForm.elements.year.value = budgetYear?.value || state.year;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        const title = find('[data-sc-budget-form-title]');
        const error = find('[data-sc-budget-error]');
        if (title) title.textContent = item ? t("Edit Anggaran") : t("Tambahkan Anggaran");
        if (error) error.hidden = true;
    }

    function openBudget(mode) {
        if (!budgetForm) return;
        if (budgetYear) budgetYear.value = state.year;
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        const modeEl = find('[data-sc-budget-mode]');
        if (modeEl) modeEl.textContent = mode === 'add' ? t("Tambah rencana anggaran sesuai unit kerja") : t("Ubah rencana anggaran sesuai unit kerja");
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
        const error = find('[data-sc-budget-error]');
        const message = !unit ? t("Isi nama unit kerja.") : duplicate ? t("Anggaran unit kerja ini sudah ada untuk pabrik dan tahun yang dipilih.") : '';
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;
        if (existing) Object.assign(existing, { year, unit, plant, amount });
        else budgets.unshift({ id: newId('sc-budget'), year, unit, plant, amount });
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        setBudgetForm();
        renderBudgetManager();
        renderActive();
    }

    const noteForm = find('[data-sc-note-form]');
    const noteSearch = find('[data-sc-note-search]');
    const noteCache = new Map();

    function loadNotes(id) {
        if (noteCache.has(id)) return noteCache.get(id);
        const defaults = id === 'important' ? (data.importantNotes ?? []) : (rows.find(item => item.id === id)?.notes ?? []);
        let saved;
        try { saved = JSON.parse(window.localStorage.getItem('sc-notes:' + id)); } catch { saved = null; }
        const notes = Array.isArray(saved) ? saved : defaults;
        noteCache.set(id, notes.map(note => ({ ...note })));
        return noteCache.get(id);
    }

    function saveNotes(notes) {
        noteCache.set(state.noteContext, notes);
        try { window.localStorage.setItem('sc-notes:' + state.noteContext, JSON.stringify(notes)); } catch { /* Catatan tetap tersedia di halaman ini. */ }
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
        const preview = find('[data-sc-important-preview]');
        if (!preview) return;
        const latest = latestNotes(loadNotes('important'))[0];
        preview.textContent = latest?.text ?? t("Belum ada catatan penting.");
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sc-note-body]'), {
            empty: find('[data-sc-note-empty]'), summary: find('[data-sc-note-summary]'), pager: find('[data-sc-note-pager]'),
        }, (note, index) => '<tr><td>' + index + '</td><td class="sc-nowrap">' + escapeHtml(displayDate(note.date)) + '</td><td class="sc-note-content">' +
            escapeHtml(note.text) + '</td><td>' + statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
            '</td><td><div class="sc-action-group">' +
            actionButton('data-sc-note-edit', note.id, 'pencil', t("Edit catatan"), 'sc-action-edit') +
            actionButton('data-sc-note-delete', note.id, 'trash3', t("Hapus catatan"), 'sc-action-delete') + '</div></td></tr>', 5);
    }

    function resetNoteForm(note = null) {
        if (!noteForm) return;
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteContext === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? '';
        const countEl = find('[data-sc-note-count]');
        const titleEl = find('[data-sc-note-form-title]');
        const errorEl = find('[data-sc-note-error]');
        if (countEl) countEl.textContent = noteForm.elements.text.value.length + ' / 500';
        if (titleEl) titleEl.textContent = note ? t("Edit Catatan") : t("Tambahkan Catatan");
        if (errorEl) errorEl.hidden = true;
    }

    function openNotes(id) {
        state.noteContext = id;
        const row = rows.find(item => item.id === id);
        const budget = budgets.find(item => 'budget:' + item.id === id);
        const contextEl = find('[data-sc-note-context]');
        if (contextEl) contextEl.textContent = row?.short_text || budget?.unit || t("Tambahkan informasi atau catatan penting");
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
        const error = find('[data-sc-note-error]');
        if (error) {
            error.textContent = t("Isi informasi atau catatan.");
            error.hidden = Boolean(text);
        }
        if (!text) return;
        const notes = loadNotes(state.noteContext);
        const note = { id: state.noteId ?? newId('sc-note'), date: fields.date.value, status: fields.status.value, text };
        const updated = state.noteId ? notes.map(item => item.id === note.id ? note : item) : [...notes, note];
        if (noteSearch) noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        saveNotes(updated);
    }

    function report(key, useDetail = false) {
        if (key === 'budget-manager') {
            return {
                title: 'Rencana Anggaran Capex ' + (budgetYear?.value || state.year),
                headers: ['No.', t("Unit Kerja"), 'Pabrik', t("Rencana Anggaran (Rp)")],
                entries: managerBudgets().map((item, index) => [index + 1, item.unit, item.plant, item.amount]),
            };
        }
        if (key === 'notes') {
            return {
                title: t("Catatan Rencana Kerja Capex"),
                headers: ['No.', t("Tanggal"), t("Informasi / Catatan"), 'Status'],
                entries: matchingNotes().map((note, index) => [index + 1, displayDate(note.date), note.text, t(noteLabels[note.status] ?? note.status)]),
            };
        }
        if (key === 'anggaran') {
            return {
                title: 'Rencana Anggaran Capex Unit Kerja ' + state.year,
                headers: ['No.', 'Pabrik', ...budgetColumns.map(([, label]) => label)],
                entries: budgetRecap(state.search).map((item, index) => {
                    const values = budgetRecord(item);
                    return [index + 1, item.plant, ...budgetColumns.map(([field]) => item[field] ?? values[field])];
                }),
            };
        }
        const labels = { disetujui: t("Ajuan Capex Disetujui"), dibatalkan: t("Ajuan Capex Dibatalkan"), rekap: t("Rekap Ajuan Capex") };
        const columns = useDetail ? detailColumns : requestColumns(key);
        return {
            title: (labels[key] || t("Daftar Ajuan Capex")) + ' ' + state.year,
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
        printable.className = 'sc-print-sheet';
        printable.innerHTML = '<h1>' + escapeHtml(sheet.title) + '</h1><p>PT Semen Tonasa · Data contoh</p><table><thead><tr>' +
            sheet.headers.map(label => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr></thead><tbody>' +
            sheet.entries.map(line => '<tr>' + line.map(value => '<td>' + escapeHtml(value ?? '—') + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
        document.body.appendChild(printable);
        document.body.classList.add('sc-printing');
        const cleanup = () => {
            window.removeEventListener('afterprint', cleanup);
            printable.remove();
            document.body.classList.remove('sc-printing');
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
        all('[data-sc-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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
            const updatedEl = find('[data-sc-updated]');
            if (updatedEl) updatedEl.textContent = timestampFormatter.format(new Date());
            renderActive();
        } else if (button.hasAttribute('data-sc-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sc-csv')) {
            closeExportMenus();
            downloadCsv(report(state.tab, state.tab === 'rekap' && state.detail));
        } else if (button.hasAttribute('data-sc-pdf') || button.hasAttribute('data-sc-print')) {
            closeExportMenus();
            printReport(report(state.tab));
        } else if (button.hasAttribute('data-sc-budget-print')) {
            printReport(report('budget-manager'));
        } else if (button.hasAttribute('data-sc-note-print')) {
            printReport(report('notes'));
        } else if (button.hasAttribute('data-sc-budget-edit')) {
            const item = budgets.find(entry => entry.id === button.dataset.scBudgetEdit);
            if (!item) return;
            setBudgetForm(item);
            budgetForm?.elements.amount.focus();
        } else if (button.hasAttribute('data-sc-budget-delete')) {
            const index = budgets.findIndex(item => item.id === button.dataset.scBudgetDelete);
            if (index < 0 || !window.confirm('Hapus rencana anggaran untuk ' + budgets[index].unit + '?')) return;
            if (state.budgetId === budgets[index].id) setBudgetForm();
            budgets.splice(index, 1);
            renderBudgetManager();
            renderActive();
            budgetSearch?.focus();
        } else if (button.hasAttribute('data-sc-note-edit')) {
            const note = loadNotes(state.noteContext).find(item => item.id === button.dataset.scNoteEdit);
            if (!note) return;
            resetNoteForm(note);
            noteForm?.elements.text.focus();
        } else if (button.hasAttribute('data-sc-note-delete')) {
            if (!window.confirm(t("Hapus catatan ini dari perangkat?"))) return;
            if (state.noteId === button.dataset.scNoteDelete) resetNoteForm();
            saveNotes(loadNotes(state.noteContext).filter(note => note.id !== button.dataset.scNoteDelete));
            noteSearch?.focus();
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
        renderActive();
    });
    find('[data-sc-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        renderActive();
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
        if (field.dataset?.itemField || ['qty_approved', 'price_approved', 'status'].includes(field.name)) {
            syncEditTotals();
        }
    });
    editForm?.addEventListener('change', event => {
        if (event.target.name === 'status') syncEditTotals();
    });
    find('[data-sc-drawing]')?.addEventListener('change', event => {
        const existing = rows.find(row => row.id === state.editId)?.drawing;
        const nameEl = find('[data-sc-drawing-name]');
        if (nameEl) nameEl.textContent = event.target.files[0]?.name ?? existing ?? '';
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
        const countEl = find('[data-sc-note-count]');
        if (countEl) countEl.textContent = event.target.value.length + ' / 500';
    });
    noteSearch?.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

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
            ("<th class=\"sc-row-actions\" rowspan=\"2\" scope=\"col\">" + t("Aksi") + "</th></tr><tr>") +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }
    showTab(state.tab);
})();
