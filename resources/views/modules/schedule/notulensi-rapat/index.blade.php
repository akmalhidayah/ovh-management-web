@php
    $sn = \App\Support\Schedule\NotulensiRapat\PageData::make();
    $snAssets = [
        'logoSt' => asset('assets/images/logo/logo-st2.png'),
        'logoSig' => asset('assets/images/logo/logo-sig.png'),
    ];
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/notulensi-rapat/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/notulensi-rapat/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sn" data-sn data-initial-tab="dashboard">
    <nav class="sn-tabs" role="tablist" aria-label="{{ __('Navigasi Notulensi Rapat') }}">
        <button type="button" role="tab" id="sn-tab-dashboard" class="sn-tab" aria-selected="true" aria-controls="sn-panel-dashboard" tabindex="0" data-sn-tab="dashboard">Dashboard</button>
    </nav>

    <div class="sn-filter">
        <div class="sn-filter-fields">
            <label class="sn-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sn-year>
                    @foreach ($sn['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sn-field">
                <span>Plant</span>
                <select data-sn-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sn['plants'] as $plant)
                        <option value="{{ $plant }}" @selected($plant === 'Tonasa 5')>{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sn-field sn-field--search">
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sn-search placeholder="{{ __('Cari rapat, agenda, pimpinan, atau notulis...') }}" autocomplete="off">
            </label>
        </div>
        <div class="sn-filter-actions">
            <span class="sn-updated">{{ __('Data contoh') }} · <time data-sn-updated>{{ $sn['updatedAt'] }}</time></span>
            <button type="button" class="sn-btn" data-sn-add><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Notulen') }}</button>
        </div>
    </div>

    <div role="tabpanel" id="sn-panel-dashboard" aria-labelledby="sn-tab-dashboard" data-sn-panel="dashboard">
        @include('modules.schedule.notulensi-rapat.dashboard')
    </div>

    @include('modules.schedule.notulensi-rapat.modal-preview')
    @include('modules.schedule.notulensi-rapat.modal-edit')
</div>

@push('scripts')
    <script>window.SN_DATA = {{ \Illuminate\Support\Js::from(array_merge($sn, ['assets' => $snAssets])) }};</script>
    <script src="{{ asset('assets/js/schedule/notulensi-rapat/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/notulensi-rapat/schedule.js')) }}"></script>
@endpush
