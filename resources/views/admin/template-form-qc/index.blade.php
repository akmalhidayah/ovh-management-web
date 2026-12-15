@extends('layouts.dashboard')

@section('title', __('Template Form QC'))
@section('page_title', __('Template Form QC'))

@section('content')
    @php
        $statusLabels = ['draft' => 'Perlu Review', 'active' => 'Siap Digunakan', 'inactive' => 'Nonaktif'];
        $tabs = [
            'all' => ['label' => 'Semua', 'count' => $summary['total'] ?? 0],
            'active' => ['label' => 'Siap Digunakan', 'count' => $summary['active'] ?? 0],
            'draft' => ['label' => 'Perlu Review', 'count' => $summary['draft'] ?? 0],
            'inactive' => ['label' => 'Nonaktif', 'count' => $summary['inactive'] ?? 0],
        ];
        $currentStatus = request('status', 'all');
    @endphp

    <div class="aqc">
        @include('admin.partials.qc-theme.head')

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show aqc-alert mb-0" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
            </div>
        @endif

        <x-aqc-title title="{{ __('Template Form QC') }}">
            <a href="{{ route('admin.template-form-qc.create') }}" class="aqc-btn aqc-btn--teal">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>{{ __('Buat Template Manual') }}</span>
            </a>
        </x-aqc-title>

        @include('admin.partials.qc-theme.template-stats', ['summary' => $summary])

        <section class="aqc-card aqc-table-card">
            <div class="aqc-template-toolbar">
                <nav class="aqc-chips" aria-label="{{ __('Filter status template') }}">
                    @foreach ($tabs as $value => $tab)
                        <a href="{{ route('admin.template-form-qc.index', array_filter(['status' => $value === 'all' ? null : $value, 'search' => request('search')])) }}"
                           class="aqc-chip {{ $currentStatus === $value ? 'is-active' : '' }}" @if ($currentStatus === $value) aria-current="page" @endif>
                            <span>{{ __($tab['label']) }}</span>
                            <span class="aqc-chip-count">{{ $tab['count'] }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" class="aqc-search aqc-template-search">
                    @if ($currentStatus !== 'all')
                        <input type="hidden" name="status" value="{{ $currentStatus }}">
                    @endif
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="search" value="{{ request('search') }}" class="aqc-input" placeholder="{{ __('Cari kode, nama template, atau kategori') }}" aria-label="{{ __('Cari template') }}">
                </form>
            </div>

            <div class="aqc-table-wrap">
                <table class="aqc-table aqc-template-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Nama Template') }}</th>
                            <th scope="col">{{ __('Kategori') }}</th>
                            <th scope="col">Status</th>
                            <th scope="col">{{ __('Terakhir Diubah') }}</th>
                            <th scope="col" class="is-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($templates as $template)
                            <tr>
                                <td>
                                    <div class="aqc-template-name">{{ $template->name }}</div>
                                    <div class="aqc-template-meta">
                                        <span class="aqc-template-code {{ $template->code ? '' : 'is-empty' }}">{{ $template->code ?: 'Tanpa kode' }}</span>
                                        <span class="sep">{{ $template->template_type ? \App\Support\QcTemplates\FixedQcTemplate::templateTypeLabel($template->template_type) : $template->blocks_count.' bagian' }}</span>
                                        <span class="sep">{{ $template->fields_count }} item</span>
                                        <span class="sep">Versi {{ $template->version }}</span>
                                        <span class="sep">{{ $template->template_type ? 'Form Terarah' : ($template->layout_mode === 'excel_grid' ? 'Excel Grid' : 'Block Based') }}</span>
                                    </div>
                                    @if ($template->status === 'draft')
                                        <div class="aqc-template-note">{{ __('Perlu direview sebelum digunakan.') }}</div>
                                    @endif
                                </td>
                                <td class="aqc-category">{{ $template->category ?: '-' }}</td>
                                <td><span class="aqc-status-pill is-{{ $template->status }}">{{ $statusLabels[$template->status] ?? $template->status }}</span></td>
                                <td>
                                    <div class="aqc-date">{{ $template->updated_at?->format('d M Y') }}</div>
                                    <div class="aqc-time">{{ $template->updated_at?->format('H:i') }}</div>
                                </td>
                                <td>
                                    @include('admin.partials.qc-theme.template-actions', ['template' => $template, 'routePrefix' => 'admin.template-form-qc'])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="is-empty">{{ __('Belum ada template Form QC.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('admin.partials.qc-theme.pagination', ['paginator' => $templates])
        </section>
    </div>
@endsection
