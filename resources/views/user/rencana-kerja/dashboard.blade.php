@extends('layouts.user')
@section('title', $viewMode === 'submissions' ? 'Ajuan Rencana Kerja Saya' : 'Dashboard Rencana Kerja')

@push('styles')
    <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/user-rencana-kerja.css') }}?v={{ filemtime(public_path('assets/css/user-rencana-kerja.css')) }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $activeModule = $portalData['activeModule'] ?? 'barang';
        $overall = $portalData['overall'] ?? [];
        $activePeriod = $portalData['periodStatus'][$activeModule] ?? ['effective_open' => false, 'message' => 'Periode ditutup.'];
    @endphp

    <div class="inspection-workspace urk-root" data-urk-root data-view-mode="{{ $viewMode }}">
        <section class="inspection-command-bar">
            <div class="inspection-command-copy">
                <span class="inspection-overline">{{ __('Unit Kerja Overhaul PT. Semen Tonasa') }}</span>
                <h1>{{ $viewMode === 'submissions' ? __('Ajuan Rencana Kerja Saya') : __('Dashboard Rencana Kerja') }}</h1>
                <p>{{ $viewMode === 'submissions'
                    ? __('Kelola draf dan usulan Rencana Kerja Overhaul unit kerja Anda, unggah lampiran teknis, serta pantau status evaluasi Tim Overhaul.')
                    : __('Ringkasan pengajuan kebutuhan Overhaul unit kerja Anda (Barang, Jasa, Capex, Fabrikasi, serta PGO & TS) beserta status periode pengajuan.') }}</p>
            </div>

            <div class="inspection-action-strip">
                <button type="button"
                        class="btn btn-primary"
                        data-urk-open-create
                        @disabled(! ($activePeriod['effective_open'] ?? false))>
                    <i class="bi bi-plus-circle"></i>
                    <span data-urk-create-label>{{ __('Buat Ajuan Baru') }}</span>
                </button>
                @if ($viewMode === 'dashboard')
                    <a href="{{ route('user.rencana-kerja.submissions') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-clipboard2-data"></i>
                        <span>{{ __('Ajuan Saya') }}</span>
                    </a>
                @endif
                <button type="button" class="btn btn-outline-secondary" data-urk-refresh title="{{ __('Muat ulang data') }}">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span>{{ __('Segarkan') }}</span>
                </button>
            </div>
        </section>

        <section class="inspection-kpi-grid" aria-label="{{ __('Ringkasan Ajuan Rencana Kerja') }}">
            <article class="inspection-kpi-card accent-primary">
                <span class="inspection-kpi-icon"><i class="bi bi-clipboard2-data"></i></span>
                <div>
                    <p>{{ __('Total Ajuan Saya') }}</p>
                    <strong data-urk-kpi="total">{{ $overall['total'] ?? 0 }}</strong>
                    <small class="inspection-kpi-meta" data-urk-kpi="requestedTotal">Rp {{ number_format((float) ($overall['requested_total'] ?? 0), 0, ',', '.') }}</small>
                </div>
            </article>
            <article class="inspection-kpi-card accent-warning">
                <span class="inspection-kpi-icon"><i class="bi bi-journal-richtext"></i></span>
                <div>
                    <p>{{ __('Draf Tersimpan') }}</p>
                    <strong data-urk-kpi="draft">{{ $overall['draft_count'] ?? 0 }}</strong>
                    <small class="inspection-kpi-meta">{{ __('Belum dikirim') }}</small>
                </div>
            </article>
            <article class="inspection-kpi-card accent-info">
                <span class="inspection-kpi-icon"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <p>{{ __('Menunggu Evaluasi') }}</p>
                    <strong data-urk-kpi="pending">{{ $overall['pending_count'] ?? 0 }}</strong>
                    <small class="inspection-kpi-meta">{{ __('Direview Tim OVH') }}</small>
                </div>
            </article>
            <article class="inspection-kpi-card accent-success">
                <span class="inspection-kpi-icon"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <p>{{ __('Disetujui / Dialihkan') }}</p>
                    <strong data-urk-kpi="approved">{{ $overall['approved_count'] ?? 0 }}</strong>
                    <small class="inspection-kpi-meta" data-urk-kpi="approvedTotal">Rp {{ number_format((float) ($overall['approved_total'] ?? 0), 0, ',', '.') }}</small>
                </div>
            </article>
            <article class="inspection-kpi-card accent-danger">
                <span class="inspection-kpi-icon"><i class="bi bi-x-circle"></i></span>
                <div>
                    <p>{{ __('Dibatalkan') }}</p>
                    <strong data-urk-kpi="cancelled">{{ $overall['cancelled_count'] ?? 0 }}</strong>
                    <small class="inspection-kpi-meta">{{ __('Tidak dilanjutkan') }}</small>
                </div>
            </article>
        </section>

        @if ($viewMode === 'dashboard')
            <section class="urk-module-overview-grid" aria-label="{{ __('Status Kategori Rencana Kerja') }}">
                @foreach (($portalData['modules'] ?? []) as $modKey => $modLabel)
                    @php
                        $modPeriod = $portalData['periodStatus'][$modKey] ?? [];
                        $modOpen = (bool) ($modPeriod['effective_open'] ?? false);
                        $modSummary = $portalData['summaryByModule'][$modKey] ?? [];
                    @endphp
                    <button type="button"
                            class="urk-module-card {{ $modKey === $activeModule ? 'is-active' : '' }}"
                            data-urk-mod-card="{{ $modKey }}">
                        <div class="urk-module-card-top">
                            <span class="urk-module-card-title">{{ $modLabel }}</span>
                            <span class="urk-period-chip {{ $modOpen ? 'is-open' : 'is-closed' }}" data-urk-card-period="{{ $modKey }}">
                                <i class="bi {{ $modOpen ? 'bi-unlock-fill' : 'bi-lock-fill' }}"></i>
                                <span>{{ $modOpen ? __('Dibuka') : __('Ditutup') }}</span>
                            </span>
                        </div>
                        <div class="urk-module-card-metrics">
                            <strong data-urk-card-count="{{ $modKey }}">{{ ($modSummary['total'] ?? 0).' Ajuan' }}</strong>
                            <small data-urk-card-amount="{{ $modKey }}">Rp {{ number_format((float) ($modSummary['requested_total'] ?? 0), 0, ',', '.') }}</small>
                        </div>
                    </button>
                @endforeach
            </section>
        @endif

        <section class="urk-period-banner {{ ($activePeriod['effective_open'] ?? false) ? 'is-open' : 'is-closed' }}" data-urk-period-banner>
            <div class="d-flex align-items-center gap-3">
                <span class="urk-period-icon" data-urk-period-icon>
                    <i class="bi {{ ($activePeriod['effective_open'] ?? false) ? 'bi-unlock-fill' : 'bi-lock-fill' }}"></i>
                </span>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <strong class="small" data-urk-period-title>{{ $activePeriod['message'] ?? '' }}</strong>
                        <span class="badge rounded-pill {{ ($activePeriod['effective_open'] ?? false) ? 'text-bg-success' : 'text-bg-danger' }}" data-urk-period-badge>
                            {{ ($activePeriod['effective_open'] ?? false) ? __('Periode Dibuka') : __('Periode Ditutup') }}
                        </span>
                    </div>
                    <p class="mb-0 small mt-1" data-urk-period-announcement @if (empty($activePeriod['announcement'])) hidden @endif>
                        {{ $activePeriod['announcement'] ?? '' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="inspection-panel urk-main-panel" id="urkListSection">
            <div class="urk-panel-toolbar">
                <div>
                    <span class="inspection-overline">{{ __('Daftar Usulan Unit Kerja') }}</span>
                    <h2>{{ __('Rincian Ajuan & Status Evaluasi') }}</h2>
                </div>
            </div>

            <div class="urk-module-tabs" role="tablist" aria-label="{{ __('Kategori Rencana Kerja') }}">
                @foreach (($portalData['modules'] ?? []) as $modKey => $modLabel)
                    @php
                        $modPeriod = $portalData['periodStatus'][$modKey] ?? [];
                        $modCount = $portalData['summaryByModule'][$modKey]['total'] ?? 0;
                        $isActive = $modKey === $activeModule;
                    @endphp
                    <button type="button"
                            role="tab"
                            class="urk-module-tab {{ $isActive ? 'active' : '' }}"
                            aria-selected="{{ $isActive ? 'true' : 'false' }}"
                            data-urk-tab="{{ $modKey }}">
                        <i class="bi {{ ($modPeriod['effective_open'] ?? false) ? 'bi-unlock text-success' : 'bi-lock text-danger' }}" data-urk-tab-icon="{{ $modKey }}"></i>
                        <span>{{ $modLabel }}</span>
                        <span class="urk-tab-count" data-urk-tab-count="{{ $modKey }}">{{ $modCount }}</span>
                    </button>
                @endforeach
            </div>

            <div class="urk-filter-bar">
                <label class="urk-filter-field">
                    <span>{{ __('Tahun') }}</span>
                    <select class="form-select form-select-sm" data-urk-year>
                        @foreach (($portalData['years'] ?? []) as $yr)
                            <option value="{{ $yr }}" @selected((int) $yr === (int) ($portalData['selectedYear'] ?? now()->year))>{{ $yr }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="urk-filter-field">
                    <span>Plant</span>
                    <select class="form-select form-select-sm" data-urk-plant>
                        <option value="">{{ __('Semua Plant') }}</option>
                        @foreach (($portalData['plants'] ?? []) as $pl)
                            <option value="{{ $pl }}" @selected($pl === ($portalData['selectedPlant'] ?? ''))>{{ $pl }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="urk-filter-field">
                    <span>{{ __('Status') }}</span>
                    <select class="form-select form-select-sm" data-urk-status>
                        <option value="">{{ __('Semua Status') }}</option>
                        <option value="draft">{{ __('Draf') }}</option>
                        <option value="Pending">{{ __('Menunggu Evaluasi') }}</option>
                        <option value="approved">{{ __('Disetujui / Dialihkan') }}</option>
                        <option value="Batal">{{ __('Dibatalkan') }}</option>
                    </select>
                </label>
                <label class="urk-filter-field urk-filter-field--search">
                    <span>{{ __('Cari') }}</span>
                    <input type="search" class="form-control form-control-sm" data-urk-search placeholder="{{ __('Cari unit kerja, deskripsi, no. material, notifikasi...') }}">
                </label>
            </div>

            <div class="table-responsive urk-table-wrap">
                <table class="table align-middle urk-table">
                    <thead data-urk-thead></thead>
                    <tbody data-urk-tbody></tbody>
                </table>
            </div>

            <div class="urk-empty" data-urk-empty hidden>
                <span class="urk-empty-icon"><i class="bi bi-inbox"></i></span>
                <p class="mb-1 fw-bold text-dark">{{ __('Belum ada ajuan pada kategori dan filter ini.') }}</p>
                <small>{{ __('Klik tombol "Buat Ajuan" saat periode dibuka untuk menambahkan usulan unit kerja Anda.') }}</small>
            </div>
        </section>

        <datalist id="urkUnitOptions">
            @foreach (($portalData['units'] ?? []) as $unitName)
                <option value="{{ $unitName }}"></option>
            @endforeach
        </datalist>

        <datalist id="urkEquipmentOptions">
            @foreach (($portalData['equipmentCatalog'] ?? []) as $eq)
                <option value="{{ $eq['equipment_id'] }}" label="{{ $eq['equipment_description'] }}"></option>
            @endforeach
        </datalist>
    </div>

    {{-- Modal Form Input / Edit Ajuan --}}
    <div class="modal fade" id="urkFormModal" tabindex="-1" aria-labelledby="urkFormModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content urk-modal-content">
                <form data-urk-form enctype="multipart/form-data">
                    <div class="modal-header urk-modal-header">
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="urkFormModalLabel" data-urk-modal-title>{{ __('Buat Ajuan Rencana Kerja') }}</h5>
                            <small class="text-muted" data-urk-modal-subtitle>{{ __('Lengkapi data usulan unit kerja. Kolom bertanda (*) wajib diisi saat mengirim ajuan.') }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger py-2 d-none" data-urk-form-error role="alert"></div>

                        {{-- Bagian 1: Identitas & Lokasi Umum --}}
                        <div class="urk-form-section">
                            <h6 class="urk-form-section-title">1. Lokasi, Unit Kerja &amp; Peralatan</h6>
                            <div class="row g-3">
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Tahun *</label>
                                    <select name="year" class="form-select" required>
                                        @foreach (($portalData['years'] ?? []) as $yr)
                                            <option value="{{ $yr }}">{{ $yr }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Pabrik / Plant *</label>
                                    <select name="plant" class="form-select" required>
                                        <option value="">Pilih Plant</option>
                                        @foreach (($portalData['plants'] ?? []) as $pl)
                                            <option value="{{ $pl }}">{{ $pl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label">Unit Kerja *</label>
                                    <input type="text" name="unit" class="form-control" list="urkUnitOptions" required placeholder="Pilih atau ketik Unit Kerja">
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="barang,capex,fabrikasi,pgo">
                                    <label class="form-label">Unit Pabrik / Section</label>
                                    <input type="text" name="plant_section" class="form-control" placeholder="Contoh: RKC 5 / KCM 5">
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="jasa">
                                    <label class="form-label">Area</label>
                                    <input type="text" name="area" class="form-control" placeholder="Contoh: Kiln / Raw Mill">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">ID Equipment</label>
                                    <input type="text" name="equipment_id" class="form-control" list="urkEquipmentOptions" data-urk-equipment-input placeholder="Ketik ID Equipment">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Functional Location</label>
                                    <input type="text" name="functional_location" class="form-control" placeholder="Otomatis dari Equipment / isi manual">
                                </div>
                                <div class="col-12 col-md-6" data-urk-for="barang">
                                    <label class="form-label">Deskripsi Peralatan</label>
                                    <input type="text" name="equipment_description" class="form-control" placeholder="Deskripsi peralatan">
                                </div>
                                <div class="col-12 col-md-6" data-urk-for="jasa">
                                    <label class="form-label">Nama Peralatan</label>
                                    <input type="text" name="equipment_name" class="form-control" placeholder="Nama peralatan jasa">
                                </div>
                                <div class="col-12 col-md-6" data-urk-for="barang,fabrikasi,pgo">
                                    <label class="form-label">Program Kerja</label>
                                    <input type="text" name="program" class="form-control" placeholder="Nama program overhaul">
                                </div>
                                <div class="col-12 col-md-8" data-urk-for="capex">
                                    <label class="form-label">Judul Project Capex *</label>
                                    <input type="text" name="project" class="form-control" placeholder="Judul investasi / project Capex">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">No. Notifikasi SAP</label>
                                    <input type="text" name="notification" class="form-control" placeholder="Nomor notifikasi">
                                </div>
                            </div>
                        </div>

                        {{-- Bagian Khusus Fabrikasi & PGO: Eksekutor & Kontak PIC --}}
                        <div class="urk-form-section" data-urk-for="fabrikasi,pgo">
                            <h6 class="urk-form-section-title">2. Klasifikasi Pelaksana &amp; Kontak User</h6>
                            <div class="row g-3">
                                <div class="col-12 col-md-4" data-urk-for="fabrikasi">
                                    <label class="form-label">Jenis Pekerjaan *</label>
                                    <select name="work_type" class="form-select">
                                        @foreach (($portalData['options']['fabrikasiWorkTypes'] ?? ['Fabrikasi', 'Jasa Fabrikasi']) as $wt)
                                            <option value="{{ $wt }}">{{ $wt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="fabrikasi">
                                    <label class="form-label">Usulan Dikerjakan Oleh</label>
                                    <select name="executor_fabrikasi" class="form-select">
                                        <option value=""> Ditentukan Saat Evaluasi </option>
                                        @foreach (($portalData['options']['fabrikasiExecutors'] ?? ['BMS', 'PKM']) as $ex)
                                            <option value="{{ $ex }}">{{ $ex }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="fabrikasi">
                                    <label class="form-label">Penanggung Jawab User</label>
                                    <input type="text" name="pic_user" class="form-control" placeholder="Nama PIC Unit Kerja">
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="fabrikasi">
                                    <label class="form-label">No. HP Penanggung Jawab</label>
                                    <input type="text" name="pic_phone" class="form-control" placeholder="0812xxxx">
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="pgo">
                                    <label class="form-label">Pelaksana Pekerjaan *</label>
                                    <select name="executor_pgo" class="form-select">
                                        @foreach (($portalData['options']['pgoExecutors'] ?? ['PGO', 'TS']) as $ex)
                                            <option value="{{ $ex }}">{{ $ex }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4" data-urk-for="pgo">
                                    <label class="form-label">Estimasi Durasi (Hari)</label>
                                    <input type="number" step="0.5" min="0" name="days" class="form-control" placeholder="Contoh: 7">
                                </div>
                            </div>
                        </div>

                        {{-- Bagian Spesifikasi Barang / Fabrikasi / PGO (Single Item) --}}
                        <div class="urk-form-section" data-urk-for="barang,fabrikasi,pgo">
                            <h6 class="urk-form-section-title">Spesifikasi Material / Pekerjaan &amp; Estimasi Biaya</h6>
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label class="form-label">No. Material Master</label>
                                    <input type="text" name="material_no" class="form-control" placeholder="Nomor material">
                                </div>
                                <div class="col-12 col-md-8">
                                    <label class="form-label">Short Text Material / Deskripsi Pekerjaan *</label>
                                    <input type="text" name="short_text" class="form-control" placeholder="Nama material atau judul pekerjaan">
                                </div>
                                <div class="col-12" data-urk-for="fabrikasi,pgo">
                                    <label class="form-label">Scope Pekerjaan (Sesuai SAP) *</label>
                                    <textarea name="scope_of_work" rows="3" class="form-control" placeholder="Tuliskan rincian lingkup pekerjaan secara jelas..."></textarea>
                                    <div class="form-text">Catatan: Setelah ajuan dikirim, Scope Pekerjaan akan tampil read-only bagi evaluator Tim Overhaul.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Long Text / Spesifikasi Teknis Lengkap</label>
                                    <textarea name="long_text" rows="2" class="form-control" placeholder="Dimensi, grade material, standar teknis..."></textarea>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Quantity Kebutuhan *</label>
                                    <input type="number" step="0.01" min="0" name="qty" class="form-control" data-urk-calc placeholder="0">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Satuan (UoM) *</label>
                                    <input type="text" name="uom" class="form-control" placeholder="EA / PCS / LOT / SET">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Harga Satuan (Rp) *</label>
                                    <input type="number" step="0.01" min="0" name="price" class="form-control" data-urk-calc placeholder="0">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Total Estimasi (Rp)</label>
                                    <input type="text" class="form-control bg-light fw-bold" data-urk-total-display readonly value="Rp 0">
                                </div>

                                {{-- Tambahan BOM & HPP untuk Barang --}}
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">Qty BOM</label>
                                    <input type="number" step="0.01" min="0" name="qty_bom" class="form-control" placeholder="Opsional">
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">UoM BOM</label>
                                    <input type="text" name="uom_bom" class="form-control" placeholder="EA">
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">Kebijakan Brand</label>
                                    <select name="brand_policy" class="form-select">
                                        <option value="">Pilih Kebijakan Brand</option>
                                        @foreach (($portalData['options']['brandPolicies'] ?? []) as $bp)
                                            <option value="{{ $bp }}">{{ $bp }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">Referensi Brand</label>
                                    <input type="text" name="brand_reference" class="form-control" placeholder="Merk referensi">
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">Delivery Time (Bulan)</label>
                                    <input type="number" min="0" name="delivery" class="form-control" placeholder="0">
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">Masa Garansi (Bulan)</label>
                                    <input type="number" min="0" name="warranty" class="form-control" placeholder="12">
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">No. PO Referensi</label>
                                    <input type="text" name="po_ref" class="form-control" placeholder="No. PO terakhir">
                                </div>
                                <div class="col-6 col-md-3" data-urk-for="barang">
                                    <label class="form-label">Tanggal PO</label>
                                    <input type="date" name="po_date" class="form-control">
                                </div>
                                <div class="col-12" data-urk-for="barang">
                                    <label class="form-label">Tautan E-Commerce / Referensi Harga (https://...)</label>
                                    <input type="url" name="link" class="form-control" placeholder="https://...">
                                </div>
                            </div>
                        </div>

                        {{-- Bagian Khusus Jasa --}}
                        <div class="urk-form-section" data-urk-for="jasa">
                            <h6 class="urk-form-section-title">2. Rincian Order Permintaan Jasa</h6>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Program Kerja Jasa *</label>
                                    <input type="text" name="description" class="form-control" placeholder="Contoh: Jasa Rebricking Kiln Tonasa 5">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Durasi *</label>
                                    <input type="number" step="0.01" min="0" name="duration" class="form-control" placeholder="14">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">UoM Durasi *</label>
                                    <input type="text" name="uom_duration" class="form-control" placeholder="Hari / Minggu">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">Quantity *</label>
                                    <input type="number" step="0.01" min="0" name="qty_jasa" class="form-control" data-urk-jasa-calc placeholder="1">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label">UoM Quantity *</label>
                                    <input type="text" name="uom_qty" class="form-control" placeholder="LOT / M2 / TITIK">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Harga Satuan Perkiraan (Rp) *</label>
                                    <input type="number" step="0.01" min="0" name="price_jasa" class="form-control" data-urk-jasa-calc placeholder="0">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Total Harga Perkiraan (Rp)</label>
                                    <input type="text" class="form-control bg-light fw-bold" data-urk-jasa-total readonly value="Rp 0">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Rincian Lingkup Pekerjaan Jasa</label>
                                    <textarea name="detail" rows="3" class="form-control" placeholder="Uraikan detail pekerjaan jasa..."></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Bagian Khusus Capex (Multi-Item Order) --}}
                        <div class="urk-form-section" data-urk-for="capex">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h6 class="urk-form-section-title mb-0">2. Daftar Item Order Capex</h6>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-urk-add-capex-item>
                                    <i class="bi bi-plus-lg"></i> Tambah Baris Item
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-2">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:18%;">No. Material</th>
                                            <th>Short Text / Deskripsi *</th>
                                            <th style="width:13%;">Qty *</th>
                                            <th style="width:12%;">UoM *</th>
                                            <th style="width:18%;">Harga Satuan (Rp) *</th>
                                            <th style="width:6%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody data-urk-capex-items></tbody>
                                </table>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-12">
                                    <label class="form-label">Spesifikasi Lengkap (Long Text)</label>
                                    <textarea name="capex_long_text" rows="2" class="form-control" placeholder="Spesifikasi detail project Capex..."></textarea>
                                </div>
                            </div>
                        </div>

                        {{-- Bagian Khusus Fabrikasi: Rincian Kebutuhan Material Bersarang --}}
                        <div class="urk-form-section" data-urk-for="fabrikasi">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div>
                                    <h6 class="urk-form-section-title mb-0">Rincian Kebutuhan Material Fabrikasi (Opsional)</h6>
                                    <small class="text-muted">Jika diisi, Total Estimasi otomatis dihitung dari jumlah seluruh baris material di bawah ini.</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-urk-add-fab-mat>
                                    <i class="bi bi-plus-lg"></i> Tambah Material
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width:18%;">No. Material</th>
                                            <th>Deskripsi Material *</th>
                                            <th style="width:12%;">Qty</th>
                                            <th style="width:11%;">UoM</th>
                                            <th style="width:18%;">Harga Satuan (Rp)</th>
                                            <th style="width:16%;">Sub-Total</th>
                                            <th style="width:5%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody data-urk-fab-materials></tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Bagian Lampiran File --}}
                        <div class="urk-form-section" data-urk-for="barang,capex,fabrikasi,pgo">
                            <h6 class="urk-form-section-title">Lampiran Dokumen Teknis / Foto</h6>
                            <div class="row g-3">
                                <div class="col-12 col-md-6" data-urk-for="pgo">
                                    <label class="form-label">Foto Lokasi Pekerjaan (JPG/PNG/WEBP · Maks. 10 MB)</label>
                                    <input type="file" name="location_photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                                    <div class="d-flex align-items-center justify-content-between mt-1">
                                        <small class="text-muted" data-urk-current-photo>Belum ada foto lokasi</small>
                                        <label class="form-check-label small text-danger d-none" data-urk-remove-photo-wrap>
                                            <input type="checkbox" name="remove_location_photo" value="1" class="form-check-input me-1">Hapus foto lama
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6" data-urk-for="barang,capex,fabrikasi,pgo">
                                    <label class="form-label">Upload Drawing / Lampiran Teknis (JPG/PNG/WEBP/PDF/DWG · Maks. 10 MB)</label>
                                    <input type="file" name="drawing" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf,.dwg">
                                    <div class="d-flex align-items-center justify-content-between mt-1">
                                        <small class="text-muted" data-urk-current-drawing>Belum ada file drawing</small>
                                        <label class="form-check-label small text-danger d-none" data-urk-remove-drawing-wrap>
                                            <input type="checkbox" name="remove_drawing" value="1" class="form-check-input me-1">Hapus drawing lama
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border small mb-0">
                            <i class="bi bi-shield-check text-primary me-1"></i>
                            <strong>Informasi Evaluasi:</strong> Kolom hasil evaluasi (Status Persetujuan, Qty &amp; Harga Disetujui, Order/Reservasi, serta Catatan Evaluasi) diisi oleh Tim Overhaul dan dapat Anda pantau langsung pada tabel maupun detail ajuan.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="button" class="btn btn-outline-primary" data-urk-save-draft>
                            <i class="bi bi-journal-bookmark me-1"></i>{{ __('Simpan Draf') }}
                        </button>
                        <button type="submit" class="btn btn-primary" data-urk-save-final>
                            <i class="bi bi-send-check me-1"></i>{{ __('Kirim Ajuan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Detail & Hasil Evaluasi (Read-Only) --}}
    <div class="modal fade" id="urkDetailModal" tabindex="-1" aria-labelledby="urkDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content urk-modal-content">
                <div class="modal-header urk-modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="urkDetailModalLabel" data-urk-detail-title>{{ __('Rincian Ajuan & Status Evaluasi') }}</h5>
                        <small class="text-muted" data-urk-detail-subtitle></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body" data-urk-detail-body></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>window.URK_DATA = {{ \Illuminate\Support\Js::from($portalData) }};</script>
    <script src="{{ asset('assets/js/user-rencana-kerja.js') }}?v={{ filemtime(public_path('assets/js/user-rencana-kerja.js')) }}"></script>
@endpush
