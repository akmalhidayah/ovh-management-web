@php
    $sf = \App\Support\Schedule\Fabrikasi\PageData::make(auth()->user());
    $sfCanManage = (bool) ($sf['canManage'] ?? false);
    $sfTabs = [
        'dashboard' => 'Dashboard',
        'disetujui' => 'Disetujui',
        'dibatalkan' => 'Dibatalkan',
        'rekap' => 'Rekap Ajuan',
        'anggaran' => 'Rencana Anggaran',
    ];
    $requestedTab = request()->query('tab', 'dashboard');
    $sfTab = is_string($requestedTab) && array_key_exists($requestedTab, $sfTabs) ? $requestedTab : 'dashboard';
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/fabrikasi/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/fabrikasi/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sf" data-sf data-initial-tab="{{ $sfTab }}">
    <nav class="sf-tabs" role="tablist" aria-label="{{ __('Navigasi Rencana Kerja Fabrikasi') }}">
        @foreach ($sfTabs as $key => $label)
            <button type="button" role="tab" id="sf-tab-{{ $key }}" class="sf-tab"
                    aria-selected="{{ $sfTab === $key ? 'true' : 'false' }}" aria-controls="sf-panel-{{ $key }}"
                    tabindex="{{ $sfTab === $key ? 0 : -1 }}" data-sf-tab="{{ $key }}">{{ __($label) }}</button>
        @endforeach
    </nav>

    <div class="sf-filter">
        <div class="sf-filter-fields">
            <label class="sf-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sf-year>
                    @foreach ($sf['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sf-field">
                <span>Plant</span>
                <select data-sf-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sf['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sf-field sf-field--search" data-sf-show="list anggaran" @if ($sfTab === 'dashboard') hidden @endif>
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sf-search placeholder="{{ __('Unit kerja, notifikasi, MDDS, atau material') }}" data-list-placeholder="{{ __('Unit kerja, notifikasi, MDDS, atau material') }}" data-budget-placeholder="{{ __('Cari unit kerja atau pabrik') }}" autocomplete="off">
            </label>
        </div>
        <div class="sf-filter-actions">
            <span class="sf-updated">{{ __('Diperbarui') }} · <time data-sf-updated>{{ $sf['updatedAt'] ?: __('Belum ada data') }}</time></span>
            <button type="button" class="sf-btn" data-sf-refresh data-sf-show="dashboard" @if ($sfTab !== 'dashboard') hidden @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Segarkan') }}</button>
            @if ($sfCanManage)
                <button type="button" class="sf-btn" data-sf-add data-sf-show="list" @if (in_array($sfTab, ['dashboard', 'anggaran'], true)) hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Ajuan') }}</button>
                <button type="button" class="sf-btn" data-sf-budget-open="add" data-sf-show="anggaran" @if ($sfTab !== 'anggaran') hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambahkan') }}</button>
            @endif
        </div>
    </div>

    @foreach ($sfTabs as $key => $label)
        <div role="tabpanel" id="sf-panel-{{ $key }}" aria-labelledby="sf-tab-{{ $key }}" data-sf-panel="{{ $key }}" @if ($sfTab !== $key) hidden @endif>
            @if ($key === 'dashboard')
                @include('modules.schedule.fabrikasi.dashboard')
            @elseif ($key === 'anggaran')
                @include('modules.schedule.fabrikasi.anggaran')
            @else
                @include('modules.schedule.fabrikasi.ajuan-list', ['listKey' => $key])
            @endif
        </div>
    @endforeach

    @include('modules.schedule.fabrikasi.modal-edit')
    @include('modules.schedule.fabrikasi.modal-note')
    @include('modules.schedule.fabrikasi.modal-anggaran')
</div>

@push('scripts')
    <script>window.SF_DATA = {{ \Illuminate\Support\Js::from($sf) }};</script>
    <script src="{{ asset('assets/js/schedule/fabrikasi/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/fabrikasi/schedule.js')) }}"></script>
@endpush
