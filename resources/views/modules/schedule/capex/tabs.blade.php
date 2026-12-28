@php
    $sc = \App\Support\Schedule\Capex\PageData::make(auth()->user());
    $scCanManage = (bool) ($sc['canManage'] ?? false);
    $scTabs = [
        'dashboard' => 'Dashboard',
        'disetujui' => 'Disetujui',
        'dibatalkan' => 'Dibatalkan',
        'rekap' => 'Rekap Ajuan',
        'anggaran' => 'Rencana Anggaran',
    ];
    $requestedTab = request()->query('tab', 'dashboard');
    $scTab = is_string($requestedTab) && array_key_exists($requestedTab, $scTabs) ? $requestedTab : 'dashboard';
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/capex/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/capex/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sc" data-sc data-initial-tab="{{ $scTab }}">
    <nav class="sc-tabs" role="tablist" aria-label="{{ __('Navigasi Rencana Kerja Capex') }}">
        @foreach ($scTabs as $key => $label)
            <button type="button" role="tab" id="sc-tab-{{ $key }}" class="sc-tab"
                    aria-selected="{{ $scTab === $key ? 'true' : 'false' }}" aria-controls="sc-panel-{{ $key }}"
                    tabindex="{{ $scTab === $key ? 0 : -1 }}" data-sc-tab="{{ $key }}">{{ __($label) }}</button>
        @endforeach
    </nav>

    <div class="sc-filter">
        <div class="sc-filter-fields">
            <label class="sc-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sc-year>
                    @foreach ($sc['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sc-field">
                <span>Plant</span>
                <select data-sc-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sc['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sc-field sc-field--search" data-sc-show="list anggaran" @if ($scTab === 'dashboard') hidden @endif>
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sc-search placeholder="{{ __('Unit kerja, material, project, atau status') }}" data-list-placeholder="{{ __('Unit kerja, material, project, atau status') }}" data-budget-placeholder="{{ __('Cari unit kerja atau pabrik') }}" autocomplete="off">
            </label>
        </div>
        <div class="sc-filter-actions">
            <span class="sc-updated">{{ __('Diperbarui') }} · <time data-sc-updated>{{ $sc['updatedAt'] ?: __('Belum ada data') }}</time></span>
            <button type="button" class="sc-btn" data-sc-refresh data-sc-show="dashboard" @if ($scTab !== 'dashboard') hidden @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Segarkan') }}</button>
            @if ($scCanManage)
                <button type="button" class="sc-btn" data-sc-add data-sc-show="list" @if (in_array($scTab, ['dashboard', 'anggaran'], true)) hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Ajuan') }}</button>
                <button type="button" class="sc-btn" data-sc-budget-open="add" data-sc-show="anggaran" @if ($scTab !== 'anggaran') hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambahkan') }}</button>
            @endif
        </div>
    </div>

    @foreach ($scTabs as $key => $label)
        <div role="tabpanel" id="sc-panel-{{ $key }}" aria-labelledby="sc-tab-{{ $key }}" data-sc-panel="{{ $key }}" @if ($scTab !== $key) hidden @endif>
            @if ($key === 'dashboard')
                @include('modules.schedule.capex.dashboard')
            @elseif ($key === 'anggaran')
                @include('modules.schedule.capex.anggaran')
            @else
                @include('modules.schedule.capex.ajuan-list', ['listKey' => $key])
            @endif
        </div>
    @endforeach

    @include('modules.schedule.capex.modal-edit')
    @include('modules.schedule.capex.modal-note')
    @include('modules.schedule.capex.modal-anggaran')
</div>

@push('scripts')
    <script>window.SC_DATA = {{ \Illuminate\Support\Js::from($sc) }};</script>
    <script src="{{ asset('assets/js/schedule/capex/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/capex/schedule.js')) }}"></script>
@endpush
