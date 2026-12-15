(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);

    const root = document.querySelector('[data-sn]');
    const data = window.SN_DATA;
    if (!root || !Array.isArray(data?.meetings)) return;

    const find = (selector, scope = root) => scope.querySelector(selector);
    const all = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const meetings = data.meetings;
    const assets = data.assets || {};
    const state = {
        year: find('[data-sn-year]')?.value || String(data.years?.[0] ?? ''),
        plant: find('[data-sn-plant]')?.value ?? '',
        search: '',
        page: 1,
        previewId: null,
        previewPage: 1,
        zoom: 100,
        editId: null,
        editAttachments: { foto1: '', foto2: '', daftar_hadir: '' },
    };

    const monthsShort = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
    const monthsLong = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const daysLong = [t("Minggu"), 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const newId = () => 'sn-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    function parseDateParts(iso) {
        const date = new Date(String(iso || '') + 'T00:00:00');
        if (Number.isNaN(date.getTime())) {
            return { dayName: '—', dayNum: '—', monthShort: '—', monthLong: '—', year: '—', dmy: '—', full: '—' };
        }
        const day = String(date.getDate()).padStart(2, '0');
        const monthNum = String(date.getMonth() + 1).padStart(2, '0');
        return {
            dayName: daysLong[date.getDay()],
            dayNum: day,
            monthShort: monthsShort[date.getMonth()],
            monthLong: monthsLong[date.getMonth()],
            year: String(date.getFullYear()),
            dmy: day + '/' + monthNum + '/' + date.getFullYear(),
            full: daysLong[date.getDay()] + ', ' + day + ' ' + monthsLong[date.getMonth()] + ' ' + date.getFullYear(),
            longDate: day + ' ' + monthsLong[date.getMonth()] + ' ' + date.getFullYear(),
        };
    }

    function filteredMeetings() {
        return meetings.filter(item => {
            if (String(item.year) !== state.year) return false;
            if (state.plant && item.plant !== state.plant) return false;
            if (!state.search) return true;
            const hay = [item.plant, item.title, item.description, item.location, item.leader, item.secretary, ...(item.agenda || [])].join(' ').toLowerCase();
            return hay.includes(state.search);
        }).sort((first, second) => String(first.date).localeCompare(String(second.date)));
    }

    function renderDashboard() {
        const items = filteredMeetings();
        const latest = [...items].sort((first, second) => String(second.date).localeCompare(String(first.date)))[0];
        const latestParts = latest ? parseDateParts(latest.date) : null;

        const stats = {
            plantLabel: state.plant ? state.plant.toUpperCase() : 'SEMUA PLANT',
            totalMom: String(items.length),
            latestDate: latestParts ? latestParts.dmy : '—',
            latestTime: latestParts ? (latestParts.dayName + ', ' + (latest.time_start || '16:00')) : t("Belum ada jadwal"),
            pdfCount: String(items.length),
        };
        all('[data-sn-stat]').forEach(node => { node.textContent = stats[node.dataset.snStat] ?? ''; });
        const badge = find('[data-sn-plant-badge]');
        if (badge) badge.textContent = state.plant || t("Semua Plant");

        const size = 10;
        const max = Math.max(1, Math.ceil(items.length / size));
        state.page = Math.min(state.page, max);
        const start = (state.page - 1) * size;
        const slice = items.slice(start, start + size);

        const body = find('[data-sn-body]');
        if (body) {
            body.innerHTML = slice.map((item, idx) => {
                const no = String(start + idx + 1).padStart(2, '0');
                const parts = parseDateParts(item.date);
                const agendaHtml = (item.agenda || []).map(point => '<li>' + escapeHtml(point) + '</li>').join('');
                return '<tr>' +
                    '<td>' + no + '</td>' +
                    '<td><span class="sn-plant-pill">' + escapeHtml(item.plant) + '</span></td>' +
                    '<td><div class="sn-date-cell"><span class="sn-cal-tile"><span class="sn-cal-month">' + escapeHtml(parts.monthShort) + '</span><span class="sn-cal-day">' + escapeHtml(parts.dayNum) + '</span><span class="sn-cal-year">' + escapeHtml(parts.year) + '</span></span><span class="sn-day-name">' + escapeHtml(parts.dayName) + '</span></div></td>' +
                    '<td class="sn-time-cell"><strong>' + escapeHtml(item.time_start || '16:00') + '</strong><span>s/d Selesai</span></td>' +
                    '<td class="sn-desc-cell"><strong>' + escapeHtml(item.description) + '</strong><small>' + escapeHtml(item.location) + '</small></td>' +
                    '<td><ul class="sn-agenda-list">' + agendaHtml + '</ul></td>' +
                    '<td><div class="sn-action-wrap">' +
                        '<button type="button" class="sn-btn sn-btn--pill" data-sn-preview="' + escapeHtml(item.id) + '">Lihat PDF</button>' +
                        '<button type="button" class="sn-icon-btn" data-sn-edit="' + escapeHtml(item.id) + '" aria-label="Edit notulen ' + escapeHtml(item.description) + '" title="Ubah Notulen"><i class="bi bi-pencil" aria-hidden="true"></i></button>' +
                    '</div></td>' +
                '</tr>';
            }).join('');
        }

        const empty = find('[data-sn-empty]');
        if (empty) empty.hidden = items.length > 0;
        const summary = find('[data-sn-summary]');
        if (summary) {
            summary.textContent = items.length
                ? t('Menampilkan :count dari :total notulen', { count: slice.length, total: items.length })
                : t("0 notulen");
        }
        const pager = find('[data-sn-pager]');
        if (pager) {
            const pages = Array.from({ length: max }, (_, index) => index + 1);
            const makeButton = (number, label, disabled = false, current = false) =>
                '<button type="button" data-page="' + number + '"' + (disabled ? ' disabled' : '') + (current ? ' aria-current="page"' : '') + '>' + label + '</button>';
            pager.innerHTML = makeButton(state.page - 1, t("Sebelumnya"), state.page === 1) +
                pages.map(number => makeButton(number, number, false, number === state.page)).join('') +
                makeButton(state.page + 1, t("Berikutnya"), state.page === max);
            pager.onclick = event => {
                const button = event.target.closest('button[data-page]');
                if (!button || button.disabled) return;
                state.page = Number(button.dataset.page);
                renderDashboard();
            };
        }
    }

    function momHeaderHtml() {
        return '<div class="sn-mom-topbar">' +
            '<div class="sn-mom-banner">MINUTES OF MEETING</div>' +
            '<div class="sn-mom-brand">' +
                (assets.logoSig ? '<img src="' + escapeHtml(assets.logoSig) + '" alt="Semen Indonesia Group">' : '') +
                (assets.logoSt ? '<img src="' + escapeHtml(assets.logoSt) + '" alt="PT Semen Tonasa">' : '') +
            '</div>' +
        '</div>';
    }

    function renderMomItemsTable(items, startIndex) {
        if (!items.length) {
            return ("<table class=\"sn-mom-items-table\"><thead><tr><th>No</th><th>" + t("Deskripsi") + "</th><th>" + t("Uraian Masalah") + "</th><th>" + t("Tindak Lanjut") + "</th><th>Note</th><th>PIC</th></tr></thead>") +
                '<tbody><tr><td colspan="6" style="text-align:center;color:#777">Belum ada butir pembahasan.</td></tr></tbody></table>';
        }
        return '<table class="sn-mom-items-table"><thead><tr>' +
            ("<th>No</th><th>" + t("Deskripsi") + "</th><th>" + t("Uraian Masalah") + "</th><th>" + t("Tindak Lanjut") + "</th><th>Note</th><th>PIC</th>") +
            '</tr></thead><tbody>' +
            items.map((row, index) =>
                '<tr>' +
                    '<td>' + (startIndex + index + 1) + '</td>' +
                    '<td><p class="sn-mom-pre">' + escapeHtml(row.deskripsi) + '</p></td>' +
                    '<td><p class="sn-mom-pre">' + escapeHtml(row.masalah) + '</p></td>' +
                    '<td><p class="sn-mom-pre">' + escapeHtml(row.tindak_lanjut) + '</p></td>' +
                    '<td><p class="sn-mom-pre">' + escapeHtml(row.note) + '</p></td>' +
                    '<td><p class="sn-mom-pre">' + escapeHtml(row.pic) + '</p></td>' +
                '</tr>'
            ).join('') +
            '</tbody></table>';
    }

    function renderAttachmentFrame(label, src, tall = false) {
        return '<div class="sn-mom-frame">' +
            '<div class="sn-mom-frame-head">' + escapeHtml(label) + '</div>' +
            '<div class="sn-mom-frame-body' + (tall ? ' sn-mom-frame-body--tall' : '') + '">' +
                (src ? '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(label) + '">' : ("<span>" + t("Belum ada foto") + "</span>")) +
            '</div>' +
        '</div>';
    }

    function buildMomPagesHtml(meeting) {
        const parts = parseDateParts(meeting.date);
        const signParts = parseDateParts(meeting.sign_date || meeting.date);
        const allItems = Array.isArray(meeting.items) ? meeting.items : [];
        const page1Items = allItems.slice(0, 2);
        const page2Items = allItems.slice(2);
        const agendaList = (meeting.agenda || []).map(point => '<li>' + escapeHtml(point) + '</li>').join('');
        const hseList = (meeting.hse || data.defaultHse || []).map(point => '<li>' + escapeHtml(point) + '</li>').join('');
        const attach = meeting.attachments || {};

        const page1 = '<article class="sn-mom-page" data-sn-doc-page="1">' +
            momHeaderHtml() +
            '<table class="sn-mom-header-table">' +
                '<tr>' +
                    '<td rowspan="4" class="sn-mom-logo-cell">' + (assets.logoSt ? '<img src="' + escapeHtml(assets.logoSt) + '" alt="PT Semen Tonasa">' : '') + '</td>' +
                    '<td colspan="3" class="sn-mom-doc-title">' + escapeHtml(meeting.title) + '</td>' +
                '</tr>' +
                '<tr><td class="sn-mom-label">Hari/Tanggal</td><td class="sn-mom-colon">:</td><td>' + escapeHtml(parts.full) + '</td></tr>' +
                ("<tr><td class=\"sn-mom-label\">" + t("Pukul") + "</td><td class=\"sn-mom-colon\">:</td><td>") + escapeHtml(meeting.time_label) + '</td></tr>' +
                '<tr><td class="sn-mom-label">Tempat</td><td class="sn-mom-colon">:</td><td>' + escapeHtml(meeting.location) + '</td></tr>' +
                '<tr><td class="sn-mom-label">Agenda</td><td class="sn-mom-colon">:</td><td colspan="2"><ul class="sn-mom-list">' + agendaList + '</ul></td></tr>' +
                ("<tr><td class=\"sn-mom-label\">" + t("Pimpinan Rapat") + "</td><td class=\"sn-mom-colon\">:</td><td colspan=\"2\">") + escapeHtml(meeting.leader) + '</td></tr>' +
                ("<tr><td class=\"sn-mom-label\">" + t("Notulis") + "</td><td class=\"sn-mom-colon\">:</td><td colspan=\"2\">") + escapeHtml(meeting.secretary) + '</td></tr>' +
            '</table>' +
            ("<h3 class=\"sn-mom-hse-title\">" + t("Informasi HSE") + "</h3>") +
            '<div class="sn-mom-hse-box"><ul class="sn-mom-list">' + hseList + '</ul></div>' +
            renderMomItemsTable(page1Items, 0) +
            '<span class="sn-mom-page-num">1</span>' +
        '</article>';

        const page2 = '<article class="sn-mom-page" data-sn-doc-page="2">' +
            momHeaderHtml() +
            (page2Items.length ? renderMomItemsTable(page2Items, 2) : '') +
            '<div class="sn-mom-note-box"><strong>Note :</strong><p class="sn-mom-pre">' + escapeHtml(meeting.footer_note || '') + '</p></div>' +
            '<div class="sn-mom-sign-wrap"><table class="sn-mom-sign-table">' +
                '<tr><td><strong>' + escapeHtml(meeting.sign_city || 'Pangkep') + '</strong></td><td>' + escapeHtml(signParts.longDate) + '</td></tr>' +
                '<tr><td colspan="2" class="sn-mom-sign-space"><small>TTD</small><strong>' + escapeHtml(meeting.leader) + '</strong></td></tr>' +
            '</table></div>' +
            '<span class="sn-mom-page-num">2</span>' +
        '</article>';

        const page3 = '<article class="sn-mom-page" data-sn-doc-page="3">' +
            momHeaderHtml() +
            '<h3 class="sn-mom-lampiran-title">LAMPIRAN</h3>' +
            '<section class="sn-mom-attach-sec"><h4>A. Dokumentasi Rapat</h4>' +
                renderAttachmentFrame(t("Foto 1"), attach.foto1) +
                renderAttachmentFrame(t("Foto 2"), attach.foto2) +
            '</section>' +
            '<section class="sn-mom-attach-sec"><h4>B. Daftar Hadir Rapat</h4>' +
                renderAttachmentFrame(t("Foto Daftar Hadir"), attach.daftar_hadir, true) +
            '</section>' +
            '<span class="sn-mom-page-num">3</span>' +
        '</article>';

        return page1 + page2 + page3;
    }

    function dialog(name) {
        return find('[data-sn-modal="' + name + '"]');
    }

    function updatePreviewIndicators() {
        const badge = find('[data-sn-preview-badge]');
        const label = find('[data-sn-preview-page-label]');
        const zoomLabel = find('[data-sn-zoom-label]');
        const stack = find('[data-sn-preview-pages]');
        if (badge) badge.textContent = t('Halaman :page / :total', { page: state.previewPage, total: 3 });
        if (label) label.textContent = t('Halaman :page dari :total', { page: state.previewPage, total: 3 });
        if (zoomLabel) zoomLabel.textContent = state.zoom + '%';
        if (stack) stack.style.transform = 'scale(' + (state.zoom / 100) + ')';
    }

    function scrollToPreviewPage(pageNum) {
        state.previewPage = Math.max(1, Math.min(3, pageNum));
        updatePreviewIndicators();
        const target = find('[data-sn-doc-page="' + state.previewPage + '"]');
        target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function openPreview(meeting) {
        if (!meeting) return;
        state.previewId = meeting.id;
        state.previewPage = 1;
        state.zoom = 100;
        const parts = parseDateParts(meeting.date);
        const meta = find('[data-sn-preview-meta]');
        if (meta) meta.textContent = meeting.title + ' · ' + parts.dayName + ', ' + parts.dmy + ' · ' + meeting.time_label;
        const container = find('[data-sn-preview-pages]');
        if (container) container.innerHTML = buildMomPagesHtml(meeting);
        updatePreviewIndicators();
        dialog('preview')?.showModal();
        const stage = find('[data-sn-preview-stage]');
        if (stage) stage.scrollTop = 0;
    }

    let clearPrintSheet = null;

    function printMeeting(meeting) {
        if (!meeting) return;
        clearPrintSheet?.();
        const printable = document.createElement('section');
        printable.className = 'sn-print-sheet';
        printable.innerHTML = buildMomPagesHtml(meeting);
        document.body.appendChild(printable);
        document.body.classList.add('sn-printing');
        const cleanup = () => {
            window.removeEventListener('afterprint', cleanup);
            printable.remove();
            document.body.classList.remove('sn-printing');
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

    const editForm = find('[data-sn-edit-form]');
    const editRowsBody = find('[data-sn-edit-rows]');
    const rowTemplate = find('[data-sn-row-template]');

    function renumberEditRows() {
        const rows = all('[data-sn-item-row]', editRowsBody);
        rows.forEach((tr, index) => {
            const noCell = find('[data-sn-row-no]', tr);
            if (noCell) noCell.textContent = String(index + 1);
            const delBtn = find('[data-sn-remove-row]', tr);
            if (delBtn) delBtn.disabled = rows.length <= 1;
        });
    }

    function appendEditRow(item = {}) {
        if (!editRowsBody || !rowTemplate) return;
        const fragment = rowTemplate.content.cloneNode(true);
        const tr = fragment.querySelector('[data-sn-item-row]');
        ['deskripsi', 'masalah', 'tindak_lanjut', 'note', 'pic'].forEach(col => {
            const input = tr.querySelector('[data-item-col="' + col + '"]');
            if (input) input.value = item[col] ?? '';
        });
        editRowsBody.appendChild(fragment);
        renumberEditRows();
    }

    function openEdit(id) {
        if (!editForm) return;
        const existing = meetings.find(item => item.id === id);
        state.editId = existing?.id ?? null;
        const today = new Date().toISOString().slice(0, 10);
        const plantDefault = state.plant || data.plants[0] || 'Tonasa 5';
        const record = existing ?? {
            year: Number(state.year) || 2026,
            plant: plantDefault,
            date: today,
            time_label: '16:00 Wita - Selesai',
            title: 'RAPAT KOORDINASI OVERHAUL ' + plantDefault.toUpperCase(),
            description: 'Rapat Koordinasi Overhaul',
            location: 'Ruang Rapat CCR Lantai 2',
            agenda: [t("Progres Overhaul"), t("Hal-hal urgent lainnya")],
            leader: '',
            secretary: '',
            hse: data.defaultHse || [],
            items: [{ deskripsi: '', masalah: '', tindak_lanjut: '', note: '', pic: '' }],
            footer_note: '',
            sign_city: 'Pangkep',
            sign_date: today,
            attachments: { foto1: '', foto2: '', daftar_hadir: '' },
        };

        editForm.reset();
        editForm.elements.plant.value = record.plant;
        editForm.elements.year.value = String(record.year);
        editForm.elements.title.value = record.title;
        editForm.elements.date.value = record.date;
        editForm.elements.time_label.value = record.time_label;
        editForm.elements.location.value = record.location;
        editForm.elements.description.value = record.description;
        editForm.elements.agenda.value = (record.agenda || []).join('\n');
        editForm.elements.leader.value = record.leader;
        editForm.elements.secretary.value = record.secretary;
        editForm.elements.hse.value = (record.hse || []).join('\n');
        editForm.elements.footer_note.value = record.footer_note || '';
        editForm.elements.sign_city.value = record.sign_city || 'Pangkep';
        editForm.elements.sign_date.value = record.sign_date || record.date;

        state.editAttachments = {
            foto1: record.attachments?.foto1 || '',
            foto2: record.attachments?.foto2 || '',
            daftar_hadir: record.attachments?.daftar_hadir || '',
        };
        ['foto1', 'foto2', 'daftar_hadir'].forEach(key => {
            const statusEl = find('[data-sn-photo-status="' + key + '"]');
            if (statusEl) statusEl.textContent = state.editAttachments[key] ? t("Foto siap ditampilkan di PDF") : t("Belum ada foto");
        });

        if (editRowsBody) editRowsBody.innerHTML = '';
        (record.items?.length ? record.items : [{}]).forEach(appendEditRow);

        const heading = find('[data-sn-edit-heading]');
        const meta = find('[data-sn-edit-meta]');
        const error = find('[data-sn-edit-error]');
        if (heading) heading.textContent = existing ? t("Ubah Notulen Rapat") : t("Tambah Notulen Rapat");
        if (meta) {
            const parts = parseDateParts(record.date);
            meta.textContent = record.title + ' · ' + parts.dayName + ', ' + parts.dmy + ' · ' + record.time_label;
        }
        if (error) error.hidden = true;
        dialog('edit')?.showModal();
    }

    function readEditFormRecord() {
        const fields = editForm.elements;
        const timeLabel = fields.time_label.value.trim();
        const timeMatch = timeLabel.match(/\d{1,2}[:.]\d{2}/);
        const agenda = fields.agenda.value.split('\n').map(line => line.trim()).filter(Boolean);
        const hse = fields.hse.value.split('\n').map(line => line.trim()).filter(Boolean);
        const items = all('[data-sn-item-row]', editRowsBody).map(tr => ({
            deskripsi: find('[data-item-col="deskripsi"]', tr)?.value.trim() || '',
            masalah: find('[data-item-col="masalah"]', tr)?.value.trim() || '',
            tindak_lanjut: find('[data-item-col="tindak_lanjut"]', tr)?.value.trim() || '',
            note: find('[data-item-col="note"]', tr)?.value.trim() || '',
            pic: find('[data-item-col="pic"]', tr)?.value.trim() || '',
        })).filter(row => row.deskripsi || row.masalah || row.tindak_lanjut || row.note || row.pic);

        return {
            year: Number(fields.year.value || state.year),
            plant: fields.plant.value,
            date: fields.date.value,
            time_start: timeMatch ? timeMatch[0].replace('.', ':') : '16:00',
            time_label: timeLabel,
            title: fields.title.value.trim(),
            description: fields.description.value.trim(),
            location: fields.location.value.trim(),
            agenda,
            leader: fields.leader.value.trim(),
            secretary: fields.secretary.value.trim(),
            hse: hse.length ? hse : (data.defaultHse || []),
            items,
            footer_note: fields.footer_note.value.trim(),
            sign_city: fields.sign_city.value.trim() || 'Pangkep',
            sign_date: fields.sign_date.value || fields.date.value,
            attachments: { ...state.editAttachments },
        };
    }

    function saveEdit(openPreviewAfter = false) {
        if (!editForm) return;
        const payload = readEditFormRecord();
        const error = find('[data-sn-edit-error]');
        let message = '';
        if (!payload.title || !payload.date || !payload.description || !payload.location) {
            message = t("Lengkapi Judul Rapat, Tanggal, Deskripsi, dan Tempat rapat.");
        } else if (!payload.leader || !payload.secretary) {
            message = t("Isi nama Pimpinan Rapat dan Notulis.");
        } else if (!payload.agenda.length) {
            message = t("Isi minimal satu poin Agenda rapat.");
        }
        if (error) {
            error.textContent = message;
            error.hidden = !message;
        }
        if (message) return;

        const existing = meetings.find(item => item.id === state.editId);
        const saved = existing ? Object.assign(existing, payload) : { ...payload, id: newId() };
        if (!existing) meetings.push(saved);

        state.year = String(saved.year);
        if (find('[data-sn-year]')) find('[data-sn-year]').value = state.year;
        if (state.plant && state.plant !== saved.plant) {
            state.plant = saved.plant;
            if (find('[data-sn-plant]')) find('[data-sn-plant]').value = state.plant;
        }
        dialog('edit')?.close();
        renderDashboard();
        window.Swal?.fire({ toast: true, position: 'top-end', icon: 'success', title: t("Notulen rapat disimpan di halaman ini."), timer: 2000, showConfirmButton: false });
        if (openPreviewAfter) openPreview(saved);
    }

    function closeExportMenus(except = null) {
        all('[data-sn-export-menu][open]').forEach(menu => { if (menu !== except) menu.open = false; });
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

        if (button.hasAttribute('data-sn-close')) return button.closest('dialog')?.close();
        if (button.hasAttribute('data-sn-add')) return openEdit(null);
        if (button.hasAttribute('data-sn-edit')) return openEdit(button.dataset.snEdit);
        if (button.hasAttribute('data-sn-preview')) {
            return openPreview(meetings.find(item => item.id === button.dataset.snPreview));
        }
        if (button.hasAttribute('data-sn-page-step')) {
            return scrollToPreviewPage(state.previewPage + Number(button.dataset.snPageStep));
        }
        if (button.hasAttribute('data-sn-zoom')) {
            state.zoom = Math.max(70, Math.min(130, state.zoom + Number(button.dataset.snZoom)));
            return updatePreviewIndicators();
        }
        if (button.hasAttribute('data-sn-preview-print')) {
            closeExportMenus();
            return printMeeting(meetings.find(item => item.id === state.previewId));
        }
        if (button.hasAttribute('data-sn-open-tab')) {
            const meeting = meetings.find(item => item.id === state.previewId);
            if (!meeting) return;
            const win = window.open('', '_blank', 'noopener');
            if (!win) return printMeeting(meeting);
            const cssLink = document.querySelector('link[href*="/assets/css/schedule/notulensi-rapat/schedule.css"]')?.href || '';
            win.document.write('<!doctype html><html lang="id"><head><meta charset="utf-8"><title>' + escapeHtml(meeting.title) + '</title>' +
                (cssLink ? '<link rel="stylesheet" href="' + escapeHtml(cssLink) + '">' : '') +
                '</head><body style="margin:0;padding:1.5rem;background:#dfe7ee"><div class="sn-paper-stack">' + buildMomPagesHtml(meeting) + '</div></body></html>');
            win.document.close();
            return;
        }
        if (button.hasAttribute('data-sn-add-row')) return appendEditRow();
        if (button.hasAttribute('data-sn-remove-row')) {
            if (all('[data-sn-item-row]', editRowsBody).length <= 1) return;
            button.closest('[data-sn-item-row]')?.remove();
            return renumberEditRows();
        }
        if (button.hasAttribute('data-sn-edit-preview')) {
            return saveEdit(true);
        }
    });

    document.addEventListener('click', event => closeExportMenus(event.target.closest('[data-sn-export-menu]')));
    find('[data-sn-year]')?.addEventListener('change', event => {
        state.year = event.target.value;
        state.page = 1;
        renderDashboard();
    });
    find('[data-sn-plant]')?.addEventListener('change', event => {
        state.plant = event.target.value;
        state.page = 1;
        renderDashboard();
    });
    find('[data-sn-search]')?.addEventListener('input', event => {
        state.search = event.target.value.trim().toLowerCase();
        state.page = 1;
        renderDashboard();
    });
    editForm?.addEventListener('submit', event => {
        event.preventDefault();
        saveEdit(false);
    });
    all('[data-sn-photo]').forEach(input => {
        input.addEventListener('change', event => {
            const key = input.dataset.snPhoto;
            const file = event.target.files?.[0];
            const statusEl = find('[data-sn-photo-status="' + key + '"]');
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                state.editAttachments[key] = typeof reader.result === 'string' ? reader.result : '';
                if (statusEl) statusEl.textContent = file.name;
            };
            reader.readAsDataURL(file);
        });
    });

    const previewStage = find('[data-sn-preview-stage]');
    previewStage?.addEventListener('scroll', () => {
        const pages = all('[data-sn-doc-page]', previewStage);
        const stageTop = previewStage.getBoundingClientRect().top + 120;
        pages.forEach(pageEl => {
            const rect = pageEl.getBoundingClientRect();
            if (rect.top <= stageTop && rect.bottom >= stageTop) {
                state.previewPage = Number(pageEl.dataset.snDocPage);
                updatePreviewIndicators();
            }
        });
    });

    renderDashboard();
})();
