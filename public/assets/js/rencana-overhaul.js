(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    const root = document.querySelector('[data-rop]');
    if (!root) return;

    // Bersihkan sisa penyimpanan lokal lama dari versi frontend sebelum backend aktif.
    try {
        Object.keys(localStorage)
            .filter((key) => key.startsWith('ovh:rencana-overhaul:'))
            .forEach((key) => localStorage.removeItem(key));
    } catch {
        // Abaikan bila localStorage dibatasi browser.
    }

    const find = (selector, parent = root) => parent.querySelector(selector);
    const all = (selector, parent = root) => [...parent.querySelectorAll(selector)];
    // Data awal dari server (OverhaulPlanningService::state); diperbarui lewat API setelah setiap perubahan.
    let stored = JSON.parse(find('[data-rop-data]').textContent);
    const apiBase = root.dataset.ropApi;
    const canManage = () => stored.canManage === true;
    const day = 86400000;
    const shortDate = new Intl.DateTimeFormat(dateLocale, { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
    const monthName = new Intl.DateTimeFormat(dateLocale, { month: 'long', timeZone: 'UTC' });
    const abbreviatedMonth = new Intl.DateTimeFormat(dateLocale, { month: 'short', timeZone: 'UTC' });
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
    const initialYear = Number(find('[data-rop-year]').value) || new Date().getFullYear();
    const tabs = {
        overhaul: { year: initialYear, revision: 0, shift: 0, scale: 'year', page: 1, size: 5 },
        barang: { year: initialYear, revision: 0, shift: 0, scale: 'month', page: 1, size: 15 },
        jasa: { year: initialYear, revision: 0, shift: 0, scale: 'month', page: 1, size: 15 },
        kalender: { year: initialYear, revision: 'latest', shift: 0, page: 1, size: 20 },
    };

    let active = 'overhaul';
    let programPlant = '';
    let programArea = '';
    let feedbackTimer;
    let busy = false;
    const view = () => tabs[active];
    const scheduleRows = (kind, year, revision) => stored.schedules?.[keyFor(kind, year, revision)] ?? [];
    const latestRevision = (kind, year) => stored.latest?.[`${kind}:${year}`] ?? null;
    const lockFor = (kind, year, revision) => stored.locks?.[keyFor(kind, year, revision)] ?? null;
    // Tab Kalender mendukung "Terbaru" (revisi tertinggi tiap tahun) atau nomor revisi tertentu.
    const calendarRevision = (year, selected = tabs.kalender.revision) => selected === 'latest'
        ? (latestRevision('overhaul', year) ?? 0)
        : Number(selected);
    const calendarRevisions = (firstYear) => {
        const found = new Set([0]);
        for (let year = firstYear; year < firstYear + calendarYears; year++) {
            revisionNumbers('overhaul', year).forEach((rev) => found.add(rev));
        }
        return [...found].sort((a, b) => a - b);
    };
    // Revisi yang ditampilkan saat tahun dipilih: revisi terbaru tahun tersebut.
    const defaultRevision = (kind, year) => kind === 'kalender' ? 'latest' : (latestRevision(kind, year) ?? 0);
    const normalizeKey = (value) => String(value ?? '').trim().toLocaleLowerCase('id');
    const programGroup = (plant, area) => JSON.stringify([normalizeKey(plant), normalizeKey(area)]);
    const recordsFor = (kind, group) => kind === 'notes'
        ? (stored.notes?.[group] ?? [])
        : (stored.programs ?? []).filter((program) => programGroup(program.plant, program.area) === group);

    function errorMessage(status, body) {
        if (status === 0) return t("Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.");
        if (status === 401) return t("Sesi login berakhir. Silakan login kembali.");
        if (status === 403) return body?.message && body.message !== 'This action is unauthorized.'
            ? body.message : t("Anda tidak memiliki akses untuk mengubah data ini.");
        if (status === 404) return t("Data tidak ditemukan atau sudah dihapus. Pilih Segarkan.");
        if (status === 419) return t("Sesi berakhir. Muat ulang halaman lalu coba lagi.");
        if (status === 429) return t("Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.");
        if (status === 422 && body?.errors) return Object.values(body.errors).flat()[0] || t("Periksa kembali data yang diisi.");
        return body?.message || t("Terjadi kesalahan pada server. Silakan coba lagi.");
    }

    async function api(method, path, payload) {
        try {
            const response = await fetch(apiBase + path, {
                method,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload === undefined ? undefined : JSON.stringify(payload),
            });
            if (response.status === 204) return { ok: true, status: 204, body: null };
            const body = await response.json().catch(() => null);
            return response.ok
                ? { ok: true, status: response.status, body }
                : { ok: false, status: response.status, body, message: errorMessage(response.status, body) };
        } catch {
            return { ok: false, status: 0, body: null, message: errorMessage(0, null) };
        }
    }

    function applyState(next) {
        if (next && typeof next === 'object') stored = next;
    }

    async function loadState() {
        const result = await api('GET', '/data');
        if (result.ok) applyState(result.body?.data);
        return result;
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

    // Baris kalender per pabrik/area untuk rentang 10 tahun sesuai pilihan revisi (Terbaru atau nomor revisi).
    function calendarRows(firstYear, selectedRevision = tabs.kalender.revision) {
        const areas = new Map((stored.areas ?? []).map(([plant, area], index) => [
            JSON.stringify([plant, area]), { id: 'area-' + index, plant, area, values: {} },
        ]));
        for (let year = firstYear; year < firstYear + calendarYears; year++) {
            scheduleRows('overhaul', year, calendarRevision(year, selectedRevision)).forEach((row) => {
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

    function timelineCells(slots, dates, status, labels, showTodayBadge = false) {
        const currentDate = today();
        const end = dates.end || currentDate;
        const title = dates.start ? formattedRange(dates) : '';
        const edgeThreshold = Math.min(10, Math.max(3, Math.ceil(slots.length * 0.24)));
        return slots.map((slot, index) => {
            const on = dates.start && slot.begin <= end && dates.start <= slot.end && dates.start <= end;
            const monthStart = index === 0 || slot.month !== slots[index - 1].month;
            const last = on && (index === slots.length - 1 || slots[index + 1].begin > end);
            const marker = labels && slot.begin <= currentDate && currentDate <= slot.end;
            const offset = marker ? 100 * (Date.parse(currentDate) - Date.parse(slot.begin))
                / (Date.parse(slot.end) - Date.parse(slot.begin) + day) : null;
            const todayBadge = marker && showTodayBadge ? ("<span class=\"rop-today-badge\">" + t("Hari Ini") + "</span>") : '';
            return `<td class="rop-slot${monthStart ? ' is-month-start' : ''}${on ? ' is-' + status : ''}${marker ? ' is-today' : ''}"
                ${on ? `title="${escape(title)}"` : ''}${marker ? ` style="--rop-today:${offset}%"` : ''}>${last && labels ? `<span class="rop-bar-label${index > slots.length - edgeThreshold ? ' is-at-end' : ''}">${escape(title)}</span>` : ''}${todayBadge}</td>`;
        }).join('');
    }

    const timelineStatuses = [['P', 'plan', 'Plan'], ['A', 'actual', 'Actual'], ['D', 'delay', 'Delay']];

    function timelineRows(rows, slots, plantIndex = null, isLastGroup = true) {
        return rows.map((row, index) => {
            const fixed = plantIndex === null
                ? `<td rowspan="3">${row.number}</td><th class="rop-description" scope="rowgroup" rowspan="3">${escape(row.name)}</th>
                   <td class="rop-pic" rowspan="3">${escape(row.pic)}</td>`
                : `${index === 0 ? `<td rowspan="${rows.length * 3}">${plantIndex}</td><th scope="rowgroup" rowspan="${rows.length * 3}">${escape(row.plant)}</th>` : ''}
                   <th scope="rowgroup" rowspan="3">${escape(row.area)}</th>`;
            const delay = delayOf(row);
            const lastItem = isLastGroup && index === rows.length - 1;
            return timelineStatuses.map(([short, status, name], statusIndex) => {
                const dates = status === 'delay' ? delay : row[status];
                const days = duration(dates);
                const total = plantIndex === null
                    ? `<td class="rop-total">${days === null ? (dates.start ? '…' : '—') : numbers.format(days)}</td>`
                    : statusIndex === 0 ? `<td class="rop-total" rowspan="3">${days === null ? '—' : numbers.format(days)}</td>` : '';
                return `<tr class="${statusIndex === 0 ? 'rop-group-start' : ''}">${statusIndex === 0 ? fixed : ''}
                    <th class="rop-status is-${status}" scope="row" aria-label="${name}">${short}</th>
                    ${timelineCells(slots, dates, status, true, lastItem && statusIndex === timelineStatuses.length - 1)}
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
            ? ("<th rowspan=\"3\" scope=\"col\">No.</th><th rowspan=\"3\" scope=\"col\">" + t("Pabrik") + "</th><th rowspan=\"3\" scope=\"col\">Area</th>")
            : ("<th rowspan=\"3\" scope=\"col\">No.</th><th rowspan=\"3\" scope=\"col\">" + t("Deskripsi") + "</th><th rowspan=\"3\" scope=\"col\">PIC</th>");
        const body = overhaul
            ? entries.map(([, areas], index) => timelineRows([...areas.values()], slots, offset + index + 1, index === entries.length - 1)).join('')
            : timelineRows(entries.map((row, index) => ({ ...row, number: offset + index + 1 })), slots, null, true);
        const minWidth = overhaul ? 350 + slots.length * 20 : 320 + slots.length * 11;

        return `<table class="rop-chart ${overhaul ? 'rop-chart--overhaul' : 'rop-chart--procurement'}" style="--rop-chart-min:${minWidth}px">
            <colgroup><col class="rop-col-no"><col class="rop-col-name"><col class="rop-col-area"><col class="rop-col-status"></colgroup>
            <colgroup span="${slots.length}"></colgroup><colgroup><col class="rop-col-days"></colgroup>
            <thead><tr>${fixed}<th rowspan="3" scope="col">Status</th>${years}<th rowspan="3" scope="col">Total<br>${t("Hari")}</th></tr>
            <tr>${months}</tr><tr>${slots.map(({ label }) => `<th class="rop-week" scope="col">${label}</th>`).join('')}</tr></thead>
            <tbody>${body || emptyRow(slots.length + 5, t("Belum ada jadwal untuk tahun dan revisi ini."))}</tbody>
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
            <thead><tr><th rowspan="2" scope="col">No.</th><th rowspan="2" scope="col">${t("Pabrik")}</th><th rowspan="2" scope="col">Area</th><th rowspan="2" scope="col">P/A</th>
                <th colspan="${calendarYears}" scope="colgroup">${t("Tahun")}</th></tr>
                <tr>${years.map((year) => `<th class="rop-month${year === view().year ? ' is-selected-year' : ''}" scope="col">${year}</th>`).join('')}</tr></thead>
            <tbody>${body || emptyRow(calendarYears + 4, t("Belum ada jadwal overhaul untuk rentang tahun ini."))}</tbody></table>`;
    }

    const emptyRow = (columns, message) => `<tr><td class="rop-empty" colspan="${columns}">${message}</td></tr>`;

    function pagination(current, total, attribute, compact = false) {
        const previous = compact ? icon('chevron-left') : t("Sebelumnya");
        const next = compact ? icon('chevron-right') : t("Berikutnya");
        return `<button type="button" class="rop-btn" ${attribute}="${current - 1}" aria-label="Halaman sebelumnya"${current === 1 ? ' disabled' : ''}>${previous}</button>
            ${Array.from({ length: total }, (_, index) => `<button type="button" class="rop-btn" ${attribute}="${index + 1}"
                aria-label="${t('Halaman :page', { page: index + 1 })}"${index + 1 === current ? ' aria-current="page"' : ''}>${index + 1}</button>`).join('')}
            <button type="button" class="rop-btn" ${attribute}="${current + 1}" aria-label="Halaman berikutnya"${current === total ? ' disabled' : ''}>${next}</button>`;
    }

    function pageSummary(total, offset, visible, unit) {
        return total ? t('Menampilkan :start–:end dari :total :unit', { start: offset + 1, end: offset + visible, total, unit: t(unit) }) : `0 ${unit}`;
    }

    function renderChart() {
        const state = view();
        const panel = find(`[data-rop-panel="${active}"]`);
        const calendar = active === 'kalender';
        const grouped = calendar || active === 'overhaul';
        const rows = calendar ? calendarRows(firstCalendarYear()) : scheduleRows(active, state.year, state.revision);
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
            state.revision = defaultRevision(active, state.year);
            state.page = 1;
        } else {
            state.shift += direction;
        }
        renderFilters();
        renderChart();
    }

    function renderFilters() {
        const state = view();
        const calendar = active === 'kalender';
        const revisionSelect = find('[data-rop-revision]');
        find('[data-rop-year]').value = state.year;
        if (calendar) {
            const available = calendarRevisions(firstCalendarYear());
            if (state.revision !== 'latest' && !available.includes(state.revision)) available.push(state.revision);
            available.sort((a, b) => a - b);
            revisionSelect.innerHTML = `<option value="latest"${state.revision === 'latest' ? ' selected' : ''}>Terbaru</option>`
                + options(available, state.revision);
        } else {
            revisionSelect.innerHTML = options(revisions(active, state.year, state.revision), state.revision);
        }
        revisionSelect.disabled = false;
        find('[data-rop-revision-info]').hidden = false;
        const stamp = find('[data-rop-timestamp]');
        stamp.hidden = !stored.updated;
        stamp.textContent = stored.updated
            ? 'Diperbarui ' + new Intl.DateTimeFormat(dateLocale, { dateStyle: 'short', timeStyle: 'short' }).format(new Date(stored.updated))
            : '';
    }

    const programAreas = () => stored.programAreas?.length ? stored.programAreas : ['Kiln', 'Coal Mill', 'Raw Mill', 'Crusher'];
    const populateDatalists = () => {
        const datalist = (values) => values.map((value) => `<option value="${escape(value)}"></option>`).join('');
        find('[data-rop-plant-options]').innerHTML = datalist(stored.plantOptions ?? []);
        find('[data-rop-area-options]').innerHTML = datalist(stored.areaOptions ?? programAreas());
    };

    function renderOverview() {
        all('[data-rop-notes-list]').forEach((list) => {
            const group = notesGroup(list.dataset.ropNotesList || 'overhaul');
            const allItems = recordsFor('notes', group);
            const items = allItems.slice(0, 3);
            const card = list.closest('.rop-notes');
            const compact = card?.classList.contains('rop-notes--compact');
            list.hidden = Boolean(compact && !items.length);
            list.innerHTML = items.map(({ text }) => `<li>${escape(text)}</li>`).join('')
                || (compact ? '' : ("<li class=\"rop-list-empty\">" + t("Belum ada catatan.") + "</li>"));
            const countEl = card?.querySelector('[data-rop-notes-count]');
            const totalEl = card?.querySelector('[data-rop-notes-total]');
            if (countEl) countEl.textContent = t('Menampilkan :count dari :total catatan', { count: items.length, total: allItems.length });
            if (totalEl) totalEl.textContent = String(allItems.length);
        });

        const seenPlants = new Set();
        const plants = [
            ...(stored.areas ?? []).map(([plant]) => plant),
            ...(stored.programs ?? []).map(({ plant }) => plant),
            ...(stored.plantOptions ?? []),
        ].filter((plant) => {
            const key = normalizeKey(plant);
            if (!key || seenPlants.has(key)) return false;
            seenPlants.add(key);
            return true;
        });
        const matchedPlant = plants.find((plant) => normalizeKey(plant) === normalizeKey(programPlant));
        programPlant = matchedPlant ?? plants[0] ?? '';
        const areas = programAreas();
        if (programArea && !areas.some((area) => normalizeKey(area) === normalizeKey(programArea))) programArea = '';
        find('[data-rop-program-plant]').innerHTML = plants.length ? options(plants, programPlant) : ("<option value=\"\">" + t("Belum ada pabrik") + "</option>");
        find('[data-rop-program-plant]').disabled = !plants.length;
        find('[data-rop-program-areas]').innerHTML = `<span>Area</span>${areas.map((area) =>
            `<button type="button" data-rop-program-area="${escape(area)}" aria-pressed="${normalizeKey(area) === normalizeKey(programArea)}">${escape(area)}</button>`).join('')}`;
        const activeYear = tabs.overhaul.year;
        const programs = !programPlant ? [] : (programArea ? [programArea] : areas).flatMap((area) =>
            recordsFor('programs', programGroup(programPlant, area))
                .filter((program) => !program.year || Number(program.year) === activeYear));
        find('[data-rop-program-list]').innerHTML = programs.map(({ text }) =>
            `<li>${escape(text)}</li>`).join('') || `<li class="rop-list-empty">Belum ada program kerja tahun ${activeYear} di area ini.</li>`;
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
    const deleteButton = (action, id, text = t("Hapus")) => `<button type="button" class="rop-btn rop-btn--icon rop-btn--delete" ${action}="${escape(id)}" aria-label="${text}">${icon('trash3')}</button>`;
    const input = (field, value, label, type = 'text') => `<input type="${type}" ${type === 'text' ? 'maxlength="160"' : 'min="1900-01-01" max="2199-12-31"'}
        data-rop-field="${field}" value="${escape(value)}" aria-label="${label}"${type === 'text' ? ` placeholder="${label}"` : ''}>`;
    const lockedDateInput = (value, label) => `<input type="date" min="1900-01-01" max="2199-12-31"
        data-rop-field="end" value="${escape(value)}" aria-label="${label}"
        title="Terisi dan terkunci otomatis dari Tanggal Mulai dan Hari" readonly tabindex="-1">`;
    const daysInput = (value, allowDecimal = false, label = t("Jumlah hari rencana")) => `<input type="number" min="1" max="3660"
        step="${allowDecimal ? '0.01' : '1'}" inputmode="${allowDecimal ? 'decimal' : 'numeric'}"
        data-rop-field="days" value="${escape(value)}" aria-label="${label}" placeholder="Hari" class="rop-days-input">`;
    const parsePlanDays = (value, allowDecimal = false) => {
        const raw = String(value ?? '').trim();
        if (!raw) return null;
        const parsed = Number(raw);
        if (!Number.isFinite(parsed) || parsed < 1 || parsed > 3660) return null;
        if (!allowDecimal && !Number.isInteger(parsed)) return null;
        return allowDecimal ? Math.round(parsed * 100) / 100 : parsed;
    };
    const computePlanEnd = (start, daysValue, allowDecimal = false) => {
        if (!start) return '';
        const days = parsePlanDays(daysValue, allowDecimal);
        return days === null ? '' : shiftDays(start, Math.ceil(days) - 1);
    };
    const select = (name, title, contents) => `<label>${title}<select data-rop-editor-filter="${name}">${contents}</select></label>`;
    const badge = (value, className = '') => `<span class="rop-day-badge ${className}">${value === null ? '—' : numbers.format(value)}</span>`;

    function openEditor(mode, target = null) {
        const { year, revision } = view();
        const calendar = active === 'kalender';
        const first = calendar ? firstCalendarYear() : year;
        const area = target ?? (calendar ? calendarRows(first)[0] : null);
        populateDatalists();
        editor = {
            kind: calendar ? 'overhaul' : active,
            calendar, mode, year, revision, first,
            plant: area?.plant ?? (calendar ? ((stored.plantOptions ?? [])[0] ?? '') : undefined),
            area: area?.area ?? (calendar ? ((stored.areaOptions ?? programAreas())[0] ?? '') : undefined),
            target, changes: new Map(), edit: null, extraYears: 0,
        };
        find('[data-rop-dialog-title]').textContent = mode === 'plan'
            ? t("Buat Jadwal Baru") : calendar || active !== 'overhaul' ? 'Update Gantt Chart' : t("Update Jadwal");
        find('[data-rop-dialog-description]').textContent = mode === 'plan'
            ? calendar ? t("Susun jadwal rencana overhaul per tahun.") : active === 'overhaul'
                ? t("Kelola rencana overhaul per pabrik dan area.") : `Susun jadwal rencana pengadaan ${active}.`
            : calendar ? t("Catat tanggal pelaksanaan sebenarnya per tahun.")
                : active === 'overhaul' ? t("Perbarui jadwal aktual overhaul per pabrik dan area.")
                    : t("Catat tanggal pelaksanaan sebenarnya. Deviasi dihitung otomatis.");
        editorMessage.textContent = '';
        if (target) beginEdit(String(target.year), false);
        renderEditor();
        scheduleDialog.showModal();
        if (target) find('[data-rop-field="start"]', editorTable)?.focus();
    }

    // Revisi yang disunting: Kalender memakai pilihan revisi (Terbaru atau nomor tertentu), tab lain sesuai pilihan.
    const editorRevision = (year) => editor.calendar ? calendarRevision(year, editor.revision) : editor.revision;
    const draftRows = (year = editor.year) => editor.changes.get(year) ?? scheduleRows(editor.kind, year, editorRevision(year));
    const matchingArea = (rows) => rows.find((row) => normalizeKey(row.plant) === normalizeKey(editor.plant) && normalizeKey(row.area) === normalizeKey(editor.area));
    const editorGroup = () => editor.calendar ? plantsWithAreas(calendarRows(editor.first, editor.revision)) : null;
    // Alasan penyimpanan diblokir di sisi klien (server tetap memeriksa ulang). String kosong = boleh simpan.
    const editorLockReason = () => {
        if (editor.calendar) {
            if (editor.mode === 'actual' && !editorGroup().size) return t("Buat rencana jadwal overhaul terlebih dahulu melalui Buat Jadwal.");
            if (editor.revision !== 'latest') {
                for (const year of editor.changes.keys()) {
                    const latest = latestRevision('overhaul', year);
                    if (latest !== null && editor.revision < latest) {
                        return `Tahun ${year} revisi ${editor.revision} terkunci karena sudah ada revisi ${latest}. Pilih Revisi Terbaru atau revisi ${latest}.`;
                    }
                }
            }
            return editor.plant?.trim() && editor.area?.trim() ? '' : t("Isi pabrik dan area untuk disunting.");
        }
        const latest = latestRevision(editor.kind, editor.year);
        if (latest !== null && editor.revision < latest) {
            return `Revisi ${editor.revision} terkunci karena sudah ada revisi ${latest}. Pilih revisi terbaru untuk mengubah.`;
        }
        const next = latest === null ? 0 : latest + 1;
        if (editor.revision > next) return `Nomor revisi berikutnya untuk tahun ${editor.year} adalah ${next}.`;
        if (editor.mode === 'actual' && latest === null) return t("Buat rencana jadwal tahun ini terlebih dahulu melalui Buat Jadwal.");
        return '';
    };

    function renderEditorFilters() {
        if (editor.calendar) {
            const group = editorGroup();
            if (!group.size && editor.mode === 'actual') {
                editorFilters.innerHTML = icon('calendar4-week') + '<span>Belum ada jadwal rencana overhaul. Buat rencana terlebih dahulu melalui Buat Jadwal.</span>';
                editorFilters.classList.add('is-calendar');
                return;
            }
            const plantAreaFields = group.size
                ? select('plant', 'Pabrik', options([...group.keys()], editor.plant))
                    + select('area', 'Area', options([...(group.get(editor.plant)?.keys() ?? [])], editor.area))
                : `<label>${t("Pabrik")}<input type="text" maxlength="160" list="rop-plant-options" value="${escape(editor.plant ?? '')}" data-rop-calendar-input="plant" placeholder="Nama pabrik"></label>
                   <label>Area<input type="text" maxlength="160" list="rop-area-options" value="${escape(editor.area ?? '')}" data-rop-calendar-input="area" placeholder="Nama area"></label>`;
            const calRevs = calendarRevisions(editor.first);
            const maxRev = calRevs.at(-1) ?? 0;
            const planRevs = [...new Set([...calRevs, maxRev + 1])].sort((a, b) => a - b);
            const revisionField = editor.mode === 'plan'
                ? select('revision', t("Revisi"), `<option value="latest"${editor.revision === 'latest' ? ' selected' : ''}>Terbaru</option>` + options(planRevs, editor.revision))
                : `<label>${t("Revisi")}<span class="rop-readonly-wrap"><input value="${editor.revision === 'latest' ? 'Terbaru' : escape(editor.revision)}" readonly>${icon('lock')}</span></label>`;
            editorFilters.innerHTML = icon('calendar4-week')
                + plantAreaFields
                + `<label>P/A<span class="rop-readonly-wrap"><input value="${editor.mode === 'plan' ? 'Plan (P)' : 'Actual (A)'}" readonly>${icon('lock')}</span></label>`
                + revisionField
                + (editor.extraYears < calendarYears
                    ? `<button type="button" class="rop-btn rop-btn--outline" data-rop-calendar-add-year>${icon('plus-lg')} Tambah tahun</button>`
                    : '');
            editorFilters.classList.add('is-calendar');
            return;
        }

        const overhaul = editor.kind === 'overhaul';
        const latestRev = latestRevision(editor.kind, editor.year);
        const maxStepRev = editor.mode === 'plan' ? (latestRev === null ? 0 : latestRev + 1) : (latestRev ?? 0);
        const revision = overhaul
            ? `<label>${t("Revisi")}<span class="rop-stepper">
                <input type="number" min="0" max="99" step="1" value="${editor.revision}" data-rop-editor-filter="revision">
                <button type="button" class="rop-stepper-btn" data-rop-revision-step="-1" aria-label="Kurangi nomor revisi"${editor.revision <= 0 ? ' disabled' : ''}>−</button>
                <button type="button" class="rop-stepper-btn" data-rop-revision-step="1" aria-label="Tambah nomor revisi"${editor.revision >= maxStepRev ? ' disabled' : ''}>+</button>
               </span></label>`
            : editor.mode === 'plan'
                ? `<label>${t("Revisi")}<input type="number" min="0" max="99" step="1" value="${editor.revision}" data-rop-editor-filter="revision"></label>`
                : select('revision', t("Revisi"), options(revisions(editor.kind, editor.year, editor.revision), editor.revision));
        editorFilters.innerHTML = icon('calendar4-week') + select('year', t("Tahun"), options(availableYears, editor.year)) + revision;
        const next = latestRevision(editor.kind, editor.year) === null ? 0 : latestRevision(editor.kind, editor.year) + 1;
        const previousYearRevision = latestRevision(editor.kind, editor.year - 1);
        // PPT: "Memakai data/jadwal tahun sebelumnya sebagai referensi bila perlu".
        if (editor.mode === 'plan' && editor.revision === next && previousYearRevision !== null) {
            editorFilters.insertAdjacentHTML('beforeend', `<button type="button" class="rop-btn rop-btn--outline" data-rop-copy-year>
                ${icon('copy')} ${t('Salin dari :year', { year: editor.year - 1 })}</button>`);
        }
        editorFilters.classList.remove('is-calendar');
        if (overhaul) editorFilters.insertAdjacentHTML('beforeend', '<span data-rop-overhaul-total></span>');
    }

    function editActions(id, editing) {
        if (editing) return `<button type="button" class="rop-btn rop-btn--teal" data-rop-row-save>${t("Simpan")}</button>
            <button type="button" class="rop-btn rop-btn--icon" data-rop-row-cancel aria-label="Batal edit baris">${icon('x-lg')}</button>`;
        return editButton('data-rop-row-edit', id, t("Edit baris")) + deleteButton('data-rop-row-delete', id, t("Hapus baris"));
    }

    function dateFields(edit, lockEnd = false) {
        const endInput = lockEnd
            ? lockedDateInput(edit.end, t("Tanggal selesai rencana (otomatis)"))
            : input('end', edit.end, t("Tanggal selesai"), 'date');
        return `<div class="rop-date-fields">${input('start', edit.start, t("Tanggal mulai"), 'date')}<span>–</span>${endInput}</div>`;
    }

    function renderCalendarEditor() {
        const plan = editor.mode === 'plan';
        const rows = Array.from({ length: calendarYears + editor.extraYears }, (_, index) => editor.first + index).map((year) => {
            const editing = editor.edit?.id === String(year);
            const period = matchingArea(draftRows(year))?.[editor.mode] ?? range();
            const display = (value, label, field) => `<button type="button" class="rop-btn rop-date-button" data-rop-row-edit="${year}" data-rop-date-focus="${field}"
                aria-label="${label} ${year}${value ? ': ' + formattedDate(value) : ''}">
                ${value ? formattedDate(value) : '<span class="rop-muted">Pilih tanggal</span>'} ${icon('calendar3')}</button>`;
            const endCell = plan
                ? (editing
                    ? lockedDateInput(editor.edit.end, `Tanggal selesai rencana ${year} (otomatis)`)
                    : `<span class="rop-locked-cell">${icon('lock-fill')} ${period.end ? escape(formattedDate(period.end)) : 'Otomatis'}</span>`)
                : (editing ? input('end', editor.edit.end, t("Tanggal selesai"), 'date') : display(period.end, t("Tanggal selesai"), 'end'));
            const daysCell = plan
                ? (editing
                    ? daysInput(editor.edit.days, true, `Jumlah hari rencana ${year}`)
                    : `<button type="button" class="rop-btn rop-date-button" data-rop-row-edit="${year}" data-rop-date-focus="days"
                        aria-label="Jumlah hari rencana ${year}">${badge(duration(period))} ${icon('pencil')}</button>`)
                : `${badge(duration(period))} <small>otomatis</small>`;
            return `<tr${editing ? ' class="is-editing"' : ''}><th scope="row">${year}</th>
                <td>${editing ? input('start', editor.edit.start, t("Tanggal mulai"), 'date') : display(period.start, t("Tanggal mulai"), 'start')}</td>
                <td>${endCell}</td>
                <td data-rop-row-days>${daysCell}</td>
                <td class="rop-row-actions">${editActions(year, editing)}</td></tr>`;
        });
        editorTable.innerHTML = `<table class="rop-editor-table rop-editor-table--calendar"><thead>
            <tr><th scope="col">${t("Tahun")}</th><th scope="col">Mulai</th><th scope="col">${plan ? 'Selesai (Terkunci)' : 'Selesai'}</th><th scope="col">${t("Hari")}</th><th scope="col">${t("Aksi")}</th></tr>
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
            totalDisplay.innerHTML = `<span>${draft.length} baris · Total ${numbers.format(total)} hari</span>${add(t("Tambah Data"))}`;
        }
        summary.hidden = overhaul;
        summary.innerHTML = overhaul ? '' : `<span>${draft.length} kegiatan</span>${plan ? add(t("Tambahkan")) : ''}`;

        const identityHeader = overhaul ? ("<th scope=\"col\">" + t("Pabrik") + "</th><th scope=\"col\">Area</th>") : ("<th scope=\"col\">" + t("Deskripsi") + "</th>");
        const lockedHeader = !overhaul && !plan ? ("<th scope=\"col\">Rencana (Terkunci)</th><th scope=\"col\">" + t("Hari") + "</th>") : '';
        const dateHeader = plan ? t("Rencana (Mulai – Selesai Terkunci)") : overhaul ? 'Aktual (Mulai – Selesai)' : 'Realisasi (Mulai – Selesai)';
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
                    ? `<div class="rop-description-fields">${input('name', edit.row.name, t("Deskripsi"))}${input('pic', edit.row.pic, 'PIC')}`
                        + '</div>' : escape(row.name)}</th>`;
            const locked = lockedHeader ? `<td class="rop-locked">${escape(formattedRange(row.plan))}</td><td>${badge(planned)}</td>` : '';
            const deviationCell = deviationHeader ? `<td>${deviation === null ? '—'
                : `<span class="rop-deviation ${deviation > 0 ? 'is-late' : ''}">${deviation > 0 ? '+' : ''}${deviation} hari</span>`}</td>` : '';
            const shownDates = dates.start || dates.days !== null ? escape(formattedRange(dates)) : ("<span class=\"rop-muted\">" + t("Belum dimulai") + "</span>");
            return `<tr${edit ? ' class="is-editing"' : ''}><td>${index + 1}</td>${identity}${locked}
                <td>${edit ? dateFields(edit, plan) : overhaul ? `<button type="button" class="rop-btn rop-date-button" data-rop-row-edit="${escape(row.id)}" data-rop-date-focus="start">${shownDates} ${icon('calendar3')}</button>` : shownDates}</td>
                <td data-rop-row-days>${edit && plan ? daysInput(edit.days, false) : (days === null && dates.start ? '<span class="rop-running">Berjalan</span>' : badge(days))}</td>
                ${deviationCell}<td class="rop-row-actions">${editActions(row.id, edit)}</td></tr>`;
        }).join('');
        const columns = overhaul ? 6 : plan ? 5 : 8;
        editorTable.innerHTML = `<table class="rop-editor-table ${overhaul ? 'rop-editor-table--overhaul' : 'rop-editor-table--procurement'}">
            <thead><tr><th scope="col">No.</th>${identityHeader}${lockedHeader}<th scope="col">${dateHeader}</th><th scope="col">${t("Hari")}</th>
                ${deviationHeader}<th scope="col">${t("Aksi")}</th></tr></thead>
            <tbody>${body || emptyRow(columns, plan || overhaul ? t("Gunakan tombol tambah untuk membuat baris jadwal.") : t("Buat rencana jadwal untuk tahun dan revisi ini terlebih dahulu."))}</tbody></table>`;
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
        info.innerHTML = `<span>${icon('info-lg')}</span><div><strong>${t("Informasi")}</strong><p>${
            editor.mode === 'plan'
                ? (editor.calendar
                    ? t("Isi jumlah hari rencana (dan tanggal mulai bila sudah ditentukan). Tanggal selesai terisi serta terkunci otomatis.")
                    : t("Isi jumlah hari dan tanggal mulai rencana. Tanggal selesai terisi serta terkunci otomatis."))
                : t("Isi tanggal pelaksanaan di lapangan. Jumlah hari dihitung otomatis dari tanggal aktual.")
        }</p></div>`;
        find('[data-rop-reset]').hidden = !editor.calendar && editor.kind !== 'overhaul';
        const procurement = !editor.calendar && editor.kind !== 'overhaul';
        const save = find('[data-rop-save]');
        const lockReason = editorLockReason();
        save.textContent = procurement && editor.mode === 'plan' ? t("Simpan Jadwal") : t("Simpan");
        save.disabled = lockReason !== '' || busy;
        find('[data-rop-editor-hint]').textContent = lockReason
            || (!procurement ? '' : editor.mode === 'plan'
                ? `Jadwal akan disimpan sebagai rencana revisi ${editor.revision}. Isi Hari dan Tanggal Mulai; Tanggal Selesai terisi otomatis.`
                : t("Ubah tanggal rencana melalui Buat Jadwal."));
        updateEditingDays();
    }

    function updateEditingDays() {
        if (!editor.edit) return;
        if (editor.mode === 'plan') {
            editor.edit.end = computePlanEnd(editor.edit.start, editor.edit.days, editor.calendar);
            const endField = find('[data-rop-field="end"]', editorTable);
            if (endField) endField.value = editor.edit.end;
            return;
        }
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
        const current = entry[editor.mode];
        const currentDays = duration(current);
        editor.edit = {
            id,
            row: entry,
            start: current.start,
            end: current.end,
            days: currentDays !== null && currentDays > 0 ? String(currentDays) : '',
        };
        if (render) rerenderEdit(true);
        return true;
    }

    function addRow() {
        if (editor.edit && !applyEdit()) return;
        const row = { id: newId(), name: '', pic: '', plant: '', area: '', plan: range(), actual: range() };
        editor.edit = { id: row.id, row, start: '', end: '', days: '', isNew: true };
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
        const invalidDate = all('input[type="date"]:not([readonly])', editorTable).find((field) => !field.validity.valid);
        if (invalidDate) return label(t("Periksa tanggal yang dimasukkan."), invalidDate.dataset.ropField);
        if (!calendar && kind === 'overhaul' && (!row.plant.trim() || !row.area.trim())) {
            return label(t("Isi nama pabrik dan area."), !row.plant.trim() ? 'plant' : 'area');
        }
        if (!calendar && kind !== 'overhaul' && !row.name.trim()) return label(t("Isi deskripsi kegiatan."), 'name');

        let nextPeriod;
        if (mode === 'plan') {
            const rawDays = String(editor.edit.days ?? '').trim();
            const planDays = parsePlanDays(rawDays, calendar);
            if (calendar && !start && !rawDays) {
                nextPeriod = range();
            } else {
                if (planDays === null) {
                    return label(
                        calendar ? t("Isi jumlah hari rencana minimal 1 hari.") : t("Isi jumlah hari rencana (bilangan bulat minimal 1 hari)."),
                        'days'
                    );
                }
                if (!calendar && !start) return label(t("Isi tanggal mulai rencana."), 'start');
                if (start && (calendar || kind === 'overhaul') && yearOf(start) !== year) {
                    return label(`Tanggal mulai harus berada pada tahun ${year}.`, 'start');
                }
                if (start) {
                    const computedEnd = computePlanEnd(start, planDays, calendar);
                    if (yearOf(computedEnd) > 2199) return label(t("Tanggal selesai melewati batas tahun 2199."), 'days');
                    nextPeriod = range(start, computedEnd);
                } else {
                    nextPeriod = range('', '', planDays);
                }
            }
        } else {
            const previous = row.actual;
            if ((!start && end) || (start && end && end < start)) {
                return label(t("Tanggal mulai harus diisi dan tidak boleh melewati tanggal selesai."), 'start');
            }
            if (isNew && !start) return label(t("Isi tanggal mulai aktual."), 'start');
            if (start && (calendar || kind === 'overhaul') && yearOf(start) !== year) {
                return label(`Tanggal mulai harus berada pada tahun ${year}.`, 'start');
            }
            nextPeriod = !start && !end && previous.days !== null && !previous.start ? previous : range(start, end);
        }

        const rows = draftRows(year);
        if (!calendar && kind === 'overhaul') {
            const normalize = (text) => text.trim().toLocaleLowerCase('id');
            const duplicate = rows.find((other) => other.id !== row.id && normalize(other.plant) === normalize(row.plant) && normalize(other.area) === normalize(row.area));
            if (duplicate) return label(t("Pabrik dan area ini sudah ada pada jadwal."), 'area');
            const known = [...editorPlants(year).entries()].find(([plant]) => normalize(plant) === normalize(row.plant));
            row.plant = known?.[0] ?? row.plant.trim();
            const areaName = [...(known?.[1].keys() ?? [])].find((area) => normalize(area) === normalize(row.area));
            row.area = areaName ?? row.area.trim();
        }
        if (!calendar && kind !== 'overhaul') {
            row.name = row.name.trim();
            row.pic = row.pic.trim();
        }
        row[mode] = nextPeriod;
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
        const matching = calendarRows(year).concat(draftRows(year));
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
            editorMessage.textContent = t("Baris ini belum memiliki tanggal.");
            return;
        }
        if (kind !== 'overhaul' && mode === 'plan') {
            if (row.actual.start) {
                rerenderEdit();
                editorMessage.textContent = t("Hapus tanggal realisasi kegiatan ini sebelum menghapus rencananya.");
                return;
            }
            editor.changes.set(year, rows.filter((item) => item.id !== row.id));
        } else {
            const updated = { ...row, [mode]: range() };
            const hasDates = updated.plan.start || updated.actual.start || updated.plan.days !== null || updated.actual.days !== null;
            editor.changes.set(year, hasDates ? rows.map((item) => item.id === row.id ? updated : item) : rows.filter((item) => item.id !== row.id));
        }
        editorMessage.textContent = t("Baris diubah. Simpan untuk menerapkan perubahan.");
        rerenderEdit();
    }

    function switchEditorFilter(control) {
        const name = control.dataset.ropEditorFilter;
        const value = name === 'revision' && editor.calendar && control.value === 'latest'
            ? 'latest'
            : ['year', 'revision'].includes(name) ? Number(control.value) : control.value;
        if (!control.checkValidity() || control.value === '') {
            renderEditorFilters();
            editorMessage.textContent = t("Masukkan nomor revisi antara 0 dan 99.");
            return;
        }
        if (value === editor[name]) return;
        if ((editor.edit || editor.changes.size) && !window.confirm(t("Buang perubahan yang belum disimpan?"))) {
            renderEditorFilters();
            return;
        }
        editor.changes.clear();
        editor.edit = null;
        editor[name] = typeof value === 'string' ? value.trim() : value;
        if (name === 'plant' && editorGroup()?.get(value)) editor.area = editorGroup().get(value).keys().next().value;
        if (name === 'year') editor.revision = latestRevision(editor.kind, value) ?? 0;
        editorMessage.textContent = '';
        prefillNewRevision();
        renderEditor();
        find(`[data-rop-editor-filter="${name}"]`, editorFilters)?.focus();
    }

    // Revisi baru otomatis menyalin isi revisi terbaru sebagai titik awal.
    // Salin jadwal tahun sebelumnya (revisi terbaru) dengan tanggal rencana digeser satu tahun.
    function shiftYear(value, delta) {
        if (!value) return '';
        const [year, month, dayOfMonth] = value.split('-').map(Number);
        const lastDay = new Date(Date.UTC(year + delta, month, 0)).getUTCDate();
        return date(year + delta, month - 1, Math.min(dayOfMonth, lastDay));
    }

    function copyPreviousYear() {
        const source = editor.year - 1;
        const latest = latestRevision(editor.kind, source);
        if (latest === null) return;
        if ((editor.edit || editor.changes.size) && !window.confirm(t("Ganti isi modal dengan jadwal tahun sebelumnya?"))) return;
        editor.edit = null;
        editor.changes.set(editor.year, scheduleRows(editor.kind, source, latest).map((row) => {
            const shiftedStart = shiftYear(row.plan.start, 1);
            const plannedDays = duration(row.plan);
            return {
                ...clone(row),
                id: newId(),
                plan: row.plan.start
                    ? range(shiftedStart, plannedDays ? shiftDays(shiftedStart, Math.ceil(plannedDays) - 1) : shiftYear(row.plan.end, 1))
                    : range('', '', row.plan.days),
                actual: range(),
            };
        }));
        editorMessage.textContent = t('Jadwal disalin dari tahun :year (revisi :revision); tanggal rencana digeser 1 tahun. Periksa lalu simpan.', { year: source, revision: latest });
        rerenderEdit();
    }

    function prefillNewRevision() {
        if (editor.calendar || editor.mode !== 'plan') return;
        const latest = latestRevision(editor.kind, editor.year);
        if (latest === null || editor.revision !== latest + 1) return;
        editor.changes.set(editor.year, clone(scheduleRows(editor.kind, editor.year, latest)));
        editorMessage.textContent = t('Revisi :revision disalin dari revisi :source. Ubah seperlunya lalu simpan.', { revision: editor.revision, source: latest });
    }

    const serializePeriod = ({ start, end, days } = {}, withComputedDays = false) => ({
        start: start || null,
        end: end || null,
        days: withComputedDays && start && end ? duration({ start, end, days }) : (days ?? null),
    });

    async function saveSchedule() {
        if (busy || !applyEdit()) return;
        if (editorLockReason()) {
            rerenderEdit();
            return;
        }
        if (!editor.changes.size) {
            scheduleDialog.close();
            return;
        }

        const payload = {
            kind: editor.kind,
            mode: editor.mode,
            changes: [...editor.changes].map(([year, rows]) => {
                const revision = editorRevision(year);
                return {
                    year,
                    revision,
                    lock_version: lockFor(editor.kind, year, revision),
                    rows: rows.map(({ id, plant, area, name, pic, plan, actual }) => ({
                        id: id == null ? null : String(id),
                        plant: plant ?? null,
                        area: area ?? null,
                        name: name ?? null,
                        pic: pic ?? null,
                        plan: serializePeriod(plan, editor.mode === 'plan'),
                        actual: serializePeriod(actual),
                    })),
                };
            }),
        };

        busy = true;
        const save = find('[data-rop-save]');
        save.disabled = true;
        editorMessage.textContent = 'Menyimpan…';
        const result = await api('POST', '/schedules', payload);
        busy = false;

        if (!result.ok) {
            if (result.status === 409) await loadState();
            rerenderEdit();
            editorMessage.textContent = result.message;
            return;
        }

        applyState(result.body?.data);
        if (!editor.calendar && view().year !== editor.year) view().shift = 0;
        if (!editor.calendar) {
            view().year = editor.year;
            view().revision = editor.revision;
        } else if (editor.revision !== 'latest') {
            view().revision = editor.revision;
        }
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
        announce(result.body?.message || t("Jadwal tersimpan."));
    }

    const recordForm = find('[data-rop-record-form]');
    const recordText = recordForm.elements.namedItem('record');
    const recordDate = recordForm.elements.namedItem('date');
    const recordSearch = find('[data-rop-record-search]');
    const recordStatus = find('[data-rop-record-status]');
    const recordMessage = find('[data-rop-record-message]');
    const programFields = find('[data-rop-program-fields]');
    const programYear = recordForm.elements.namedItem('program_year');
    const programPlantInput = recordForm.elements.namedItem('program_plant');
    const programAreaInput = recordForm.elements.namedItem('program_area');
    const programItems = find('[data-rop-program-items]');
    const statusLabels = { menunggu: 'Menunggu', dikonfirmasi: t("Dikonfirmasi") };
    const contextLabels = { overhaul: 'Overhaul', barang: t("Barang"), jasa: t("Jasa") };
    const maxProgramItems = 20;

    function recordGroup() {
        return records.kind === 'notes' ? notesGroup(active) : 'programs';
    }

    function recordSource() {
        return records.kind === 'notes' ? recordsFor('notes', recordGroup()) : (stored.programs ?? []);
    }

    const findRecord = (id) => recordSource().find((record) => record.id === id);

    function recordList() {
        const search = recordSearch.value.trim().toLocaleLowerCase('id');
        const status = records.kind === 'programs' ? recordStatus.value : '';
        return recordSource().filter((record) => (!status || (record.status || 'menunggu') === status)
            && [record.text, record.date, formattedDate(record.date), record.plant, record.area, record.year ? String(record.year) : '']
                .some((value) => (value || '').toLocaleLowerCase('id').includes(search)));
    }

    function recordActions(record, notes) {
        if (!canManage() || records.viewOnly) return '';
        const confirm = !notes && record.status !== 'dikonfirmasi'
            ? `<button type="button" class="rop-btn rop-btn--icon rop-btn--confirm" data-rop-record-confirm="${escape(record.id)}" aria-label="Konfirmasi program kerja" title="Konfirmasi">${icon('check2')}</button>`
            : '';
        return `<td class="rop-row-actions">${editButton('data-rop-record-edit', record.id, notes ? t("Edit catatan") : t("Edit program kerja"))}
            ${deleteButton('data-rop-record-delete', record.id, notes ? t("Hapus catatan") : t("Hapus program kerja"))}${confirm}</td>`;
    }

    function statusBadge(record) {
        const status = record.status || 'menunggu';
        const title = record.confirmedBy ? ` title="${escape('Dikonfirmasi oleh ' + record.confirmedBy)}"` : '';
        return `<span class="rop-status-badge is-${escape(status)}"${title}>${escape(statusLabels[status] ?? status)}</span>`;
    }

    function renderRecords() {
        const list = recordList();
        const notes = records.kind === 'notes';
        const manage = canManage() && !records.viewOnly;
        const pageSize = 6;
        const pageCount = Math.max(1, Math.ceil(list.length / pageSize));
        records.page = Math.max(1, Math.min(records.page, pageCount));
        const offset = (records.page - 1) * pageSize;
        const visible = list.slice(offset, offset + pageSize);
        const rows = visible.map((record, index) => notes
            ? `<tr><td>${offset + index + 1}</td><td class="rop-record-when">${escape(formattedDate(record.date))}</td>
                <th scope="row" class="rop-description">${escape(record.text)}</th>${recordActions(record, true)}</tr>`
            : `<tr><td>${offset + index + 1}</td><td>${escape(record.plant)}</td><td>${escape(record.area)}</td>
                <th scope="row" class="rop-description">${escape(record.text)}${record.year ? `<small class="rop-record-year">Tahun ${escape(record.year)}</small>` : ''}</th>
                <td>${statusBadge(record)}</td>${recordActions(record, false)}</tr>`).join('');
        const head = notes
            ? ("<th scope=\"col\">No</th><th scope=\"col\">" + t("Tanggal") + "</th><th scope=\"col\">" + t("Informasi/Catatan") + "</th>")
            : ("<th scope=\"col\">No</th><th scope=\"col\">" + t("Pabrik") + "</th><th scope=\"col\">Area</th><th scope=\"col\">" + t("Program Kerja") + "</th><th scope=\"col\">Status</th>");
        const columns = (notes ? 3 : 5) + (manage ? 1 : 0);
        const filtered = recordSearch.value.trim() || (!notes && recordStatus.value);
        find('[data-rop-record-table]').innerHTML = `<table class="rop-editor-table rop-record-table${notes ? '' : ' rop-record-table--programs'}">
            <thead><tr>${head}${manage ? ("<th scope=\"col\">" + t("Aksi") + "</th>") : ''}</tr></thead>
            <tbody>${rows || emptyRow(columns, filtered ? t("Tidak ada hasil pencarian.") : t("Belum ada data."))}</tbody></table>`;
        find('[data-rop-record-summary]').textContent = pageSummary(list.length, offset, visible.length, notes ? 'catatan' : 'program kerja');
        find('[data-rop-record-pages]').innerHTML = pagination(records.page, pageCount, 'data-rop-record-page', true);
    }

    function recordNotice(message) {
        recordMessage.textContent = message;
        recordMessage.hidden = !message;
    }

    const programItemValues = () => all('[data-rop-program-item]', programItems).map((field) => field.value);

    function renderProgramItems(values, focusLast = false) {
        const editing = records.edit !== null;
        programItems.innerHTML = values.map((value, index) => `<li><span class="rop-program-item-no">${index + 1}</span>
            <input type="text" maxlength="500" value="${escape(value)}" aria-label="Pekerjaan ${index + 1}" placeholder="Pekerjaan mayor" data-rop-program-item>
            ${values.length > 1 ? `<button type="button" class="rop-btn rop-btn--icon rop-btn--delete" data-rop-program-item-remove="${index}" aria-label="Hapus baris ${index + 1}">${icon('x-lg')}</button>` : ''}</li>`).join('');
        find('[data-rop-program-count]').textContent = `${values.length} pekerjaan`;
        find('[data-rop-program-item-add]').hidden = editing || values.length >= maxProgramItems;
        if (focusLast) all('[data-rop-program-item]', programItems).at(-1)?.focus();
    }

    function resetRecord(record = null) {
        records.edit = record?.id ?? null;
        recordNotice('');

        if (records.kind === 'notes') {
            recordText.value = record?.text ?? '';
            recordDate.value = record?.date ?? today();
            recordText.dispatchEvent(new Event('input'));
            return;
        }

        programYear.value = record?.year ?? tabs.overhaul.year;
        programPlantInput.value = record?.plant ?? programPlant;
        programAreaInput.value = record?.area ?? (programArea || programAreas()[0] || '');
        renderProgramItems([record?.text ?? '']);
    }

    function openRecords(kind, viewOnly = !canManage()) {
        const notes = kind === 'notes';
        const manage = canManage() && !viewOnly;
        records = { kind, page: 1, edit: null, viewOnly };
        find('[data-rop-record-title]').textContent = notes
            ? (manage ? t("Kelola Informasi / Catatan") : t("Semua Catatan Penting"))
            : (manage ? t("Kelola Program Kerja") : t("Daftar Program Kerja"));
        find('[data-rop-record-description]').textContent = notes
            ? `Daftar informasi dan catatan penting tab ${contextLabels[notesGroup(active)]}.`
            : t("Rencana kerja mayor setiap pabrik dan area.");
        find('[data-rop-record-new] span').textContent = notes ? t("Tambahkan Catatan") : t("Tambahkan Program Kerja");
        find('[data-rop-record-date-label]').hidden = !notes;
        find('[data-rop-record-text-label]').hidden = !notes;
        find('[data-rop-record-count]').hidden = !notes;
        recordDate.disabled = !notes;
        recordText.disabled = !notes;
        programFields.hidden = notes;
        [programYear, programPlantInput, programAreaInput].forEach((field) => { field.disabled = notes; });
        find('[data-rop-record-status-wrap]').hidden = notes;
        find('[data-rop-record-manage]').hidden = !(notes && viewOnly && canManage());
        recordStatus.value = '';
        // Mode Lihat Semua atau pengguna lihat-saja menampilkan daftar penuh tanpa form kiri.
        recordForm.hidden = !manage;
        find('[data-rop-record-layout]').classList.toggle('is-readonly', !manage);
        if (!notes) populateDatalists();
        recordSearch.value = '';
        recordSearch.placeholder = notes ? t("Cari informasi atau catatan...") : t("Cari program kerja, pabrik, atau area...");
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
        (records.kind === 'notes' ? recordText : programYear).focus();
    });

    function recordPayload() {
        const editing = records.edit;
        if (records.kind === 'notes') {
            const text = recordText.value.trim();
            if (!recordDate.value) return { error: t("Isi tanggal catatan."), field: recordDate };
            if (!text) return { error: t("Isi catatan sebelum menyimpan."), field: recordText };
            return { payload: { note_date: recordDate.value, body: text, ...(editing ? {} : { context: recordGroup() }) } };
        }

        const year = Number(programYear.value);
        const plant = programPlantInput.value.trim();
        const area = programAreaInput.value.trim();
        const items = programItemValues().map((value) => value.trim()).filter(Boolean);
        if (!Number.isInteger(year) || year < 2000 || year > 2199) return { error: t("Isi tahun antara 2000 dan 2199."), field: programYear };
        if (!plant) return { error: t("Isi nama pabrik."), field: programPlantInput };
        if (!area) return { error: t("Isi nama area."), field: programAreaInput };
        if (!items.length) return { error: t("Isi minimal satu pekerjaan."), field: find('[data-rop-program-item]', programItems) };
        return { payload: editing ? { year, plant, area, description: items[0] } : { year, plant, area, descriptions: items } };
    }

    recordForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy || !canManage()) return;
        const { payload, error, field } = recordPayload();
        if (error) {
            recordNotice(error);
            field?.focus();
            return;
        }

        const notes = records.kind === 'notes';
        const editing = records.edit;
        const resource = notes ? '/notes' : '/programs';
        busy = true;
        const submit = recordForm.querySelector('[type="submit"]');
        submit.disabled = true;
        recordNotice('Menyimpan…');
        const result = await api(editing ? 'PUT' : 'POST', editing ? `${resource}/${encodeURIComponent(editing)}` : resource, payload);
        busy = false;
        submit.disabled = false;

        if (!result.ok) {
            if (result.status === 404) {
                await loadState();
                resetRecord();
                renderRecords();
                renderOverview();
            }
            recordNotice(result.message);
            return;
        }

        applyState(result.body?.data);
        if (!notes) {
            programPlant = payload.plant;
            if (availableYears.includes(payload.year) && tabs.overhaul.year !== payload.year) {
                tabs.overhaul.year = payload.year;
                tabs.overhaul.revision = defaultRevision('overhaul', payload.year);
                tabs.overhaul.shift = 0;
                tabs.overhaul.page = 1;
                if (active === 'overhaul') renderChart();
            }
        }
        recordSearch.value = '';
        records.page = 1;
        resetRecord();
        renderRecords();
        renderOverview();
        renderFilters();
        recordNotice(result.body?.message || t("Perubahan tersimpan."));
    });
    recordSearch.addEventListener('input', () => {
        records.page = 1;
        renderRecords();
    });

    async function deleteRecord(id) {
        if (busy || !canManage()) return;
        const notes = records.kind === 'notes';
        if (!window.confirm(notes ? t("Hapus catatan ini?") : t("Hapus program kerja ini?"))) return;

        busy = true;
        recordNotice('Menghapus…');
        const result = await api('DELETE', `${notes ? '/notes' : '/programs'}/${encodeURIComponent(id)}`);
        busy = false;

        if (!result.ok && result.status !== 404) {
            recordNotice(result.message);
            return;
        }

        // 204 tidak membawa data; muat ulang agar daftar sesuai server (juga saat data sudah dihapus pengguna lain).
        const reload = await loadState();
        if (records.edit === id) resetRecord();
        renderRecords();
        renderOverview();
        renderFilters();
        recordNotice(!reload.ok ? reload.message : result.ok ? (notes ? t("Catatan dihapus.") : t("Program kerja dihapus.")) : result.message);
        find('[data-rop-record-new]').focus();
    }

    async function confirmRecord(id) {
        if (busy || !canManage()) return;
        busy = true;
        recordNotice('Mengonfirmasi…');
        const result = await api('PATCH', `/programs/${encodeURIComponent(id)}/confirm`);
        busy = false;

        if (!result.ok) {
            if (result.status === 404) {
                await loadState();
                renderRecords();
                renderOverview();
            }
            recordNotice(result.message);
            return;
        }

        applyState(result.body?.data);
        renderRecords();
        renderOverview();
        renderFilters();
        recordNotice(result.body?.message || t("Program kerja dikonfirmasi."));
    }

    // ---------------------------------------------------------------------
    // Riwayat & perbandingan revisi (PPT: jumlah revisi, tanggal/informasi perubahan, bandingkan revisi)
    // ---------------------------------------------------------------------
    const revisionsDialog = find('[data-rop-revisions]');
    const revisionsView = { kind: 'overhaul', year: 2027, compare: null };
    const dateTimeFormat = new Intl.DateTimeFormat(dateLocale, { dateStyle: 'medium', timeStyle: 'short' });
    const formatDateTime = (value) => value ? dateTimeFormat.format(new Date(value)) : '—';
    const kindLabels = { overhaul: 'Overhaul', barang: t("Barang"), jasa: t("Jasa") };
    const diffLabels = { added: 'Ditambah', removed: 'Dihapus', changed: 'Berubah', same: 'Tetap' };

    function revisionNumbers(kind, year) {
        const prefix = `${kind}:${year}:`;
        return Object.keys(stored.schedules || {}).filter((key) => key.startsWith(prefix))
            .map((key) => Number(key.slice(prefix.length))).sort((a, b) => a - b);
    }

    function openRevisions() {
        const kind = active === 'kalender' ? 'overhaul' : active;
        const { year, revision } = view();
        const list = revisionNumbers(kind, year);
        const numericRev = typeof revision === 'number' ? revision : null;
        revisionsView.kind = kind;
        revisionsView.year = year;
        revisionsView.compare = numericRev !== null && list.includes(numericRev) && numericRev > 0
            ? numericRev : (list.length > 1 ? list.at(-1) : null);
        renderRevisions();
        revisionsDialog.showModal();
    }

    const diffKey = (kind, row) => (kind === 'overhaul' ? `${row.plant}|${row.area}` : (row.name || '')).trim().toLocaleLowerCase('id');
    const diffLabel = (kind, row) => kind === 'overhaul' ? `${row.plant} – ${row.area}` : row.name;
    const samePeriod = (a = range(), b = range()) => (a.start || '') === (b.start || '') && (a.end || '') === (b.end || '')
        && (a.days ?? null) === (b.days ?? null);

    // Baris dicocokkan per pabrik/area (Overhaul) atau deskripsi kegiatan (Barang/Jasa).
    function compareRevisions(kind, year, current) {
        const previousRows = scheduleRows(kind, year, current - 1);
        const currentRows = scheduleRows(kind, year, current);
        const before = new Map(previousRows.map((row) => [diffKey(kind, row), row]));
        const after = new Map(currentRows.map((row) => [diffKey(kind, row), row]));
        const result = currentRows.map((row) => {
            const old = before.get(diffKey(kind, row));
            if (!old) return { type: 'added', row };
            const changed = !samePeriod(old.plan, row.plan) || (kind !== 'overhaul' && (old.pic || '') !== (row.pic || ''));
            return { type: changed ? 'changed' : 'same', row, old };
        });
        previousRows.forEach((row) => {
            if (!after.has(diffKey(kind, row))) result.push({ type: 'removed', old: row });
        });
        return result;
    }

    function renderRevisions() {
        const { kind, year, compare } = revisionsView;
        const list = revisionNumbers(kind, year);
        const latest = latestRevision(kind, year);
        find('[data-rop-revisions-description]').textContent = `Jadwal ${kindLabels[kind]} tahun ${year} · ${list.length} revisi`;

        const rows = list.map((number) => {
            const info = stored.revisionInfo?.[keyFor(kind, year, number)] ?? {};
            const count = scheduleRows(kind, year, number).length;
            const status = number === latest
                ? '<span class="rop-status-badge is-dikonfirmasi">Terbaru</span>'
                : ("<span class=\"rop-status-badge is-locked\">" + t("Terkunci") + "</span>");
            const action = number > 0
                ? `<button type="button" class="rop-btn" data-rop-compare-revision="${number}" aria-pressed="${number === compare}">Bandingkan</button>`
                : '<span class="rop-muted">Jadwal awal</span>';
            return `<tr${number === compare ? ' class="is-editing"' : ''}><th scope="row">Revisi ${number}</th>
                <td>${escape(formatDateTime(info.createdAt))}<small class="rop-record-year">${escape(info.createdBy || t("Data awal sistem"))}</small></td>
                <td>${escape(formatDateTime(info.updatedAt))}<small class="rop-record-year">${escape(info.updatedBy || info.createdBy || t("Data awal sistem"))}</small></td>
                <td>${count} baris</td><td>${status}</td><td>${action}</td></tr>`;
        }).join('');
        find('[data-rop-revisions-list]').innerHTML = `<table class="rop-editor-table rop-revision-table"><thead><tr>
            <th scope="col">${t("Revisi")}</th><th scope="col">Dibuat</th><th scope="col">${t("Terakhir Diubah")}</th><th scope="col">Isi</th>
            <th scope="col">Status</th><th scope="col">${t("Aksi")}</th></tr></thead>
            <tbody>${rows || emptyRow(6, t("Belum ada jadwal untuk tahun ini."))}</tbody></table>`;

        const title = find('[data-rop-compare-title]');
        const summary = find('[data-rop-compare-summary]');
        const table = find('[data-rop-compare-table]');
        if (compare === null || compare < 1 || !list.includes(compare) || !list.includes(compare - 1)) {
            title.textContent = t("Perbandingan Revisi");
            summary.textContent = list.length > 1
                ? t("Pilih \"Bandingkan\" pada salah satu revisi untuk melihat perubahan terhadap revisi sebelumnya.")
                : t("Perbandingan tersedia setelah jadwal memiliki revisi 1 atau lebih.");
            table.innerHTML = '';
            return;
        }

        const diff = compareRevisions(kind, year, compare);
        const counts = { added: 0, changed: 0, removed: 0, same: 0 };
        diff.forEach((item) => { counts[item.type]++; });
        const days = (period) => {
            const value = duration(period ?? range());
            return value === null ? '—' : numbers.format(value);
        };
        title.textContent = `Revisi ${compare} dibanding Revisi ${compare - 1}`;
        summary.innerHTML = ['added', 'changed', 'removed', 'same']
            .map((type) => `<span class="rop-diff is-${type}">${counts[type]} ${diffLabels[type].toLowerCase()}</span>`).join('');
        const ordered = [...diff.filter((item) => item.type !== 'same'), ...diff.filter((item) => item.type === 'same')];
        table.innerHTML = `<table class="rop-editor-table rop-compare-table"><thead><tr>
            <th scope="col">${kind === 'overhaul' ? 'Pabrik – Area' : 'Kegiatan'}</th>
            <th scope="col">Rencana Revisi ${compare - 1}</th><th scope="col">${t("Hari")}</th>
            <th scope="col">Rencana Revisi ${compare}</th><th scope="col">${t("Hari")}</th><th scope="col">Perubahan</th></tr></thead>
            <tbody>${ordered.map((item) => `<tr class="rop-diff-row is-${item.type}">
                <th scope="row" class="rop-description">${escape(diffLabel(kind, item.row ?? item.old))}</th>
                <td>${item.old ? escape(formattedRange(item.old.plan)) : '—'}</td><td>${item.old ? days(item.old.plan) : '—'}</td>
                <td>${item.row ? escape(formattedRange(item.row.plan)) : '—'}</td><td>${item.row ? days(item.row.plan) : '—'}</td>
                <td><span class="rop-diff is-${item.type}">${diffLabels[item.type]}</span></td></tr>`).join('')
                || emptyRow(6, t("Tidak ada baris jadwal."))}</tbody></table>`;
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
    // Data yang sedang ditampilkan (termasuk rentang timeline) dikirim agar hasil sama persis dengan layar.
    let exportingExcel = false;

    function excelPayload() {
        const { year, revision, scale } = view();
        const calendar = active === 'kalender';
        const panel = find(`[data-rop-panel="${active}"]`);
        const period = ({ start, end, days }) => ({ start: start || null, end: end || null, days: days ?? null });
        const payload = {
            kind: active,
            year,
            revision: typeof revision === 'number' ? revision : 0,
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
        announce(t("Menyiapkan file Excel…"));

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
                    ? t("Sesi berakhir. Muat ulang halaman lalu coba lagi.")
                    : response.status === 403
                        ? t("Anda tidak memiliki akses untuk mengekspor jadwal ini.")
                        : firstError || failure.message || t("File Excel belum dapat dibuat.");
                announce(message);
                return;
            }

            download(await response.blob(), name + '.xlsx');
            announce(t("File Excel berhasil diunduh."));
        } catch {
            announce(t("File Excel belum dapat dibuat. Periksa koneksi lalu coba lagi."));
        } finally {
            exportingExcel = false;
        }
    }

    const logoUrl = root.dataset.ropLogoUrl || '';
    let cachedLogoPromise = null;
    function loadLogoImage() {
        if (!logoUrl) return Promise.resolve(null);
        if (cachedLogoPromise) return cachedLogoPromise;
        cachedLogoPromise = new Promise((resolve) => {
            const img = new Image();
            const timer = setTimeout(() => resolve(null), 3000);
            img.onload = () => { clearTimeout(timer); resolve(img); };
            img.onerror = () => { clearTimeout(timer); resolve(null); };
            img.src = logoUrl;
        });
        return cachedLogoPromise;
    }

    async function printContent(title, table, subtitle = '', legend = '') {
        document.querySelector('.rop-print')?.remove();
        const print = document.createElement('section');
        print.className = 'rop rop-print';
        const printedDate = formattedDate(today());
        print.innerHTML = `<header class="rop-print-head">
            ${logoUrl ? `<img class="rop-print-logo" src="${escape(logoUrl)}" alt="PT Semen Tonasa">` : ''}
            <div>
                <h1>${escape(title)}</h1>
                ${subtitle ? `<p class="rop-print-meta">${escape(subtitle)}</p>` : ''}
                <p class="rop-print-org">Overhaul PT Semen Tonasa</p>
            </div>
        </header>`;
        print.append(table);
        print.insertAdjacentHTML('beforeend', `<footer class="rop-print-foot">
            <span>Overhaul Management System · PT Semen Tonasa · Dicetak: ${escape(printedDate)}</span>
            ${legend ? `<span>${escape(legend)}</span>` : ''}
        </footer>`);
        document.body.append(print);
        await loadLogoImage();
        document.body.classList.add('rop-printing');
        window.addEventListener('afterprint', () => {
            print.remove();
            document.body.classList.remove('rop-printing');
        }, { once: true });
        window.print();
    }

    function printRecords() {
        const notes = records.kind === 'notes';
        const table = document.createElement('table');
        table.className = 'rop-editor-table';
        const rows = recordList().map((record, index) => notes
            ? `<tr><td>${index + 1}</td><td>${escape(formattedDate(record.date))}</td><td class="rop-description">${escape(record.text)}</td></tr>`
            : `<tr><td>${index + 1}</td><td>${escape(record.year ?? '-')}</td><td>${escape(record.plant)}</td><td>${escape(record.area)}</td>
                <td class="rop-description">${escape(record.text)}</td><td>${escape(statusLabels[record.status] ?? 'Menunggu')}</td></tr>`).join('');
        const head = notes
            ? ("<tr><th>No</th><th>" + t("Tanggal") + "</th><th>" + t("Catatan") + "</th></tr>")
            : ("<tr><th>No</th><th>" + t("Tahun") + "</th><th>" + t("Pabrik") + "</th><th>Area</th><th>" + t("Program Kerja") + "</th><th>Status</th></tr>");
        table.innerHTML = `<thead>${head}</thead><tbody>${rows || `<tr><td colspan="${notes ? 3 : 6}">${t("Belum ada data.")}</td></tr>`}</tbody>`;
        printContent(notes ? `Catatan Penting – ${contextLabels[notesGroup(active)]}` : t("Program Kerja Overhaul"), table,
            t("Rencana Overhaul & Pengadaan PT Semen Tonasa"));
    }

    function wrapCanvasLines(ctx, text, maxWidth) {
        const clean = String(text ?? '').trim().replace(/\s+/g, ' ');
        if (!clean) return [];
        const words = clean.split(' ');
        const lines = [];
        let current = '';
        words.forEach((word) => {
            const candidate = current ? `${current} ${word}` : word;
            if (ctx.measureText(candidate).width <= maxWidth) {
                current = candidate;
            } else if (current) {
                lines.push(current);
                current = word;
            } else {
                lines.push(word);
                current = '';
            }
        });
        if (current) lines.push(current);
        return lines;
    }

    function drawCanvasCell(ctx, x, y, w, h, opts = {}) {
        if (opts.bg) {
            ctx.fillStyle = opts.bg;
            ctx.fillRect(x, y, w, h);
        }
        ctx.strokeStyle = opts.border || '#cbd6e3';
        ctx.lineWidth = 0.75;
        ctx.strokeRect(x, y, w, h);
        if (opts.borderLeft) {
            ctx.strokeStyle = opts.borderLeft;
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.lineTo(x, y + h);
            ctx.stroke();
        }
        if (opts.borderTop) {
            ctx.strokeStyle = opts.borderTop;
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.lineTo(x + w, y);
            ctx.stroke();
        }
        if (!opts.text) return;
        ctx.save();
        const padX = opts.padX ?? 4;
        ctx.beginPath();
        ctx.rect(x + 1, y + 1, Math.max(1, w - 2), Math.max(1, h - 2));
        ctx.clip();
        ctx.font = opts.font || '700 10px Inter, system-ui, sans-serif';
        ctx.fillStyle = opts.color || '#102444';
        ctx.textAlign = opts.align || 'center';
        ctx.textBaseline = 'middle';
        const maxW = Math.max(4, w - padX * 2);
        const lines = opts.singleLine ? [String(opts.text)] : wrapCanvasLines(ctx, opts.text, maxW);
        const lineH = opts.lineHeight || 12;
        const maxLines = Math.max(1, Math.floor((h - 4) / lineH));
        const shown = lines.slice(0, maxLines);
        const startY = y + h / 2 - ((shown.length - 1) * lineH) / 2;
        const textX = ctx.textAlign === 'left' ? x + padX : ctx.textAlign === 'right' ? x + w - padX : x + w / 2;
        shown.forEach((line, idx) => ctx.fillText(line, textX, startY + idx * lineH, maxW));
        ctx.restore();
    }

    function drawRoundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + w - r, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + r);
        ctx.lineTo(x + w, y + h - r);
        ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
        ctx.lineTo(x + r, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
    }

    // Render Export Gambar (PNG) langsung dari data model agar tidak pernah terbongkar / terpotong scroll.
    async function downloadChartImage(title, subtitle, name) {
        await document.fonts.ready;
        const logo = await loadLogoImage();
        const calendar = active === 'kalender';
        const overhaul = active === 'overhaul';
        const state = view();
        const padX = 28;
        const headerH = 82;
        const footerH = 38;
        const topMargin = 20;
        const tableY = topMargin + headerH + 10;
        const legendText = calendar ? 'Plan = Rencana · Actual = Realisasi (Merah = Aktual > Rencana)' : 'P = Plan · A = Actual · D = Delay';
        const printedDate = formattedDate(today());

        const measureCanvas = document.createElement('canvas');
        const mctx = measureCanvas.getContext('2d');

        let width;
        let tableH;
        let drawBody;

        if (calendar) {
            const first = firstCalendarYear();
            const years = Array.from({ length: calendarYears }, (_, idx) => first + idx);
            const entries = [...plantsWithAreas(calendarRows(first, state.revision))];
            const cols = { no: 40, plant: 128, area: 210, pa: 64 };
            const fixedW = cols.no + cols.plant + cols.area + cols.pa;
            width = 1520;
            const tableW = width - padX * 2;
            const yearW = (tableW - fixedW) / calendarYears;
            const headH = 46;
            const subH = 26;
            const totalAreas = entries.reduce((sum, [, areaMap]) => sum + areaMap.size, 0);
            tableH = headH + (totalAreas ? totalAreas * subH * 2 : 64);

            drawBody = (ctx) => {
                const x0 = padX;
                const xPlant = x0 + cols.no;
                const xArea = xPlant + cols.plant;
                const xPa = xArea + cols.area;
                const xYears = xPa + cols.pa;
                const headFont = '700 10.5px Inter, system-ui, sans-serif';
                drawCanvasCell(ctx, x0, tableY, cols.no, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'NO.', font: headFont });
                drawCanvasCell(ctx, xPlant, tableY, cols.plant, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'PABRIK', font: headFont });
                drawCanvasCell(ctx, xArea, tableY, cols.area, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'AREA', font: headFont });
                drawCanvasCell(ctx, xPa, tableY, cols.pa, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'P/A', font: headFont });
                drawCanvasCell(ctx, xYears, tableY, tableW - fixedW, 22, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'TAHUN', font: headFont });
                years.forEach((yr, idx) => {
                    drawCanvasCell(ctx, xYears + idx * yearW, tableY + 22, yearW, 24, {
                        bg: yr === state.year ? '#0e8b83' : '#0c6870',
                        color: '#fff',
                        border: '#94b7c6',
                        text: String(yr),
                        font: '700 11px Inter, system-ui, sans-serif',
                    });
                });

                if (!entries.length) {
                    drawCanvasCell(ctx, x0, tableY + headH, tableW, 64, {
                        bg: '#fff', color: '#526681', text: t("Belum ada jadwal overhaul untuk rentang tahun ini."), font: '600 12px Inter, system-ui, sans-serif',
                    });
                    return;
                }

                let curY = tableY + headH;
                entries.forEach(([, areaMap], plantIdx) => {
                    const areas = [...areaMap.values()];
                    const plantH = areas.length * subH * 2;
                    drawCanvasCell(ctx, x0, curY, cols.no, plantH, {
                        bg: '#fff', color: '#102444', borderTop: '#879bb2', text: String(plantIdx + 1), font: '700 11px Inter, system-ui, sans-serif',
                    });
                    drawCanvasCell(ctx, xPlant, curY, cols.plant, plantH, {
                        bg: '#fff', color: '#102444', borderTop: '#879bb2', text: (areas[0]?.plant || '').toUpperCase(), font: '700 10.5px Inter, system-ui, sans-serif',
                    });
                    areas.forEach((row) => {
                        const areaH = subH * 2;
                        drawCanvasCell(ctx, xArea, curY, cols.area, areaH, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2', text: (row.area || '').toUpperCase(), font: '700 10px Inter, system-ui, sans-serif',
                        });
                        ['plan', 'actual'].forEach((mode, modeIdx) => {
                            const rowY = curY + modeIdx * subH;
                            const isPlan = mode === 'plan';
                            drawCanvasCell(ctx, xPa, rowY, cols.pa, subH, {
                                bg: isPlan ? '#0e8b83' : '#102444',
                                color: '#fff',
                                borderTop: modeIdx === 0 ? '#879bb2' : null,
                                text: isPlan ? 'Plan' : 'Actual',
                                font: '700 10px Inter, system-ui, sans-serif',
                            });
                            years.forEach((yr, idx) => {
                                const period = row.values[yr]?.[mode] ?? range();
                                const days = duration(period);
                                const planDays = duration(row.values[yr]?.plan ?? range());
                                const late = !isPlan && days !== null && planDays !== null && days > planDays;
                                const bg = isPlan ? (days === null && !period.start ? '#e8f3f3' : '#0e8b83') : '#fff';
                                const color = isPlan ? '#fff' : (late ? '#bf242b' : '#102444');
                                const text = days === null ? (period.start ? 'Berjalan' : '') : `${numbers.format(days)} HARI`;
                                drawCanvasCell(ctx, xYears + idx * yearW, rowY, yearW, subH, {
                                    bg, color, borderTop: modeIdx === 0 ? '#879bb2' : null, text, font: '700 10.5px Inter, system-ui, sans-serif', singleLine: true,
                                });
                            });
                        });
                        curY += areaH;
                    });
                });
            };
        } else {
            const slots = makePeriods();
            const rawRows = scheduleRows(active, state.year, state.revision);
            const grouped = overhaul ? [...plantsWithAreas(rawRows)] : null;
            const cols = overhaul
                ? { no: 38, col2: 112, col3: 184, status: 50, total: 64 }
                : { no: 34, col2: 240, col3: 102, status: 48, total: 60 };
            const fixedW = cols.no + cols.col2 + cols.col3 + cols.status + cols.total;
            const minSlotW = overhaul ? 22 : 12.5;
            width = Math.max(1580, Math.ceil(fixedW + slots.length * minSlotW + padX * 2));
            const tableW = width - padX * 2;
            const slotW = (tableW - fixedW) / slots.length;
            const hYear = 20;
            const hMonth = 20;
            const hWeek = 18;
            const headH = hYear + hMonth + hWeek;

            mctx.font = '700 9.5px Inter, system-ui, sans-serif';
            const rowHeightFor = (text, colWidth) => {
                const lines = wrapCanvasLines(mctx, (text || '').toUpperCase(), Math.max(20, colWidth - 10));
                return Math.max(60, lines.length * 12 + 12);
            };
            const groups = overhaul
                ? grouped.map(([, areaMap], idx) => {
                    const areas = [...areaMap.values()].map((row) => ({ row, height: rowHeightFor(row.area, cols.col3) }));
                    return { number: idx + 1, plant: areas[0]?.row.plant || '', areas, height: areas.reduce((s, a) => s + a.height, 0) };
                })
                : rawRows.map((row, idx) => ({ number: idx + 1, row, height: rowHeightFor(row.name, cols.col2) }));

            const bodyH = groups.length ? groups.reduce((s, g) => s + g.height, 0) : 64;
            tableH = headH + bodyH;

            const yearSpans = slots.reduce((acc, slot) => {
                const prev = acc.at(-1);
                if (prev?.key === slot.year) prev.count++;
                else acc.push({ key: slot.year, count: 1, label: String(slot.year) });
                return acc;
            }, []);
            const monthSpans = slots.reduce((acc, slot) => {
                const key = slot.begin.slice(0, 7);
                const prev = acc.at(-1);
                if (prev?.key === key) prev.count++;
                else {
                    const time = Date.parse(slot.begin);
                    acc.push({ key, count: 1, label: (overhaul ? monthName.format(time) : abbreviatedMonth.format(time)).toUpperCase() });
                }
                return acc;
            }, []);

            const statusColors = {
                plan: { fill: '#0e8b83', pillBg: '#d5efeb', pillText: '#075456' },
                actual: { fill: '#102444', pillBg: '#e0e8f3', pillText: '#102444' },
                delay: { fill: '#df3a40', pillBg: '#fbe3e2', pillText: '#a61b29' },
            };

            drawBody = (ctx) => {
                const x0 = padX;
                const x2 = x0 + cols.no;
                const x3 = x2 + cols.col2;
                const xSt = x3 + cols.col3;
                const xSlots = xSt + cols.status;
                const xTotal = xSlots + slots.length * slotW;
                const headFont = '700 10px Inter, system-ui, sans-serif';

                drawCanvasCell(ctx, x0, tableY, cols.no, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'NO.', font: headFont });
                drawCanvasCell(ctx, x2, tableY, cols.col2, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: overhaul ? 'PABRIK' : 'DESKRIPSI', font: headFont });
                drawCanvasCell(ctx, x3, tableY, cols.col3, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: overhaul ? 'AREA' : 'PIC', font: headFont });
                drawCanvasCell(ctx, xSt, tableY, cols.status, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: 'STATUS', font: headFont });
                drawCanvasCell(ctx, xTotal, tableY, cols.total, headH, { bg: '#102444', color: '#fff', border: '#3c5270', text: t("TOTAL HARI"), font: headFont, lineHeight: 13 });

                let sx = xSlots;
                yearSpans.forEach((span) => {
                    const spanW = span.count * slotW;
                    drawCanvasCell(ctx, sx, tableY, spanW, hYear, { bg: '#102444', color: '#fff', border: '#3c5270', text: span.label, font: headFont, singleLine: true });
                    sx += spanW;
                });
                sx = xSlots;
                monthSpans.forEach((span) => {
                    const spanW = span.count * slotW;
                    drawCanvasCell(ctx, sx, tableY + hYear, spanW, hMonth, { bg: '#0c6870', color: '#fff', border: '#94b7c6', text: span.label, font: '700 9.5px Inter, system-ui, sans-serif', singleLine: true });
                    sx += spanW;
                });
                slots.forEach((slot, idx) => {
                    drawCanvasCell(ctx, xSlots + idx * slotW, tableY + hYear + hMonth, slotW, hWeek, {
                        bg: '#edf2f7', color: '#102444', border: '#cbd6e3', text: slot.label,
                        font: `700 ${overhaul ? 8.5 : 7.2}px Inter, system-ui, sans-serif`, singleLine: true, padX: 1,
                    });
                });

                if (!groups.length) {
                    drawCanvasCell(ctx, x0, tableY + headH, tableW, 64, {
                        bg: '#fff', color: '#526681', text: t("Belum ada jadwal untuk tahun dan revisi ini."), font: '600 12px Inter, system-ui, sans-serif',
                    });
                    return;
                }

                const currentDate = today();
                const pendingPills = [];
                let todayLineX = null;

                const drawItemSubRows = (row, itemY, itemH, singleTotal) => {
                    const subH = itemH / 3;
                    const delay = delayOf(row);
                    timelineStatuses.forEach(([short, status], stIdx) => {
                        const rowY = itemY + stIdx * subH;
                        const dates = status === 'delay' ? delay : row[status];
                        const days = duration(dates);
                        const end = dates.end || currentDate;
                        const labelText = dates.start ? formattedRange(dates) : '';
                        const palette = statusColors[status];

                        drawCanvasCell(ctx, xSt, rowY, cols.status, subH, {
                            bg: palette.fill, color: '#fff', borderTop: stIdx === 0 ? '#879bb2' : null,
                            text: short, font: '700 9.5px Inter, system-ui, sans-serif', singleLine: true,
                        });

                        let firstOn = -1;
                        let lastOn = -1;
                        slots.forEach((slot, sIdx) => {
                            const on = Boolean(dates.start && slot.begin <= end && dates.start <= slot.end);
                            if (on) {
                                if (firstOn === -1) firstOn = sIdx;
                                lastOn = sIdx;
                            }
                            const monthStart = sIdx === 0 || slot.month !== slots[sIdx - 1].month;
                            const cellX = xSlots + sIdx * slotW;
                            drawCanvasCell(ctx, cellX, rowY, slotW, subH, {
                                bg: on ? palette.fill : '#fbfcfe',
                                border: '#cbd6e3',
                                borderLeft: monthStart ? '#8297b2' : null,
                                borderTop: stIdx === 0 ? '#879bb2' : null,
                            });
                            if (slot.begin <= currentDate && currentDate <= slot.end) {
                                const ratio = (Date.parse(currentDate) - Date.parse(slot.begin)) / (Date.parse(slot.end) - Date.parse(slot.begin) + day);
                                todayLineX = cellX + slotW * ratio;
                                ctx.fillStyle = '#db343b';
                                ctx.fillRect(todayLineX, rowY, 1.2, subH);
                            }
                        });

                        if (firstOn !== -1 && labelText) {
                            pendingPills.push({
                                firstX: xSlots + firstOn * slotW,
                                lastEndX: xSlots + (lastOn + 1) * slotW,
                                centerY: rowY + subH / 2,
                                text: labelText,
                                bg: palette.pillBg,
                                color: palette.pillText,
                            });
                        }

                        if (!singleTotal) {
                            drawCanvasCell(ctx, xTotal, rowY, cols.total, subH, {
                                bg: '#fff', color: '#102444', borderTop: stIdx === 0 ? '#879bb2' : null,
                                text: days === null ? (dates.start ? '…' : '—') : numbers.format(days),
                                font: '700 9.5px Inter, system-ui, sans-serif', singleLine: true,
                            });
                        }
                    });

                    if (singleTotal) {
                        const planDays = duration(row.plan);
                        drawCanvasCell(ctx, xTotal, itemY, cols.total, itemH, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2',
                            text: planDays === null ? '—' : numbers.format(planDays),
                            font: '700 10.5px Inter, system-ui, sans-serif', singleLine: true,
                        });
                    }
                };

                let curY = tableY + headH;
                if (overhaul) {
                    groups.forEach((group) => {
                        drawCanvasCell(ctx, x0, curY, cols.no, group.height, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2', text: String(group.number), font: '700 10.5px Inter, system-ui, sans-serif',
                        });
                        drawCanvasCell(ctx, x2, curY, cols.col2, group.height, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2', text: group.plant.toUpperCase(), font: '700 10px Inter, system-ui, sans-serif',
                        });
                        group.areas.forEach(({ row, height: itemH }) => {
                            drawCanvasCell(ctx, x3, curY, cols.col3, itemH, {
                                bg: '#fff', color: '#102444', borderTop: '#879bb2', text: (row.area || '').toUpperCase(), font: '700 9.5px Inter, system-ui, sans-serif',
                            });
                            drawItemSubRows(row, curY, itemH, true);
                            curY += itemH;
                        });
                    });
                } else {
                    groups.forEach(({ number, row, height: itemH }) => {
                        drawCanvasCell(ctx, x0, curY, cols.no, itemH, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2', text: String(number), font: '700 10px Inter, system-ui, sans-serif',
                        });
                        drawCanvasCell(ctx, x2, curY, cols.col2, itemH, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2', text: (row.name || '').toUpperCase(),
                            font: '700 9.5px Inter, system-ui, sans-serif', align: 'left', padX: 6,
                        });
                        drawCanvasCell(ctx, x3, curY, cols.col3, itemH, {
                            bg: '#fff', color: '#102444', borderTop: '#879bb2', text: (row.pic || '').toUpperCase(), font: '700 9px Inter, system-ui, sans-serif',
                        });
                        drawItemSubRows(row, curY, itemH, false);
                        curY += itemH;
                    });
                }

                // Pass 2: Gambar label tanggal di atas grid agar tidak pernah tertutup sel kosong.
                ctx.font = '700 8.8px Inter, system-ui, sans-serif';
                ctx.textBaseline = 'middle';
                ctx.textAlign = 'left';
                pendingPills.forEach((pill) => {
                    const textW = ctx.measureText(pill.text).width;
                    const pillW = textW + 10;
                    const pillH = 13.5;
                    let pillX = pill.lastEndX + 4;
                    if (pillX + pillW > xTotal - 3) {
                        pillX = Math.max(xSlots + 3, pill.firstX - pillW - 4);
                    }
                    const pillY = pill.centerY - pillH / 2;
                    ctx.fillStyle = pill.bg;
                    drawRoundRect(ctx, pillX, pillY, pillW, pillH, 4);
                    ctx.fill();
                    ctx.fillStyle = pill.color;
                    ctx.fillText(pill.text, pillX + 5, pill.centerY);
                });

                if (todayLineX !== null) {
                    ctx.font = '700 8px Inter, system-ui, sans-serif';
                    const badgeText = t("Hari Ini");
                    const badgeW = ctx.measureText(badgeText).width + 10;
                    const badgeH = 13;
                    const badgeX = Math.max(xSlots, Math.min(xTotal - badgeW, todayLineX - badgeW / 2));
                    const badgeY = tableY + tableH - badgeH / 2;
                    ctx.fillStyle = '#db343b';
                    drawRoundRect(ctx, badgeX, badgeY, badgeW, badgeH, 6);
                    ctx.fill();
                    ctx.fillStyle = '#fff';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(badgeText, badgeX + badgeW / 2, badgeY + badgeH / 2);
                }
            };
        }

        const totalHeight = tableY + tableH + 18 + footerH + 16;
        const scale = Math.min(2, 8000 / Math.max(width, totalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(width * scale);
        canvas.height = Math.ceil(totalHeight * scale);
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);

        // Latar putih halaman
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, totalHeight);

        // Header berlogo PT Semen Tonasa
        let textX = padX;
        if (logo) {
            ctx.drawImage(logo, padX, topMargin + 8, 56, 56);
            textX = padX + 70;
        }
        ctx.textAlign = 'left';
        ctx.textBaseline = 'alphabetic';
        ctx.fillStyle = '#102444';
        ctx.font = '800 20px Inter, system-ui, sans-serif';
        ctx.fillText(title.toUpperCase(), textX, topMargin + 31);
        ctx.fillStyle = '#334155';
        ctx.font = '700 12px Inter, system-ui, sans-serif';
        ctx.fillText(subtitle.toUpperCase(), textX, topMargin + 50);
        ctx.fillStyle = '#0e8b83';
        ctx.font = '700 10.5px Inter, system-ui, sans-serif';
        ctx.fillText('OVERHAUL PT SEMEN TONASA', textX, topMargin + 66);

        ctx.strokeStyle = '#d5e0ec';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(padX, topMargin + headerH);
        ctx.lineTo(width - padX, topMargin + headerH);
        ctx.stroke();

        // Tabel Gantt / Kalender
        drawBody(ctx);

        // Footer + Legenda
        const footLineY = totalHeight - footerH - 8;
        ctx.strokeStyle = '#d5e0ec';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(padX, footLineY);
        ctx.lineTo(width - padX, footLineY);
        ctx.stroke();

        ctx.fillStyle = '#526681';
        ctx.font = '600 10.5px Inter, system-ui, sans-serif';
        ctx.textBaseline = 'middle';
        ctx.textAlign = 'left';
        ctx.fillText(`Overhaul Management System · PT Semen Tonasa · Dicetak: ${printedDate}`, padX, footLineY + 20);
        ctx.textAlign = 'right';
        ctx.fillText(legendText, width - padX, footLineY + 20);

        canvas.toBlob((blob) => {
            if (blob) download(blob, name + '.png');
            else announce(t("Gambar belum dapat dibuat."));
        }, 'image/png');
    }

    function exportChart(format) {
        const panel = find(`[data-rop-panel="${active}"]`);
        const calendar = active === 'kalender';
        const state = view();
        const tabName = find(`[data-rop-tab="${active}"]`).textContent.trim();
        const title = calendar ? t("Kalender Overhaul") : 'Timeline Pekerjaan – ' + tabName;
        const revText = state.revision === 'latest' ? t("Revisi Terbaru") : `Revisi ${state.revision}`;
        const subtitle = `${find('[data-rop-range-label]', panel).textContent.trim()} · ${revText}`;
        const revSlug = state.revision === 'latest' ? 'terbaru' : String(state.revision);
        const name = `rencana-${active}-${state.year}-revisi-${revSlug}`;
        if (format === 'excel') {
            downloadExcel(name);
        } else if (format === 'pdf') {
            const grouped = calendar || active === 'overhaul';
            const rows = calendar ? calendarRows(firstCalendarYear(), state.revision) : scheduleRows(active, state.year, state.revision);
            const entries = grouped ? [...plantsWithAreas(rows)] : rows;
            const holder = document.createElement('div');
            holder.innerHTML = calendar ? calendarTable(entries, 0) : timelineTable(entries, 0);
            const legend = calendar ? 'Plan = Rencana · Actual = Realisasi (Merah = Aktual > Rencana)' : 'P = Plan · A = Actual · D = Delay';
            printContent(title, holder.firstElementChild, subtitle, legend);
        } else {
            downloadChartImage(title, subtitle, name).catch(() => announce(t("Gambar belum dapat dibuat.")));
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
            refresh(button);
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
            // Lihat Semua & riwayat boleh dibuka pengguna lihat-saja; penyunting jadwal tidak.
            if (action.ropEditor === 'notes-view') openRecords('notes', true);
            else if (['notes', 'programs'].includes(action.ropEditor)) openRecords(action.ropEditor);
            else if (canManage()) openEditor(action.ropEditor);
        } else if (action.ropCalendarYear) {
            if (!canManage()) return;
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
            editorMessage.textContent = t("Perubahan di modal diatur ulang.");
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
            editorMessage.textContent = 'ropRowSave' in action ? t("Baris disimpan dalam draf.") : '';
            rerenderEdit();
            (all('[data-rop-row-edit]', editorTable).find((item) => item.dataset.ropRowEdit === id) ?? find('[data-rop-save]')).focus();
        } else if ('ropRecordNew' in action) {
            resetRecord();
            (records.kind === 'notes' ? recordText : programYear).focus();
        } else if (action.ropRecordEdit) {
            if (!canManage()) return;
            resetRecord(findRecord(action.ropRecordEdit));
            (records.kind === 'notes' ? recordText : programYear).focus();
        } else if (action.ropRecordDelete) {
            deleteRecord(action.ropRecordDelete);
        } else if (action.ropRecordConfirm) {
            confirmRecord(action.ropRecordConfirm);
        } else if ('ropFullscreen' in action) {
            const card = button.closest('.rop-card');
            if (!card) return;
            const expanded = card.classList.toggle('is-fullscreen');
            button.setAttribute('aria-pressed', String(expanded));
            button.innerHTML = expanded
                ? `${icon('fullscreen-exit')} <span>Keluar</span>`
                : `${icon('arrows-fullscreen')} <span>${t("Layar Penuh")}</span>`;
        } else if ('ropRecordManage' in action) {
            if (canManage()) openRecords(records.kind, false);
        } else if ('ropProgramItemAdd' in action) {
            renderProgramItems([...programItemValues(), ''], true);
        } else if ('ropProgramItemRemove' in action) {
            const values = programItemValues();
            values.splice(Number(action.ropProgramItemRemove), 1);
            renderProgramItems(values.length ? values : [''], true);
        } else if (action.ropRevisionStep) {
            const inputEl = find('[data-rop-editor-filter="revision"]', editorFilters);
            if (!inputEl) return;
            const latestRev = latestRevision(editor.kind, editor.year);
            const maxStepRev = editor.mode === 'plan' ? (latestRev === null ? 0 : latestRev + 1) : (latestRev ?? 0);
            const nextVal = Math.max(0, Math.min(maxStepRev, editor.revision + Number(action.ropRevisionStep)));
            if (nextVal === editor.revision) return;
            inputEl.value = String(nextVal);
            switchEditorFilter(inputEl);
        } else if ('ropCopyYear' in action) {
            copyPreviousYear();
        } else if ('ropCalendarAddYear' in action) {
            editor.extraYears = Math.min(calendarYears, editor.extraYears + 1);
            rerenderEdit();
            editorTable.querySelector('tbody tr:last-child [data-rop-row-edit]')?.focus();
        } else if ('ropRevisionInfo' in action) {
            openRevisions();
        } else if (action.ropCompareRevision !== undefined) {
            revisionsView.compare = Number(action.ropCompareRevision);
            renderRevisions();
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
                view().revision = defaultRevision(active, view().year);
                view().shift = 0;
            } else if ('ropRevision' in control) {
                view().revision = active === 'kalender' && target.value === 'latest' ? 'latest' : Number(target.value);
            } else {
                view().size = Number(target.value);
            }
            view().page = 1;
            renderFilters();
            renderChart();
            if ('ropYear' in control && active === 'overhaul') renderOverview();
        } else if ('ropProgramPlant' in control) {
            programPlant = target.value;
            programArea = '';
            renderOverview();
        } else if (control.ropEditorFilter) {
            switchEditorFilter(target);
        } else if ('ropRecordStatus' in control) {
            records.page = 1;
            renderRecords();
        }
    });

    editorFilters.addEventListener('input', ({ target }) => {
        const field = target.dataset.ropCalendarInput;
        if (!editor?.calendar || !field) return;
        editor[field] = target.value.trim();
        if (editor.edit?.row) editor.edit.row[field] = editor[field];
        editor.changes.forEach((rows) => rows.forEach((row) => { row[field] = editor[field]; }));
        const reason = editorLockReason();
        find('[data-rop-save]').disabled = reason !== '' || busy;
        find('[data-rop-editor-hint]').textContent = reason;
    });

    editorTable.addEventListener('input', ({ target }) => {
        const field = target.dataset.ropField;
        if (!editor.edit || !field) return;
        if (field === 'end' && editor.mode === 'plan') return;
        if (field === 'start' || field === 'end' || field === 'days') {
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
                return;
            }
            const expanded = find('.rop-card.is-fullscreen');
            if (expanded) {
                expanded.querySelector('[data-rop-fullscreen]')?.click();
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

    async function refresh(button) {
        if (busy) return;
        busy = true;
        button.disabled = true;
        const result = await loadState();
        busy = false;
        button.disabled = false;
        renderFilters();
        renderChart();
        renderOverview();
        announce(result.ok ? t("Data jadwal diperbarui dari server.") : result.message);
    }

    ['overhaul', 'barang', 'jasa'].forEach((kind) => {
        tabs[kind].revision = defaultRevision(kind, tabs[kind].year);
    });
    // Cek berkala: perubahan pengguna lain tampil tanpa memuat ulang halaman (PPT: Segarkan / real-time).
    const autoRefreshMs = 60000;
    async function autoRefresh() {
        if (document.hidden || busy || scheduleDialog.open || recordsDialog.open || revisionsDialog.open) return;
        const previous = stored.updated;
        const result = await loadState();
        if (result.ok && stored.updated !== previous) {
            renderFilters();
            renderChart();
            renderOverview();
            announce(t("Data diperbarui otomatis karena ada perubahan terbaru."));
        }
    }
    setInterval(autoRefresh, autoRefreshMs);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) autoRefresh();
    });

    activateTab(active);
    renderOverview();
}());
