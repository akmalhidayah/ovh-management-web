@php
    $tabs = ['overhaul' => 'Overhaul', 'barang' => 'Barang', 'jasa' => 'Jasa', 'kalender' => 'Kalender'];
    $defaultYear = min(2040, max(2024, (int) now()->year));
@endphp

@push('styles')
    <link href="{{ asset('assets/css/rencana-overhaul.css') }}?v={{ filemtime(public_path('assets/css/rencana-overhaul.css')) }}" rel="stylesheet">
@endpush

<div class="rop" data-rop data-rop-api="{{ route('admin.kalender-overhaul') }}" data-rop-excel-url="{{ route('admin.kalender-overhaul.export.excel') }}"
    data-rop-logo-url="{{ asset('assets/images/logo/logo-st2.png') }}"
    data-rop-can-manage="{{ $planningState['canManage'] ? 'true' : 'false' }}">
    {{-- Js::encode meng-escape karakter HTML sehingga aman di dalam tag script. --}}
    <script type="application/json" data-rop-data>{!! \Illuminate\Support\Js::encode($planningState) !!}</script>

    <div class="rop-tabs" role="tablist" aria-label="{{ __('Rencana overhaul dan pengadaan') }}">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" id="rop-tab-{{ $key }}" class="rop-tab"
                aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="rop-panel-{{ $key }}"
                tabindex="{{ $loop->first ? '0' : '-1' }}" data-rop-tab="{{ $key }}">{{ __($label) }}</button>
        @endforeach
    </div>

    <div class="rop-filters">
        <label for="rop-year">{{ __('Tahun') }}
            <select id="rop-year" data-rop-year>
                @foreach (range(2024, 2040) as $year)
                    <option @selected($year === $defaultYear)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <label for="rop-revision">{{ __('Revisi') }}
            <select id="rop-revision" data-rop-revision>
                <option>0</option>
            </select>
        </label>
        <button type="button" class="rop-btn rop-btn--outline" data-rop-revision-info><i class="bi bi-clock-history" aria-hidden="true"></i> {{ __('Riwayat Revisi') }}</button>
        <div class="rop-refresh">
            <span data-rop-timestamp hidden></span>
            <button type="button" class="rop-btn rop-btn--navy" data-rop-refresh><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {{ __('Segarkan') }}</button>
        </div>
    </div>

    @foreach ($tabs as $key => $label)
        <section role="tabpanel" id="rop-panel-{{ $key }}" aria-labelledby="rop-tab-{{ $key }}" class="rop-panel"
            data-rop-panel="{{ $key }}" @if (! $loop->first) hidden @endif>
            @include('modules.rencana-overhaul.chart', ['kind' => $key])

            @if ($key === 'overhaul')
                @include('modules.rencana-overhaul.overview')
            @else
                <section class="rop-notes rop-notes--compact">
                    <div class="rop-section-head">
                        <h3><span class="rop-notes-icon"><i class="bi bi-journals" aria-hidden="true"></i></span> {{ __('Catatan Penting') }}</h3>
                        <div class="rop-section-actions">
                            <button type="button" class="rop-btn rop-btn--outline" data-rop-editor="notes-view"><i class="bi bi-eye" aria-hidden="true"></i> {{ __('Lihat Semua') }}</button>
                            @if ($planningState['canManage'])
                                <button type="button" class="rop-btn rop-btn--teal" data-rop-editor="notes"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Kelola Catatan') }} <i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                            @endif
                        </div>
                    </div>
                    <ol class="rop-notes-list" data-rop-notes-list="{{ $key }}" hidden></ol>
                </section>
            @endif
        </section>
    @endforeach

    @include('modules.rencana-overhaul.dialogs')

    <p class="rop-feedback" role="status" data-rop-feedback hidden></p>
    <noscript>{{ __('Aktifkan JavaScript untuk melihat dan mengelola jadwal.') }}</noscript>
</div>

@push('scripts')
    <script defer src="{{ asset('assets/js/rencana-overhaul.js') }}?v={{ filemtime(public_path('assets/js/rencana-overhaul.js')) }}"></script>
@endpush
