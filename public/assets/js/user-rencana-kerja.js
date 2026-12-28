(() => {
    const root = document.querySelector('[data-urk-root]');
    const seed = window.URK_DATA;
    if (!root || !seed) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const MAX_FILE_BYTES = 10 * 1024 * 1024;
    const rupiahFmt = new Intl.NumberFormat('id-ID');
    const qtyFmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatRupiah = (val) => `Rp ${rupiahFmt.format(Math.round(Number(val || 0)))}`;
    const formatNum = (val) => (val === null || val === undefined || val === '' ? '—' : qtyFmt.format(Number(val)));

    const state = {
        selectedYear: Number(seed.selectedYear || new Date().getFullYear()),
        selectedPlant: String(seed.selectedPlant || ''),
        activeModule: String(seed.activeModule || 'barang'),
        statusFilter: '',
        search: '',
        modules: seed.modules || {},
        periodStatus: seed.periodStatus || {},
        rowsByModule: seed.rowsByModule || {},
        summaryByModule: seed.summaryByModule || {},
        overall: seed.overall || {},
        equipmentCatalog: Array.isArray(seed.equipmentCatalog) ? seed.equipmentCatalog : [],
        endpoints: seed.endpoints || {},
        editingId: null,
        busy: false,
    };

    const q = (sel, parent = root) => parent.querySelector(sel);
    const qa = (sel, parent = root) => Array.from(parent.querySelectorAll(sel));

    const formModalEl = document.getElementById('urkFormModal');
    const detailModalEl = document.getElementById('urkDetailModal');
    const formEl = formModalEl?.querySelector('[data-urk-form]');
    const formErrorEl = formModalEl?.querySelector('[data-urk-form-error]');
    const capexItemsBody = formModalEl?.querySelector('[data-urk-capex-items]');
    const fabMaterialsBody = formModalEl?.querySelector('[data-urk-fab-materials]');

    const toast = (title, icon = 'success') => {
        if (window.Swal?.fire) {
            window.Swal.fire({ toast: true, position: 'top-end', icon, title, timer: 2600, showConfirmButton: false });
        }
    };

    const apiRequest = async (url, options = {}) => {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');
        headers.set('X-Requested-With', 'XMLHttpRequest');
        if (csrfToken && !headers.has('X-CSRF-TOKEN')) {
            headers.set('X-CSRF-TOKEN', csrfToken);
        }

        const res = await fetch(url, { credentials: 'same-origin', ...options, headers });
        const isJson = (res.headers.get('content-type') || '').includes('application/json');
        const payload = isJson ? await res.json() : null;

        if (!res.ok) {
            const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
            const err = new Error(firstErr || payload?.message || `Permintaan gagal (${res.status}).`);
            err.status = res.status;
            throw err;
        }

        return payload;
    };

    const applyServerState = (next) => {
        if (!next || typeof next !== 'object') return;
        state.selectedYear = Number(next.selectedYear || state.selectedYear);
        state.selectedPlant = String(next.selectedPlant ?? '');
        if (next.activeModule) state.activeModule = String(next.activeModule);
        state.periodStatus = next.periodStatus || state.periodStatus;
        state.rowsByModule = next.rowsByModule || {};
        state.summaryByModule = next.summaryByModule || {};
        state.overall = next.overall || {};
        if (Array.isArray(next.equipmentCatalog)) state.equipmentCatalog = next.equipmentCatalog;
        renderAll();
    };

    const fetchState = async () => {
        if (!state.endpoints.data) return;
        const params = new URLSearchParams({
            year: String(state.selectedYear),
            module: state.activeModule,
        });
        if (state.selectedPlant) params.set('plant', state.selectedPlant);

        try {
            const res = await apiRequest(`${state.endpoints.data}?${params.toString()}`);
            applyServerState(res?.data);
        } catch (err) {
            toast(err.message || 'Gagal memuat data ajuan.', 'error');
        }
    };

    const statusPillHtml = (row) => {
        if (row.is_draft) {
            return '<span class="urk-pill urk-pill--draft"><i class="bi bi-pencil-square"></i> Draf</span>';
        }
        if (row.status === 'Batal') {
            return '<span class="urk-pill urk-pill--cancelled"><i class="bi bi-x-circle"></i> Dibatalkan</span>';
        }
        if (row.status === 'Pending') {
            return '<span class="urk-pill urk-pill--pending"><i class="bi bi-hourglass-split"></i> Menunggu Evaluasi</span>';
        }
        return `<span class="urk-pill urk-pill--approved"><i class="bi bi-check2-circle"></i> ${escapeHtml(row.status_display || 'Disetujui')}</span>`;
    };

    const renderKpisAndBanner = () => {
        const ov = state.overall || {};
        const setKpi = (key, val) => {
            const el = q(`[data-urk-kpi="${key}"]`);
            if (el) el.textContent = val;
        };
        setKpi('total', String(ov.total ?? 0));
        setKpi('requestedTotal', formatRupiah(ov.requested_total ?? 0));
        setKpi('draft', String(ov.draft_count ?? 0));
        setKpi('pending', String(ov.pending_count ?? 0));
        setKpi('approved', String(ov.approved_count ?? 0));
        setKpi('approvedTotal', formatRupiah(ov.approved_total ?? 0));
        setKpi('cancelled', String(ov.cancelled_count ?? 0));

        qa('[data-urk-mod-card]').forEach((cardBtn) => {
            const mod = cardBtn.dataset.urkModCard;
            cardBtn.classList.toggle('is-active', mod === state.activeModule);

            const modSum = state.summaryByModule?.[mod] || {};
            const countEl = q(`[data-urk-card-count="${mod}"]`);
            if (countEl) countEl.textContent = `${modSum.total ?? 0} Ajuan`;

            const amtEl = q(`[data-urk-card-amount="${mod}"]`);
            if (amtEl) amtEl.textContent = formatRupiah(modSum.requested_total ?? 0);

            const chipEl = q(`[data-urk-card-period="${mod}"]`);
            const modOpen = Boolean(state.periodStatus?.[mod]?.effective_open);
            if (chipEl) {
                chipEl.className = `urk-period-chip ${modOpen ? 'is-open' : 'is-closed'}`;
                chipEl.innerHTML = `<i class="bi ${modOpen ? 'bi-unlock-fill' : 'bi-lock-fill'}"></i><span>${modOpen ? 'Dibuka' : 'Ditutup'}</span>`;
            }
        });

        qa('[data-urk-tab]').forEach((tabBtn) => {
            const mod = tabBtn.dataset.urkTab;
            const active = mod === state.activeModule;
            tabBtn.classList.toggle('active', active);
            tabBtn.setAttribute('aria-selected', active ? 'true' : 'false');

            const countEl = q(`[data-urk-tab-count="${mod}"]`);
            if (countEl) countEl.textContent = String(state.summaryByModule?.[mod]?.total ?? 0);

            const iconEl = q(`[data-urk-tab-icon="${mod}"]`);
            const open = Boolean(state.periodStatus?.[mod]?.effective_open);
            if (iconEl) {
                iconEl.className = `bi ${open ? 'bi-unlock text-success' : 'bi-lock text-danger'}`;
            }
        });

        const period = state.periodStatus?.[state.activeModule] || { effective_open: false, message: 'Periode ditutup.' };
        const isOpen = Boolean(period.effective_open);
        const banner = q('[data-urk-period-banner]');
        if (banner) {
            banner.classList.toggle('is-open', isOpen);
            banner.classList.toggle('is-closed', !isOpen);
        }
        const iconWrap = q('[data-urk-period-icon]');
        if (iconWrap) {
            iconWrap.innerHTML = `<i class="bi ${isOpen ? 'bi-unlock-fill' : 'bi-lock-fill'}"></i>`;
        }
        const titleEl = q('[data-urk-period-title]');
        if (titleEl) titleEl.textContent = period.message || '';
        const badgeEl = q('[data-urk-period-badge]');
        if (badgeEl) {
            badgeEl.textContent = isOpen ? 'Periode Dibuka' : 'Periode Ditutup';
            badgeEl.className = `badge rounded-pill ${isOpen ? 'text-bg-success' : 'text-bg-danger'}`;
        }
        const annEl = q('[data-urk-period-announcement]');
        if (annEl) {
            annEl.textContent = period.announcement || '';
            annEl.hidden = !period.announcement;
        }

        const createBtn = q('[data-urk-open-create]');
        const createLbl = q('[data-urk-create-label]');
        if (createBtn) createBtn.disabled = !isOpen;
        if (createLbl) {
            createLbl.textContent = `Buat Ajuan ${state.modules?.[state.activeModule] || ''}`.trim();
        }
    };

    const filterRows = (rows) => {
        const kw = state.search.trim().toLowerCase();
        return rows.filter((row) => {
            if (state.statusFilter === 'draft' && !row.is_draft) return false;
            if (state.statusFilter === 'Pending' && (row.is_draft || row.status !== 'Pending')) return false;
            if (state.statusFilter === 'Batal' && (row.is_draft || row.status !== 'Batal')) return false;
            if (state.statusFilter === 'approved' && (row.is_draft || ['Pending', 'Batal'].includes(row.status))) return false;

            if (kw === '') return true;
            const hay = [
                row.plant,
                row.unit,
                row.short_text,
                row.description,
                row.project,
                row.material_no,
                row.notification,
                row.equipment_id,
                row.program,
                row.scope_of_work,
            ].join(' ').toLowerCase();
            return hay.includes(kw);
        });
    };

    const renderTable = () => {
        const thead = q('[data-urk-thead]');
        const tbody = q('[data-urk-tbody]');
        const emptyEl = q('[data-urk-empty]');
        if (!thead || !tbody) return;

        const mod = state.activeModule;
        const rawRows = Array.isArray(state.rowsByModule?.[mod]) ? state.rowsByModule[mod] : [];
        const filtered = filterRows(rawRows);

        if (emptyEl) emptyEl.hidden = filtered.length > 0;

        if (mod === 'jasa') {
            thead.innerHTML = `<tr>
                <th>No</th><th>Lokasi &amp; Unit Kerja</th><th>Program Kerja Jasa</th>
                <th>Durasi</th><th>Qty</th><th class="text-end">Total Ajuan</th>
                <th>Status</th><th class="text-end">Hasil Evaluasi</th><th class="text-end">Aksi</th>
            </tr>`;
            tbody.innerHTML = filtered.map((row, i) => `<tr>
                <td data-label="No">${i + 1}</td>
                <td data-label="Unit Kerja"><span class="urk-main-text">${escapeHtml(row.plant)}</span><small class="urk-sub-text">${escapeHtml(row.unit)}</small></td>
                <td data-label="Program Jasa"><span class="urk-main-text">${escapeHtml(row.description || '—')}</span><small class="urk-sub-text">${escapeHtml(row.notification || row.equipment_name || '—')}</small></td>
                <td data-label="Durasi">${escapeHtml(formatNum(row.duration))} ${escapeHtml(row.uom_duration || '')}</td>
                <td data-label="Qty">${escapeHtml(formatNum(row.qty))} ${escapeHtml(row.uom_qty || '')}</td>
                <td data-label="Total Ajuan" class="text-end fw-bold">${escapeHtml(formatRupiah(row.total_price))}</td>
                <td data-label="Status">${statusPillHtml(row)}</td>
                <td data-label="Hasil Evaluasi" class="text-end fw-semibold">${row.is_locked_by_evaluation && row.status !== 'Batal' ? escapeHtml(formatRupiah(row.evaluated_total_price ?? row.approved_total_price)) : '—'}</td>
                <td data-label="Aksi" class="text-end">${renderRowActions(row)}</td>
            </tr>`).join('');
            return;
        }

        const extraColLabel = mod === 'capex'
            ? 'Project'
            : (mod === 'fabrikasi' ? 'Jenis / Pelaksana' : (mod === 'pgo' ? 'Pelaksana / Hari' : 'No. Material'));

        thead.innerHTML = `<tr>
            <th>No</th><th>Lokasi &amp; Unit Kerja</th><th>${extraColLabel}</th><th>Deskripsi / Pekerjaan</th>
            <th>Qty</th><th class="text-end">Total Ajuan</th><th>Lampiran</th>
            <th>Status</th><th class="text-end">Disetujui OVH</th><th class="text-end">Aksi</th>
        </tr>`;

        tbody.innerHTML = filtered.map((row, i) => {
            const extraCol = mod === 'capex'
                ? `<span class="urk-main-text">${escapeHtml(row.project || '—')}</span>`
                : (mod === 'fabrikasi'
                    ? `<span class="urk-main-text">${escapeHtml(row.work_type || 'Fabrikasi')}</span>${row.executor ? `<small class="urk-sub-text">Pelaksana: ${escapeHtml(row.executor)}</small>` : ''}`
                    : (mod === 'pgo'
                        ? `<span class="urk-exec-badge">${escapeHtml(row.executor || 'PGO')}</span>${row.days ? `<small class="urk-sub-text">${escapeHtml(formatNum(row.days))} hari</small>` : ''}`
                        : `<span class="urk-main-text">${escapeHtml(row.material_no || '—')}</span>`));

            const attachmentLinks = [];
            if (row.location_photo_url) {
                attachmentLinks.push(`<a href="${escapeHtml(row.location_photo_url)}?inline=1" target="_blank" rel="noopener noreferrer" class="urk-attach-chip"><i class="bi bi-image"></i>Foto</a>`);
            }
            if (row.drawing_url) {
                attachmentLinks.push(`<a href="${escapeHtml(row.drawing_url)}?inline=1" target="_blank" rel="noopener noreferrer" class="urk-attach-chip"><i class="bi bi-file-earmark-richtext"></i>Drawing</a>`);
            }

            const approvedDisplay = row.status === 'Lanjut' && !row.is_draft
                ? `<span class="urk-main-text">${escapeHtml(formatRupiah(row.approved_total_price))}</span><small class="urk-sub-text">Qty: ${escapeHtml(formatNum(row.qty_approved))}</small>`
                : '—';

            return `<tr>
                <td data-label="No">${i + 1}</td>
                <td data-label="Unit Kerja"><span class="urk-main-text">${escapeHtml(row.plant)}</span><small class="urk-sub-text">${escapeHtml(row.unit)}</small></td>
                <td data-label="${escapeHtml(extraColLabel)}">${extraCol}</td>
                <td data-label="Pekerjaan">
                    <span class="urk-main-text">${escapeHtml(row.short_text || '—')}</span>
                    ${row.materials_count ? `<small class="urk-sub-text">${Number(row.materials_count)} baris rincian material</small>` : (row.notification ? `<small class="urk-sub-text">Notif: ${escapeHtml(row.notification)}</small>` : '')}
                </td>
                <td data-label="Qty">${escapeHtml(formatNum(row.qty))} ${escapeHtml(row.uom || '')}</td>
                <td data-label="Total Ajuan" class="text-end fw-bold">${escapeHtml(formatRupiah(row.total_price))}</td>
                <td data-label="Lampiran"><div class="d-inline-flex flex-wrap gap-1">${attachmentLinks.join('') || '<span class="text-muted">—</span>'}</div></td>
                <td data-label="Status">${statusPillHtml(row)}</td>
                <td data-label="Disetujui OVH" class="text-end">${approvedDisplay}</td>
                <td data-label="Aksi" class="text-end">${renderRowActions(row)}</td>
            </tr>`;
        }).join('');
    };

    const renderRowActions = (row) => {
        const viewBtn = `<button type="button" class="btn btn-sm btn-light urk-icon-btn" data-urk-action="detail" data-id="${Number(row.id)}" title="Lihat Detail & Evaluasi"><i class="bi bi-eye"></i></button>`;
        if (!row.can_mutate) {
            return `<div class="d-inline-flex align-items-center justify-content-end gap-1">${viewBtn}<span class="btn btn-sm btn-light urk-icon-btn disabled opacity-50" title="Terkunci (periode tutup atau sudah dievaluasi)"><i class="bi bi-lock"></i></span></div>`;
        }
        return `<div class="d-inline-flex align-items-center justify-content-end gap-1">
            ${viewBtn}
            <button type="button" class="btn btn-sm btn-outline-primary urk-icon-btn" data-urk-action="edit" data-id="${Number(row.id)}" title="Ubah Ajuan"><i class="bi bi-pencil-square"></i></button>
            <button type="button" class="btn btn-sm btn-outline-danger urk-icon-btn" data-urk-action="delete" data-id="${Number(row.id)}" title="Hapus Ajuan"><i class="bi bi-trash"></i></button>
        </div>`;
    };

    const renderAll = () => {
        renderKpisAndBanner();
        renderTable();
    };

    // ==================== FORM MODAL ====================
    const syncModuleFormVisibility = (mod) => {
        if (!formModalEl) return;
        formModalEl.querySelectorAll('[data-urk-for]').forEach((el) => {
            const allowed = el.dataset.urkFor.split(',').map((s) => s.trim());
            const visible = allowed.includes(mod);
            el.classList.toggle('d-none', !visible);
        });
    };

    const appendCapexItemRow = (item = {}) => {
        if (!capexItemsBody) return;
        const tr = document.createElement('tr');
        tr.dataset.urkCapexRow = '1';
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm" data-col="material_no" value="${escapeHtml(item.material_no || '')}" placeholder="No. Material"></td>
            <td><input type="text" class="form-control form-control-sm" data-col="short_text" value="${escapeHtml(item.short_text || '')}" placeholder="Deskripsi item Capex"></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" data-col="qty" value="${escapeHtml(item.qty ?? '')}" placeholder="1"></td>
            <td><input type="text" class="form-control form-control-sm" data-col="uom" value="${escapeHtml(item.uom || '')}" placeholder="UNIT"></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" data-col="price" value="${escapeHtml(item.price ?? '')}" placeholder="0"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" data-urk-del-row><i class="bi bi-trash"></i></button></td>
        `;
        capexItemsBody.appendChild(tr);
    };

    const appendFabMaterialRow = (mat = {}) => {
        if (!fabMaterialsBody) return;
        const tr = document.createElement('tr');
        tr.dataset.urkFabRow = '1';
        const sub = Number(mat.qty || 0) * Number(mat.unit_price || 0);
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm" data-col="material_no" value="${escapeHtml(mat.material_no || '')}" placeholder="51000..."></td>
            <td><input type="text" class="form-control form-control-sm" data-col="description" value="${escapeHtml(mat.description || '')}" placeholder="Nama pelat / material"></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" data-col="qty" value="${escapeHtml(mat.qty ?? '')}" placeholder="1"></td>
            <td><input type="text" class="form-control form-control-sm" data-col="uom" value="${escapeHtml(mat.uom || '')}" placeholder="EA"></td>
            <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" data-col="unit_price" value="${escapeHtml(mat.unit_price ?? '')}" placeholder="0"></td>
            <td class="text-end fw-semibold small" data-fab-sub>${escapeHtml(formatRupiah(sub))}</td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger" data-urk-del-row><i class="bi bi-trash"></i></button></td>
        `;
        fabMaterialsBody.appendChild(tr);
    };

    const recalcTotals = () => {
        if (!formEl) return;
        if (state.activeModule === 'jasa') {
            const qVal = Number(formEl.elements.qty_jasa?.value || 0);
            const pVal = Number(formEl.elements.price_jasa?.value || 0);
            const disp = formEl.querySelector('[data-urk-jasa-total]');
            if (disp) disp.value = formatRupiah(qVal * pVal);
            return;
        }

        let total = Number(formEl.elements.qty?.value || 0) * Number(formEl.elements.price?.value || 0);
        if (state.activeModule === 'fabrikasi' && fabMaterialsBody) {
            const rows = Array.from(fabMaterialsBody.querySelectorAll('[data-urk-fab-row]'));
            let matSum = 0;
            let hasMat = false;
            rows.forEach((tr) => {
                const desc = tr.querySelector('[data-col="description"]')?.value?.trim() || '';
                const mq = Number(tr.querySelector('[data-col="qty"]')?.value || 0);
                const mp = Number(tr.querySelector('[data-col="unit_price"]')?.value || 0);
                const sub = mq * mp;
                const subCell = tr.querySelector('[data-fab-sub]');
                if (subCell) subCell.textContent = formatRupiah(sub);
                if (desc !== '' || mq > 0 || mp > 0) {
                    hasMat = true;
                    matSum += sub;
                }
            });
            if (hasMat) total = matSum;
        }

        const disp = formEl.querySelector('[data-urk-total-display]');
        if (disp) disp.value = formatRupiah(total);
    };

    const openFormModal = (row = null) => {
        if (!formModalEl || !formEl) return;
        const mod = state.activeModule;
        const modLabel = state.modules?.[mod] || mod.toUpperCase();
        state.editingId = row ? Number(row.id) : null;

        if (formErrorEl) {
            formErrorEl.classList.add('d-none');
            formErrorEl.textContent = '';
        }

        formEl.reset();
        syncModuleFormVisibility(mod);

        const titleEl = formModalEl.querySelector('[data-urk-modal-title]');
        if (titleEl) {
            titleEl.textContent = row ? `Ubah Ajuan ${modLabel}` : `Buat Ajuan ${modLabel}`;
        }

        formEl.elements.year.value = String(row?.year || state.selectedYear);
        formEl.elements.plant.value = row?.plant || state.selectedPlant || '';
        formEl.elements.unit.value = row?.unit || '';
        formEl.elements.plant_section.value = row?.plant_section || '';
        formEl.elements.area.value = row?.area || '';
        formEl.elements.equipment_id.value = row?.equipment_id || '';
        formEl.elements.functional_location.value = row?.functional_location || '';
        formEl.elements.equipment_description.value = row?.equipment_description || '';
        formEl.elements.equipment_name.value = row?.equipment_name || '';
        formEl.elements.program.value = row?.program || '';
        formEl.elements.project.value = row?.project || '';
        formEl.elements.notification.value = row?.notification || '';

        if (mod === 'jasa') {
            formEl.elements.description.value = row?.description || '';
            formEl.elements.duration.value = row?.duration ?? '';
            formEl.elements.uom_duration.value = row?.uom_duration || '';
            formEl.elements.qty_jasa.value = row?.qty ?? '';
            formEl.elements.uom_qty.value = row?.uom_qty || '';
            formEl.elements.price_jasa.value = row?.price ?? '';
            formEl.elements.detail.value = row?.detail || '';
        } else if (mod === 'capex') {
            if (capexItemsBody) {
                capexItemsBody.innerHTML = '';
                appendCapexItemRow(row || {});
            }
            formEl.elements.capex_long_text.value = row?.long_text || '';
        } else {
            formEl.elements.material_no.value = row?.material_no || '';
            formEl.elements.short_text.value = row?.short_text || '';
            formEl.elements.long_text.value = row?.long_text || '';
            formEl.elements.qty.value = row?.qty ?? '';
            formEl.elements.uom.value = row?.uom || '';
            formEl.elements.price.value = row?.price ?? '';

            if (mod === 'barang') {
                formEl.elements.qty_bom.value = row?.qty_bom ?? '';
                formEl.elements.uom_bom.value = row?.uom_bom || '';
                formEl.elements.brand_policy.value = row?.brand_policy || '';
                formEl.elements.brand_reference.value = row?.brand_reference || '';
                formEl.elements.delivery.value = row?.delivery ?? '';
                formEl.elements.warranty.value = row?.warranty ?? '';
                formEl.elements.po_ref.value = row?.po_ref || '';
                formEl.elements.po_date.value = row?.po_date || '';
                formEl.elements.link.value = row?.link || '';
            }

            if (mod === 'fabrikasi') {
                formEl.elements.work_type.value = row?.work_type || 'Fabrikasi';
                formEl.elements.executor_fabrikasi.value = row?.executor || '';
                formEl.elements.pic_user.value = row?.pic_user || '';
                formEl.elements.pic_phone.value = row?.pic_phone || '';
                formEl.elements.scope_of_work.value = row?.scope_of_work || '';
                if (fabMaterialsBody) {
                    fabMaterialsBody.innerHTML = '';
                    const mats = Array.isArray(row?.materials) ? row.materials : [];
                    mats.forEach((m) => appendFabMaterialRow(m));
                }
            }

            if (mod === 'pgo') {
                formEl.elements.executor_pgo.value = row?.executor || 'PGO';
                formEl.elements.days.value = row?.days ?? '';
                formEl.elements.scope_of_work.value = row?.scope_of_work || '';
            }
        }

        const curDrawing = formModalEl.querySelector('[data-urk-current-drawing]');
        const rmDrawingWrap = formModalEl.querySelector('[data-urk-remove-drawing-wrap]');
        if (curDrawing) curDrawing.textContent = row?.drawing_original_name || 'Belum ada file drawing';
        if (rmDrawingWrap) rmDrawingWrap.classList.toggle('d-none', !row?.drawing_url);

        const curPhoto = formModalEl.querySelector('[data-urk-current-photo]');
        const rmPhotoWrap = formModalEl.querySelector('[data-urk-remove-photo-wrap]');
        if (curPhoto) curPhoto.textContent = row?.location_photo_original_name || 'Belum ada foto lokasi';
        if (rmPhotoWrap) rmPhotoWrap.classList.toggle('d-none', !row?.location_photo_url);

        recalcTotals();
        bootstrap.Modal.getOrCreateInstance(formModalEl).show();
    };

    const submitForm = async (isDraft) => {
        if (!formEl || state.busy) return;
        const mod = state.activeModule;
        if (formErrorEl) formErrorEl.classList.add('d-none');

        const fd = new FormData();
        fd.append('is_draft', isDraft ? '1' : '0');
        fd.append('year', formEl.elements.year.value);
        fd.append('plant', formEl.elements.plant.value);
        fd.append('unit', formEl.elements.unit.value.trim());
        fd.append('plant_section', formEl.elements.plant_section.value.trim());
        fd.append('functional_location', formEl.elements.functional_location.value.trim());
        fd.append('equipment_id', formEl.elements.equipment_id.value.trim());
        fd.append('notification', formEl.elements.notification.value.trim());
        fd.append('filter_year', String(state.selectedYear));
        fd.append('filter_plant', state.selectedPlant);

        if (mod === 'jasa') {
            fd.append('area', formEl.elements.area.value.trim());
            fd.append('equipment_name', formEl.elements.equipment_name.value.trim());
            fd.append('description', formEl.elements.description.value.trim());
            fd.append('duration', formEl.elements.duration.value);
            fd.append('uom_duration', formEl.elements.uom_duration.value.trim());
            fd.append('qty', formEl.elements.qty_jasa.value);
            fd.append('uom_qty', formEl.elements.uom_qty.value.trim());
            fd.append('price', formEl.elements.price_jasa.value);
            fd.append('detail', formEl.elements.detail.value.trim());
        } else if (mod === 'capex') {
            fd.append('project', formEl.elements.project.value.trim());
            fd.append('long_text', formEl.elements.capex_long_text.value.trim());
            const items = Array.from(capexItemsBody?.querySelectorAll('[data-urk-capex-row]') || []).map((tr) => ({
                material_no: tr.querySelector('[data-col="material_no"]')?.value.trim() || '',
                short_text: tr.querySelector('[data-col="short_text"]')?.value.trim() || '',
                qty: tr.querySelector('[data-col="qty"]')?.value || '',
                uom: tr.querySelector('[data-col="uom"]')?.value.trim() || '',
                price: tr.querySelector('[data-col="price"]')?.value || '',
            }));
            fd.append('items', JSON.stringify(items));
        } else {
            fd.append('program', formEl.elements.program.value.trim());
            fd.append('material_no', formEl.elements.material_no.value.trim());
            fd.append('short_text', formEl.elements.short_text.value.trim());
            fd.append('long_text', formEl.elements.long_text.value.trim());
            fd.append('qty', formEl.elements.qty.value);
            fd.append('uom', formEl.elements.uom.value.trim());
            fd.append('price', formEl.elements.price.value);

            if (mod === 'barang') {
                fd.append('equipment_description', formEl.elements.equipment_description.value.trim());
                fd.append('qty_bom', formEl.elements.qty_bom.value);
                fd.append('uom_bom', formEl.elements.uom_bom.value.trim());
                fd.append('brand_policy', formEl.elements.brand_policy.value);
                fd.append('brand_reference', formEl.elements.brand_reference.value.trim());
                fd.append('delivery', formEl.elements.delivery.value);
                fd.append('warranty', formEl.elements.warranty.value);
                fd.append('po_ref', formEl.elements.po_ref.value.trim());
                fd.append('po_date', formEl.elements.po_date.value);
                fd.append('link', formEl.elements.link.value.trim());
            }

            if (mod === 'fabrikasi') {
                fd.append('work_type', formEl.elements.work_type.value);
                fd.append('executor', formEl.elements.executor_fabrikasi.value);
                fd.append('pic_user', formEl.elements.pic_user.value.trim());
                fd.append('pic_phone', formEl.elements.pic_phone.value.trim());
                fd.append('scope_of_work', formEl.elements.scope_of_work.value.trim());
                const materials = Array.from(fabMaterialsBody?.querySelectorAll('[data-urk-fab-row]') || []).map((tr) => ({
                    material_no: tr.querySelector('[data-col="material_no"]')?.value.trim() || '',
                    description: tr.querySelector('[data-col="description"]')?.value.trim() || '',
                    qty: tr.querySelector('[data-col="qty"]')?.value || 0,
                    uom: tr.querySelector('[data-col="uom"]')?.value.trim() || '',
                    unit_price: tr.querySelector('[data-col="unit_price"]')?.value || 0,
                }));
                fd.append('materials', JSON.stringify(materials));
            }

            if (mod === 'pgo') {
                fd.append('executor', formEl.elements.executor_pgo.value);
                fd.append('days', formEl.elements.days.value);
                fd.append('scope_of_work', formEl.elements.scope_of_work.value.trim());
            }
        }

        const drawingFile = formEl.elements.drawing?.files?.[0];
        if (drawingFile) {
            if (drawingFile.size > MAX_FILE_BYTES) {
                formErrorEl.textContent = 'Ukuran file drawing maksimal 10 MB.';
                formErrorEl.classList.remove('d-none');
                return;
            }
            fd.append('drawing', drawingFile);
        } else if (formEl.elements.remove_drawing?.checked) {
            fd.append('remove_drawing', '1');
        }

        const photoFile = formEl.elements.location_photo?.files?.[0];
        if (photoFile) {
            if (photoFile.size > MAX_FILE_BYTES) {
                formErrorEl.textContent = 'Ukuran foto lokasi maksimal 10 MB.';
                formErrorEl.classList.remove('d-none');
                return;
            }
            fd.append('location_photo', photoFile);
        } else if (formEl.elements.remove_location_photo?.checked) {
            fd.append('remove_location_photo', '1');
        }

        let url = `${state.endpoints.requestsBase}/${mod}`;
        if (state.editingId) {
            url = `${url}/${state.editingId}`;
            fd.append('_method', 'PUT');
        }

        const draftBtn = formModalEl.querySelector('[data-urk-save-draft]');
        const finalBtn = formModalEl.querySelector('[data-urk-save-final]');
        state.busy = true;
        if (draftBtn) draftBtn.disabled = true;
        if (finalBtn) finalBtn.disabled = true;

        try {
            const res = await apiRequest(url, { method: 'POST', body: fd });
            bootstrap.Modal.getInstance(formModalEl)?.hide();
            applyServerState(res?.data);
            toast(res?.message || 'Ajuan tersimpan.');
        } catch (err) {
            if (formErrorEl) {
                formErrorEl.textContent = err.message || 'Gagal menyimpan ajuan.';
                formErrorEl.classList.remove('d-none');
            }
        } finally {
            state.busy = false;
            if (draftBtn) draftBtn.disabled = false;
            if (finalBtn) finalBtn.disabled = false;
        }
    };

    const deleteRecord = async (id) => {
        const mod = state.activeModule;
        const rows = state.rowsByModule?.[mod] || [];
        const target = rows.find((r) => Number(r.id) === Number(id));
        if (!target) return;

        let confirmed = true;
        if (window.Swal?.fire) {
            const res = await window.Swal.fire({
                title: 'Hapus Ajuan?',
                text: `Ajuan "${target.short_text || target.description || target.project || target.unit}" akan dihapus permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            });
            confirmed = Boolean(res.isConfirmed);
        } else {
            confirmed = window.confirm('Hapus ajuan ini?');
        }
        if (!confirmed) return;

        try {
            const params = new URLSearchParams({
                filter_year: String(state.selectedYear),
                filter_plant: state.selectedPlant,
            });
            const res = await apiRequest(`${state.endpoints.requestsBase}/${mod}/${id}?${params.toString()}`, {
                method: 'DELETE',
            });
            applyServerState(res?.data);
            toast(res?.message || 'Ajuan dihapus.');
        } catch (err) {
            toast(err.message || 'Gagal menghapus ajuan.', 'error');
        }
    };

    const openDetailModal = (row) => {
        if (!detailModalEl || !row) return;
        const mod = state.activeModule;
        const subtitleEl = detailModalEl.querySelector('[data-urk-detail-subtitle]');
        const bodyEl = detailModalEl.querySelector('[data-urk-detail-body]');
        if (subtitleEl) {
            subtitleEl.textContent = `${state.modules?.[mod] || ''} · Tahun ${row.year} · ${row.plant} · ${row.unit}`;
        }

        const evalTotal = mod === 'jasa'
            ? (row.evaluated_total_price ?? row.approved_total_price ?? 0)
            : (row.approved_total_price ?? 0);

        const materialsHtml = Array.isArray(row.materials) && row.materials.length > 0
            ? `<div class="mt-3">
                <h6 class="fw-bold small text-uppercase text-muted">Rincian Kebutuhan Material</h6>
                <table class="table table-sm table-bordered small mb-0">
                    <thead class="table-light"><tr><th>No. Material</th><th>Deskripsi</th><th>Qty</th><th>Harga Satuan</th><th class="text-end">Total</th></tr></thead>
                    <tbody>${row.materials.map((m) => `<tr>
                        <td>${escapeHtml(m.material_no || '—')}</td>
                        <td>${escapeHtml(m.description || '—')}</td>
                        <td>${escapeHtml(formatNum(m.qty))} ${escapeHtml(m.uom || '')}</td>
                        <td>${escapeHtml(formatRupiah(m.unit_price))}</td>
                        <td class="text-end">${escapeHtml(formatRupiah(m.total_price))}</td>
                    </tr>`).join('')}</tbody>
                </table>
               </div>`
            : '';

        if (bodyEl) {
            bodyEl.innerHTML = `
                <div class="urk-eval-box mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <strong class="text-dark">Hasil Evaluasi Tim Overhaul (Read-Only)</strong>
                        ${statusPillHtml(row)}
                    </div>
                    <dl class="urk-detail-grid mb-0">
                        <div><dt>Qty Disetujui</dt><dd>${row.qty_approved !== null && row.qty_approved !== undefined ? `${escapeHtml(formatNum(row.qty_approved))} ${escapeHtml(row.uom || row.uom_qty_approved || '')}` : '—'}</dd></div>
                        <div><dt>Nilai Disetujui / Evaluasi</dt><dd>${!row.is_draft && row.status !== 'Pending' && row.status !== 'Batal' ? escapeHtml(formatRupiah(evalTotal)) : '—'}</dd></div>
                        <div><dt>Tahap / Proses / Pelaksana</dt><dd>${escapeHtml(row.stage || row.process || row.executor || '—')}</dd></div>
                        <div><dt>PIC Evaluasi</dt><dd>${escapeHtml(row.pic || '—')}</dd></div>
                        <div style="grid-column: 1 / -1;"><dt>Catatan Evaluasi Tim Overhaul</dt><dd>${escapeHtml(row.evaluation_note || 'Belum ada catatan evaluasi.')}</dd></div>
                    </dl>
                </div>

                <h6 class="fw-bold small text-uppercase text-muted">Data Usulan Unit Kerja</h6>
                <dl class="urk-detail-grid">
                    <div><dt>Deskripsi / Pekerjaan</dt><dd>${escapeHtml(row.short_text || row.description || row.project || '—')}</dd></div>
                    <div><dt>No. Material / Notifikasi</dt><dd>${escapeHtml([row.material_no, row.notification].filter(Boolean).join(' · ') || '—')}</dd></div>
                    <div><dt>Equipment &amp; Lokasi</dt><dd>${escapeHtml([row.equipment_id, row.functional_location].filter(Boolean).join(' · ') || '—')}</dd></div>
                    <div><dt>Qty &amp; Estimasi Usulan</dt><dd>${escapeHtml(formatNum(row.qty))} ${escapeHtml(row.uom || row.uom_qty || '')} · ${escapeHtml(formatRupiah(row.total_price))}</dd></div>
                    ${row.scope_of_work ? `<div style="grid-column: 1 / -1;"><dt>Scope Pekerjaan</dt><dd style="white-space:pre-line;">${escapeHtml(row.scope_of_work)}</dd></div>` : ''}
                    ${row.long_text || row.detail ? `<div style="grid-column: 1 / -1;"><dt>Spesifikasi Lengkap</dt><dd style="white-space:pre-line;">${escapeHtml(row.long_text || row.detail)}</dd></div>` : ''}
                </dl>
                ${materialsHtml}
            `;
        }

        bootstrap.Modal.getOrCreateInstance(detailModalEl).show();
    };

    // ==================== EVENT WIRING ====================
    qa('[data-urk-tab]').forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => {
            state.activeModule = tabBtn.dataset.urkTab;
            renderAll();
        });
    });

    qa('[data-urk-mod-card]').forEach((cardBtn) => {
        cardBtn.addEventListener('click', () => {
            state.activeModule = cardBtn.dataset.urkModCard;
            renderAll();
            document.getElementById('urkListSection')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    q('[data-urk-year]')?.addEventListener('change', (e) => {
        state.selectedYear = Number(e.target.value);
        fetchState();
    });

    q('[data-urk-plant]')?.addEventListener('change', (e) => {
        state.selectedPlant = e.target.value;
        fetchState();
    });

    q('[data-urk-status]')?.addEventListener('change', (e) => {
        state.statusFilter = e.target.value;
        renderTable();
    });

    q('[data-urk-search]')?.addEventListener('input', (e) => {
        state.search = e.target.value;
        renderTable();
    });

    q('[data-urk-refresh]')?.addEventListener('click', () => fetchState());
    q('[data-urk-open-create]')?.addEventListener('click', () => openFormModal(null));

    root.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-urk-action]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const row = (state.rowsByModule?.[state.activeModule] || []).find((r) => Number(r.id) === id);
        if (!row) return;

        if (btn.dataset.urkAction === 'detail') {
            openDetailModal(row);
        } else if (btn.dataset.urkAction === 'edit' && row.can_mutate) {
            openFormModal(row);
        } else if (btn.dataset.urkAction === 'delete' && row.can_mutate) {
            deleteRecord(id);
        }
    });

    if (formModalEl && formEl) {
        formModalEl.querySelector('[data-urk-equipment-input]')?.addEventListener('change', (e) => {
            const code = e.target.value.trim().toLowerCase();
            const match = state.equipmentCatalog.find((eq) => String(eq.equipment_id || '').toLowerCase() === code);
            if (match) {
                if (!formEl.elements.functional_location.value) {
                    formEl.elements.functional_location.value = match.functional_location || '';
                }
                if (formEl.elements.equipment_description && !formEl.elements.equipment_description.value) {
                    formEl.elements.equipment_description.value = match.equipment_description || '';
                }
                if (formEl.elements.equipment_name && !formEl.elements.equipment_name.value) {
                    formEl.elements.equipment_name.value = match.equipment_description || '';
                }
            }
        });

        formModalEl.querySelector('[data-urk-add-capex-item]')?.addEventListener('click', () => appendCapexItemRow());
        formModalEl.querySelector('[data-urk-add-fab-mat]')?.addEventListener('click', () => appendFabMaterialRow());

        formModalEl.addEventListener('click', (event) => {
            const delBtn = event.target.closest('[data-urk-del-row]');
            if (!delBtn) return;
            const tr = delBtn.closest('tr');
            const tbody = tr?.parentElement;
            if (tr && tbody) {
                if (tbody === capexItemsBody && tbody.querySelectorAll('tr').length <= 1) return;
                tr.remove();
                recalcTotals();
            }
        });

        formEl.addEventListener('input', recalcTotals);
        formModalEl.querySelector('[data-urk-save-draft]')?.addEventListener('click', () => submitForm(true));
        formEl.addEventListener('submit', (e) => {
            e.preventDefault();
            submitForm(false);
        });
    }

    renderAll();
})();
