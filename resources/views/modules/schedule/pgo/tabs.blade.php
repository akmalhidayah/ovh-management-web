@php
    $sp = \App\Support\Schedule\Pgo\PageData::make(auth()->user());
    $spCanManage = (bool) ($sp['canManage'] ?? false);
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
    <nav class="sp-tabs" role="tablist" aria-label="{{ __('Navigasi Rencana Kerja PGO') }}">
        @foreach ($spTabs as $key => $label)
            <button type="button" role="tab" id="sp-tab-{{ $key }}" class="sp-tab"
                    aria-selected="{{ $spTab === $key ? 'true' : 'false' }}" aria-controls="sp-panel-{{ $key }}"
                    tabindex="{{ $spTab === $key ? 0 : -1 }}" data-sp-tab="{{ $key }}">{{ __($label) }}</button>
        @endforeach
    </nav>

    <div class="sp-filter">
        <div class="sp-filter-fields">
            <label class="sp-field">
                <span>{{ __('Tahun') }}</span>
                <select data-sp-year>
                    @foreach ($sp['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sp-field">
                <span>Plant</span>
                <select data-sp-plant>
                    <option value="">{{ __('Semua Plant') }}</option>
                    @foreach ($sp['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label class="sp-field sp-field--search" data-sp-show="list anggaran" @if ($spTab === 'dashboard') hidden @endif>
                <span>{{ __('Cari') }}</span>
                <input type="search" data-sp-search placeholder="{{ __('Unit kerja, notifikasi, material, atau tahap') }}" data-list-placeholder="{{ __('Unit kerja, notifikasi, material, atau tahap') }}" data-budget-placeholder="{{ __('Cari unit kerja atau pabrik') }}" autocomplete="off">
            </label>
        </div>
        <div class="sp-filter-actions">
            <span class="sp-updated">{{ __('Diperbarui') }} · <time data-sp-updated>{{ $sp['updatedAt'] ?: __('Belum ada data') }}</time></span>
            <button type="button" class="sp-btn" data-sp-refresh data-sp-show="dashboard" @if ($spTab !== 'dashboard') hidden @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Segarkan') }}</button>
            @if ($spCanManage)
                <button type="button" class="sp-btn" data-sp-add data-sp-show="list" @if (in_array($spTab, ['dashboard', 'anggaran'], true)) hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Ajuan') }}</button>
                <button type="button" class="sp-btn" data-sp-budget-open="add" data-sp-show="anggaran" @if ($spTab !== 'anggaran') hidden @endif><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambahkan') }}</button>
            @endif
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
