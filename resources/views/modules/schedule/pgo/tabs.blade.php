@php
    $sp = \App\Support\Schedule\Pgo\PageData::make();
    $spTabs = [
        'dashboard' => 'Dashboard',
        'disetujui' => 'Disetujui',
        'dibatalkan' => 'Dibatalkan',
        'rekap' => 'Rekap Ajuan',
        'anggaran' => 'Rencana Anggaran',
    ];
    $requestedTab = request()->query('tab', 'dashboard');
    $spTab = is_string($requestedTab) && array_key_exists($requestedTab, $spTabs) ? $requestedTab : 'dashboard';
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/pgo/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/pgo/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sp" data-sp data-initial-tab="{{ $spTab }}">
    <nav class="sp-tabs" role="tablist" aria-label="Navigasi Rencana Kerja PGO">
        @foreach ($spTabs as $key => $label)
            <button type="button" role="tab" id="sp-tab-{{ $key }}" class="sp-tab"
                    aria-selected="{{ $spTab === $key ? 'true' : 'false' }}" aria-controls="sp-panel-{{ $key }}"
                    tabindex="{{ $spTab === $key ? 0 : -1 }}" data-sp-tab="{{ $key }}">{{ $label }}</button>
        @endforeach
    </nav>

    <div class="sp-filter">
        <div class="sp-filter-fields">
            <label class="sp-field">
                <span>Tahun</span>
                <select data-sp-year>
                    @foreach ($sp['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sp-field">
                <span>Plant</span>
                <select data-sp-plant>
                    <option value="">Semua Plant</option>
                    @foreach ($sp['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sp-field sp-field--search" data-sp-show="list anggaran" @if ($spTab === 'dashboard') hidden @endif>
                <span>Cari</span>
                <input type="search" data-sp-search placeholder="Unit kerja, notifikasi, material, atau tahap" autocomplete="off">
            </label>
        </div>
        <div class="sp-filter-actions">
            <span class="sp-updated">Data contoh · <time data-sp-updated>{{ $sp['updatedAt'] }}</time></span>
            <button type="button" class="sp-btn" data-sp-refresh data-sp-show="dashboard" @if ($spTab !== 'dashboard') hidden @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Segarkan</button>
            <button type="button" class="sp-btn" data-sp-add data-sp-show="list" @if (in_array($spTab, ['dashboard', 'anggaran'], true)) hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Ajuan</button>
            <button type="button" class="sp-btn" data-sp-budget-open="add" data-sp-show="anggaran" @if ($spTab !== 'anggaran') hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambahkan</button>
        </div>
    </div>

    @foreach ($spTabs as $key => $label)
        <div role="tabpanel" id="sp-panel-{{ $key }}" aria-labelledby="sp-tab-{{ $key }}" data-sp-panel="{{ $key }}" @if ($spTab !== $key) hidden @endif>
            @if ($key === 'dashboard')
                @include('modules.schedule.pgo.dashboard')
            @elseif ($key === 'anggaran')
                @include('modules.schedule.pgo.anggaran')
            @else
                @include('modules.schedule.pgo.ajuan-list', ['listKey' => $key])
            @endif
        </div>
    @endforeach

    @include('modules.schedule.pgo.modal-edit')
    @include('modules.schedule.pgo.modal-note')
    @include('modules.schedule.pgo.modal-anggaran')
</div>

@push('scripts')
    <script>window.SP_DATA = {{ \Illuminate\Support\Js::from($sp) }};</script>
    <script src="{{ asset('assets/js/schedule/pgo/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/pgo/schedule.js')) }}"></script>
@endpush
