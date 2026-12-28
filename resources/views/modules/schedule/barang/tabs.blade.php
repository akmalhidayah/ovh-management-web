@php
    $sb = \App\Support\Schedule\Barang\PageData::make(auth()->user());
    $sbCanManage = (bool) ($sb['canManage'] ?? false);
    $sbTabs = [
        'dashboard' => 'Dashboard',
        'disetujui' => 'Disetujui',
        'dibatalkan' => 'Dibatalkan',
        'rekap' => 'Rekap Ajuan',
        'anggaran' => 'Rencana Anggaran',
    ];
    $requestedTab = request()->query('tab', 'dashboard');
    $sbTab = is_string($requestedTab) && array_key_exists($requestedTab, $sbTabs) ? $requestedTab : 'dashboard';
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/barang/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/barang/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sb" data-sb data-initial-tab="{{ $sbTab }}">
    <nav class="sb-tabs" role="tablist" aria-label="{{ __('Navigasi Rencana Kerja Barang') }}">
        @foreach ($sbTabs as $key => $label)
            <button type="button" role="tab" id="sb-tab-{{ $key }}" class="sb-tab"
                    aria-selected="{{ $sbTab === $key ? 'true' : 'false' }}" aria-controls="sb-panel-{{ $key }}"
                    tabindex="{{ $sbTab === $key ? 0 : -1 }}" data-sb-tab="{{ $key }}">{{ __($label) }}</button>
        @endforeach
    </nav>

    <div class="sb-filter">
        <div class="sb-filter-fields">
            <label class="sb-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sb-year>
                    @foreach ($sb['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sb-field">
                <span>Plant</span>
                <select data-sb-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sb['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sb-field sb-field--search" data-sb-show="list anggaran" @if ($sbTab === 'dashboard') hidden @endif>
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sb-search placeholder="{{ __('Unit kerja, material, atau status') }}" data-list-placeholder="{{ __('Unit kerja, material, atau status') }}" data-budget-placeholder="{{ __('Cari unit kerja atau pabrik') }}" autocomplete="off">
            </label>
        </div>
        <div class="sb-filter-actions">
            <span class="sb-updated">{{ __('Diperbarui') }} · <time data-sb-updated>{{ $sb['updatedAt'] ?: __('Belum ada data') }}</time></span>
            <button type="button" class="sb-btn" data-sb-refresh data-sb-show="dashboard" @if ($sbTab !== 'dashboard') hidden @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Segarkan') }}</button>
            @if ($sbCanManage)
                <button type="button" class="sb-btn" data-sb-add data-sb-show="list" @if (in_array($sbTab, ['dashboard', 'anggaran'], true)) hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Ajuan') }}</button>
                <button type="button" class="sb-btn" data-sb-budget-open="add" data-sb-show="anggaran" @if ($sbTab !== 'anggaran') hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambahkan') }}</button>
            @endif
        </div>
    </div>

    @foreach ($sbTabs as $key => $label)
        <div role="tabpanel" id="sb-panel-{{ $key }}" aria-labelledby="sb-tab-{{ $key }}" data-sb-panel="{{ $key }}" @if ($sbTab !== $key) hidden @endif>
            @if ($key === 'dashboard')
                @include('modules.schedule.barang.dashboard')
            @elseif ($key === 'anggaran')
                @include('modules.schedule.barang.anggaran')
            @else
                @include('modules.schedule.barang.ajuan-list', ['listKey' => $key])
            @endif
        </div>
    @endforeach

    @include('modules.schedule.barang.modal-edit')
    @include('modules.schedule.barang.modal-note')
    @include('modules.schedule.barang.modal-anggaran')
</div>

@push('scripts')
    <script>window.SB_DATA = {{ \Illuminate\Support\Js::from($sb) }};</script>
    <script src="{{ asset('assets/js/schedule/barang/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/barang/schedule.js')) }}"></script>
@endpush
