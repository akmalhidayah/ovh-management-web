@php
    $isPgoDocs = ($roleUi['role'] ?? '') === 'pgo';
    $selected = $filters['selected'] ?? [];
@endphp

<x-user.page-header :title="$title" :subtitle="$subtitle" eyebrow="Pusat Dokumen">
    <a href="{{ route($roleUi['nav'][1]['route'] ?? $roleUi['nav'][0]['route']) }}" class="btn btn-outline-primary">
        <i class="bi bi-list-check me-2"></i>Lihat Daftar Pekerjaan
    </a>
</x-user.page-header>

@if ($isPgoDocs)
    <x-user.filter-card title="Filter Dokumen PGO" subtitle="Saring lampiran foto lokasi pekerjaan dan drawing teknis berdasarkan tahun, plant, dan jenis berkas.">
        <form method="GET" action="{{ route('user.pgo.documents.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label">Tahun</label>
                <select name="year" class="form-select">
                    <option value="">Semua Tahun</option>
                    @foreach (($filters['years'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($selected['year'] ?? '') === (string) $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Plant</label>
                <select name="plant" class="form-select">
                    <option value="">Semua Plant</option>
                    @foreach (($filters['plants'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($selected['plant'] ?? '') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Jenis Lampiran</label>
                <select name="type" class="form-select">
                    <option value="">Semua Jenis</option>
                    @foreach (($filters['document_types'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($selected['type'] ?? '') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="{{ route('user.pgo.documents.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </x-user.filter-card>
@else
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
@endif

<section class="inspector-panel">
    <x-user.document-list :rows="$rows" />
</section>
