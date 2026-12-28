@php
    $sn = \App\Support\Schedule\NotulensiRapat\PageData::make(auth()->user());
    $snCanManage = (bool) ($sn['canManage'] ?? false);
    $snInitialTab = in_array(request()->query('tab'), ['persiapan', 'overhaul', 'tor'], true)
        ? (string) request()->query('tab')
        : 'persiapan';
    $snAssets = [
        'logoSt' => asset('assets/images/logo/logo-st2.png'),
        'logoSig' => asset('assets/images/logo/logo-sig.png'),
    ];
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/notulensi-rapat/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/notulensi-rapat/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sn" data-sn data-initial-tab="{{ $snInitialTab }}">
    <nav class="sn-tabs" role="tablist" aria-label="{{ __('Navigasi Notulensi Rapat') }}">
        <button type="button" role="tab" id="sn-tab-persiapan" class="sn-tab" aria-selected="{{ $snInitialTab === 'persiapan' ? 'true' : 'false' }}" aria-controls="sn-panel-persiapan" tabindex="{{ $snInitialTab === 'persiapan' ? '0' : '-1' }}" data-sn-tab="persiapan">{{ __('Persiapan') }}</button>
        <button type="button" role="tab" id="sn-tab-overhaul" class="sn-tab" aria-selected="{{ $snInitialTab === 'overhaul' ? 'true' : 'false' }}" aria-controls="sn-panel-overhaul" tabindex="{{ $snInitialTab === 'overhaul' ? '0' : '-1' }}" data-sn-tab="overhaul">{{ __('Overhaul') }}</button>
        <button type="button" role="tab" id="sn-tab-tor" class="sn-tab" aria-selected="{{ $snInitialTab === 'tor' ? 'true' : 'false' }}" aria-controls="sn-panel-tor" tabindex="{{ $snInitialTab === 'tor' ? '0' : '-1' }}" data-sn-tab="tor">{{ __('Term of Reference (TOR)') }}</button>
    </nav>

    <div class="sn-filter">
        <div class="sn-filter-fields">
            <label class="sn-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sn-year>
                    @foreach ($sn['years'] as $year)
                        <option value="{{ $year }}" @selected((int) $year === (int) $sn['selectedYear'])>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sn-field">
                <span>Plant</span>
                <select data-sn-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sn['plants'] as $plant)
                        <option value="{{ $plant }}" @selected($plant === $sn['selectedPlant'])>{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sn-field sn-field--search">
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sn-search placeholder="{{ __('Cari judul, agenda, nomor TOR, pimpinan, atau notulis...') }}" autocomplete="off">
            </label>
        </div>
        <div class="sn-filter-actions">
            <span class="sn-updated">{{ __('Diperbarui') }} · <time data-sn-updated>{{ $sn['updatedAt'] ?? 'Belum ada data' }}</time></span>
            @if ($snCanManage)
                <button type="button" class="sn-btn" data-sn-add>
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span data-sn-add-label>{{ $snInitialTab === 'tor' ? __('Tambah TOR') : __('Tambah Notulen') }}</span>
                </button>
            @endif
        </div>
    </div>

    <div class="sn-toast" data-sn-toast role="status" aria-live="polite" hidden></div>

    <div role="tabpanel" id="sn-panel-persiapan" aria-labelledby="sn-tab-persiapan" data-sn-panel="persiapan" @if ($snInitialTab !== 'persiapan') hidden @endif>
        @include('modules.schedule.notulensi-rapat.dashboard', [
            'snCategory' => 'persiapan',
            'snListTitle' => __('Daftar Notulen Rapat Persiapan'),
        ])
    </div>

    <div role="tabpanel" id="sn-panel-overhaul" aria-labelledby="sn-tab-overhaul" data-sn-panel="overhaul" @if ($snInitialTab !== 'overhaul') hidden @endif>
        @include('modules.schedule.notulensi-rapat.dashboard', [
            'snCategory' => 'overhaul',
            'snListTitle' => __('Daftar Notulen Rapat Overhaul'),
        ])
    </div>

    <div role="tabpanel" id="sn-panel-tor" aria-labelledby="sn-tab-tor" data-sn-panel="tor" @if ($snInitialTab !== 'tor') hidden @endif>
        @include('modules.schedule.notulensi-rapat.tor')
    </div>

    @include('modules.schedule.notulensi-rapat.modal-preview')
    @include('modules.schedule.notulensi-rapat.modal-tor-comments')
    @if ($snCanManage)
        @include('modules.schedule.notulensi-rapat.modal-edit')
        @include('modules.schedule.notulensi-rapat.modal-tor-edit')
    @endif
</div>

@push('scripts')
    <script>window.SN_DATA = {{ \Illuminate\Support\Js::from(array_merge($sn, ['assets' => $snAssets, 'currentUserName' => auth()->user()?->name ?? ''])) }};</script>
    <script src="{{ asset('assets/js/schedule/notulensi-rapat/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/notulensi-rapat/schedule.js')) }}"></script>
@endpush
