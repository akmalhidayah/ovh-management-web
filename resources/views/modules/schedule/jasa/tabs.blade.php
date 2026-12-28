@php
    $sj = \App\Support\Schedule\Jasa\PageData::make(auth()->user());
    $sjCanManage = (bool) ($sj['canManage'] ?? false);
    $sjTabs = [
        'dashboard' => 'Dashboard',
        'disetujui' => 'Disetujui',
        'intern' => 'Dikerjakan PGO & TS',
        'dibatalkan' => 'Dibatalkan',
        'rekap' => 'Rekap Ajuan',
        'anggaran' => 'Rencana Anggaran',
    ];
    $requestedTab = request()->query('tab', 'dashboard');
    $sjTab = is_string($requestedTab) && array_key_exists($requestedTab, $sjTabs) ? $requestedTab : 'dashboard';
@endphp

@push('styles')
    <link href="{{ asset('assets/css/schedule/jasa/schedule.css') }}?v={{ filemtime(public_path('assets/css/schedule/jasa/schedule.css')) }}" rel="stylesheet">
@endpush

<div class="sj" data-sj data-initial-tab="{{ $sjTab }}">
    <nav class="sj-tabs" role="tablist" aria-label="{{ __('Navigasi Rencana Kerja Jasa') }}">
        @foreach ($sjTabs as $key => $label)
            <button type="button" role="tab" id="sj-tab-{{ $key }}" class="sj-tab"
                    aria-selected="{{ $sjTab === $key ? 'true' : 'false' }}" aria-controls="sj-panel-{{ $key }}"
                    tabindex="{{ $sjTab === $key ? 0 : -1 }}" data-sj-tab="{{ $key }}">{{ __($label) }}</button>
        @endforeach
    </nav>

    <div class="sj-filter">
        <div class="sj-filter-fields">
            <label class="sj-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sj-year>
                    @foreach ($sj['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sj-field">
                <span>Plant</span>
                <select data-sj-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sj['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sj-field sj-field--search" data-sj-show="list anggaran" @if ($sjTab === 'dashboard') hidden @endif>
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sj-search placeholder="{{ __('Unit kerja, pekerjaan, atau proses pengadaan') }}" data-list-placeholder="{{ __('Unit kerja, pekerjaan, atau proses pengadaan') }}" data-budget-placeholder="{{ __('Cari unit kerja atau pabrik') }}" autocomplete="off">
            </label>
        </div>
        <div class="sj-filter-actions">
            <span class="sj-updated">{{ __('Diperbarui') }} · <time data-sj-updated>{{ $sj['updatedAt'] ?: __('Belum ada data') }}</time></span>
            <button type="button" class="sj-btn" data-sj-refresh data-sj-show="dashboard" @if ($sjTab !== 'dashboard') hidden @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Segarkan') }}</button>
            @if ($sjCanManage)
                <button type="button" class="sj-btn" data-sj-add data-sj-show="list" @if (in_array($sjTab, ['dashboard', 'anggaran'], true)) hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Ajuan') }}</button>
                <button type="button" class="sj-btn" data-sj-budget-open="add" data-sj-show="anggaran" @if ($sjTab !== 'anggaran') hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambahkan') }}</button>
            @endif
        </div>
    </div>

    @foreach ($sjTabs as $key => $label)
        <div role="tabpanel" id="sj-panel-{{ $key }}" aria-labelledby="sj-tab-{{ $key }}" data-sj-panel="{{ $key }}" @if ($sjTab !== $key) hidden @endif>
            @if ($key === 'dashboard')
                @include('modules.schedule.jasa.dashboard')
            @elseif ($key === 'anggaran')
                @include('modules.schedule.jasa.anggaran')
            @else
                @include('modules.schedule.jasa.ajuan-list', ['listKey' => $key])
            @endif
        </div>
    @endforeach

    @include('modules.schedule.jasa.modal-edit')
    @include('modules.schedule.jasa.modal-note')
    @include('modules.schedule.jasa.modal-anggaran')
</div>

@push('scripts')
    <script>window.SJ_DATA = {{ \Illuminate\Support\Js::from($sj) }};</script>
    <script src="{{ asset('assets/js/schedule/jasa/schedule.js') }}?v={{ filemtime(public_path('assets/js/schedule/jasa/schedule.js')) }}"></script>
@endpush
