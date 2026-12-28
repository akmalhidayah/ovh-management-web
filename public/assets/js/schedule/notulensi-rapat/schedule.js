(() => {
    const root = document.querySelector('[data-sn]');
    const seed = window.SN_DATA;
    if (!root || !seed) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const MAX_PHOTO_BYTES = 5 * 1024 * 1024;
    const PER_PAGE = 10;
    const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const MONTHS_SHORT = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
    const MONTHS_LONG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const q = (selector, parent = root) => parent.querySelector(selector);
    const qa = (selector, parent = root) => Array.from(parent.querySelectorAll(selector));

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const parseIso = (iso) => {
        const match = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!match) return null;
        const year = Number(match[1]);
        const month = Number(match[2]);
        const day = Number(match[3]);
        const date = new Date(year, month - 1, day);
        return {
            year,
            month,
            day,
            dayName: DAYS_ID[date.getDay()] || '',
            monthShort: MONTHS_SHORT[month - 1] || '',
            monthLong: MONTHS_LONG[month - 1] || '',
            ddmmyyyy: `${String(day).padStart(2, '0')}/${String(month).padStart(2, '0')}/${year}`,
            longDate: `${String(day).padStart(2, '0')} ${MONTHS_LONG[month - 1] || ''} ${year}`,
            fullDayDate: `${DAYS_ID[date.getDay()] || ''}, ${String(day).padStart(2, '0')} ${MONTHS_LONG[month - 1] || ''} ${year}`,
        };
    };

    const todayIso = () => {
        const now = new Date();
        return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    };

    const state = {
        activeTab: root.dataset.initialTab || 'persiapan',
        canManage: Boolean(seed.canManage),
        selectedYear: Number(seed.selectedYear || new Date().getFullYear()),
        selectedPlant: String(seed.selectedPlant || ''),
        search: '',
        updatedAt: seed.updatedAt || null,
        years: Array.isArray(seed.years) ? seed.years : [],
        plants: Array.isArray(seed.plants) ? seed.plants : [],
        defaultHse: Array.isArray(seed.defaultHse) ? seed.defaultHse : [],
        assets: seed.assets || {},
        currentUserName: seed.currentUserName || '',
        endpoints: seed.endpoints || {},
        meetings: Array.isArray(seed.meetings) ? seed.meetings : [],
        tors: Array.isArray(seed.tors) ? seed.tors : [],
        kpis: seed.kpis || {},
        pages: { persiapan: 1, overhaul: 1, tor: 1 },
        editingMeetingId: null,
        editingTorId: null,
        activeCommentsTorId: null,
        photoPendingRemove: { foto1: false, foto2: false, daftar_hadir: false },
        photoObjectUrls: { foto1: null, foto2: null, daftar_hadir: null },
        preview: {
            kind: 'mom',
            record: null,
            page: 1,
            totalPages: 4,
            zoom: 100,
        },
        saving: false,
    };

    const yearSelect = q('[data-sn-year]');
    const plantSelect = q('[data-sn-plant]');
    const searchInput = q('[data-sn-search]');
    const updatedEl = q('[data-sn-updated]');
    const addBtn = q('[data-sn-add]');
    const addBtnLabel = q('[data-sn-add-label]');
    const toastEl = q('[data-sn-toast]');

    const previewDialog = q('[data-sn-modal="preview"]');
    const editDialog = q('[data-sn-modal="edit"]');
    const torEditDialog = q('[data-sn-modal="tor-edit"]');
    const commentsDialog = q('[data-sn-modal="tor-comments"]');

    let toastTimer = null;
    const showToast = (message, isError = false) => {
        if (!toastEl) return;
        clearTimeout(toastTimer);
        toastEl.textContent = message;
        toastEl.classList.toggle('sn-toast--error', isError);
        toastEl.hidden = false;
        toastTimer = setTimeout(() => {
            toastEl.hidden = true;
        }, 4200);
    };

    const apiRequest = async (url, options = {}) => {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');
        headers.set('X-Requested-With', 'XMLHttpRequest');
        if (csrfToken && !headers.has('X-CSRF-TOKEN')) {
            headers.set('X-CSRF-TOKEN', csrfToken);
        }

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers,
        });

        let payload = null;
        const contentType = response.headers.get('content-type') || '';
        if (contentType.includes('application/json')) {
            payload = await response.json();
        }

        if (!response.ok) {
            const firstValidationError = payload?.errors
                ? Object.values(payload.errors).flat()[0]
                : null;
            const errMessage = firstValidationError || payload?.message || `Permintaan gagal (HTTP ${response.status}).`;
            const error = new Error(errMessage);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    const syncStateFromServer = (data) => {
        if (!data || typeof data !== 'object') return;
        state.canManage = Boolean(data.canManage);
        state.selectedYear = Number(data.selectedYear || state.selectedYear);
        state.selectedPlant = String(data.selectedPlant ?? '');
        state.updatedAt = data.updatedAt || null;
        state.years = Array.isArray(data.years) ? data.years : state.years;
        state.plants = Array.isArray(data.plants) ? data.plants : state.plants;
        state.meetings = Array.isArray(data.meetings) ? data.meetings : [];
        state.tors = Array.isArray(data.tors) ? data.tors : [];
        state.kpis = data.kpis || {};
        if (data.endpoints) state.endpoints = data.endpoints;

        syncFilterOptions();
        renderAll();
    };

    const syncFilterOptions = () => {
        if (yearSelect) {
            yearSelect.innerHTML = state.years
                .map((y) => `<option value="${escapeHtml(y)}"${Number(y) === state.selectedYear ? ' selected' : ''}>${escapeHtml(y)}</option>`)
                .join('');
        }
        if (plantSelect) {
            const options = ['<option value="">Semua Plant</option>']
                .concat(state.plants.map((p) => `<option value="${escapeHtml(p)}"${p === state.selectedPlant ? ' selected' : ''}>${escapeHtml(p)}</option>`));
            plantSelect.innerHTML = options.join('');
        }
        if (updatedEl) {
            updatedEl.textContent = state.updatedAt || 'Belum ada data';
        }
    };

    const loadFilteredData = async () => {
        if (!state.endpoints.data) return;
        const params = new URLSearchParams();
        if (state.selectedYear) params.set('year', String(state.selectedYear));
        if (state.selectedPlant) params.set('plant', state.selectedPlant);

        try {
            const res = await apiRequest(`${state.endpoints.data}?${params.toString()}`);
            state.pages = { persiapan: 1, overhaul: 1, tor: 1 };
            syncStateFromServer(res?.data);
        } catch (err) {
            showToast(err.message || 'Gagal memuat data Notulensi Rapat.', true);
        }
    };

    const setActiveTab = (tabName) => {
        const valid = ['persiapan', 'overhaul', 'tor'].includes(tabName) ? tabName : 'persiapan';
        state.activeTab = valid;

        qa('[data-sn-tab]').forEach((btn) => {
            const active = btn.dataset.snTab === valid;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.tabIndex = active ? 0 : -1;
        });

        qa('[data-sn-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.snPanel !== valid;
        });

        if (addBtnLabel) {
            addBtnLabel.textContent = valid === 'tor' ? 'Tambah TOR' : 'Tambah Notulen';
        }

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', valid);
            window.history.replaceState({}, '', url.toString());
        } catch (_) {
            // Abaikan bila history API dibatasi
        }
    };

    const renderPager = (navEl, currentPage, totalPages, onPage) => {
        if (!navEl) return;
        if (totalPages <= 1) {
            navEl.innerHTML = '';
            return;
        }
        const buttons = [];
        buttons.push(`<button type="button" data-page="${currentPage - 1}"${currentPage <= 1 ? ' disabled' : ''}>Sebelumnya</button>`);
        for (let p = 1; p <= totalPages; p++) {
            buttons.push(`<button type="button" data-page="${p}"${p === currentPage ? ' aria-current="page"' : ''}>${p}</button>`);
        }
        buttons.push(`<button type="button" data-page="${currentPage + 1}"${currentPage >= totalPages ? ' disabled' : ''}>Berikutnya</button>`);
        navEl.innerHTML = buttons.join('');
        qa('button[data-page]', navEl).forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = Number(btn.dataset.page);
                if (target >= 1 && target <= totalPages) onPage(target);
            });
        });
    };

    const renderMeetingCategory = (category) => {
        const container = q(`[data-sn-category-view="${category}"]`);
        if (!container) return;

        const keyword = state.search.trim().toLowerCase();
        const allForCat = state.meetings.filter((m) => m.category === category);
        const filtered = keyword === '' ? allForCat : allForCat.filter((m) => {
            const haystack = [
                m.plant,
                m.title,
                m.description,
                m.location,
                m.leader,
                m.secretary,
                (m.agenda || []).join(' '),
            ].join(' ').toLowerCase();
            return haystack.includes(keyword);
        });

        const kpi = state.kpis?.[category] || {};
        const plantLabel = state.selectedPlant !== '' ? state.selectedPlant.toUpperCase() : 'SEMUA PLANT';
        const plantBadge = state.selectedPlant !== '' ? state.selectedPlant : 'Semua Plant';

        const setStat = (key, val) => {
            const el = q(`[data-sn-stat="${key}"]`, container);
            if (el) el.textContent = val;
        };

        setStat('plantLabel', plantLabel);
        setStat('totalMom', String(allForCat.length));
        setStat('statusBreakdown', `${kpi.finalCount ?? allForCat.filter((x) => !x.is_draft).length} Final · ${kpi.draftCount ?? allForCat.filter((x) => x.is_draft).length} Draf`);
        setStat('latestDate', kpi.latestDate || '—');
        setStat('latestTime', kpi.latestMeta || 'Belum ada rapat');
        setStat('pdfCount', String(allForCat.length));

        const badgeEl = q('[data-sn-plant-badge]', container);
        if (badgeEl) badgeEl.textContent = plantBadge;

        const tbody = q('[data-sn-body]', container);
        const emptyEl = q('[data-sn-empty]', container);
        const summaryEl = q('[data-sn-summary]', container);
        const pagerEl = q('[data-sn-pager]', container);

        const totalPages = Math.max(1, Math.ceil(filtered.length / PER_PAGE));
        if (state.pages[category] > totalPages) state.pages[category] = totalPages;
        const page = state.pages[category];
        const start = (page - 1) * PER_PAGE;
        const slice = filtered.slice(start, start + PER_PAGE);

        if (emptyEl) emptyEl.hidden = filtered.length > 0;
        if (summaryEl) {
            summaryEl.textContent = filtered.length === 0
                ? 'Menampilkan 0 notulen'
                : `Menampilkan ${start + 1}–${start + slice.length} dari ${filtered.length} notulen`;
        }

        if (tbody) {
            tbody.innerHTML = slice.map((item, idx) => {
                const parsed = parseIso(item.meeting_date || item.date);
                const no = String(start + idx + 1).padStart(2, '0');
                const agendaList = Array.isArray(item.agenda) && item.agenda.length > 0
                    ? `<ul class="sn-agenda-list">${item.agenda.map((point) => `<li>${escapeHtml(point)}</li>`).join('')}</ul>`
                    : '<span class="sn-updated">—</span>';
                const statusBadge = item.is_draft
                    ? '<span class="sn-status-pill sn-status-pill--draft">Draf</span>'
                    : '<span class="sn-status-pill sn-status-pill--final">Final</span>';

                const manageButtons = state.canManage
                    ? `<button type="button" class="sn-icon-btn" data-sn-action="edit-meeting" data-id="${item.id}" aria-label="Ubah notulen" title="Ubah notulen"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                       <button type="button" class="sn-icon-btn sn-action-delete" data-sn-action="delete-meeting" data-id="${item.id}" aria-label="Hapus notulen" title="Hapus notulen"><i class="bi bi-trash3" aria-hidden="true"></i></button>`
                    : '';

                return `<tr>
                    <td>${no}</td>
                    <td><span class="sn-plant-pill">${escapeHtml(item.plant)}</span></td>
                    <td>
                        <div class="sn-date-cell">
                            <div class="sn-cal-tile">
                                <span class="sn-cal-month">${escapeHtml(parsed?.monthShort || '—')}</span>
                                <span class="sn-cal-day">${escapeHtml(parsed ? String(parsed.day).padStart(2, '0') : '—')}</span>
                                <span class="sn-cal-year">${escapeHtml(parsed?.year || '')}</span>
                            </div>
                            <span class="sn-day-name">${escapeHtml(parsed?.dayName || '—')}</span>
                        </div>
                    </td>
                    <td class="sn-time-cell">
                        <strong>${escapeHtml(item.time_start || '—')}</strong>
                        <span>${escapeHtml(item.time_label || '')}</span>
                    </td>
                    <td class="sn-desc-cell">
                        <strong>${escapeHtml(item.description || item.title || '—')}</strong>
                        <small>${escapeHtml(item.location || '')}</small>
                    </td>
                    <td>${agendaList}</td>
                    <td>${statusBadge}</td>
                    <td class="sn-col-action">
                        <div class="sn-action-wrap">
                            <button type="button" class="sn-btn sn-btn--pill" data-sn-action="preview-meeting" data-id="${item.id}">Lihat PDF</button>
                            ${manageButtons}
                        </div>
                    </td>
                </tr>`;
            }).join('');
        }

        renderPager(pagerEl, page, totalPages, (nextPage) => {
            state.pages[category] = nextPage;
            renderMeetingCategory(category);
        });
    };

    const renderTorTab = () => {
        const container = q('[data-sn-tor-view]');
        if (!container) return;

        const keyword = state.search.trim().toLowerCase();
        const allTors = state.tors;
        const filtered = keyword === '' ? allTors : allTors.filter((tor) => {
            const haystack = [
                tor.plant,
                tor.doc_number,
                tor.title,
                tor.prepared_by_name,
                tor.approved_by_name,
                tor.background,
            ].join(' ').toLowerCase();
            return haystack.includes(keyword);
        });

        const kpi = state.kpis?.tor || {};
        const totalComments = allTors.reduce((acc, t) => acc + Number(t.comments_count || 0), 0);
        const plantLabel = state.selectedPlant !== '' ? state.selectedPlant.toUpperCase() : 'SEMUA PLANT';
        const plantBadge = state.selectedPlant !== '' ? state.selectedPlant : 'Semua Plant';

        const setStat = (key, val) => {
            const el = q(`[data-sn-tor-stat="${key}"]`, container);
            if (el) el.textContent = val;
        };

        setStat('plantLabel', plantLabel);
        setStat('totalTor', String(allTors.length));
        setStat('statusBreakdown', `${allTors.filter((t) => !t.is_draft).length} Final · ${allTors.filter((t) => t.is_draft).length} Draf`);
        setStat('latestDate', kpi.latestDate || (allTors[0] ? (parseIso(allTors[0].tor_date)?.ddmmyyyy || '—') : '—'));
        setStat('latestMeta', kpi.latestMeta || (allTors[0]?.doc_number || allTors[0]?.plant || 'Belum ada dokumen'));
        setStat('commentsCount', String(totalComments));

        const badgeEl = q('[data-sn-tor-plant-badge]', container);
        if (badgeEl) badgeEl.textContent = plantBadge;

        const tbody = q('[data-sn-tor-body]', container);
        const emptyEl = q('[data-sn-tor-empty]', container);
        const summaryEl = q('[data-sn-tor-summary]', container);
        const pagerEl = q('[data-sn-tor-pager]', container);

        const totalPages = Math.max(1, Math.ceil(filtered.length / PER_PAGE));
        if (state.pages.tor > totalPages) state.pages.tor = totalPages;
        const page = state.pages.tor;
        const start = (page - 1) * PER_PAGE;
        const slice = filtered.slice(start, start + PER_PAGE);

        if (emptyEl) emptyEl.hidden = filtered.length > 0;
        if (summaryEl) {
            summaryEl.textContent = filtered.length === 0
                ? 'Menampilkan 0 dokumen TOR'
                : `Menampilkan ${start + 1}–${start + slice.length} dari ${filtered.length} dokumen TOR`;
        }

        if (tbody) {
            tbody.innerHTML = slice.map((tor, idx) => {
                const parsed = parseIso(tor.tor_date);
                const no = String(start + idx + 1).padStart(2, '0');
                const statusBadge = tor.is_draft
                    ? '<span class="sn-status-pill sn-status-pill--draft">Draf</span>'
                    : '<span class="sn-status-pill sn-status-pill--final">Final</span>';
                const signers = [
                    tor.prepared_by_name ? `Disusun: ${tor.prepared_by_name}` : '',
                    tor.approved_by_name ? `Disetujui: ${tor.approved_by_name}` : '',
                ].filter(Boolean).join(' · ') || '—';

                const manageButtons = state.canManage
                    ? `<button type="button" class="sn-icon-btn" data-sn-action="edit-tor" data-id="${tor.id}" aria-label="Ubah TOR" title="Ubah TOR"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                       <button type="button" class="sn-icon-btn sn-action-delete" data-sn-action="delete-tor" data-id="${tor.id}" aria-label="Hapus TOR" title="Hapus TOR"><i class="bi bi-trash3" aria-hidden="true"></i></button>`
                    : '';

                return `<tr>
                    <td>${no}</td>
                    <td><span class="sn-plant-pill">${escapeHtml(tor.plant)}</span></td>
                    <td>
                        <div class="sn-date-cell">
                            <div class="sn-cal-tile">
                                <span class="sn-cal-month">${escapeHtml(parsed?.monthShort || '—')}</span>
                                <span class="sn-cal-day">${escapeHtml(parsed ? String(parsed.day).padStart(2, '0') : '—')}</span>
                                <span class="sn-cal-year">${escapeHtml(parsed?.year || '')}</span>
                            </div>
                            <span class="sn-day-name">${escapeHtml(parsed?.dayName || '—')}</span>
                        </div>
                    </td>
                    <td class="sn-desc-cell">
                        <strong>${escapeHtml(tor.title || '—')}</strong>
                        <small>${escapeHtml(tor.doc_number || 'Tanpa nomor dokumen')}</small>
                    </td>
                    <td><small>${escapeHtml(signers)}</small></td>
                    <td>${statusBadge}</td>
                    <td class="sn-col-action">
                        <button type="button" class="sn-comment-btn" data-sn-action="tor-comments" data-id="${tor.id}">
                            <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                            <span>Komentar</span>
                            <span class="sn-comment-badge">${Number(tor.comments_count || 0)}</span>
                        </button>
                    </td>
                    <td class="sn-col-action">
                        <div class="sn-action-wrap">
                            <button type="button" class="sn-btn sn-btn--pill" data-sn-action="preview-tor" data-id="${tor.id}">Lihat PDF</button>
                            ${manageButtons}
                        </div>
                    </td>
                </tr>`;
            }).join('');
        }

        renderPager(pagerEl, page, totalPages, (nextPage) => {
            state.pages.tor = nextPage;
            renderTorTab();
        });
    };

    const renderAll = () => {
        renderMeetingCategory('persiapan');
        renderMeetingCategory('overhaul');
        renderTorTab();
    };

    // ==================== MOM EDITOR ====================
    const editForm = editDialog ? q('[data-sn-edit-form]', editDialog) : null;
    const editRowsBody = editDialog ? q('[data-sn-edit-rows]', editDialog) : null;
    const editRowTemplate = q('[data-sn-row-template]');
    const editErrorEl = editDialog ? q('[data-sn-edit-error]', editDialog) : null;

    const clearPhotoObjectUrls = () => {
        ['foto1', 'foto2', 'daftar_hadir'].forEach((slot) => {
            if (state.photoObjectUrls[slot]) {
                URL.revokeObjectURL(state.photoObjectUrls[slot]);
                state.photoObjectUrls[slot] = null;
            }
        });
    };

    const setPhotoSlotUI = (slot, { url = null, name = null, removed = false } = {}) => {
        if (!editDialog) return;
        const statusEl = q(`[data-sn-photo-status="${slot}"]`, editDialog);
        const thumbEl = q(`[data-sn-photo-thumb="${slot}"]`, editDialog);
        const removeBtn = q(`[data-sn-photo-remove="${slot}"]`, editDialog);

        if (url && !removed) {
            if (thumbEl) {
                thumbEl.innerHTML = `<img src="${escapeHtml(url)}" alt="${escapeHtml(slot)}">`;
                thumbEl.hidden = false;
            }
            if (statusEl) statusEl.textContent = name || 'Foto terunggah';
            if (removeBtn) removeBtn.hidden = false;
        } else {
            if (thumbEl) {
                thumbEl.innerHTML = '';
                thumbEl.hidden = true;
            }
            if (statusEl) statusEl.textContent = removed ? 'Foto akan dihapus saat disimpan' : 'Belum ada foto';
            if (removeBtn) removeBtn.hidden = true;
        }
    };

    const renumberMeetingRows = () => {
        if (!editRowsBody) return;
        qa('[data-sn-item-row]', editRowsBody).forEach((tr, idx) => {
            const noCell = q('[data-sn-row-no]', tr);
            if (noCell) noCell.textContent = String(idx + 1);
        });
    };

    const appendMeetingRow = (item = {}) => {
        if (!editRowsBody || !editRowTemplate) return;
        const fragment = editRowTemplate.content.cloneNode(true);
        const tr = fragment.querySelector('[data-sn-item-row]');
        if (!tr) return;
        q('[data-item-col="deskripsi"]', tr).value = item.deskripsi || '';
        q('[data-item-col="masalah"]', tr).value = item.masalah || '';
        q('[data-item-col="tindak_lanjut"]', tr).value = item.tindak_lanjut || '';
        q('[data-item-col="note"]', tr).value = item.note || '';
        q('[data-item-col="pic"]', tr).value = item.pic || '';
        editRowsBody.appendChild(tr);
        renumberMeetingRows();
    };

    const openMeetingModal = (meeting = null) => {
        if (!editDialog || !editForm) return;
        clearPhotoObjectUrls();
        state.photoPendingRemove = { foto1: false, foto2: false, daftar_hadir: false };
        state.editingMeetingId = meeting ? meeting.id : null;
        if (editErrorEl) {
            editErrorEl.hidden = true;
            editErrorEl.textContent = '';
        }

        const heading = q('[data-sn-edit-heading]', editDialog);
        const meta = q('[data-sn-edit-meta]', editDialog);
        if (heading) heading.textContent = meeting ? 'Ubah Notulen Rapat' : 'Tambah Notulen Rapat';
        if (meta) {
            meta.textContent = meeting
                ? `${meeting.title || 'Notulen Rapat'} · ${meeting.plant}`
                : 'Isi rincian Minutes of Meeting (Format PDF Resmi 4 Halaman)';
        }

        editForm.reset();
        const defaultCategory = meeting?.category || (state.activeTab === 'overhaul' ? 'overhaul' : 'persiapan');
        const defaultPlant = meeting?.plant || state.selectedPlant || state.plants[0] || 'Tonasa 5';
        const defaultYear = meeting?.year || state.selectedYear || new Date().getFullYear();

        editForm.elements.category.value = defaultCategory;
        editForm.elements.plant.value = defaultPlant;
        editForm.elements.year.value = String(defaultYear);
        editForm.elements.title.value = meeting?.title || '';
        editForm.elements.meeting_date.value = meeting?.meeting_date || todayIso();
        editForm.elements.time_label.value = meeting?.time_label || '09:00 WITA - Selesai';
        editForm.elements.location.value = meeting?.location || '';
        editForm.elements.description.value = meeting?.description || '';
        editForm.elements.agenda.value = Array.isArray(meeting?.agenda) ? meeting.agenda.join('\n') : '';
        editForm.elements.leader.value = meeting?.leader || '';
        editForm.elements.secretary.value = meeting?.secretary || '';
        editForm.elements.hse.value = (Array.isArray(meeting?.hse) && meeting.hse.length > 0 ? meeting.hse : state.defaultHse).join('\n');
        editForm.elements.footer_note.value = meeting?.footer_note || '';
        editForm.elements.sign_city.value = meeting?.sign_city || 'Pangkep';
        editForm.elements.sign_date.value = meeting?.sign_date || meeting?.meeting_date || todayIso();

        if (editRowsBody) {
            editRowsBody.innerHTML = '';
            const items = Array.isArray(meeting?.items) && meeting.items.length > 0 ? meeting.items : [{}];
            items.forEach((row) => appendMeetingRow(row));
        }

        ['foto1', 'foto2', 'daftar_hadir'].forEach((slot) => {
            const att = meeting?.attachments?.[slot];
            setPhotoSlotUI(slot, { url: att?.url || null, name: att?.name || null });
        });

        editDialog.showModal();
    };

    const collectMeetingFormObject = () => {
        const items = editRowsBody
            ? qa('[data-sn-item-row]', editRowsBody).map((tr) => ({
                deskripsi: q('[data-item-col="deskripsi"]', tr)?.value.trim() || '',
                masalah: q('[data-item-col="masalah"]', tr)?.value.trim() || '',
                tindak_lanjut: q('[data-item-col="tindak_lanjut"]', tr)?.value.trim() || '',
                note: q('[data-item-col="note"]', tr)?.value.trim() || '',
                pic: q('[data-item-col="pic"]', tr)?.value.trim() || '',
            })).filter((r) => r.deskripsi || r.masalah || r.tindak_lanjut || r.note || r.pic)
            : [];

        const existing = state.editingMeetingId
            ? state.meetings.find((m) => Number(m.id) === Number(state.editingMeetingId))
            : null;

        const attachments = {};
        ['foto1', 'foto2', 'daftar_hadir'].forEach((slot) => {
            if (state.photoObjectUrls[slot]) {
                attachments[slot] = { url: state.photoObjectUrls[slot], name: 'Lampiran baru' };
            } else if (!state.photoPendingRemove[slot] && existing?.attachments?.[slot]?.url) {
                attachments[slot] = existing.attachments[slot];
            } else {
                attachments[slot] = { url: null, name: null };
            }
        });

        return {
            id: existing?.id || null,
            category: editForm.elements.category.value,
            plant: editForm.elements.plant.value,
            year: Number(editForm.elements.year.value || state.selectedYear),
            title: editForm.elements.title.value.trim(),
            meeting_date: editForm.elements.meeting_date.value,
            time_label: editForm.elements.time_label.value.trim(),
            location: editForm.elements.location.value.trim(),
            description: editForm.elements.description.value.trim(),
            agenda: editForm.elements.agenda.value.split(/\r?\n/).map((s) => s.trim()).filter(Boolean),
            leader: editForm.elements.leader.value.trim(),
            secretary: editForm.elements.secretary.value.trim(),
            hse: editForm.elements.hse.value.split(/\r?\n/).map((s) => s.trim()).filter(Boolean),
            footer_note: editForm.elements.footer_note.value.trim(),
            sign_city: editForm.elements.sign_city.value.trim() || 'Pangkep',
            sign_date: editForm.elements.sign_date.value || editForm.elements.meeting_date.value,
            items,
            attachments,
            pdf_url: existing?.pdf_url || '',
            pdf_inline_url: existing?.pdf_inline_url || '',
        };
    };

    const submitMeetingForm = async (isDraft) => {
        if (!editForm || state.saving) return;
        if (editErrorEl) {
            editErrorEl.hidden = true;
            editErrorEl.textContent = '';
        }

        const draftBtn = q('[data-sn-save-draft]', editDialog);
        const finalBtn = q('[data-sn-save-final]', editDialog);
        state.saving = true;
        if (draftBtn) draftBtn.disabled = true;
        if (finalBtn) finalBtn.disabled = true;

        try {
            const payload = collectMeetingFormObject();
            const fd = new FormData();
            fd.append('category', payload.category);
            fd.append('plant', payload.plant);
            fd.append('year', String(payload.year));
            fd.append('title', payload.title);
            fd.append('meeting_date', payload.meeting_date);
            fd.append('time_label', payload.time_label);
            fd.append('location', payload.location);
            fd.append('description', payload.description);
            fd.append('agenda', JSON.stringify(payload.agenda));
            fd.append('leader', payload.leader);
            fd.append('secretary', payload.secretary);
            fd.append('hse', JSON.stringify(payload.hse));
            fd.append('footer_note', payload.footer_note);
            fd.append('sign_city', payload.sign_city);
            fd.append('sign_date', payload.sign_date || '');
            fd.append('items', JSON.stringify(payload.items));
            fd.append('is_draft', isDraft ? '1' : '0');
            fd.append('filter_year', String(state.selectedYear));
            fd.append('filter_plant', state.selectedPlant);

            ['foto1', 'foto2', 'daftar_hadir'].forEach((slot) => {
                const input = q(`[data-sn-photo="${slot}"]`, editDialog);
                const file = input?.files?.[0] || null;
                if (file) {
                    if (file.size > MAX_PHOTO_BYTES) {
                        throw new Error(`Ukuran berkas ${slot} melebihi batas 5 MB.`);
                    }
                    fd.append(slot, file);
                } else if (state.photoPendingRemove[slot]) {
                    fd.append(`remove_${slot}`, '1');
                }
            });

            let url = state.endpoints.meetingsStore;
            if (state.editingMeetingId) {
                url = `${state.endpoints.meetingsBase}/${state.editingMeetingId}`;
                fd.append('_method', 'PUT');
            }

            const res = await apiRequest(url, { method: 'POST', body: fd });
            editDialog.close();
            clearPhotoObjectUrls();
            syncStateFromServer(res?.data);
            setActiveTab(payload.category);
            showToast(res?.message || 'Notulen rapat berhasil disimpan.');
        } catch (err) {
            if (editErrorEl) {
                editErrorEl.textContent = err.message || 'Gagal menyimpan notulen rapat.';
                editErrorEl.hidden = false;
            }
        } finally {
            state.saving = false;
            if (draftBtn) draftBtn.disabled = false;
            if (finalBtn) finalBtn.disabled = false;
        }
    };

    const deleteMeeting = async (id) => {
        const target = state.meetings.find((m) => Number(m.id) === Number(id));
        if (!target) return;
        if (!window.confirm(`Hapus notulen "${target.title || target.description}"? Seluruh poin pembahasan dan lampiran fotonya juga akan dihapus.`)) {
            return;
        }

        try {
            const params = new URLSearchParams({
                filter_year: String(state.selectedYear),
                filter_plant: state.selectedPlant,
            });
            const res = await apiRequest(`${state.endpoints.meetingsBase}/${id}?${params.toString()}`, {
                method: 'DELETE',
            });
            syncStateFromServer(res?.data);
            showToast(res?.message || 'Notulen rapat berhasil dihapus.');
        } catch (err) {
            showToast(err.message || 'Gagal menghapus notulen rapat.', true);
        }
    };

    // ==================== TOR EDITOR ====================
    const torForm = torEditDialog ? q('[data-sn-tor-form]', torEditDialog) : null;
    const rundownBody = torEditDialog ? q('[data-sn-rundown-rows]', torEditDialog) : null;
    const rundownTemplate = q('[data-sn-rundown-template]');
    const torErrorEl = torEditDialog ? q('[data-sn-tor-error]', torEditDialog) : null;

    const renumberRundownRows = () => {
        if (!rundownBody) return;
        qa('[data-sn-rundown-row]', rundownBody).forEach((tr, idx) => {
            const noCell = q('[data-sn-rundown-no]', tr);
            if (noCell) noCell.textContent = String(idx + 1);
        });
    };

    const appendRundownRow = (row = {}) => {
        if (!rundownBody || !rundownTemplate) return;
        const fragment = rundownTemplate.content.cloneNode(true);
        const tr = fragment.querySelector('[data-sn-rundown-row]');
        if (!tr) return;
        q('[data-rundown-col="waktu"]', tr).value = row.waktu || '';
        q('[data-rundown-col="kegiatan"]', tr).value = row.kegiatan || '';
        q('[data-rundown-col="pic"]', tr).value = row.pic || '';
        rundownBody.appendChild(tr);
        renumberRundownRows();
    };

    const openTorModal = (tor = null) => {
        if (!torEditDialog || !torForm) return;
        state.editingTorId = tor ? tor.id : null;
        if (torErrorEl) {
            torErrorEl.hidden = true;
            torErrorEl.textContent = '';
        }

        const heading = q('[data-sn-tor-edit-heading]', torEditDialog);
        if (heading) heading.textContent = tor ? 'Ubah Term of Reference (TOR)' : 'Tambah Term of Reference (TOR)';

        torForm.reset();
        torForm.elements.plant.value = tor?.plant || state.selectedPlant || state.plants[0] || 'Tonasa 5';
        torForm.elements.year.value = String(tor?.year || state.selectedYear || new Date().getFullYear());
        torForm.elements.doc_number.value = tor?.doc_number || '';
        torForm.elements.tor_date.value = tor?.tor_date || todayIso();
        torForm.elements.title.value = tor?.title || '';
        torForm.elements.background.value = tor?.background || '';
        torForm.elements.objectives.value = tor?.objectives || '';
        torForm.elements.schedule_venue.value = tor?.schedule_venue || '';
        torForm.elements.participants.value = tor?.participants || '';
        torForm.elements.discussion_agenda.value = tor?.discussion_agenda || '';
        torForm.elements.expected_output.value = tor?.expected_output || '';
        torForm.elements.supporting_docs.value = tor?.supporting_docs || '';
        torForm.elements.closing.value = tor?.closing || '';
        torForm.elements.sign_city.value = tor?.sign_city || 'Pangkep';
        torForm.elements.sign_date.value = tor?.sign_date || tor?.tor_date || todayIso();
        torForm.elements.prepared_by_name.value = tor?.prepared_by_name || '';
        torForm.elements.prepared_by_title.value = tor?.prepared_by_title || '';
        torForm.elements.approved_by_name.value = tor?.approved_by_name || '';
        torForm.elements.approved_by_title.value = tor?.approved_by_title || '';

        if (rundownBody) {
            rundownBody.innerHTML = '';
            const rows = Array.isArray(tor?.rundown) && tor.rundown.length > 0 ? tor.rundown : [{}];
            rows.forEach((r) => appendRundownRow(r));
        }

        torEditDialog.showModal();
    };

    const submitTorForm = async (isDraft) => {
        if (!torForm || state.saving) return;
        if (torErrorEl) {
            torErrorEl.hidden = true;
            torErrorEl.textContent = '';
        }

        const draftBtn = q('[data-sn-tor-save-draft]', torEditDialog);
        const finalBtn = q('[data-sn-tor-save-final]', torEditDialog);
        state.saving = true;
        if (draftBtn) draftBtn.disabled = true;
        if (finalBtn) finalBtn.disabled = true;

        try {
            const rundown = rundownBody
                ? qa('[data-sn-rundown-row]', rundownBody).map((tr) => ({
                    waktu: q('[data-rundown-col="waktu"]', tr)?.value.trim() || '',
                    kegiatan: q('[data-rundown-col="kegiatan"]', tr)?.value.trim() || '',
                    pic: q('[data-rundown-col="pic"]', tr)?.value.trim() || '',
                })).filter((r) => r.waktu || r.kegiatan || r.pic)
                : [];

            const body = {
                year: Number(torForm.elements.year.value || state.selectedYear),
                plant: torForm.elements.plant.value,
                doc_number: torForm.elements.doc_number.value.trim(),
                tor_date: torForm.elements.tor_date.value,
                title: torForm.elements.title.value.trim(),
                background: torForm.elements.background.value.trim(),
                objectives: torForm.elements.objectives.value.trim(),
                schedule_venue: torForm.elements.schedule_venue.value.trim(),
                participants: torForm.elements.participants.value.trim(),
                discussion_agenda: torForm.elements.discussion_agenda.value.trim(),
                rundown,
                expected_output: torForm.elements.expected_output.value.trim(),
                supporting_docs: torForm.elements.supporting_docs.value.trim(),
                closing: torForm.elements.closing.value.trim(),
                sign_city: torForm.elements.sign_city.value.trim() || 'Pangkep',
                sign_date: torForm.elements.sign_date.value || torForm.elements.tor_date.value,
                prepared_by_name: torForm.elements.prepared_by_name.value.trim(),
                prepared_by_title: torForm.elements.prepared_by_title.value.trim(),
                approved_by_name: torForm.elements.approved_by_name.value.trim(),
                approved_by_title: torForm.elements.approved_by_title.value.trim(),
                is_draft: Boolean(isDraft),
                filter_year: state.selectedYear,
                filter_plant: state.selectedPlant,
            };

            const isEdit = Boolean(state.editingTorId);
            const url = isEdit ? `${state.endpoints.torsBase}/${state.editingTorId}` : state.endpoints.torsStore;
            const res = await apiRequest(url, {
                method: isEdit ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body),
            });

            torEditDialog.close();
            syncStateFromServer(res?.data);
            setActiveTab('tor');
            showToast(res?.message || 'Term of Reference (TOR) berhasil disimpan.');
        } catch (err) {
            if (torErrorEl) {
                torErrorEl.textContent = err.message || 'Gagal menyimpan dokumen TOR.';
                torErrorEl.hidden = false;
            }
        } finally {
            state.saving = false;
            if (draftBtn) draftBtn.disabled = false;
            if (finalBtn) finalBtn.disabled = false;
        }
    };

    const deleteTor = async (id) => {
        const target = state.tors.find((t) => Number(t.id) === Number(id));
        if (!target) return;
        if (!window.confirm(`Hapus dokumen TOR "${target.title}"? Seluruh komentar review pada TOR ini juga akan dihapus.`)) {
            return;
        }

        try {
            const params = new URLSearchParams({
                filter_year: String(state.selectedYear),
                filter_plant: state.selectedPlant,
            });
            const res = await apiRequest(`${state.endpoints.torsBase}/${id}?${params.toString()}`, {
                method: 'DELETE',
            });
            syncStateFromServer(res?.data);
            showToast(res?.message || 'Dokumen TOR berhasil dihapus.');
        } catch (err) {
            showToast(err.message || 'Gagal menghapus dokumen TOR.', true);
        }
    };

    // ==================== TOR COMMENTS MODAL ====================
    const commentForm = commentsDialog ? q('[data-sn-comment-form]', commentsDialog) : null;
    const commentListEl = commentsDialog ? q('[data-sn-comment-list]', commentsDialog) : null;
    const commentEmptyEl = commentsDialog ? q('[data-sn-comment-empty]', commentsDialog) : null;
    const commentErrorEl = commentsDialog ? q('[data-sn-comment-error]', commentsDialog) : null;
    const commentCounterEl = commentsDialog ? q('[data-sn-comment-counter]', commentsDialog) : null;
    const commentCancelBtn = commentsDialog ? q('[data-sn-comment-cancel-edit]', commentsDialog) : null;
    const commentSubmitLabel = commentsDialog ? q('[data-sn-comment-submit-label]', commentsDialog) : null;
    const commentCountLabel = commentsDialog ? q('[data-sn-comments-count-label]', commentsDialog) : null;

    let currentComments = [];

    const resetCommentForm = () => {
        if (!commentForm) return;
        commentForm.reset();
        commentForm.elements.comment_id.value = '';
        commentForm.elements.comment_date.value = todayIso();
        commentForm.elements.author_name.value = state.currentUserName || '';
        commentForm.elements.status.value = 'Open';
        if (commentCounterEl) commentCounterEl.textContent = '0 / 1000';
        if (commentCancelBtn) commentCancelBtn.hidden = true;
        if (commentSubmitLabel) commentSubmitLabel.textContent = 'Tambah Komentar';
        if (commentErrorEl) {
            commentErrorEl.hidden = true;
            commentErrorEl.textContent = '';
        }
    };

    const statusPillClass = (status) => {
        if (status === 'Selesai') return 'sn-status-pill--done';
        if (status === 'Ditindaklanjuti') return 'sn-status-pill--progress';
        return 'sn-status-pill--open';
    };

    const renderCommentList = (comments) => {
        currentComments = Array.isArray(comments) ? comments : [];
        if (commentCountLabel) commentCountLabel.textContent = `${currentComments.length} komentar`;
        if (commentEmptyEl) commentEmptyEl.hidden = currentComments.length > 0;
        if (!commentListEl) return;

        commentListEl.innerHTML = currentComments.map((c) => {
            const parsed = parseIso(c.comment_date);
            const actions = state.canManage
                ? `<div class="sn-comment-actions">
                    <button type="button" class="sn-icon-btn" data-sn-comment-edit="${c.id}" aria-label="Ubah komentar" title="Ubah komentar"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                    <button type="button" class="sn-icon-btn sn-action-delete" data-sn-comment-delete="${c.id}" aria-label="Hapus komentar" title="Hapus komentar"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                   </div>`
                : '';

            return `<article class="sn-comment-card">
                <div class="sn-comment-card-head">
                    <div class="sn-comment-meta">
                        <strong>${escapeHtml(c.author_name)}</strong>
                        <time>${escapeHtml(parsed?.ddmmyyyy || c.comment_date || '—')}</time>
                        <span class="sn-status-pill ${statusPillClass(c.status)}">${escapeHtml(c.status)}</span>
                    </div>
                    ${actions}
                </div>
                <p class="sn-comment-body">${escapeHtml(c.content)}</p>
            </article>`;
        }).join('');
    };

    const updateTorCommentCountInState = (torId, count) => {
        const tor = state.tors.find((t) => Number(t.id) === Number(torId));
        if (tor) {
            tor.comments_count = Number(count || 0);
            renderTorTab();
        }
    };

    const openTorCommentsModal = async (torId) => {
        const tor = state.tors.find((t) => Number(t.id) === Number(torId));
        if (!tor || !commentsDialog) return;

        state.activeCommentsTorId = tor.id;
        const metaEl = q('[data-sn-comments-meta]', commentsDialog);
        if (metaEl) {
            metaEl.textContent = `${tor.doc_number ? `${tor.doc_number} · ` : ''}${tor.title} (${tor.plant})`;
        }

        resetCommentForm();
        renderCommentList([]);
        commentsDialog.showModal();

        try {
            const res = await apiRequest(`${state.endpoints.torsBase}/${tor.id}/comments`);
            renderCommentList(res?.comments || []);
            updateTorCommentCountInState(tor.id, res?.comments_count ?? (res?.comments?.length || 0));
        } catch (err) {
            if (commentErrorEl) {
                commentErrorEl.textContent = err.message || 'Gagal memuat komentar review TOR.';
                commentErrorEl.hidden = false;
            }
        }
    };

    // ==================== 4-PAGE MOM & 2-PAGE TOR PREVIEW ====================
    const previewPagesEl = previewDialog ? q('[data-sn-preview-pages]', previewDialog) : null;
    const previewStageEl = previewDialog ? q('[data-sn-preview-stage]', previewDialog) : null;
    const previewHeadingEl = previewDialog ? q('[data-sn-preview-heading]', previewDialog) : null;
    const previewMetaEl = previewDialog ? q('[data-sn-preview-meta]', previewDialog) : null;
    const previewDownloadLink = previewDialog ? q('[data-sn-download-pdf]', previewDialog) : null;
    const previewBadgeEl = previewDialog ? q('[data-sn-preview-badge]', previewDialog) : null;
    const previewPageLabelEl = previewDialog ? q('[data-sn-preview-page-label]', previewDialog) : null;
    const previewZoomLabelEl = previewDialog ? q('[data-sn-zoom-label]', previewDialog) : null;
    const previewOpenTabBtn = previewDialog ? q('[data-sn-open-tab]', previewDialog) : null;

    const buildMomBanner = () => `
        <div class="sn-mom-topbar">
            <div class="sn-mom-banner">MINUTES OF MEETING</div>
            <div class="sn-mom-brand">
                ${state.assets.logoSig ? `<img src="${escapeHtml(state.assets.logoSig)}" alt="SIG">` : '<strong>SEMEN INDONESIA GROUP</strong>'}
            </div>
        </div>
    `;

    const buildMomItemsTable = (items, offset) => `
        <table class="sn-mom-items-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Deskripsi</th>
                    <th>Uraian Masalah</th>
                    <th>Tindak Lanjut</th>
                    <th>Note</th>
                    <th>PIC</th>
                </tr>
            </thead>
            <tbody>
                ${items.length > 0 ? items.map((row, idx) => `
                    <tr>
                        <td>${offset + idx + 1}</td>
                        <td><p class="sn-mom-pre">${escapeHtml(row.deskripsi)}</p></td>
                        <td><p class="sn-mom-pre">${escapeHtml(row.masalah)}</p></td>
                        <td><p class="sn-mom-pre">${escapeHtml(row.tindak_lanjut)}</p></td>
                        <td><p class="sn-mom-pre">${escapeHtml(row.note)}</p></td>
                        <td><p class="sn-mom-pre">${escapeHtml(row.pic)}</p></td>
                    </tr>
                `).join('') : `<tr><td>1</td><td colspan="5" style="text-align:center;color:#64748b;font-style:italic;">Belum ada poin pembahasan tercatat.</td></tr>`}
            </tbody>
        </table>
    `;

    const buildMomPreviewHtml = (meeting) => {
        const parsedDate = parseIso(meeting.meeting_date || meeting.date);
        const parsedSign = parseIso(meeting.sign_date || meeting.meeting_date || meeting.date);
        const allItems = Array.isArray(meeting.items) ? meeting.items : [];
        const firstItems = allItems.slice(0, 2);
        const restItems = allItems.slice(2);
        const agenda = Array.isArray(meeting.agenda) ? meeting.agenda : [];
        const hse = Array.isArray(meeting.hse) && meeting.hse.length > 0 ? meeting.hse : state.defaultHse;
        const foto1 = meeting.attachments?.foto1?.url;
        const foto2 = meeting.attachments?.foto2?.url;
        const daftarHadir = meeting.attachments?.daftar_hadir?.url;

        const page1 = `
            <article class="sn-mom-page" data-sn-page="1">
                ${buildMomBanner()}
                <table class="sn-mom-header-table">
                    <tr>
                        <td class="sn-mom-logo-cell" rowspan="4">
                            ${state.assets.logoSt ? `<img src="${escapeHtml(state.assets.logoSt)}" alt="PT Semen Tonasa">` : '<strong>PT SEMEN TONASA</strong>'}
                        </td>
                        <td class="sn-mom-doc-title" colspan="3">${escapeHtml(meeting.title || 'NOTULEN RAPAT')}</td>
                    </tr>
                    <tr><td class="sn-mom-label">Hari / Tanggal</td><td class="sn-mom-colon">:</td><td>${escapeHtml(parsedDate?.fullDayDate || '—')}</td></tr>
                    <tr><td class="sn-mom-label">Pukul</td><td class="sn-mom-colon">:</td><td>${escapeHtml(meeting.time_label || '—')}</td></tr>
                    <tr><td class="sn-mom-label">Tempat</td><td class="sn-mom-colon">:</td><td>${escapeHtml(meeting.location || '—')}</td></tr>
                </table>
                <table class="sn-mom-header-table">
                    <tr>
                        <td class="sn-mom-label">Agenda</td>
                        <td class="sn-mom-colon">:</td>
                        <td>${agenda.length ? `<ul class="sn-mom-list">${agenda.map((a) => `<li>${escapeHtml(a)}</li>`).join('')}</ul>` : '—'}</td>
                    </tr>
                    <tr><td class="sn-mom-label">Pimpinan Rapat</td><td class="sn-mom-colon">:</td><td>${escapeHtml(meeting.leader || '—')}</td></tr>
                    <tr><td class="sn-mom-label">Notulis</td><td class="sn-mom-colon">:</td><td>${escapeHtml(meeting.secretary || '—')}</td></tr>
                </table>
                <h3 class="sn-mom-hse-title">Informasi HSE</h3>
                <div class="sn-mom-hse-box">
                    <ul class="sn-mom-list">${hse.map((h) => `<li>${escapeHtml(h)}</li>`).join('')}</ul>
                </div>
                ${buildMomItemsTable(firstItems, 0)}
                <span class="sn-mom-page-num">1 / 4</span>
            </article>
        `;

        const page2 = `
            <article class="sn-mom-page" data-sn-page="2">
                ${buildMomBanner()}
                ${restItems.length > 0
                    ? buildMomItemsTable(restItems, 2)
                    : '<div style="border:1px solid #cbd5e1;padding:.8rem;text-align:center;color:#64748b;margin-bottom:1rem;">Seluruh poin pembahasan telah dicantumkan pada Halaman 1.</div>'}
                <div class="sn-mom-note-box">
                    <strong>Note :</strong>
                    <p class="sn-mom-pre">${escapeHtml(meeting.footer_note || '—')}</p>
                </div>
                <div class="sn-mom-sign-wrap">
                    <table class="sn-mom-sign-table">
                        <tr>
                            <td><strong>${escapeHtml(meeting.sign_city || 'Pangkep')}</strong></td>
                            <td>${escapeHtml(parsedSign?.longDate || '—')}</td>
                        </tr>
                        <tr>
                            <td colspan="2" class="sn-mom-sign-space">
                                <small>TTD</small>
                                <strong>${escapeHtml(meeting.leader || 'Pimpinan Rapat')}</strong>
                            </td>
                        </tr>
                    </table>
                </div>
                <span class="sn-mom-page-num">2 / 4</span>
            </article>
        `;

        const page3 = `
            <article class="sn-mom-page" data-sn-page="3">
                ${buildMomBanner()}
                <h3 class="sn-mom-lampiran-title">LAMPIRAN 1 — DOKUMENTASI RAPAT</h3>
                <section class="sn-mom-attach-sec">
                    <h4>A. Dokumentasi Rapat</h4>
                    <div class="sn-mom-frame">
                        <div class="sn-mom-frame-head">Foto 1</div>
                        <div class="sn-mom-frame-body">${foto1 ? `<img src="${escapeHtml(foto1)}" alt="Foto 1">` : '<span>Belum ada foto</span>'}</div>
                    </div>
                    <div class="sn-mom-frame">
                        <div class="sn-mom-frame-head">Foto 2</div>
                        <div class="sn-mom-frame-body">${foto2 ? `<img src="${escapeHtml(foto2)}" alt="Foto 2">` : '<span>Belum ada foto</span>'}</div>
                    </div>
                </section>
                <span class="sn-mom-page-num">3 / 4</span>
            </article>
        `;

        const page4 = `
            <article class="sn-mom-page" data-sn-page="4">
                ${buildMomBanner()}
                <h3 class="sn-mom-lampiran-title">LAMPIRAN 2 — DAFTAR HADIR RAPAT</h3>
                <section class="sn-mom-attach-sec">
                    <h4>B. Daftar Hadir Rapat</h4>
                    <div class="sn-mom-frame">
                        <div class="sn-mom-frame-head">Foto Daftar Hadir</div>
                        <div class="sn-mom-frame-body sn-mom-frame-body--tall">${daftarHadir ? `<img src="${escapeHtml(daftarHadir)}" alt="Daftar Hadir">` : '<span>Belum ada foto daftar hadir</span>'}</div>
                    </div>
                </section>
                <span class="sn-mom-page-num">4 / 4</span>
            </article>
        `;

        return page1 + page2 + page3 + page4;
    };

    const buildTorPreviewHtml = (tor) => {
        const parsedDate = parseIso(tor.tor_date);
        const parsedSign = parseIso(tor.sign_date || tor.tor_date);
        const rundown = Array.isArray(tor.rundown) ? tor.rundown : [];

        const head = `
            <div class="sn-tor-preview-head">
                <div>${state.assets.logoSt ? `<img src="${escapeHtml(state.assets.logoSt)}" alt="PT Semen Tonasa">` : '<strong>PT SEMEN TONASA</strong>'}</div>
                <div class="sn-tor-preview-center">
                    <small>PT Semen Tonasa · Manajemen Overhaul</small>
                    <strong>TERM OF REFERENCE (TOR)</strong>
                    <small>Plant ${escapeHtml(tor.plant)} · Tahun ${escapeHtml(tor.year)}</small>
                </div>
                <div style="text-align:right;">${state.assets.logoSig ? `<img src="${escapeHtml(state.assets.logoSig)}" alt="SIG">` : '<strong>SIG</strong>'}</div>
            </div>
        `;

        const page1 = `
            <article class="sn-mom-page" data-sn-page="1">
                ${head}
                <table class="sn-mom-header-table">
                    <tr>
                        <td class="sn-mom-label">Nomor Dokumen</td>
                        <td>${escapeHtml(tor.doc_number || '—')}</td>
                        <td class="sn-mom-label">Tanggal</td>
                        <td>${escapeHtml(parsedDate?.longDate || '—')}</td>
                    </tr>
                </table>
                <div class="sn-tor-preview-banner">${escapeHtml(tor.title || 'TERM OF REFERENCE')}</div>
                <div class="sn-tor-preview-sec"><h4>1. Latar Belakang</h4><p class="sn-mom-pre">${escapeHtml(tor.background || '—')}</p></div>
                <div class="sn-tor-preview-sec"><h4>2. Maksud &amp; Tujuan</h4><p class="sn-mom-pre">${escapeHtml(tor.objectives || '—')}</p></div>
                <div class="sn-tor-preview-sec"><h4>3. Waktu &amp; Tempat</h4><p class="sn-mom-pre">${escapeHtml(tor.schedule_venue || '—')}</p></div>
                <div class="sn-tor-preview-sec"><h4>4. Peserta</h4><p class="sn-mom-pre">${escapeHtml(tor.participants || '—')}</p></div>
                <div class="sn-tor-preview-sec"><h4>5. Agenda Pembahasan</h4><p class="sn-mom-pre">${escapeHtml(tor.discussion_agenda || '—')}</p></div>
                <span class="sn-mom-page-num">1 / 2</span>
            </article>
        `;

        const page2 = `
            <article class="sn-mom-page" data-sn-page="2">
                ${head}
                <div class="sn-tor-preview-sec">
                    <h4>6. Susunan Acara</h4>
                    <table class="sn-mom-items-table">
                        <thead><tr><th>No</th><th>Waktu</th><th>Kegiatan</th><th>PIC</th></tr></thead>
                        <tbody>
                            ${rundown.length > 0 ? rundown.map((r, i) => `
                                <tr>
                                    <td>${i + 1}</td>
                                    <td>${escapeHtml(r.waktu || '—')}</td>
                                    <td>${escapeHtml(r.kegiatan || '—')}</td>
                                    <td>${escapeHtml(r.pic || '—')}</td>
                                </tr>
                            `).join('') : '<tr><td>1</td><td colspan="3" style="text-align:center;color:#64748b;font-style:italic;">Belum ada susunan acara tercatat.</td></tr>'}
                        </tbody>
                    </table>
                </div>
                <div class="sn-tor-preview-sec"><h4>7. Output yang Diharapkan</h4><p class="sn-mom-pre">${escapeHtml(tor.expected_output || '—')}</p></div>
                <div class="sn-tor-preview-sec"><h4>8. Dokumen Pendukung</h4><p class="sn-mom-pre">${escapeHtml(tor.supporting_docs || '—')}</p></div>
                <div class="sn-tor-preview-sec"><h4>9. Penutup</h4><p class="sn-mom-pre">${escapeHtml(tor.closing || '—')}</p></div>
                <p style="text-align:right;margin:.8rem 0 .35rem;">${escapeHtml(tor.sign_city || 'Pangkep')}, ${escapeHtml(parsedSign?.longDate || '—')}</p>
                <table class="sn-tor-sign-grid">
                    <tr>
                        <td>
                            <strong>Disusun Oleh,</strong>
                            <div class="sn-tor-sign-gap"></div>
                            <strong style="text-decoration:underline;">${escapeHtml(tor.prepared_by_name || '..........................')}</strong>
                            <div style="color:#64748b;font-size:.68rem;">${escapeHtml(tor.prepared_by_title || 'Penyusun Dokumen')}</div>
                        </td>
                        <td>
                            <strong>Disetujui Oleh,</strong>
                            <div class="sn-tor-sign-gap"></div>
                            <strong style="text-decoration:underline;">${escapeHtml(tor.approved_by_name || '..........................')}</strong>
                            <div style="color:#64748b;font-size:.68rem;">${escapeHtml(tor.approved_by_title || 'Pimpinan / Approver')}</div>
                        </td>
                    </tr>
                </table>
                <span class="sn-mom-page-num">2 / 2</span>
            </article>
        `;

        return page1 + page2;
    };

    const syncPreviewControls = () => {
        const { page, totalPages, zoom } = state.preview;
        if (previewBadgeEl) previewBadgeEl.textContent = `Halaman ${page} / ${totalPages}`;
        if (previewPageLabelEl) previewPageLabelEl.textContent = `Halaman ${page} dari ${totalPages}`;
        if (previewZoomLabelEl) previewZoomLabelEl.textContent = `${zoom}%`;
        if (previewPagesEl) {
            previewPagesEl.style.transform = zoom === 100 ? '' : `scale(${zoom / 100})`;
        }
    };

    const openPreview = (kind, record) => {
        if (!previewDialog || !previewPagesEl || !record) return;
        const isTor = kind === 'tor';
        state.preview = {
            kind,
            record,
            page: 1,
            totalPages: isTor ? 2 : 4,
            zoom: 100,
        };

        if (previewHeadingEl) {
            previewHeadingEl.textContent = isTor ? 'Pratinjau Term of Reference (TOR)' : 'Pratinjau Notulen PDF';
        }
        if (previewMetaEl) {
            const d = parseIso(isTor ? record.tor_date : (record.meeting_date || record.date));
            previewMetaEl.textContent = isTor
                ? `${record.doc_number ? `${record.doc_number} · ` : ''}${record.title || ''} · ${d?.ddmmyyyy || ''}`
                : `${record.title || ''} · ${d?.fullDayDate || ''} · ${record.time_label || ''}`;
        }

        if (previewDownloadLink) {
            if (record.pdf_url) {
                previewDownloadLink.href = record.pdf_url;
                previewDownloadLink.hidden = false;
            } else {
                previewDownloadLink.hidden = true;
            }
        }
        if (previewOpenTabBtn) {
            previewOpenTabBtn.hidden = !record.pdf_inline_url;
        }

        previewPagesEl.innerHTML = isTor ? buildTorPreviewHtml(record) : buildMomPreviewHtml(record);
        syncPreviewControls();

        if (!previewDialog.open) previewDialog.showModal();
        if (previewStageEl) previewStageEl.scrollTop = 0;
    };

    const printPreview = () => {
        if (!previewPagesEl) return;
        let sheet = document.querySelector('.sn-print-sheet');
        if (!sheet) {
            sheet = document.createElement('div');
            sheet.className = 'sn-print-sheet';
            document.body.appendChild(sheet);
        }
        sheet.innerHTML = previewPagesEl.innerHTML;
        document.body.classList.add('sn-printing');
        window.print();
        setTimeout(() => {
            document.body.classList.remove('sn-printing');
            sheet.innerHTML = '';
        }, 300);
    };

    // ==================== EVENT WIRING ====================
    qa('[data-sn-tab]').forEach((btn) => {
        btn.addEventListener('click', () => setActiveTab(btn.dataset.snTab));
    });

    yearSelect?.addEventListener('change', () => {
        state.selectedYear = Number(yearSelect.value);
        loadFilteredData();
    });

    plantSelect?.addEventListener('change', () => {
        state.selectedPlant = plantSelect.value;
        loadFilteredData();
    });

    searchInput?.addEventListener('input', () => {
        state.search = searchInput.value;
        state.pages = { persiapan: 1, overhaul: 1, tor: 1 };
        renderAll();
    });

    addBtn?.addEventListener('click', () => {
        if (!state.canManage) return;
        if (state.activeTab === 'tor') {
            openTorModal(null);
        } else {
            openMeetingModal(null);
        }
    });

    root.addEventListener('click', (event) => {
        const actionEl = event.target.closest('[data-sn-action]');
        if (actionEl) {
            const action = actionEl.dataset.snAction;
            const id = Number(actionEl.dataset.id);
            if (action === 'preview-meeting') {
                const meeting = state.meetings.find((m) => Number(m.id) === id);
                if (meeting) openPreview('mom', meeting);
            } else if (action === 'edit-meeting' && state.canManage) {
                const meeting = state.meetings.find((m) => Number(m.id) === id);
                if (meeting) openMeetingModal(meeting);
            } else if (action === 'delete-meeting' && state.canManage) {
                deleteMeeting(id);
            } else if (action === 'preview-tor') {
                const tor = state.tors.find((t) => Number(t.id) === id);
                if (tor) openPreview('tor', tor);
            } else if (action === 'edit-tor' && state.canManage) {
                const tor = state.tors.find((t) => Number(t.id) === id);
                if (tor) openTorModal(tor);
            } else if (action === 'delete-tor' && state.canManage) {
                deleteTor(id);
            } else if (action === 'tor-comments') {
                openTorCommentsModal(id);
            }
            return;
        }

        const closeBtn = event.target.closest('[data-sn-close]');
        if (closeBtn) {
            const dlg = closeBtn.closest('dialog');
            if (dlg?.open) dlg.close();
            return;
        }

        const removeRowBtn = event.target.closest('[data-sn-remove-row]');
        if (removeRowBtn) {
            removeRowBtn.closest('[data-sn-item-row]')?.remove();
            renumberMeetingRows();
            return;
        }

        const removeRundownBtn = event.target.closest('[data-sn-remove-rundown]');
        if (removeRundownBtn) {
            removeRundownBtn.closest('[data-sn-rundown-row]')?.remove();
            renumberRundownRows();
            return;
        }

        const removePhotoBtn = event.target.closest('[data-sn-photo-remove]');
        if (removePhotoBtn && editDialog) {
            const slot = removePhotoBtn.dataset.snPhotoRemove;
            state.photoPendingRemove[slot] = true;
            if (state.photoObjectUrls[slot]) {
                URL.revokeObjectURL(state.photoObjectUrls[slot]);
                state.photoObjectUrls[slot] = null;
            }
            const input = q(`[data-sn-photo="${slot}"]`, editDialog);
            if (input) input.value = '';
            setPhotoSlotUI(slot, { removed: true });
            return;
        }

        const editCommentBtn = event.target.closest('[data-sn-comment-edit]');
        if (editCommentBtn && commentForm) {
            const commentId = Number(editCommentBtn.dataset.snCommentEdit);
            const found = currentComments.find((c) => Number(c.id) === commentId);
            if (found) {
                commentForm.elements.comment_id.value = String(found.id);
                commentForm.elements.comment_date.value = found.comment_date || todayIso();
                commentForm.elements.author_name.value = found.author_name || '';
                commentForm.elements.status.value = found.status || 'Open';
                commentForm.elements.content.value = found.content || '';
                if (commentCounterEl) commentCounterEl.textContent = `${found.content.length} / 1000`;
                if (commentCancelBtn) commentCancelBtn.hidden = false;
                if (commentSubmitLabel) commentSubmitLabel.textContent = 'Simpan Perubahan';
            }
            return;
        }

        const deleteCommentBtn = event.target.closest('[data-sn-comment-delete]');
        if (deleteCommentBtn && state.canManage) {
            const commentId = Number(deleteCommentBtn.dataset.snCommentDelete);
            if (!window.confirm('Hapus komentar review TOR ini?')) return;
            apiRequest(`${state.endpoints.torCommentsBase}/${commentId}`, { method: 'DELETE' })
                .then((res) => {
                    renderCommentList(res?.comments || []);
                    updateTorCommentCountInState(state.activeCommentsTorId, res?.comments_count ?? 0);
                    showToast(res?.message || 'Komentar review dihapus.');
                })
                .catch((err) => {
                    if (commentErrorEl) {
                        commentErrorEl.textContent = err.message || 'Gagal menghapus komentar.';
                        commentErrorEl.hidden = false;
                    }
                });
        }
    });

    // MOM Editor events
    if (editDialog && editForm) {
        q('[data-sn-add-row]', editDialog)?.addEventListener('click', () => appendMeetingRow());
        q('[data-sn-edit-preview]', editDialog)?.addEventListener('click', () => {
            openPreview('mom', collectMeetingFormObject());
        });
        q('[data-sn-save-draft]', editDialog)?.addEventListener('click', () => submitMeetingForm(true));
        editForm.addEventListener('submit', (event) => {
            event.preventDefault();
            submitMeetingForm(false);
        });

        ['foto1', 'foto2', 'daftar_hadir'].forEach((slot) => {
            const input = q(`[data-sn-photo="${slot}"]`, editDialog);
            input?.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                if (file.size > MAX_PHOTO_BYTES) {
                    input.value = '';
                    if (editErrorEl) {
                        editErrorEl.textContent = `Ukuran berkas "${file.name}" melebihi batas maksimal 5 MB.`;
                        editErrorEl.hidden = false;
                    }
                    return;
                }
                if (state.photoObjectUrls[slot]) URL.revokeObjectURL(state.photoObjectUrls[slot]);
                state.photoObjectUrls[slot] = URL.createObjectURL(file);
                state.photoPendingRemove[slot] = false;
                setPhotoSlotUI(slot, { url: state.photoObjectUrls[slot], name: file.name });
            });
        });
    }

    // TOR Editor events
    if (torEditDialog && torForm) {
        q('[data-sn-add-rundown]', torEditDialog)?.addEventListener('click', () => appendRundownRow());
        q('[data-sn-tor-save-draft]', torEditDialog)?.addEventListener('click', () => submitTorForm(true));
        torForm.addEventListener('submit', (event) => {
            event.preventDefault();
            submitTorForm(false);
        });
    }

    // TOR Comments Form events
    if (commentForm) {
        commentForm.elements.content?.addEventListener('input', () => {
            if (commentCounterEl) {
                commentCounterEl.textContent = `${commentForm.elements.content.value.length} / 1000`;
            }
        });

        commentCancelBtn?.addEventListener('click', () => resetCommentForm());

        commentForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!state.activeCommentsTorId || state.saving) return;
            if (commentErrorEl) {
                commentErrorEl.hidden = true;
                commentErrorEl.textContent = '';
            }

            const submitBtn = q('[data-sn-comment-submit]', commentForm);
            state.saving = true;
            if (submitBtn) submitBtn.disabled = true;

            try {
                const commentId = commentForm.elements.comment_id.value.trim();
                const body = {
                    comment_date: commentForm.elements.comment_date.value,
                    author_name: commentForm.elements.author_name.value.trim(),
                    status: commentForm.elements.status.value,
                    content: commentForm.elements.content.value.trim(),
                };
                const url = commentId
                    ? `${state.endpoints.torCommentsBase}/${commentId}`
                    : `${state.endpoints.torsBase}/${state.activeCommentsTorId}/comments`;

                const res = await apiRequest(url, {
                    method: commentId ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(body),
                });

                renderCommentList(res?.comments || []);
                updateTorCommentCountInState(state.activeCommentsTorId, res?.comments_count ?? 0);
                resetCommentForm();
                showToast(res?.message || 'Komentar review tersimpan.');
            } catch (err) {
                if (commentErrorEl) {
                    commentErrorEl.textContent = err.message || 'Gagal menyimpan komentar review.';
                    commentErrorEl.hidden = false;
                }
            } finally {
                state.saving = false;
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    // Preview Modal Controls
    if (previewDialog) {
        qa('[data-sn-page-step]', previewDialog).forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = Number(btn.dataset.snPageStep || 0);
                const next = Math.min(state.preview.totalPages, Math.max(1, state.preview.page + delta));
                state.preview.page = next;
                syncPreviewControls();
                const targetPage = q(`[data-sn-page="${next}"]`, previewPagesEl);
                targetPage?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        qa('[data-sn-zoom]', previewDialog).forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = Number(btn.dataset.snZoom || 0);
                state.preview.zoom = Math.min(140, Math.max(60, state.preview.zoom + delta));
                syncPreviewControls();
            });
        });

        q('[data-sn-preview-print="print"]', previewDialog)?.addEventListener('click', printPreview);

        previewOpenTabBtn?.addEventListener('click', () => {
            const inlineUrl = state.preview.record?.pdf_inline_url;
            if (inlineUrl) {
                window.open(inlineUrl, '_blank', 'noopener');
            }
        });

        previewStageEl?.addEventListener('scroll', () => {
            const pages = qa('[data-sn-page]', previewPagesEl);
            const stageTop = previewStageEl.getBoundingClientRect().top;
            let bestPage = state.preview.page;
            let bestDist = Infinity;
            pages.forEach((p) => {
                const dist = Math.abs(p.getBoundingClientRect().top - stageTop - 20);
                if (dist < bestDist) {
                    bestDist = dist;
                    bestPage = Number(p.dataset.snPage || 1);
                }
            });
            if (bestPage !== state.preview.page) {
                state.preview.page = bestPage;
                syncPreviewControls();
            }
        });
    }

    // Initial render
    setActiveTab(state.activeTab);
    renderAll();
})();
