(function () {
    'use strict';

    const root = document.querySelector('[data-rop]');
    if (!root) return;

    const find = (selector, parent = root) => parent.querySelector(selector);
    const all = (selector, parent = root) => [...parent.querySelectorAll(selector)];
    const data = JSON.parse(find('[data-rop-data]').textContent);
    const storageKey = 'ovh:rencana-overhaul:v1:' + root.dataset.ropAccount;
    const day = 86400000;
    const shortDate = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
    const monthName = new Intl.DateTimeFormat('id-ID', { month: 'long', timeZone: 'UTC' });
    const abbreviatedMonth = new Intl.DateTimeFormat('id-ID', { month: 'short', timeZone: 'UTC' });
    const numbers = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const date = (year, month = 0, dayOfMonth = 1) => new Date(Date.UTC(year, month, dayOfMonth)).toISOString().slice(0, 10);
    const shiftDays = (value, count) => new Date(Date.parse(value) + count * day).toISOString().slice(0, 10);
    const yearOf = (value) => Number(value.slice(0, 4));
    const monthOf = (value) => Number(value.slice(5, 7)) - 1;
    const today = () => {
        const now = new Date();
        return date(now.getFullYear(), now.getMonth(), now.getDate());
    };
    const range = (start = '', end = '', days = null) => ({ start: start || '', end: end || '', days });
    const duration = ({ start, end, days }) => start && end ? (Date.parse(end) - Date.parse(start)) / day + 1 : days;
    const formattedDate = (value) => value ? shortDate.format(Date.parse(value)) : '';
    const formattedRange = ({ start, end, days }) => {
        if (start) return [formattedDate(start), end ? formattedDate(end) : 'Berjalan'].join(' – ');
        return days === null ? '—' : `${numbers.format(days)} hari`;
    };
    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
    const clone = (value) => structuredClone(value);
    const icon = (name) => `<i class="bi bi-${name}" aria-hidden="true"></i>`;
    const keyFor = (kind, year, revision) => [kind, year, revision].join(':');
    const newId = () => crypto.randomUUID?.() ?? Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-');
    const calendarYears = 10;
    const availableYears = [...find('[data-rop-year]').options].map((option) => Number(option.value));
    const tabs = {
        overhaul: { year: 2027, revision: 0, shift: 0, scale: 'year', page: 1, size: 5 },
        barang: { year: 2027, revision: 0, shift: 0, scale: 'month', page: 1, size: 15 },
        jasa: { year: 2027, revision: 0, shift: 0, scale: 'month', page: 1, size: 15 },
        kalender: { year: 2026, revision: 0, shift: 0, page: 1, size: 20 },
    };

    const fixtures = {};
    for (let year = 2026; year <= 2035; year++) {
        fixtures[keyFor('overhaul', year, 0)] = data.overhaul.map(
            ([plant, area, start, planDays, actualStart, actualEnd, firstPlan, firstActual, futurePlans], index) => ({
                id: 'area-' + index,
                plant,
                area,
                plan: year === 2027
                    ? range(start, shiftDays(start, planDays - 1))
                    : range('', '', year === 2026 ? firstPlan : futurePlans[year - 2028]),
                actual: year === 2027 ? range(actualStart, actualEnd) : range('', '', year === 2026 ? firstActual : null),
            }),
        );
    }
    ['barang', 'jasa'].forEach((kind) => {
        fixtures[keyFor(kind, 2027, 0)] = data[kind].map(([name, pic, start, end, actualStart, actualEnd], index) => ({
            id: kind + '-' + index, name, pic, plan: range(start, end), actual: range(actualStart, actualEnd),
        }));
    });

    const seedNotes = data.notes.map(([date, text], index) => ({ id: 'note-' + index, date, text }));
    const seedPrograms = Object.fromEntries(Object.entries(data.programs).map(([area, items]) => [
        JSON.stringify(['Tonasa 5', area]),
        items.map((text, index) => ({ id: 'program-' + index, text })),
    ]));

    function readStorage() {
        try {
            return JSON.parse(localStorage.getItem(storageKey));
        } catch {
            return null;
        }
    }

    let stored = readStorage() || {};
    let active = 'overhaul';
    let programPlant = 'Tonasa 5';
    let programArea = '';
    let feedbackTimer;
    const view = () => tabs[active];
    const scheduleRows = (kind, year, revision) => {
        const key = keyFor(kind, year, revision);
        return stored.schedules?.[key] ?? fixtures[key] ?? [];
    };
    const recordsFor = (kind, group) => kind === 'notes'
        ? (stored.notes?.[group] ?? (group === 'overhaul' ? seedNotes : []))
        : (stored.programs?.[group] ?? seedPrograms[group] ?? []);

    function persist(bucket, updates) {
        const latest = readStorage() || {};
        const snapshot = (state, key) => JSON.stringify(state[bucket]?.[key] ?? null);
        const changedInAnotherTab = Object.keys(updates).some((key) => snapshot(latest, key) !== snapshot(stored, key));
        if (changedInAnotherTab) {
            return 'Data pada tampilan ini berubah di tab lain. Tutup modal dan pilih Segarkan sebelum mengedit kembali.';
        }

        const next = { ...latest, [bucket]: { ...latest[bucket], ...updates }, updated: new Date().toISOString() };
        try {
            localStorage.setItem(storageKey, JSON.stringify(next));
            stored = next;
            return '';
        } catch {
            return 'Penyimpanan browser tidak tersedia. Perubahan masih ada di modal ini.';
        }
    }

    function announce(message) {
        const feedback = find('[data-rop-feedback]');
        feedback.hidden = false;
        feedback.textContent = message;
        clearTimeout(feedbackTimer);
        feedbackTimer = setTimeout(() => { feedback.hidden = true; }, 4500);
    }

    function revisions(kind, year, selected = 0) {
        const prefix = `${kind}:${year}:`;
        const keys = Object.keys(stored.schedules || {}).filter((key) => key.startsWith(prefix));
        return [...new Set([0, selected, ...keys.map((key) => Number(key.slice(prefix.length)))])].sort((a, b) => a - b);
    }

    function calendarRevisions(year, selected = 0) {
        return [...new Set(Array.from({ length: calendarYears }, (_, index) => revisions('overhaul', year + index, selected)).flat())]
            .sort((a, b) => a - b);
    }

    const options = (values, selected) => values.map((value) =>
        `<option value="${escape(value)}"${value === selected ? ' selected' : ''}>${escape(value)}</option>`).join('');

    const notesGroup = (kind) => kind === 'kalender' ? 'overhaul' : kind;

    function plantsWithAreas(rows) {
        const plants = new Map();
        rows.forEach((row) => {
            if (!plants.has(row.plant)) plants.set(row.plant, new Map());
            plants.get(row.plant).set(row.area, row);
        });
        return plants;
    }

    function firstCalendarYear() {
        return view().year + view().shift * calendarYears;
    }

    function calendarRows(firstYear, revision) {
        const areas = new Map(data.overhaul.map(([plant, area], index) => [
            JSON.stringify([plant, area]), { id: 'area-' + index, plant, area, values: {} },
        ]));
        for (let year = firstYear; year < firstYear + calendarYears; year++) {
            scheduleRows('overhaul', year, revision).forEach((row) => {
                const key = JSON.stringify([row.plant, row.area]);
                if (!areas.has(key)) areas.set(key, { id: row.id, plant: row.plant, area: row.area, values: {} });
                areas.get(key).values[year] = row;
            });
        }
        return [...areas.values()];
    }

    function makePeriods() {
        const { year, shift, scale } = view();
        const defaultStart = active === 'barang' ? -3 : active === 'jasa' ? 4 : 0;
        const monthCount = active === 'barang' ? 22 : active === 'jasa' ? 15 : 12;
        const slots = [];
        const addSlot = (begin, end, label) => slots.push({ begin, end, label, month: monthOf(begin), year: yearOf(begin) });

        if (scale === 'week') {
            for (let index = 0; index < 28; index++) {
                const begin = shiftDays(date(year, defaultStart), shift * 28 + index);
                addSlot(begin, begin, begin.slice(-2));
            }
            return slots;
        }

        const months = active === 'overhaul' && scale === 'month' ? 2 : monthCount;
        for (let month = 0; month < months; month++) {
            const offset = defaultStart + shift + month;
            const boundaries = [date(year, offset, 1), date(year, offset, 8), date(year, offset, 15), date(year, offset, 22), date(year, offset + 1)];
            for (let index = 0; index < 4; index++) {
                addSlot(boundaries[index], shiftDays(boundaries[index + 1], -1), 'M' + (index + 1));
            }
        }
        return slots;
    }

    function groupedHeaders(slots, group, label, className) {
        return slots.reduce((groups, slot) => {
            const key = group(slot);
            const previous = groups.at(-1);
            if (previous?.key === key) previous.count++;
            else groups.push({ key, count: 1, title: label(slot) });
            return groups;
        }, []).map(({ count, title }) => `<th class="${className}" colspan="${count}" scope="colgroup">${title}</th>`).join('');
    }

    function delayOf({ plan, actual }) {
        if (!plan.end || !actual.start) return range();
        const end = actual.end || today();
        return end > plan.end ? range(shiftDays(plan.end, 1), end) : range();
    }

    function timelineCells(slots, dates, status, labels) {
        const currentDate = today();
        const end = dates.end || currentDate;
        const title = dates.start ? formattedRange(dates) : '';
        return slots.map((slot, index) => {
            const on = dates.start && slot.begin <= end && dates.start <= slot.end && dates.start <= end;
            const monthStart = index === 0 || slot.month !== slots[index - 1].month;
            const last = on && (index === slots.length - 1 || slots[index + 1].begin > end);
            const marker = labels && slot.begin <= currentDate && currentDate <= slot.end;
            const offset = marker ? 100 * (Date.parse(currentDate) - Date.parse(slot.begin))
                / (Date.parse(slot.end) - Date.parse(slot.begin) + day) : null;
            return `<td class="rop-slot${monthStart ? ' is-month-start' : ''}${on ? ' is-' + status : ''}${marker ? ' is-today' : ''}"
                ${on ? `title="${escape(title)}"` : ''}${marker ? ` style="--rop-today:${offset}%"` : ''}>${last && labels ? `<span class="rop-bar-label${index > slots.length - 10 ? ' is-at-end' : ''}">${escape(title)}</span>` : ''}</td>`;
        }).join('');
    }

    const timelineStatuses = [['P', 'plan', 'Plan'], ['A', 'actual', 'Actual'], ['D', 'delay', 'Delay']];

    function timelineRows(rows, slots, plantIndex = null) {
        return rows.map((row, index) => {
            const fixed = plantIndex === null
                ? `<td rowspan="3">${row.number}</td><th class="rop-description" scope="rowgroup" rowspan="3">${escape(row.name)}</th>
                   <td class="rop-pic" rowspan="3">${escape(row.pic)}</td>`
                : `${index === 0 ? `<td rowspan="${rows.length * 3}">${plantIndex}</td><th scope="rowgroup" rowspan="${rows.length * 3}">${escape(row.plant)}</th>` : ''}
                   <th scope="rowgroup" rowspan="3">${escape(row.area)}</th>`;
            const delay = delayOf(row);
            return timelineStatuses.map(([short, status, name], statusIndex) => {
                const dates = status === 'delay' ? delay : row[status];
                const days = duration(dates);
                const total = plantIndex === null
                    ? `<td class="rop-total">${days === null ? (dates.start ? '…' : '—') : numbers.format(days)}</td>`
                    : statusIndex === 0 ? `<td class="rop-total" rowspan="3">${days === null ? '—' : numbers.format(days)}</td>` : '';
                return `<tr class="${statusIndex === 0 ? 'rop-group-start' : ''}">${statusIndex === 0 ? fixed : ''}
                    <th class="rop-status is-${status}" scope="row" aria-label="${name}">${short}</th>
                    ${timelineCells(slots, dates, status, plantIndex === null)}
                    ${total}</tr>`;
            }).join('');
        }).join('');
    }

    function timelineTable(entries, offset) {
        const slots = makePeriods();
        const overhaul = active === 'overhaul';
        const years = groupedHeaders(slots, (slot) => slot.year, (slot) => slot.year, 'rop-year-head');
        const months = groupedHeaders(slots, (slot) => slot.begin.slice(0, 7), (slot) => {
            const time = Date.parse(slot.begin);
            const full = monthName.format(time);
            return overhaul ? full : `<abbr title="${full}">${abbreviatedMonth.format(time)}</abbr>`;
        }, 'rop-month');
        const fixed = overhaul
            ? '<th rowspan="3" scope="col">No.</th><th rowspan="3" scope="col">Pabrik</th><th rowspan="3" scope="col">Area</th>'
            : '<th rowspan="3" scope="col">No.</th><th rowspan="3" scope="col">Deskripsi</th><th rowspan="3" scope="col">PIC</th>';
        const body = overhaul
            ? entries.map(([, areas], index) => timelineRows([...areas.values()], slots, offset + index + 1)).join('')
            : timelineRows(entries.map((row, index) => ({ ...row, number: offset + index + 1 })), slots);
        const minWidth = overhaul ? 270 + slots.length * 12 : 260 + slots.length * 9;

        return `<table class="rop-chart ${overhaul ? 'rop-chart--overhaul' : 'rop-chart--procurement'}" style="--rop-chart-min:${minWidth}px">
            <colgroup><col class="rop-col-no"><col class="rop-col-name"><col class="rop-col-area"><col class="rop-col-status"></colgroup>
            <colgroup span="${slots.length}"></colgroup><colgroup><col class="rop-col-days"></colgroup>
            <thead><tr>${fixed}<th rowspan="3" scope="col">Status</th>${years}<th rowspan="3" scope="col">Total<br>Hari</th></tr>
            <tr>${months}</tr><tr>${slots.map(({ label }) => `<th class="rop-week" scope="col">${label}</th>`).join('')}</tr></thead>
            <tbody>${body || emptyRow(slots.length + 5, 'Belum ada jadwal untuk tahun dan revisi ini.')}</tbody>
        </table>`;
    }

    function calendarTable(entries, offset) {
        const first = firstCalendarYear();
        const years = Array.from({ length: calendarYears }, (_, index) => first + index);
        const body = entries.map(([, areas], plantIndex) => [...areas.values()].map((row, areaIndex) =>
            ['plan', 'actual'].map((mode, index) => {
                const group = index === 0 && areaIndex === 0
                    ? `<td rowspan="${areas.size * 2}">${offset + plantIndex + 1}</td><th rowspan="${areas.size * 2}" scope="rowgroup">${escape(row.plant)}</th>`
                    : '';
                const area = index === 0 ? `<th rowspan="2" scope="rowgroup">${escape(row.area)}</th>` : '';
                return `<tr class="${index === 0 ? 'rop-group-start' : ''}">${group}${area}
                    <th class="rop-status is-${mode}" scope="row">${index === 0 ? 'Plan' : 'Actual'}</th>
                    ${years.map((year) => {
                        const period = row.values[year]?.[mode] ?? range();
                        const days = duration(period);
                        const planDays = duration(row.values[year]?.plan ?? range());
                        const late = mode === 'actual' && days !== null && planDays !== null && days > planDays;
                        const onset = index === 0 ? 'Rencana' : 'Aktual';
                        return `<td class="rop-calendar-value is-${mode}${days === null && !period.start ? ' is-empty' : ''}${late ? ' is-late' : ''}">
                            <button type="button" data-rop-calendar-year="${year}" data-rop-calendar-plant="${escape(row.plant)}"
                                data-rop-calendar-area="${escape(row.area)}" data-rop-calendar-mode="${mode}"
                                aria-label="${onset} ${escape(row.plant)} ${escape(row.area)} ${year}: ${days === null ? (period.start ? 'berjalan' : 'kosong') : numbers.format(days) + ' hari'}">${days === null ? (period.start ? 'Berjalan' : '') : `<strong>${numbers.format(days)}</strong> <small>HARI</small>`}</button></td>`;
                    }).join('')}</tr>`;
            }).join('')).join('')).join('');

        return `<table class="rop-chart rop-chart--calendar">
            <colgroup><col class="rop-col-no"><col class="rop-col-name"><col class="rop-col-area"><col class="rop-col-status"></colgroup><colgroup span="${calendarYears}"></colgroup>
            <thead><tr><th rowspan="2" scope="col">No.</th><th rowspan="2" scope="col">Pabrik</th><th rowspan="2" scope="col">Area</th><th rowspan="2" scope="col">P/A</th>
                <th colspan="${calendarYears}" scope="colgroup">Tahun</th></tr>
                <tr>${years.map((year) => `<th class="rop-month${year === view().year ? ' is-selected-year' : ''}" scope="col">${year}</th>`).join('')}</tr></thead>
            <tbody>${body}</tbody></table>`;
    }

    const emptyRow = (columns, message) => `<tr><td class="rop-empty" colspan="${columns}">${message}</td></tr>`;

    function pagination(current, total, attribute, compact = false) {
        const previous = compact ? icon('chevron-left') : 'Sebelumnya';
        const next = compact ? icon('chevron-right') : 'Berikutnya';
        return `<button type="button" class="rop-btn" ${attribute}="${current - 1}" aria-label="Halaman sebelumnya"${current === 1 ? ' disabled' : ''}>${previous}</button>
            ${Array.from({ length: total }, (_, index) => `<button type="button" class="rop-btn" ${attribute}="${index + 1}"
                aria-label="Halaman ${index + 1}"${index + 1 === current ? ' aria-current="page"' : ''}>${index + 1}</button>`).join('')}
            <button type="button" class="rop-btn" ${attribute}="${current + 1}" aria-label="Halaman berikutnya"${current === total ? ' disabled' : ''}>${next}</button>`;
    }

    function pageSummary(total, offset, visible, unit) {
        return total ? `Menampilkan ${offset + 1}–${offset + visible} dari ${total} ${unit}` : `0 ${unit}`;
    }

    function renderChart() {
        const state = view();
        const panel = find(`[data-rop-panel="${active}"]`);
        const calendar = active === 'kalender';
        const grouped = calendar || active === 'overhaul';
        const rows = calendar ? calendarRows(firstCalendarYear(), state.revision) : scheduleRows(active, state.year, state.revision);
        const entries = grouped ? [...plantsWithAreas(rows)] : rows;
        const pageCount = Math.max(1, Math.ceil(entries.length / state.size));
        state.page = Math.max(1, Math.min(state.page, pageCount));
        const offset = (state.page - 1) * state.size;
        const visible = entries.slice(offset, offset + state.size);
        find('[data-rop-chart]', panel).innerHTML = calendar ? calendarTable(visible, offset) : timelineTable(visible, offset);
        find('[data-rop-page-summary]', panel).textContent = pageSummary(entries.length, offset, visible.length, grouped ? 'pabrik' : 'kegiatan');
        find('[data-rop-pages]', panel).innerHTML = pagination(state.page, pageCount, 'data-rop-page');

        const heading = find('[data-rop-range-label]', panel);
        if (calendar) {
            heading.textContent = `${firstCalendarYear()} – ${firstCalendarYear() + calendarYears - 1}`;
        } else {
            const slots = makePeriods();
            const first = slots[0].begin;
            const last = slots.at(-1).end;
            const label = (value) => `${monthName.format(Date.parse(value))} ${yearOf(value)}`;
            heading.textContent = state.scale === 'week'
                ? `${formattedDate(first)} – ${formattedDate(last)}`
                : `${label(first)} – ${label(last)}`;
        }
        all('[data-rop-scale]', panel).forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.ropScale === state.scale)));
        all('[data-rop-range]', panel).forEach((button) => {
            const direction = Number(button.dataset.ropRange);
            button.disabled = calendar ? firstCalendarYear() + direction * calendarYears < 1900 || firstCalendarYear() + direction * calendarYears > 2190
                : state.scale === 'year' ? !availableYears.includes(state.year + direction)
                    : Math.abs(state.shift + direction) > 120;
        });
    }

    function movePeriod(direction) {
        const state = view();
        if (state.scale === 'year') {
            state.year += direction;
            state.revision = 0;
            state.page = 1;
        } else {
            state.shift += direction;
        }
        renderFilters();
        renderChart();
    }

    function renderFilters() {
        const state = view();
        find('[data-rop-year]').value = state.year;
        const available = active === 'kalender' ? calendarRevisions(firstCalendarYear(), state.revision) : revisions(active, state.year, state.revision);
        find('[data-rop-revision]').innerHTML = options(available, state.revision);
        find('[data-rop-timestamp]').textContent = stored.updated
            ? 'Diperbarui di browser ' + new Intl.DateTimeFormat('id-ID', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(stored.updated))
            : 'Data contoh';
    }

    const programAreas = Object.keys(data.programs);

    function renderOverview() {
        const notes = recordsFor('notes', 'overhaul');
        find('[data-rop-notes-list]').innerHTML = notes.slice(0, 3).map(({ text }) => `<li>${escape(text)}</li>`).join('')
            || '<li class="rop-list-empty">Belum ada catatan.</li>';

        const extraPlants = Object.entries(stored.schedules || {}).filter(([key]) => key.startsWith('overhaul:'))
            .flatMap(([, rows]) => rows.map((row) => row.plant));
        const plants = [...new Set([...data.overhaul.map(([plant]) => plant), ...extraPlants, programPlant])];
        find('[data-rop-program-plant]').innerHTML = options(plants, programPlant);
        find('[data-rop-program-areas]').innerHTML = `<span>Area</span>${programAreas.map((area) =>
            `<button type="button" data-rop-program-area="${escape(area)}" aria-pressed="${area === programArea}">${escape(area)}</button>`).join('')}`;
        const programs = (programArea ? [programArea] : programAreas).flatMap((area) =>
            recordsFor('programs', JSON.stringify([programPlant, area])));
        find('[data-rop-program-list]').innerHTML = programs.map(({ text }) =>
            `<li>${escape(text)}</li>`).join('') || '<li class="rop-list-empty">Belum ada program kerja di area ini.</li>';
    }

    function activateTab(kind) {
        active = kind;
        all('[data-rop-tab]').forEach((tab) => {
            const selected = tab.dataset.ropTab === active;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
        });
        all('[data-rop-panel]').forEach((panel) => { panel.hidden = panel.dataset.ropPanel !== active; });
        all('.rop-export[open]').forEach((menu) => { menu.open = false; });
        renderFilters();
        renderChart();
    }

    const scheduleDialog = find('[data-rop-schedule]');
    const editorFilters = find('[data-rop-editor-filters]');
    const editorTable = find('[data-rop-editor-table]');
    const editorMessage = find('[data-rop-editor-message]');
    const recordsDialog = find('[data-rop-records]');
    let editor;
    let records;

    const editButton = (action, id, text = 'Edit') => `<button type="button" class="rop-btn rop-btn--icon rop-btn--edit" ${action}="${escape(id)}" aria-label="${text}">${icon('pencil')}</button>`;
    const deleteButton = (action, id, text = 'Hapus') => `<button type="button" class="rop-btn rop-btn--icon rop-btn--delete" ${action}="${escape(id)}" aria-label="${text}">${icon('trash3')}</button>`;
    const input = (field, value, label, type = 'text') => `<input type="${type}" ${type === 'text' ? 'maxlength="160"' : 'min="1900-01-01" max="2199-12-31"'}
        data-rop-field="${field}" value="${escape(value)}" aria-label="${label}"${type === 'text' ? ` placeholder="${label}"` : ''}>`;
    const select = (name, title, contents) => `<label>${title}<select data-rop-editor-filter="${name}">${contents}</select></label>`;
    const badge = (value, className = '') => `<span class="rop-day-badge ${className}">${value === null ? '—' : numbers.format(value)}</span>`;

    function openEditor(mode, target = null) {
        const { year, revision } = view();
        const calendar = active === 'kalender';
        const first = calendar ? firstCalendarYear() : year;
        const area = target ?? (calendar ? calendarRows(first, revision)[0] : null);
        editor = {
            kind: calendar ? 'overhaul' : active,
            calendar, mode, year, revision, first,
            plant: area?.plant, area: area?.area, target,
            changes: new Map(), edit: null,
        };
        find('[data-rop-dialog-title]').textContent = mode === 'plan'
            ? 'Buat Jadwal Baru' : calendar || active !== 'overhaul' ? 'Update Gantt Chart' : 'Update Jadwal';
        find('[data-rop-dialog-description]').textContent = mode === 'plan'
            ? calendar ? 'Susun jadwal rencana overhaul per tahun.' : active === 'overhaul'
                ? 'Kelola rencana overhaul per pabrik dan area.' : `Susun jadwal rencana pengadaan ${active}.`
            : calendar ? 'Catat tanggal pelaksanaan sebenarnya per tahun.'
                : active === 'overhaul' ? 'Perbarui jadwal aktual overhaul per pabrik dan area.'
                    : 'Catat tanggal pelaksanaan sebenarnya. Deviasi dihitung otomatis.';
        editorMessage.textContent = '';
        if (target) beginEdit(String(target.year), false);
        renderEditor();
        scheduleDialog.showModal();
        if (target) find('[data-rop-field="start"]', editorTable)?.focus();
    }

    const draftRows = (year = editor.year) => editor.changes.get(year) ?? scheduleRows(editor.kind, year, editor.revision);
    const matchingArea = (rows) => rows.find((row) => row.plant === editor.plant && row.area === editor.area);
    const editorGroup = () => editor.calendar ? plantsWithAreas(calendarRows(editor.first, editor.revision)) : null;

    function renderEditorFilters() {
        if (editor.calendar) {
            const group = editorGroup();
            editorFilters.innerHTML = icon('calendar4-week')
                + select('plant', 'Pabrik', options([...group.keys()], editor.plant))
                + select('area', 'Area', options([...group.get(editor.plant).keys()], editor.area))
                + `<label>P/A<input value="${editor.mode === 'plan' ? 'Plan (P)' : 'Actual (A)'}" readonly></label>`
                + (editor.mode === 'plan'
                    ? `<label>Revisi<input type="number" min="0" max="99" step="1" value="${editor.revision}" data-rop-editor-filter="revision"></label>`
                    : select('revision', 'Revisi', options(calendarRevisions(editor.first, editor.revision), editor.revision)));
            editorFilters.classList.add('is-calendar');
            return;
        }

        const overhaul = editor.kind === 'overhaul';
        const revision = editor.mode === 'plan'
            ? `<label>Revisi<input type="number" min="0" max="99" step="1" value="${editor.revision}" data-rop-editor-filter="revision"></label>`
            : select('revision', 'Revisi', options(revisions(editor.kind, editor.year, editor.revision), editor.revision));
        editorFilters.innerHTML = icon('calendar4-week') + select('year', 'Tahun', options(availableYears, editor.year)) + revision;
        editorFilters.classList.remove('is-calendar');
        if (overhaul) editorFilters.insertAdjacentHTML('beforeend', '<span data-rop-overhaul-total></span>');
    }

    function editActions(id, editing) {
        if (editing) return `<button type="button" class="rop-btn rop-btn--teal" data-rop-row-save>Simpan</button>
            <button type="button" class="rop-btn rop-btn--icon" data-rop-row-cancel aria-label="Batal edit baris">${icon('x-lg')}</button>`;
        return editButton('data-rop-row-edit', id, 'Edit baris') + deleteButton('data-rop-row-delete', id, 'Hapus baris');
    }

    function dateFields(edit) {
        return `<div class="rop-date-fields">${input('start', edit.start, 'Tanggal mulai', 'date')}<span>–</span>${input('end', edit.end, 'Tanggal selesai', 'date')}</div>`;
    }

    function renderCalendarEditor() {
        const rows = Array.from({ length: calendarYears }, (_, index) => editor.first + index).map((year) => {
            const editing = editor.edit?.id === String(year);
            const period = matchingArea(draftRows(year))?.[editor.mode] ?? range();
            const display = (value, label, field) => `<button type="button" class="rop-btn rop-date-button" data-rop-row-edit="${year}" data-rop-date-focus="${field}"
                aria-label="${label} ${year}${value ? ': ' + formattedDate(value) : ''}">
                ${value ? formattedDate(value) : '<span class="rop-muted">Pilih tanggal</span>'} ${icon('calendar3')}</button>`;
            return `<tr${editing ? ' class="is-editing"' : ''}><th scope="row">${year}</th>
                <td>${editing ? input('start', editor.edit.start, 'Tanggal mulai', 'date') : display(period.start, 'Tanggal mulai', 'start')}</td>
                <td>${editing ? input('end', editor.edit.end, 'Tanggal selesai', 'date') : display(period.end, 'Tanggal selesai', 'end')}</td>
                <td data-rop-row-days>${badge(duration(period))} <small>otomatis</small></td>
                <td class="rop-row-actions">${editActions(year, editing)}</td></tr>`;
        });
        editorTable.innerHTML = `<table class="rop-editor-table rop-editor-table--calendar"><thead>
            <tr><th scope="col">Tahun</th><th scope="col">Mulai</th><th scope="col">Selesai</th><th scope="col">Hari</th><th scope="col">Aksi</th></tr>
            </thead><tbody>${rows.join('')}</tbody></table>`;
    }

    function renderListEditor() {
        const plan = editor.mode === 'plan';
        const overhaul = editor.kind === 'overhaul';
        const draft = draftRows();
        const rows = editor.edit?.isNew ? [...draft, editor.edit.row] : draft;
        const summary = find('[data-rop-editor-summary]');
        const add = (label) => `<button type="button" class="rop-btn rop-btn--navy" data-rop-row-add>${icon('plus-lg')} ${label}</button>`;
        const total = draft.reduce((sum, row) => sum + (duration(row[editor.mode]) ?? 0), 0);
        const totalDisplay = find('[data-rop-overhaul-total]');
        if (totalDisplay) {
            totalDisplay.innerHTML = `<span>${draft.length} baris · Total ${numbers.format(total)} hari</span>${add('Tambah Data')}`;
        }
        summary.hidden = overhaul;
        summary.innerHTML = overhaul ? '' : `<span>${draft.length} kegiatan</span>${plan ? add('Tambahkan') : ''}`;

        const identityHeader = overhaul ? '<th scope="col">Pabrik</th><th scope="col">Area</th>' : '<th scope="col">Deskripsi</th>';
        const lockedHeader = !overhaul && !plan ? '<th scope="col">Rencana (Terkunci)</th><th scope="col">Hari</th>' : '';
        const dateHeader = plan ? 'Rencana (Mulai – Selesai)' : overhaul ? 'Aktual (Mulai – Selesai)' : 'Realisasi (Mulai – Selesai)';
        const deviationHeader = !overhaul && !plan ? '<th scope="col">Deviasi</th>' : '';
        const body = rows.map((row, index) => {
            const edit = editor.edit?.id === row.id ? editor.edit : null;
            const dates = row[editor.mode];
            const days = duration(dates);
            const planned = duration(row.plan);
            const deviation = days === null || planned === null ? null : days - planned;
            const editIdentity = edit && (plan || edit.isNew);
            const identity = overhaul
                ? `<td>${editIdentity ? input('plant', edit.row.plant, 'Pabrik') : `<span class="rop-plant-badge">${escape(row.plant)}</span>`}</td>
                   <th scope="row">${editIdentity ? input('area', edit.row.area, 'Area') : escape(row.area)}</th>`
                : `<th scope="row" class="rop-description">${edit && plan
                    ? `<div class="rop-description-fields">${input('name', edit.row.name, 'Deskripsi')}${input('pic', edit.row.pic, 'PIC')}`
                        + '</div>' : escape(row.name)}</th>`;
            const locked = lockedHeader ? `<td class="rop-locked">${escape(formattedRange(row.plan))}</td><td>${badge(planned)}</td>` : '';
            const deviationCell = deviationHeader ? `<td>${deviation === null ? '—'
                : `<span class="rop-deviation ${deviation > 0 ? 'is-late' : ''}">${deviation > 0 ? '+' : ''}${deviation} hari</span>`}</td>` : '';
            const shownDates = dates.start || dates.days !== null ? escape(formattedRange(dates)) : '<span class="rop-muted">Belum dimulai</span>';
            return `<tr${edit ? ' class="is-editing"' : ''}><td>${index + 1}</td>${identity}${locked}
                <td>${edit ? dateFields(edit) : overhaul ? `<button type="button" class="rop-btn rop-date-button" data-rop-row-edit="${escape(row.id)}" data-rop-date-focus="start">${shownDates} ${icon('calendar3')}</button>` : shownDates}</td>
                <td data-rop-row-days>${days === null && dates.start ? '<span class="rop-running">Berjalan</span>' : badge(days)}</td>
                ${deviationCell}<td class="rop-row-actions">${editActions(row.id, edit)}</td></tr>`;
        }).join('');
        const columns = overhaul ? 6 : plan ? 5 : 8;
        editorTable.innerHTML = `<table class="rop-editor-table ${overhaul ? 'rop-editor-table--overhaul' : 'rop-editor-table--procurement'}">
            <thead><tr><th scope="col">No.</th>${identityHeader}${lockedHeader}<th scope="col">${dateHeader}</th><th scope="col">Hari</th>
                ${deviationHeader}<th scope="col">Aksi</th></tr></thead>
            <tbody>${body || emptyRow(columns, plan || overhaul ? 'Gunakan tombol tambah untuk membuat baris jadwal.' : 'Buat rencana jadwal untuk tahun dan revisi ini terlebih dahulu.')}</tbody></table>`;
    }

    function renderEditor() {
        renderEditorFilters();
        if (editor.calendar) {
            find('[data-rop-editor-summary]').hidden = true;
            renderCalendarEditor();
        } else {
            renderListEditor();
        }
        const info = find('[data-rop-editor-info]');
        info.hidden = !editor.calendar && editor.kind !== 'overhaul';
        info.classList.toggle('is-calendar', editor.calendar);
        info.innerHTML = `<span>${icon('info-lg')}</span><div><strong>Informasi</strong><p>${
            editor.mode === 'plan' ? 'Periksa tanggal rencana sebelum menyimpan. Jumlah hari dihitung otomatis dari tanggal rencana.'
                : 'Isi tanggal pelaksanaan di lapangan. Jumlah hari dihitung otomatis dari tanggal aktual.'
        }</p></div>`;
        find('[data-rop-reset]').hidden = !editor.calendar && editor.kind !== 'overhaul';
        const procurement = !editor.calendar && editor.kind !== 'overhaul';
        find('[data-rop-save]').textContent = procurement && editor.mode === 'plan' ? 'Simpan Jadwal' : 'Simpan';
        find('[data-rop-editor-hint]').textContent = !procurement ? '' : editor.mode === 'plan'
            ? `Jadwal akan disimpan sebagai rencana revisi ${editor.revision}.`
            : 'Ubah tanggal rencana melalui Buat Jadwal.';
        updateEditingDays();
    }

    function updateEditingDays() {
        if (!editor.edit) return;
        const { start, end, row } = editor.edit;
        const cell = find('.is-editing [data-rop-row-days]', editorTable);
        if (!cell) return;
        const days = duration(range(start, end, !start && !end ? row[editor.mode].days : null));
        cell.innerHTML = days === null && start ? '<span class="rop-running">Berjalan</span>'
            : badge(days !== null && days > 0 ? days : null);
    }

    function rerenderEdit(focus = false) {
        renderEditor();
        if (focus) find('[data-rop-field]', editorTable)?.focus();
    }

    function beginEdit(id, render = true) {
        if (editor.edit?.id === id) return true;
        if (editor.edit && !applyEdit()) return false;
        const row = editor.calendar ? matchingArea(draftRows(Number(id))) : draftRows().find((item) => item.id === id);
        const entry = clone(row ?? { id: newId(), plant: editor.plant, area: editor.area, plan: range(), actual: range() });
        editor.edit = { id, row: entry, ...entry[editor.mode] };
        if (render) rerenderEdit(true);
        return true;
    }

    function addRow() {
        if (editor.edit && !applyEdit()) return;
        const row = { id: newId(), name: '', pic: '', plant: '', area: '', plan: range(), actual: range() };
        editor.edit = { id: row.id, row, start: '', end: '', isNew: true };
        rerenderEdit(true);
    }

    function applyEdit() {
        if (!editor.edit) return true;
        const { id, row, start, end, isNew } = editor.edit;
        const { mode, calendar, kind } = editor;
        const year = calendar ? Number(id) : editor.year;
        const label = (message, field) => {
            editorMessage.textContent = message;
            find(`[data-rop-field="${field}"]`, editorTable)?.focus();
            return false;
        };
        const invalidDate = all('input[type="date"]', editorTable).find((field) => !field.validity.valid);
        if (invalidDate) return label('Periksa tanggal yang dimasukkan.', invalidDate.dataset.ropField);
        if (!calendar && kind === 'overhaul' && (!row.plant.trim() || !row.area.trim())) {
            return label('Isi nama pabrik dan area.', !row.plant.trim() ? 'plant' : 'area');
        }
        if (!calendar && kind !== 'overhaul' && !row.name.trim()) return label('Isi deskripsi kegiatan.', 'name');
        const previous = row[mode];
        if ((!start && end) || (start && end && end < start)) return label('Tanggal mulai harus diisi dan tidak boleh melewati tanggal selesai.', 'start');
        if (mode === 'plan' && (!start || !end) && (isNew || start || end || previous.days === null)) {
            return label('Isi tanggal mulai dan selesai rencana.', !start ? 'start' : 'end');
        }
        if (mode === 'actual' && isNew && !start) return label('Isi tanggal mulai aktual.', 'start');
        if (calendar && start && yearOf(start) !== year) return label(`Tanggal mulai harus berada pada tahun ${year}.`, 'start');
        if (!calendar && kind === 'overhaul' && start && yearOf(start) !== year) return label(`Tanggal mulai harus berada pada tahun ${year}.`, 'start');

        const rows = draftRows(year);
        if (!calendar && kind === 'overhaul') {
            const normalize = (text) => text.trim().toLocaleLowerCase('id');
            const duplicate = rows.find((other) => other.id !== row.id && normalize(other.plant) === normalize(row.plant) && normalize(other.area) === normalize(row.area));
            if (duplicate) return label('Pabrik dan area ini sudah ada pada jadwal.', 'area');
            const known = [...editorPlants(year).entries()].find(([plant]) => normalize(plant) === normalize(row.plant));
            row.plant = known?.[0] ?? row.plant.trim();
            const areaName = [...(known?.[1].keys() ?? [])].find((area) => normalize(area) === normalize(row.area));
            row.area = areaName ?? row.area.trim();
        }
        if (!calendar && kind !== 'overhaul') {
            row.name = row.name.trim();
            row.pic = row.pic.trim();
        }
        row[mode] = !start && !end && previous.days !== null && !previous.start ? previous : range(start, end);
        const existing = rows.findIndex((item) => item.id === row.id);
        if (existing >= 0 || row[mode].start || row[mode].days !== null) {
            const updated = [...rows];
            if (existing < 0) updated.push(row);
            else updated[existing] = row;
            editor.changes.set(year, updated);
        }
        editor.edit = null;
        editorMessage.textContent = '';
        return true;
    }

    function editorPlants(year) {
        const matching = calendarRows(year, editor.revision).concat(draftRows(year));
        return plantsWithAreas(matching);
    }

    function deleteRow(id) {
        if (editor.edit && !applyEdit()) return;
        const { calendar, mode, kind } = editor;
        const year = calendar ? Number(id) : editor.year;
        const rows = draftRows(year);
        const row = calendar ? matchingArea(rows) : rows.find((item) => item.id === id);
        if (!row) {
            rerenderEdit();
            editorMessage.textContent = 'Baris ini belum memiliki tanggal.';
            return;
        }
        if (kind !== 'overhaul' && mode === 'plan') {
            if (row.actual.start) {
                rerenderEdit();
                editorMessage.textContent = 'Hapus tanggal realisasi kegiatan ini sebelum menghapus rencananya.';
                return;
            }
            editor.changes.set(year, rows.filter((item) => item.id !== row.id));
        } else {
            const updated = { ...row, [mode]: range() };
            const hasDates = updated.plan.start || updated.actual.start || updated.plan.days !== null || updated.actual.days !== null;
            editor.changes.set(year, hasDates ? rows.map((item) => item.id === row.id ? updated : item) : rows.filter((item) => item.id !== row.id));
        }
        editorMessage.textContent = 'Baris diubah. Simpan untuk menerapkan perubahan.';
        rerenderEdit();
    }

    function switchEditorFilter(control) {
        const name = control.dataset.ropEditorFilter;
        const value = ['year', 'revision'].includes(name) ? Number(control.value) : control.value;
        if (!control.checkValidity() || control.value === '') {
            renderEditorFilters();
            editorMessage.textContent = 'Masukkan nomor revisi antara 0 dan 99.';
            return;
        }
        if (value === editor[name]) return;
        if ((editor.edit || editor.changes.size) && !window.confirm('Buang perubahan yang belum disimpan?')) {
            renderEditorFilters();
            return;
        }
        editor.changes.clear();
        editor.edit = null;
        editor[name] = value;
        if (name === 'plant') editor.area = editorGroup().get(value).keys().next().value;
        if (name === 'year') editor.revision = 0;
        editorMessage.textContent = '';
        renderEditor();
        find(`[data-rop-editor-filter="${name}"]`, editorFilters)?.focus();
    }

    function saveSchedule() {
        if (!applyEdit()) return;
        const updates = Object.fromEntries([...editor.changes].map(([year, rows]) => [keyFor(editor.kind, year, editor.revision), rows]));
        const error = editor.changes.size ? persist('schedules', updates) : '';
        if (error) {
            rerenderEdit();
            editorMessage.textContent = error;
            return;
        }
        if (!editor.calendar && view().year !== editor.year) view().shift = 0;
        if (!editor.calendar) view().year = editor.year;
        view().revision = editor.revision;
        view().page = 1;
        renderFilters();
        renderChart();
        renderOverview();
        scheduleDialog.close();
        if (editor.target) {
            const { year, plant, area } = editor.target;
            all('[data-rop-calendar-year]').find(({ dataset }) => dataset.ropCalendarYear === year
                && dataset.ropCalendarPlant === plant && dataset.ropCalendarArea === area && dataset.ropCalendarMode === editor.mode)?.focus();
        }
        if (editor.changes.size) announce('Jadwal tersimpan di browser ini.');
    }

    const recordForm = find('[data-rop-record-form]');
    const recordText = recordForm.elements.namedItem('record');
    const recordDate = recordForm.elements.namedItem('date');
    const recordSearch = find('[data-rop-record-search]');
    const recordMessage = find('[data-rop-record-message]');

    function recordGroup() {
        return records.kind === 'notes' ? notesGroup(active) : JSON.stringify([programPlant, records.area]);
    }

    function recordList() {
        const search = recordSearch.value.trim().toLocaleLowerCase('id');
        return recordsFor(records.kind, recordGroup()).filter(({ date, text }) =>
            [text, date, formattedDate(date)].some((value) => value?.toLocaleLowerCase('id').includes(search)));
    }

    function renderRecords() {
        const list = recordList();
        const notes = records.kind === 'notes';
        const pageSize = 6;
        const pageCount = Math.max(1, Math.ceil(list.length / pageSize));
        records.page = Math.max(1, Math.min(records.page, pageCount));
        const offset = (records.page - 1) * pageSize;
        const visible = list.slice(offset, offset + pageSize);
        const rows = visible.map(({ id, date, text }, index) =>
            `<tr><td>${offset + index + 1}</td>${notes ? `<td class="rop-record-when">${escape(formattedDate(date))}</td>` : ''}
            <th scope="row" class="rop-description">${escape(text)}</th><td class="rop-row-actions">
            ${editButton('data-rop-record-edit', id, notes ? 'Edit catatan' : 'Edit program kerja')}
            ${deleteButton('data-rop-record-delete', id, notes ? 'Hapus catatan' : 'Hapus program kerja')}</td></tr>`).join('');
        find('[data-rop-record-table]').innerHTML = `<table class="rop-editor-table rop-record-table"><thead><tr>
            <th scope="col">No</th>${notes ? '<th scope="col">Tanggal</th>' : ''}
            <th scope="col">${notes ? 'Informasi/Catatan' : 'Program Kerja'}</th><th scope="col">Aksi</th></tr></thead>
            <tbody>${rows || emptyRow(notes ? 4 : 3, recordSearch.value.trim() ? 'Tidak ada hasil pencarian.' : 'Belum ada data.')}</tbody></table>`;
        find('[data-rop-record-summary]').textContent = pageSummary(list.length, offset, visible.length, notes ? 'catatan' : 'program kerja');
        find('[data-rop-record-pages]').innerHTML = pagination(records.page, pageCount, 'data-rop-record-page', true);
    }

    function recordNotice(message) {
        recordMessage.textContent = message;
        recordMessage.hidden = !message;
    }

    function resetRecord(record = null) {
        records.edit = record?.id ?? null;
        recordText.value = record?.text ?? '';
        recordDate.value = record?.date ?? today();
        recordText.dispatchEvent(new Event('input'));
        recordNotice('');
    }

    function openRecords(kind) {
        const notes = kind === 'notes';
        records = { kind, page: 1, area: programArea || programAreas[0], edit: null };
        find('[data-rop-record-title]').textContent = notes ? 'Kelola Informasi / Catatan' : 'Kelola Program Kerja';
        find('[data-rop-record-description]').textContent = notes ? 'Tambahkan informasi atau catatan penting.' : programPlant;
        find('[data-rop-record-label]').textContent = notes ? 'Catatan' : 'Program Kerja';
        find('[data-rop-record-new] span').textContent = notes ? 'Tambahkan Catatan' : 'Tambahkan Program Kerja';
        const dateLabel = find('[data-rop-record-date-label]');
        dateLabel.hidden = !notes;
        recordDate.disabled = !notes;
        find('[data-rop-record-export]').hidden = !notes;
        find('[data-rop-record-area]')?.remove();
        if (!notes) {
            dateLabel.insertAdjacentHTML('afterend', `<label data-rop-record-area>Area
                <select name="area">${options(programAreas, records.area)}</select></label>`);
        }
        recordSearch.value = '';
        recordSearch.placeholder = notes ? 'Cari informasi atau catatan...' : 'Cari program kerja...';
        resetRecord();
        renderRecords();
        recordsDialog.showModal();
    }

    recordText.addEventListener('input', () => {
        find('[data-rop-record-count]').textContent = `${recordText.value.length} / 500 karakter`;
    });
    recordForm.addEventListener('reset', (event) => {
        event.preventDefault();
        resetRecord();
        recordText.focus();
    });
    recordForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const text = recordText.value.trim();
        if (!text) {
            recordNotice('Isi teks sebelum menyimpan.');
            recordText.focus();
            return;
        }
        const list = recordsFor(records.kind, recordGroup());
        const row = { id: records.edit ?? newId(), text, ...(records.kind === 'notes' ? { date: recordDate.value } : {}) };
        const updated = records.edit ? list.map((item) => item.id === records.edit ? row : item) : [row, ...list];
        const error = persist(records.kind, { [recordGroup()]: updated });
        if (error) {
            recordNotice(error);
            return;
        }
        recordSearch.value = '';
        records.page = 1;
        resetRecord();
        renderRecords();
        renderOverview();
        renderFilters();
        recordNotice('Perubahan tersimpan di browser ini.');
    });
    recordSearch.addEventListener('input', () => {
        records.page = 1;
        renderRecords();
    });

    function deleteRecord(id) {
        if (!window.confirm(records.kind === 'notes' ? 'Hapus catatan ini?' : 'Hapus program kerja ini?')) return;
        const updated = recordsFor(records.kind, recordGroup()).filter((record) => record.id !== id);
        const error = persist(records.kind, { [recordGroup()]: updated });
        if (error) {
            recordNotice(error);
            return;
        }
        if (records.edit === id) resetRecord();
        renderRecords();
        renderOverview();
        renderFilters();
        recordNotice('Data dihapus dari browser ini.');
        find('[data-rop-record-new]').focus();
    }

    function download(blob, name) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = name;
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    // Excel (.xlsx) dibuat di server agar berupa file Excel asli dengan sheet "Gantt Chart" dan "Data".
    // Selama jadwal masih disimpan di browser, data yang sedang ditampilkan ikut dikirim.
    let exportingExcel = false;

    function excelPayload() {
        const { year, revision, scale } = view();
        const calendar = active === 'kalender';
        const panel = find(`[data-rop-panel="${active}"]`);
        const period = ({ start, end, days }) => ({ start: start || null, end: end || null, days: days ?? null });
        const payload = {
            kind: active,
            year,
            revision,
            scale: calendar ? null : scale,
            range_label: find('[data-rop-range-label]', panel).textContent.trim(),
            rows: [],
        };

        if (calendar) {
            const first = firstCalendarYear();
            payload.years = Array.from({ length: calendarYears }, (_, index) => first + index);
            payload.rows = calendarRows(first, revision).map(({ plant, area, values }) => ({
                plant,
                area,
                values: Object.fromEntries(Object.entries(values).map(([periodYear, row]) => [
                    periodYear, { plan: period(row.plan ?? range()), actual: period(row.actual ?? range()) },
                ])),
            }));
        } else {
            payload.slots = makePeriods().map(({ begin, end, label }) => ({ begin, end, label }));
            payload.rows = scheduleRows(active, year, revision).map(({ plant, area, name, pic, plan, actual }) => ({
                plant: plant ?? null,
                area: area ?? null,
                name: name ?? null,
                pic: pic ?? null,
                plan: period(plan ?? range()),
                actual: period(actual ?? range()),
            }));
        }

        return payload;
    }

    async function downloadExcel(name) {
        if (exportingExcel) return;
        exportingExcel = true;
        announce('Menyiapkan file Excel…');

        try {
            const response = await fetch(root.dataset.ropExcelUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(excelPayload()),
            });

            if (!response.ok) {
                const failure = await response.json().catch(() => ({}));
                const firstError = failure.errors ? Object.values(failure.errors).flat()[0] : null;
                const message = response.status === 419
                    ? 'Sesi berakhir. Muat ulang halaman lalu coba lagi.'
                    : response.status === 403
                        ? 'Anda tidak memiliki akses untuk mengekspor jadwal ini.'
                        : firstError || failure.message || 'File Excel belum dapat dibuat.';
                announce(message);
                return;
            }

            download(await response.blob(), name + '.xlsx');
            announce('File Excel berhasil diunduh.');
        } catch {
            announce('File Excel belum dapat dibuat. Periksa koneksi lalu coba lagi.');
        } finally {
            exportingExcel = false;
        }
    }

    function printContent(title, table, subtitle = '') {
        document.querySelector('.rop-print')?.remove();
        const print = document.createElement('section');
        print.className = 'rop rop-print';
        print.innerHTML = `<h1>${escape(title)}</h1><p>${escape(subtitle)}</p>`;
        print.append(table);
        document.body.append(print);
        document.body.classList.add('rop-printing');
        window.addEventListener('afterprint', () => {
            print.remove();
            document.body.classList.remove('rop-printing');
        }, { once: true });
        window.print();
    }

    function printRecords() {
        const table = document.createElement('table');
        table.className = 'rop-editor-table';
        const rows = recordList().map(({ date, text }, index) =>
            `<tr><td>${index + 1}</td><td>${formattedDate(date)}</td><td class="rop-description">${escape(text)}</td></tr>`).join('');
        table.innerHTML = '<thead><tr><th>No</th><th>Tanggal</th><th>Catatan</th></tr></thead><tbody>' + rows + '</tbody>';
        printContent('Catatan Penting – ' + active, table);
    }

    async function downloadChartImage(table, title, subtitle, name) {
        await document.fonts.ready;
        const frame = table.getBoundingClientRect();
        const canvas = document.createElement('canvas');
        const inset = 20;
        const top = 72;
        const height = frame.height + top + inset;
        const width = frame.width + inset * 2;
        const scale = Math.min(2, 8192 / Math.max(width, height));
        canvas.width = Math.ceil(width * scale);
        canvas.height = Math.ceil(height * scale);
        const context = canvas.getContext('2d');
        context.scale(scale, scale);
        context.fillStyle = '#fff';
        context.fillRect(0, 0, width, height);
        context.fillStyle = '#102444';
        context.font = 'bold 19px system-ui';
        context.fillText(title, inset, 31);
        context.font = '12px system-ui';
        context.fillText(subtitle, inset, 51);

        const box = (element) => {
            const { left, right, top: y, bottom } = element.getBoundingClientRect();
            return [left - frame.left + inset, y - frame.top + top, right - left, bottom - y];
        };
        const transparent = 'rgba(0, 0, 0, 0)';
        const cells = all('th, td', table);
        cells.forEach((cell) => {
            const bounds = box(cell);
            const style = getComputedStyle(cell);
            if (style.backgroundColor !== transparent) {
                context.fillStyle = style.backgroundColor;
                context.fillRect(...bounds);
            }
            context.lineWidth = 0.7;
            context.strokeStyle = style.borderLeftColor;
            context.strokeRect(...bounds);
            if (cell.classList.contains('is-today')) {
                context.fillStyle = '#e63b40';
                const ratio = parseFloat(style.getPropertyValue('--rop-today')) / 100;
                context.fillRect(bounds[0] + bounds[2] * ratio, bounds[1], 1, bounds[3]);
            }
        });
        [...cells.filter((cell) => !cell.classList.contains('rop-slot')), ...all('.rop-bar-label', table)].forEach((element) => {
            const text = element.textContent.trim().replace(/\s+/g, ' ');
            if (!text) return;
            const [x, y, w, h] = box(element);
            const style = getComputedStyle(element);
            if (element.classList.contains('rop-bar-label')) {
                context.fillStyle = style.backgroundColor;
                context.fillRect(x, y, w, h);
            }
            context.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
            context.fillStyle = style.color;
            context.textAlign = style.textAlign === 'left' ? 'left' : 'center';
            context.textBaseline = 'middle';
            const maxWidth = Math.max(1, w - 5);
            const lines = text.split(' ').reduce((lines, word) => {
                const previous = lines.at(-1);
                if (previous && context.measureText(previous + ' ' + word).width <= maxWidth) lines[lines.length - 1] += ' ' + word;
                else lines.push(word);
                return lines;
            }, []);
            const lineHeight = parseFloat(style.fontSize) + 1;
            const visible = lines.slice(0, Math.max(1, Math.floor(h / lineHeight)));
            visible.forEach((line, index) => context.fillText(line, context.textAlign === 'left' ? x + 3 : x + w / 2,
                y + h / 2 + (index - (visible.length - 1) / 2) * lineHeight, maxWidth));
        });
        canvas.toBlob((blob) => {
            if (blob) download(blob, name + '.png');
            else announce('Gambar belum dapat dibuat.');
        }, 'image/png');
    }

    function exportChart(format) {
        const panel = find(`[data-rop-panel="${active}"]`);
        const chart = find('.rop-chart', panel);
        const tabName = find(`[data-rop-tab="${active}"]`).textContent.trim();
        const title = active === 'kalender' ? 'Kalender Overhaul' : 'Timeline Pekerjaan – ' + tabName;
        const subtitle = find('[data-rop-range-label]', panel).textContent + ' · Revisi ' + view().revision;
        const name = `rencana-${active}-${view().year}-revisi-${view().revision}`;
        if (format === 'excel') {
            downloadExcel(name);
        } else if (format === 'pdf') {
            printContent(title, chart.cloneNode(true), subtitle);
        } else {
            downloadChartImage(chart, title, subtitle, name).catch(() => announce('Gambar belum dapat dibuat.'));
        }
    }

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!event.target.closest('.rop-export')) all('.rop-export[open]').forEach((menu) => { menu.open = false; });
        if (!button) return;
        const action = button.dataset;

        if (action.ropTab) {
            activateTab(action.ropTab);
        } else if ('ropRefresh' in action) {
            stored = readStorage() || {};
            renderFilters();
            renderChart();
            renderOverview();
            announce('Tampilan jadwal disegarkan.');
        } else if (action.ropRange) {
            movePeriod(Number(action.ropRange));
        } else if (action.ropScale) {
            view().scale = action.ropScale;
            view().shift = 0;
            renderChart();
        } else if (action.ropPage) {
            view().page = Number(action.ropPage);
            renderChart();
            find(`[data-rop-panel="${active}"] [aria-current="page"]`)?.focus();
        } else if (action.ropEditor) {
            if (['notes', 'programs'].includes(action.ropEditor)) openRecords(action.ropEditor);
            else openEditor(action.ropEditor);
        } else if (action.ropCalendarYear) {
            openEditor(action.ropCalendarMode, { year: action.ropCalendarYear, plant: action.ropCalendarPlant, area: action.ropCalendarArea });
        } else if (action.ropExport) {
            const details = button.closest('details');
            details.open = false;
            details.querySelector('summary').focus();
            exportChart(action.ropExport);
        } else if (action.ropProgramArea) {
            programArea = programArea === action.ropProgramArea ? '' : action.ropProgramArea;
            renderOverview();
            all('[data-rop-program-area]').find((item) => item.dataset.ropProgramArea === action.ropProgramArea)?.focus();
        } else if ('ropClose' in action) {
            button.closest('dialog')?.close();
        } else if ('ropReset' in action) {
            editor.changes.clear();
            editor.edit = null;
            editorMessage.textContent = 'Perubahan di modal diatur ulang.';
            rerenderEdit();
        } else if ('ropSave' in action) {
            saveSchedule();
        } else if ('ropRowAdd' in action) {
            addRow();
        } else if (action.ropRowEdit) {
            if (beginEdit(action.ropRowEdit) && button.dataset.ropDateFocus) {
                find(`[data-rop-field="${button.dataset.ropDateFocus}"]`, editorTable)?.focus();
            }
        } else if (action.ropRowDelete) {
            deleteRow(action.ropRowDelete);
            if (!editor.edit) find('[data-rop-save]').focus();
        } else if ('ropRowCancel' in action || 'ropRowSave' in action) {
            const id = editor.edit?.id;
            if ('ropRowSave' in action && !applyEdit()) return;
            editor.edit = null;
            editorMessage.textContent = 'ropRowSave' in action ? 'Baris disimpan dalam draf.' : '';
            rerenderEdit();
            (all('[data-rop-row-edit]', editorTable).find((item) => item.dataset.ropRowEdit === id) ?? find('[data-rop-save]')).focus();
        } else if ('ropRecordNew' in action) {
            resetRecord();
            recordText.focus();
        } else if (action.ropRecordEdit) {
            resetRecord(recordsFor(records.kind, recordGroup()).find((record) => record.id === action.ropRecordEdit));
            recordText.focus();
        } else if (action.ropRecordDelete) {
            deleteRecord(action.ropRecordDelete);
        } else if (action.ropRecordPage) {
            records.page = Number(action.ropRecordPage);
            renderRecords();
            find('[data-rop-record-pages] [aria-current="page"]').focus();
        } else if ('ropRecordPrint' in action) {
            printRecords();
        }
    });

    root.addEventListener('change', ({ target }) => {
        const control = target.dataset;
        if ('ropYear' in control || 'ropRevision' in control || 'ropPageSize' in control) {
            if ('ropYear' in control) {
                view().year = Number(target.value);
                view().revision = 0;
                view().shift = 0;
            } else if ('ropRevision' in control) {
                view().revision = Number(target.value);
            } else {
                view().size = Number(target.value);
            }
            view().page = 1;
            renderFilters();
            renderChart();
        } else if ('ropProgramPlant' in control) {
            programPlant = target.value;
            programArea = '';
            renderOverview();
        } else if (control.ropEditorFilter) {
            switchEditorFilter(target);
        } else if (target.closest('[data-rop-record-area]')) {
            records.area = target.value;
            records.page = 1;
            resetRecord();
            renderRecords();
        }
    });

    editorTable.addEventListener('input', ({ target }) => {
        const field = target.dataset.ropField;
        if (!editor.edit || !field) return;
        if (field === 'start' || field === 'end') {
            editor.edit[field] = target.value;
            updateEditingDays();
        } else {
            editor.edit.row[field] = target.value;
        }
    });

    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const menu = find('.rop-export[open]');
            if (menu) {
                menu.open = false;
                menu.querySelector('summary').focus();
                event.stopPropagation();
            }
        }
        if (!event.target.dataset.ropTab) return;
        const tabs = all('[data-rop-tab]');
        const index = tabs.indexOf(event.target);
        const next = ({
            ArrowLeft: (index + tabs.length - 1) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        })[event.key];
        if (next === undefined) return;
        event.preventDefault();
        tabs[next].click();
        tabs[next].focus();
    });

    window.addEventListener('storage', (event) => {
        if (event.key !== storageKey || scheduleDialog.open || recordsDialog.open) return;
        stored = readStorage() || {};
        renderFilters();
        renderChart();
        renderOverview();
    });

    activateTab(active);
    renderOverview();
}());
