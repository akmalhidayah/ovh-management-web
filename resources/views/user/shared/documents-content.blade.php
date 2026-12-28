@php
    $isPgoDocs = ($roleUi['role'] ?? '') === 'pgo';
    $selected = $filters['selected'] ?? [];
    $hasDocFilter = ($selected['year'] ?? '') !== ''
        || ($selected['plant'] ?? '') !== ''
        || ($selected['type'] ?? '') !== '';
@endphp

@if ($isPgoDocs)
    @push('styles')
        <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/css/user-pgo.css') }}?v={{ filemtime(public_path('assets/css/user-pgo.css')) }}" rel="stylesheet">
    @endpush

    <section class="pgo-list-panel">
        <div class="pgo-list-toolbar">
            <div>
                <span class="inspection-overline">Pusat Dokumen PGO &amp; TS</span>
                <h1>{{ $title }}</h1>
                <p>{{ $subtitle }}</p>
            </div>
            <div class="pgo-toolbar-actions">
                <span class="pgo-count-badge"><i class="bi bi-folder2-open"></i>{{ count($rows) }} Berkas</span>
                <a href="{{ route('user.pgo.tasks.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-list-check me-1"></i>Daftar Tugas
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('user.pgo.documents.index') }}" class="pgo-filter-bar pgo-filter-bar--docs">
            <label class="pgo-filter-field">
                <span>Tahun</span>
                <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Tahun</option>
                    @foreach (($filters['years'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($selected['year'] ?? '') === (string) $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label class="pgo-filter-field">
                <span>Plant</span>
                <select name="plant" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Plant</option>
                    @foreach (($filters['plants'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($selected['plant'] ?? '') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label class="pgo-filter-field">
                <span>Jenis Lampiran</span>
                <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Jenis</option>
                    @foreach (($filters['document_types'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($selected['type'] ?? '') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <div class="pgo-filter-actions">
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if ($hasDocFilter)
                    <a href="{{ route('user.pgo.documents.index') }}" class="btn btn-sm btn-light" title="Reset filter"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <x-user.document-list :rows="$rows" />
    </section>
@else
    <x-user.page-header :title="$title" :subtitle="$subtitle" eyebrow="Pusat Dokumen">
        <a href="{{ route($roleUi['nav'][1]['route'] ?? $roleUi['nav'][0]['route']) }}" class="btn btn-outline-primary">
            <i class="bi bi-list-check me-2"></i>Lihat Daftar Pekerjaan
        </a>
    </x-user.page-header>

    <x-user.filter-card title="Filter Dokumen" subtitle="Telusuri dokumen dan foto pendukung.">
        <div class="row g-3">
            <div class="col-md-6 col-xl-2"><label class="form-label">Tahun</label><select class="form-select">@foreach ($filters['years'] as $option)<option>{{ $option }}</option>@endforeach</select></div>
            <div class="col-md-6 col-xl-2"><label class="form-label">Kategori Form</label><select class="form-select">@foreach ($filters['categories'] as $option)<option>{{ $option }}</option>@endforeach</select></div>
            <div class="col-md-6 col-xl-3"><label class="form-label">Jenis Form</label><select class="form-select">@foreach ($filters['form_types'] as $option)<option>{{ $option }}</option>@endforeach</select></div>
            <div class="col-md-6 col-xl-2"><label class="form-label">Equipment</label><select class="form-select">@foreach ($filters['equipment'] as $option)<option>{{ $option }}</option>@endforeach</select></div>
            <div class="col-md-6 col-xl-2"><label class="form-label">Plant</label><select class="form-select">@foreach ($filters['plants'] as $option)<option>{{ $option }}</option>@endforeach</select></div>
            <div class="col-md-6 col-xl-1"><label class="form-label">Tipe</label><select class="form-select">@foreach ($filters['document_types'] as $option)<option>{{ $option }}</option>@endforeach</select></div>
        </div>
    </x-user.filter-card>

    <section class="inspector-panel">
        <x-user.document-list :rows="$rows" />
    </section>
@endif
