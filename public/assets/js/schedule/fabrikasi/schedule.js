(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-sf]');
    const data = window.SF_DATA;
    if (!root || !Array.isArray(data?.rows)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const rows = data.rows;
    const budgets = Array.isArray(data.budgets) ? data.budgets : [];
    const state = {
        tab: root.dataset.initialTab || 'dashboard',
        year: find('[data-sf-year]')?.value || String(data.years?.[0] ?? ''),
        plant: find('[data-sf-plant]')?.value || '',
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
        ['BOM', [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['plant_section', t("Unit Pabrik")],
            ['program', t("Program Kerja")], ['equipment_id', 'ID Equipment BOM'],
            ['qty_bom', 'Qty Equipment'], ['uom_bom', 'UoM'], ['mrp_type', 'MRP'], ['usage_plan', t("Estimasi Pemakaian")],
        ]],
        [t("Spesifikasi Teknis (Kajian Awal)"), [
            ['notification', t("Notifikasi")], ['order', 'Order'], ['reservation', t("No. Reservasi")],
            ['material_no', t("No. Material Master / MDDS")], ['short_text', 'Short Text Material'],
            ['long_text', 'Long Text Material'], ['qty', 'Qty'], ['uom', 'UoM'], ['mat_group', 'Material Group'],
        ]],
        [t("Spesifikasi Lanjutan & Harga / PO"), [
            ['po_ref', 'PO Number'], ['po_date', t("Tanggal PO")], ['price', t("Harga Satuan")],
            ['total', t("Total Harga")], ['work_type', t("Jenis Ajuan")], ['stage', t("Tahap Pengerjaan")],
        ]],
        [t("Evaluasi Tim OVH (Fokus Utama)"), [
            ['pic', 'PIC Evaluator'], ['bom_status', t("Status BOM")], ['drawing', 'Drawing'], ['rif', 'RIF'],
            ['qty_approved', t("Qty Disetujui")], ['price_approved', t("Harga Disetujui")],
            ['approvedTotal', t("Total Disetujui")], ['status', t("Status Ajuan")], ['evaluation_note', t("Catatan Evaluasi")],
        ]],
    ];

    const amountFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const compactFormatter = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    const dateFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'long' });
    const timestampFormatter = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'short', timeStyle: 'short' });
    const currencyFields = new Set(['price', 'total', 'price_approved', 'approvedTotal']);
    const detailWidths = {
        unit: 11, program: 13, short_text: 14, long_text: 15, evaluation_note: 13, stage: 10, material_no: 8.5,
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
        return '<span class="sf-pill sf-pill--' + style + '">' + escapeHtml(t(label ?? '')) + '</span>';
    }

    function actionButton(attribute, id, icon, label, appearance = '') {
        return '<button type="button" class="sf-icon-btn ' + appearance + '" ' + attribute + '="' + escapeHtml(id) +
            '" aria-label="' + escapeHtml(label) + '" title="' + escapeHtml(label) + '"><i class="bi bi-' + icon + '" aria-hidden="true"></i></button>';
    }

    function periodMatches(item) {
        return String(item.year) === state.year && (!state.plant || item.plant === state.plant);
    }

    function listFor(key) {
        const requestedStatus = { disetujui: 'Lanjut', dibatalkan: 'Batal' }[key];
        return rows.filter(row => {
            if (!periodMatches(row) || (requestedStatus && (row.draft || row.status !== requestedStatus))) return false;
            const text = [row.unit, row.plant, row.notification, row.material_no, row.short_text, row.work_type, row.stage, statusLabel(row)];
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
            empty: find('[data-sf-empty]', scope),
            summary: find('[data-sf-summary]', scope),
            pager: find('[data-sf-pager]', scope),
        };
    }

    function requestColumns(key) {
        const approved = key === 'disetujui';
        const columns = [
            ['plant', 'Pabrik'], ['unit', t("Unit Kerja")], ['notification', t("Notifikasi")],
            ['material_no', t("No. Material Master / MDDS")], ['short_text', 'Short Text Material'],
            [approved ? 'qty_approved' : 'qty', approved ? t("Qty Disetujui") : 'Qty'],
            ['uom', 'UoM'], [approved ? 'price_approved' : 'price', t("Harga Satuan")],
            [approved ? 'approvedTotal' : 'total', t("Total Harga")], ['work_type', t("Ajuan")],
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
        const count = loadNotes(row.id).length;
        const notes = 'Catatan ' + material + (count ? ' (' + count + ')' : '');
        return '<tr><td>' + number + '</td>' + cells + '<td class="sf-row-actions"><div>' +
            actionButton('data-sf-note-open', row.id, count ? 'chat-left-text-fill' : 'chat-left-text', notes) +
            actionButton('data-sf-edit', row.id, 'pencil', 'Edit ' + material) + '</div></td></tr>';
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
                if (label) label.textContent = detailed ? t("Tampilkan Ringkasan") : t("Tampilkan Rincian");
            }
        }
        const columns = detailed ? detailColumns : requestColumns(key);
        const body = find(detailed ? '[data-sf-detail-body]' : '[data-sf-body]', box);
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
        return '<tr><td>' + index + '</td><td><strong>' + escapeHtml(item.unit) + '</strong><small class="sf-unit-plant">' + escapeHtml(item.plant) + '</small></td>' +
            '<td class="sf-number">' + values.planned + '</td><td class="sf-number">' + values.requested + '</td><td class="sf-number">' + values.requestedPercent + '</td>' +
            '<td>' + status('requestedStatus') + '</td><td class="sf-number sf-strong">' + values.approved + '</td>' +
            '<td class="sf-number">' + values.approvedPercent + '</td><td>' + status('approvedStatus') + '</td></tr>';
    }

    function setStats(scope, values) {
        if (!scope) return;
        all('[data-sf-stat]', scope).forEach(node => { node.textContent = values[node.dataset.sfStat] ?? ''; });
    }

    function renderBudgetTab() {
        const panel = find('[data-sf-panel="anggaran"]');
        if (!panel) return;
        const items = budgetRecap(state.search);
        setStats(panel, {
            planned: money(sum(items, item => item.planned)),
            requested: money(sum(items, item => item.requested)),
            approved: money(sum(items, item => item.approved)),
        });
        const box = find('[data-sf-table="anggaran"]', panel);
        renderPage('anggaran', items, find('[data-sf-body]', box), tableControls(box), renderBudgetRow);
    }

    function renderPlantSplit(body, items, plants, workType) {
        if (!body) return;
        const typed = items.filter(row => row.work_type === workType);
        const typedApproved = sum(typed, approvedTotal);
        body.innerHTML = plants.map(plant => {
            const amount = sum(typed.filter(row => row.plant === plant), approvedTotal);
            return '<tr><th scope="row">' + escapeHtml(plant) + '</th><td>' + compactMoney(amount) + '</td><td>' +
                (typedApproved ? percent(ratio(amount, typedApproved)) : '0%') + '</td></tr>';
        }).join('');
    }

    function renderDashboard() {
        const panel = find('[data-sf-panel="dashboard"]');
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
        const donut = find('[data-sf-donut]');
        if (donut) {
            donut.style.setProperty('--sf-progress', Math.min(approvedPercent, 100) + '%');
            donut.setAttribute('aria-label', planned ? 'Persentase anggaran disetujui ' + percent(approvedPercent) : t("Belum ada rencana anggaran"));
        }

        const plants = state.plant ? [state.plant] : data.plants;
        const plantTotal = find('[data-sf-plant-total]');
        if (plantTotal) plantTotal.textContent = compactMoney(approved);
        renderPlantSplit(find('[data-sf-plant-fab-body]'), items, plants, 'Fabrikasi');
        renderPlantSplit(find('[data-sf-plant-service-body]'), items, plants, t("Jasa Fabrikasi"));

        const staged = items.filter(row => row.status !== 'Batal' && data.stages.includes(row.stage));
        const stages = data.stages.map(label => ({ label, value: sum(staged.filter(row => row.stage === label), total) }));
        const stageTotal = sum(stages, stage => stage.value);
        const max = Math.max(...stages.map(stage => stage.value), 0);
        const stagesEl = find('[data-sf-stages]');
        if (stagesEl) {
            stagesEl.innerHTML = stages.map(stage =>
                '<li><span>' + escapeHtml(t(stage.label)) + '</span><span class="sf-bar-track" aria-hidden="true"><i style="--sf-width:' +
                ratio(stage.value, state.stageMode === 'money' ? max : stageTotal) + '%"></i></span><strong>' +
                (state.stageMode === 'money' ? compactMoney(stage.value) : percent(ratio(stage.value, stageTotal))) + '</strong></li>'
            ).join('');
        }

        const box = find('[data-sf-table="dashboard"]');
        if (box) renderPage('dashboard', budgetRecap(), find('[data-sf-body]', box), tableControls(box), renderBudgetRow, 5);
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

    const editForm = find('[data-sf-edit-form]');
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
            work_type: 'Fabrikasi',
            stage: data.stages[0],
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
            if (field.name) field.value = (row ?? defaults)[field.name] ?? '';
        });
        const mode = find('[data-sf-edit-mode]');
        const draftBtn = find('[data-sf-draft]');
        const error = find('[data-sf-edit-error]');
        const drawingName = find('[data-sf-drawing-name]');
        const details = find('.sf-work-notes', editForm);
        if (mode) mode.textContent = row ? t("Mode Edit Fabrikasi") : t("Mode Tambah Ajuan");
        if (draftBtn) draftBtn.hidden = Boolean(row && row.status !== 'Pending');
        if (error) error.hidden = true;
        if (drawingName) drawingName.textContent = row?.drawing || '';
        if (details) details.open = false;
        syncEditTotals();
        openDialog('edit');
    }

    function saveEdit(asDraft) {
        if (!editForm) return;
        const error = find('[data-sf-edit-error]');
        const unit = editField('unit')?.value.trim() || '';
        const plant = editField('plant')?.value || '';
        const shortText = editField('short_text')?.value.trim() || '';
        const materialNo = editField('material_no')?.value.trim() || '';
        const qty = Number(editField('qty')?.value || 0);
        const approvedQty = Number(editField('qty_approved')?.value || qty);
        let message = '';
        if (!plant || !unit) message = t("Isi pabrik dan unit kerja.");
        else if (!asDraft && (!materialNo || !shortText)) message = t("Isi nomor material Master/MDDS dan deskripsi material.");
        else if (!asDraft && editField('status')?.value === 'Lanjut' && approvedQty > qty) message = t("Qty disetujui tidak boleh melebihi qty permintaan.");
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const previous = rows.find(item => item.id === state.editId);
        const record = previous ?? { id: newId('sf-new'), notes: [] };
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
        if (find('[data-sf-drawing]')?.files?.[0]) record.drawing = find('[data-sf-drawing]').files[0].name;
        if (!previous) rows.unshift(record);
        dialog('edit')?.close();
        state.pages[state.tab] = 1;
        if (!listFor(state.tab).includes(record)) {
            state.year = String(record.year);
            if (find('[data-sf-year]')) find('[data-sf-year]').value = state.year;
            if (state.plant && state.plant !== record.plant) {
                state.plant = record.plant;
                if (find('[data-sf-plant]')) find('[data-sf-plant]').value = state.plant;
            }
            if (find('[data-sf-search]')) find('[data-sf-search]').value = '';
            state.search = '';
            state.pages.rekap = 1;
            showTab('rekap', true);
        } else {
            renderActive();
            const button = all('[data-sf-panel]:not([hidden]) [data-sf-edit]').find(node => node.dataset.sfEdit === record.id);
            (button ?? find('[data-sf-add]'))?.focus({ preventScroll: true });
        }
        toast(asDraft ? t("Draf disimpan di halaman ini.") : t("Ajuan disimpan di halaman ini."));
    }

    function toast(message) {
        window.Swal?.fire({ toast: true, position: 'top-end', icon: 'success', title: message, timer: 2000, showConfirmButton: false });
    }

    const budgetForm = find('[data-sf-budget-form]');
    const budgetYear = find('[data-sf-budget-year]');
    const budgetSearch = find('[data-sf-budget-search]');

    function managerBudgets() {
        const query = (budgetSearch?.value || '').trim().toLowerCase();
        const yearValue = budgetYear?.value || state.year;
        return budgets.filter(item => String(item.year) === yearValue && (!state.plant || item.plant === state.plant) &&
            (item.unit + ' ' + item.plant).toLowerCase().includes(query));
    }

    function renderBudgetManager() {
        const items = managerBudgets();
        const totalEl = find('[data-sf-budget-total]');
        if (totalEl) totalEl.textContent = money(sum(items, item => item.amount));
        renderPage('manage-budget', items, find('[data-sf-budget-body]'), {
            empty: find('[data-sf-budget-empty]'), summary: find('[data-sf-budget-summary]'), pager: find('[data-sf-budget-pager]'),
        }, (item, index) => '<tr><td>' + index + '</td><td class="sf-strong">' + escapeHtml(item.unit) + '</td><td>' + escapeHtml(item.plant) + '</td>' +
            '<td class="sf-number sf-strong">' + money(item.amount) + '</td><td><div class="sf-action-group">' +
            actionButton('data-sf-budget-edit', item.id, 'pencil', 'Edit anggaran ' + item.unit, 'sf-action-edit') +
            actionButton('data-sf-note-open', 'budget:' + item.id, 'chat-left-text', 'Catatan anggaran ' + item.unit) +
            actionButton('data-sf-budget-delete', item.id, 'trash3', 'Hapus anggaran ' + item.unit, 'sf-action-delete') + '</div></td></tr>', 8);
    }

    function setBudgetForm(item = null, show = true) {
        if (!budgetForm) return;
        state.budgetId = item?.id ?? null;
        budgetForm.hidden = !show;
        budgetForm.elements.year.value = budgetYear?.value || state.year;
        budgetForm.elements.plant.value = item?.plant ?? state.plant;
        budgetForm.elements.unit.value = item?.unit ?? '';
        budgetForm.elements.amount.value = item?.amount ?? '';
        if (find('[data-sf-budget-form-title]')) find('[data-sf-budget-form-title]').textContent = item ? t("Edit Anggaran") : t("Tambahkan Anggaran");
        if (find('[data-sf-budget-error]')) find('[data-sf-budget-error]').hidden = true;
    }

    function openBudget(mode) {
        if (!budgetForm) return;
        if (budgetYear) budgetYear.value = state.year;
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        Array.from(budgetForm.elements.plant.options).forEach(option => {
            option.disabled = !option.value || Boolean(state.plant && option.value !== state.plant);
        });
        if (find('[data-sf-budget-mode]')) {
            find('[data-sf-budget-mode]').textContent = mode === 'add' ? t("Tambah rencana anggaran sesuai unit kerja") : t("Ubah rencana anggaran sesuai unit kerja");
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
        const error = find('[data-sf-budget-error]');
        const message = !unit ? t("Isi nama unit kerja.") : duplicate ? t("Anggaran unit kerja ini sudah ada untuk pabrik dan tahun yang dipilih.") : '';
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;
        if (existing) Object.assign(existing, { year, unit, plant, amount });
        else budgets.unshift({ id: newId('sf-budget'), year, unit, plant, amount });
        if (budgetSearch) budgetSearch.value = '';
        state.pages['manage-budget'] = 1;
        setBudgetForm();
        renderBudgetManager();
        renderActive();
    }

    const noteForm = find('[data-sf-note-form]');
    const noteSearch = find('[data-sf-note-search]');
    const noteCache = new Map();

    function loadNotes(id) {
        if (noteCache.has(id)) return noteCache.get(id);
        const defaults = id === 'important' ? (data.importantNotes ?? []) : (rows.find(item => item.id === id)?.notes ?? []);
        let saved;
        try { saved = JSON.parse(window.localStorage.getItem('sf-notes:' + id)); } catch { saved = null; }
        const notes = Array.isArray(saved) ? saved : defaults;
        noteCache.set(id, notes.map(note => ({ ...note })));
        return noteCache.get(id);
    }

    function saveNotes(notes) {
        noteCache.set(state.noteContext, notes);
        try { window.localStorage.setItem('sf-notes:' + state.noteContext, JSON.stringify(notes)); } catch { /* Catatan tetap tersedia di halaman ini. */ }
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
        const preview = find('[data-sf-important-preview]');
        if (!preview) return;
        const latest = latestNotes(loadNotes('important'))[0];
        preview.textContent = latest?.text ?? t("Belum ada catatan penting.");
    }

    function displayDate(value) {
        const date = new Date(value + 'T00:00:00');
        return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
    }

    function renderNoteManager() {
        renderPage('manage-note', matchingNotes(), find('[data-sf-note-body]'), {
            empty: find('[data-sf-note-empty]'), summary: find('[data-sf-note-summary]'), pager: find('[data-sf-note-pager]'),
        }, (note, index) => '<tr><td>' + index + '</td><td class="sf-nowrap">' + escapeHtml(displayDate(note.date)) + '</td><td class="sf-note-content">' +
            escapeHtml(note.text) + '</td><td>' + statusPill(noteLabels[note.status] ?? note.status, note.status === 'Selesai' ? 'approved' : 'pending') +
            '</td><td><div class="sf-action-group">' +
            actionButton('data-sf-note-edit', note.id, 'pencil', t("Edit catatan"), 'sf-action-edit') +
            actionButton('data-sf-note-delete', note.id, 'trash3', t("Hapus catatan"), 'sf-action-delete') + '</div></td></tr>', 5);
    }

    function resetNoteForm(note = null) {
        if (!noteForm) return;
        const date = new Date();
        const today = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        state.noteId = note?.id ?? null;
        noteForm.elements.date.value = note?.date ?? today;
        noteForm.elements.status.value = note?.status ?? (state.noteContext === 'important' ? 'Penting' : 'Pending');
        noteForm.elements.text.value = note?.text ?? '';
        if (find('[data-sf-note-count]')) find('[data-sf-note-count]').textContent = noteForm.elements.text.value.length + ' / 500';
        if (find('[data-sf-note-form-title]')) find('[data-sf-note-form-title]').textContent = note ? t("Edit Catatan") : t("Tambahkan Catatan");
        if (find('[data-sf-note-error]')) find('[data-sf-note-error]').hidden = true;
    }

    function openNotes(id) {
        state.noteContext = id;
        const row = rows.find(item => item.id === id);
        const budget = budgets.find(item => 'budget:' + item.id === id);
        if (find('[data-sf-note-context]')) {
            find('[data-sf-note-context]').textContent = row?.short_text || budget?.unit || t("Tambahkan informasi atau catatan penting");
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
        const error = find('[data-sf-note-error]');
        if (error) {
            error.textContent = t("Isi informasi atau catatan.");
            error.hidden = Boolean(text);
        }
        if (!text) return;
        const notes = loadNotes(state.noteContext);
        const note = { id: state.noteId ?? newId('sf-note'), date: fields.date.value, status: fields.status.value, text };
        const updated = state.noteId ? notes.map(item => item.id === note.id ? note : item) : [...notes, note];
        if (noteSearch) noteSearch.value = '';
        state.pages['manage-note'] = 1;
        resetNoteForm();
        saveNotes(updated);
    }

    function report(key, useDetail = false) {
        if (key === 'budget-manager') {
            return {
                title: 'Rencana Anggaran Fabrikasi ' + (budgetYear?.value || state.year),
                headers: ['No.', t("Unit Kerja"), 'Pabrik', t("Rencana Anggaran (Rp)")],
                entries: managerBudgets().map((item, index) => [index + 1, item.unit, item.plant, item.amount]),
            };
        }
        if (key === 'notes') {
            return {
                title: t("Catatan Rencana Kerja Fabrikasi"),
                headers: ['No.', t("Tanggal"), t("Informasi / Catatan"), 'Status'],
                entries: matchingNotes().map((note, index) => [index + 1, displayDate(note.date), note.text, t(noteLabels[note.status] ?? note.status)]),
            };
        }
        if (key === 'anggaran') {
            return {
                title: 'Rencana Anggaran Fabrikasi Unit Kerja ' + state.year,
                headers: ['No.', 'Pabrik', ...budgetColumns.map(([, label]) => label)],
                entries: budgetRecap(state.search).map((item, index) => {
                    const values = budgetRecord(item);
                    return [index + 1, item.plant, ...budgetColumns.map(([field]) => item[field] ?? values[field])];
                }),
            };
        }
        const labels = { disetujui: t("Ajuan Fabrikasi Disetujui"), dibatalkan: t("Ajuan Fabrikasi Dibatalkan"), rekap: t("Rekap Ajuan Fabrikasi") };
        const columns = useDetail ? detailColumns : requestColumns(key);
        return {
            title: (labels[key] || t("Daftar Ajuan Fabrikasi")) + ' ' + state.year,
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
        printable.className = 'sf-print-sheet';
        printable.innerHTML = '<h1>' + escapeHtml(sheet.title) + '</h1><p>PT Semen Tonasa · Data contoh</p><table><thead><tr>' +
            sheet.headers.map(label => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr></thead><tbody>' +
            sheet.entries.map(line => '<tr>' + line.map(value => '<td>' + escapeHtml(value ?? '—') + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
        document.body.appendChild(printable);
        document.body.classList.add('sf-printing');
        const cleanup = () => {
            window.removeEventListener('afterprint', cleanup);
            printable.remove();
            document.body.classList.remove('sf-printing');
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
        all('[data-sf-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sf-tab')) return showTab(button.dataset.sfTab);
        if (button.hasAttribute('data-sf-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sf-add')) return openEdit(null);
        if (button.hasAttribute('data-sf-edit')) return openEdit(button.dataset.sfEdit);
        if (button.hasAttribute('data-sf-note-open')) return openNotes(button.dataset.sfNoteOpen);
        if (button.hasAttribute('data-sf-go-budget')) return showTab('anggaran', true);
        if (button.hasAttribute('data-sf-budget-open')) return openBudget(button.dataset.sfBudgetOpen);

        if (button.hasAttribute('data-sf-refresh')) {
            if (find('[data-sf-updated]')) find('[data-sf-updated]').textContent = timestampFormatter.format(new Date());
            renderActive();
        } else if (button.hasAttribute('data-sf-stage-mode')) {
            state.stageMode = button.dataset.sfStageMode;
            all('[data-sf-stage-mode]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
            renderDashboard();
        } else if (button.hasAttribute('data-sf-detail')) {
            state.detail = !state.detail;
            state.pages.rekap = 1;
            renderList('rekap');
        } else if (button.hasAttribute('data-sf-csv')) {
            closeExportMenus();
            downloadCsv(report(state.tab, state.tab === 'rekap' && state.detail));
        } else if (button.hasAttribute('data-sf-pdf') || button.hasAttribute('data-sf-print')) {
            closeExportMenus();
            printReport(report(state.tab));
        } else if (button.hasAttribute('data-sf-budget-print')) {
            printReport(report('budget-manager'));
        } else if (button.hasAttribute('data-sf-note-print')) {
            printReport(report('notes'));
        } else if (button.hasAttribute('data-sf-budget-edit')) {
            const item = budgets.find(entry => entry.id === button.dataset.sfBudgetEdit);
            if (!item) return;
            setBudgetForm(item);
            budgetForm?.elements.amount.focus();
        } else if (button.hasAttribute('data-sf-budget-delete')) {
            const index = budgets.findIndex(item => item.id === button.dataset.sfBudgetDelete);
            if (index < 0 || !window.confirm('Hapus rencana anggaran untuk ' + budgets[index].unit + '?')) return;
            if (state.budgetId === budgets[index].id) setBudgetForm();
            budgets.splice(index, 1);
            renderBudgetManager();
            renderActive();
            budgetSearch?.focus();
        } else if (button.hasAttribute('data-sf-note-edit')) {
            const note = loadNotes(state.noteContext).find(item => item.id === button.dataset.sfNoteEdit);
            if (!note) return;
            resetNoteForm(note);
            noteForm?.elements.text.focus();
        } else if (button.hasAttribute('data-sf-note-delete')) {
            if (!window.confirm(t("Hapus catatan ini dari perangkat?"))) return;
            if (state.noteId === button.dataset.sfNoteDelete) resetNoteForm();
            saveNotes(loadNotes(state.noteContext).filter(note => note.id !== button.dataset.sfNoteDelete));
            noteSearch?.focus();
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
        renderActive();
    });
    find('[data-sf-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.pages = {};
        renderActive();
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
    ['qty', 'price', 'qty_approved', 'price_approved', 'status'].forEach(field => editField(field)?.addEventListener('input', syncEditTotals));
    editField('status')?.addEventListener('change', syncEditTotals);
    find('[data-sf-drawing]')?.addEventListener('change', event => {
        const existing = rows.find(row => row.id === state.editId)?.drawing;
        if (find('[data-sf-drawing-name]')) find('[data-sf-drawing-name]').textContent = event.target.files[0]?.name ?? existing ?? '';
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
        if (find('[data-sf-note-count]')) find('[data-sf-note-count]').textContent = event.target.value.length + ' / 500';
    });
    noteSearch?.addEventListener('input', () => {
        state.pages['manage-note'] = 1;
        renderNoteManager();
    });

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
            ("<th class=\"sf-row-actions\" rowspan=\"2\" scope=\"col\">" + t("Aksi") + "</th></tr><tr>") +
            detailColumns.map(([, label]) => '<th scope="col">' + escapeHtml(label) + '</th>').join('') + '</tr>';
    }
    showTab(state.tab);
})();
