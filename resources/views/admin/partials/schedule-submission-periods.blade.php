@php
    $sspCanManage = \App\Support\Schedule\Barang\Access::canManage(auth()->user());
@endphp

@if ($sspCanManage)
    @php
        $sspCurrentYear = (int) now()->year;
        $sspSelectedYear = (int) request()->query('year', $sspCurrentYear);
        if ($sspSelectedYear < 2020 || $sspSelectedYear > 2100) {
            $sspSelectedYear = $sspCurrentYear;
        }
        $sspYears = array_values(array_unique([$sspCurrentYear, $sspCurrentYear + 1, $sspCurrentYear - 1, $sspSelectedYear]));
        $sspInitialPeriods = array_values(app(\App\Services\ScheduleSubmissionPeriodService::class)->statusMatrix($sspSelectedYear));
        $sspOpenCount = collect($sspInitialPeriods)->where('effective_open', true)->count();
        $sspEndpoint = \Illuminate\Support\Facades\Route::has('admin.schedule.submission-periods.index')
            ? route('admin.schedule.submission-periods.index')
            : '/admin/schedule/submission-periods';
    @endphp

    <div class="ssp-toolbar mb-3" data-ssp-root data-ssp-endpoint="{{ $sspEndpoint }}">
        <div class="ssp-toolbar-info">
            <span class="ssp-toolbar-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
            <div>
                <strong class="ssp-toolbar-title">{{ __('Akses Pengajuan Portal User Unit Kerja') }}</strong>
                <span class="ssp-toolbar-sub" data-ssp-summary>
                    Tahun {{ $sspSelectedYear }} · {{ $sspOpenCount }} dari {{ count($sspInitialPeriods) }} kategori sedang dibuka
                </span>
            </div>
        </div>
        <button type="button" class="btn btn-sm ssp-trigger-btn" data-bs-toggle="modal" data-bs-target="#scheduleSubmissionPeriodModal" data-ssp-trigger>
            <i class="bi bi-sliders2 me-1" aria-hidden="true"></i>{{ __('Periode Pengajuan') }}
        </button>
    </div>

    <div class="modal fade" id="scheduleSubmissionPeriodModal" tabindex="-1" aria-labelledby="scheduleSubmissionPeriodLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <form data-ssp-form>
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="scheduleSubmissionPeriodLabel">{{ __('Kelola Periode Pengajuan Rencana Kerja (Portal User)') }}</h5>
                            <small class="text-muted">{{ __('Atur buka/tutup akses input ajuan unit kerja per kategori dan batas waktu pengajuan.') }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <label for="sspYearSelect" class="form-label mb-0 fw-semibold">{{ __('Tahun Anggaran') }}</label>
                                <select id="sspYearSelect" class="form-select form-select-sm w-auto" data-ssp-year>
                                    @foreach ($sspYears as $yr)
                                        <option value="{{ $yr }}" @selected($yr === $sspSelectedYear)>{{ $yr }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success" data-ssp-open-all>
                                    <i class="bi bi-unlock me-1" aria-hidden="true"></i>{{ __('Buka Semua') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-ssp-close-all>
                                    <i class="bi bi-lock me-1" aria-hidden="true"></i>{{ __('Tutup Semua') }}
                                </button>
                            </div>
                        </div>

                        <div class="alert alert-danger py-2 d-none" data-ssp-error role="alert"></div>

                        <div class="vstack gap-2" data-ssp-rows></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-primary" data-ssp-submit>
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ __('Simpan Pengaturan Periode') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .ssp-toolbar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: .75rem;
                padding: .7rem 1rem;
                border: 1px solid #d5e2ef;
                border-radius: .75rem;
                background: linear-gradient(90deg, #ffffff 0%, #f4f8fc 100%);
            }
            .ssp-toolbar-info { display: flex; align-items: center; gap: .7rem; min-width: 0; }
            .ssp-toolbar-icon {
                width: 2.2rem;
                height: 2.2rem;
                display: inline-grid;
                place-items: center;
                border-radius: .55rem;
                background: #102343;
                color: #fff;
                font-size: 1rem;
                flex: 0 0 auto;
            }
            .ssp-toolbar-title { display: block; font-size: .82rem; font-weight: 700; color: #102343; }
            .ssp-toolbar-sub { display: block; font-size: .73rem; color: #52657c; }
            .ssp-trigger-btn {
                background: #102343;
                color: #fff;
                font-weight: 600;
                font-size: .78rem;
                border-radius: .5rem;
                padding: .38rem .85rem;
            }
            .ssp-trigger-btn:hover { background: #193664; color: #fff; }
            .ssp-period-card {
                padding: .8rem .95rem;
                border: 1px solid #dce6f0;
                border-radius: .65rem;
                background: #fbfdff;
            }
            .ssp-period-badge {
                display: inline-flex;
                align-items: center;
                padding: .2rem .55rem;
                border-radius: 999px;
                font-size: .7rem;
                font-weight: 700;
            }
            .ssp-period-badge--open { background: #dcfce7; color: #166534; }
            .ssp-period-badge--closed { background: #fee2e2; color: #991b1b; }
        </style>
    @endpush

    @push('scripts')
        <script>
            (() => {
                const root = document.querySelector('[data-ssp-root]');
                const modalEl = document.getElementById('scheduleSubmissionPeriodModal');
                if (!root || !modalEl) return;

                const endpoint = root.dataset.sspEndpoint;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const yearSelect = modalEl.querySelector('[data-ssp-year]');
                const rowsEl = modalEl.querySelector('[data-ssp-rows]');
                const errorEl = modalEl.querySelector('[data-ssp-error]');
                const formEl = modalEl.querySelector('[data-ssp-form]');
                const submitBtn = modalEl.querySelector('[data-ssp-submit]');
                const summaryEl = root.querySelector('[data-ssp-summary]');

                const esc = (v) => String(v ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');

                let currentYear = Number(yearSelect?.value || {{ $sspSelectedYear }});
                let periods = {{ \Illuminate\Support\Js::from($sspInitialPeriods) }};

                const updateSummary = () => {
                    if (!summaryEl) return;
                    const openCount = periods.filter((p) => Boolean(p.effective_open ?? p.is_open)).length;
                    summaryEl.textContent = `Tahun ${currentYear} · ${openCount} dari ${periods.length} kategori sedang dibuka`;
                };

                const renderRows = () => {
                    if (!rowsEl) return;
                    rowsEl.innerHTML = periods.map((item, idx) => {
                        const checked = item.is_open ? ' checked' : '';
                        const badgeClass = item.is_open ? 'ssp-period-badge--open' : 'ssp-period-badge--closed';
                        const badgeText = item.is_open ? 'Dibuka' : 'Ditutup';

                        return `<div class="ssp-period-card" data-ssp-module="${esc(item.module)}">
                            <div class="row g-2 align-items-center">
                                <div class="col-12 col-lg-3 d-flex align-items-center justify-content-between justify-content-lg-start gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="sspSwitch${idx}" data-ssp-field="is_open"${checked}>
                                        <label class="form-check-label fw-bold text-dark" for="sspSwitch${idx}">${esc(item.label)}</label>
                                    </div>
                                    <span class="ssp-period-badge ${badgeClass}" data-ssp-badge>${badgeText}</span>
                                </div>
                                <div class="col-12 col-md-6 col-lg-3">
                                    <label class="form-label small text-muted mb-1">Waktu Buka (Opsional)</label>
                                    <input type="datetime-local" class="form-control form-control-sm" data-ssp-field="opens_at" value="${esc(item.opens_at || '')}">
                                </div>
                                <div class="col-12 col-md-6 col-lg-3">
                                    <label class="form-label small text-muted mb-1">Waktu Tutup (Opsional)</label>
                                    <input type="datetime-local" class="form-control form-control-sm" data-ssp-field="closes_at" value="${esc(item.closes_at || '')}">
                                </div>
                                <div class="col-12 col-lg-3">
                                    <label class="form-label small text-muted mb-1">Pengumuman Portal</label>
                                    <input type="text" class="form-control form-control-sm" maxlength="500" placeholder="Contoh: Batas akhir 25 Okt..." data-ssp-field="announcement" value="${esc(item.announcement || '')}">
                                </div>
                            </div>
                        </div>`;
                    }).join('');

                    rowsEl.querySelectorAll('[data-ssp-field="is_open"]').forEach((chk) => {
                        chk.addEventListener('change', () => {
                            const card = chk.closest('[data-ssp-module]');
                            const badge = card?.querySelector('[data-ssp-badge]');
                            if (badge) {
                                badge.textContent = chk.checked ? 'Dibuka' : 'Ditutup';
                                badge.className = `ssp-period-badge ${chk.checked ? 'ssp-period-badge--open' : 'ssp-period-badge--closed'}`;
                            }
                        });
                    });
                };

                const collectFromDom = () => Array.from(rowsEl.querySelectorAll('[data-ssp-module]')).map((card) => ({
                    module: card.dataset.sspModule,
                    is_open: Boolean(card.querySelector('[data-ssp-field="is_open"]')?.checked),
                    opens_at: card.querySelector('[data-ssp-field="opens_at"]')?.value || null,
                    closes_at: card.querySelector('[data-ssp-field="closes_at"]')?.value || null,
                    announcement: card.querySelector('[data-ssp-field="announcement"]')?.value?.trim() || null,
                }));

                const fetchYear = async (year) => {
                    if (errorEl) errorEl.classList.add('d-none');
                    try {
                        const res = await fetch(`${endpoint}?year=${encodeURIComponent(year)}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        const payload = await res.json();
                        if (!res.ok) throw new Error(payload?.message || 'Gagal memuat status periode.');
                        currentYear = Number(payload.year || year);
                        periods = Array.isArray(payload.periods) ? payload.periods : [];
                        renderRows();
                        updateSummary();
                    } catch (err) {
                        if (errorEl) {
                            errorEl.textContent = err.message || 'Gagal memuat pengaturan periode.';
                            errorEl.classList.remove('d-none');
                        }
                    }
                };

                yearSelect?.addEventListener('change', () => fetchYear(yearSelect.value));

                modalEl.querySelector('[data-ssp-open-all]')?.addEventListener('click', () => {
                    rowsEl.querySelectorAll('[data-ssp-field="is_open"]').forEach((chk) => {
                        chk.checked = true;
                        chk.dispatchEvent(new Event('change'));
                    });
                });

                modalEl.querySelector('[data-ssp-close-all]')?.addEventListener('click', () => {
                    rowsEl.querySelectorAll('[data-ssp-field="is_open"]').forEach((chk) => {
                        chk.checked = false;
                        chk.dispatchEvent(new Event('change'));
                    });
                });

                formEl?.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    if (errorEl) errorEl.classList.add('d-none');
                    if (submitBtn) submitBtn.disabled = true;

                    try {
                        const res = await fetch(endpoint, {
                            method: 'PUT',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({
                                year: Number(yearSelect.value),
                                periods: collectFromDom(),
                            }),
                        });
                        const payload = await res.json();
                        if (!res.ok) {
                            const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                            throw new Error(firstErr || payload?.message || 'Gagal menyimpan periode.');
                        }
                        currentYear = Number(payload.year || yearSelect.value);
                        periods = Array.isArray(payload.periods) ? payload.periods : periods;
                        renderRows();
                        updateSummary();
                        bootstrap.Modal.getInstance(modalEl)?.hide();
                        if (window.Swal?.fire) {
                            window.Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: payload.message || 'Periode tersimpan.', timer: 2600, showConfirmButton: false });
                        }
                    } catch (err) {
                        if (errorEl) {
                            errorEl.textContent = err.message || 'Gagal menyimpan periode pengajuan.';
                            errorEl.classList.remove('d-none');
                        }
                    } finally {
                        if (submitBtn) submitBtn.disabled = false;
                    }
                });

                renderRows();
            })();
        </script>
    @endpush
@endif
