@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'intern' => 'Ajuan Dikerjakan PGO & TS', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
    $evaluatedList = in_array($listKey, ['disetujui', 'intern'], true);
@endphp
<section class="sj-card sj-table-card" data-sj-table="{{ $listKey }}" aria-labelledby="sj-list-title-{{ $listKey }}">
    <header class="sj-card-head">
        <div>
            <h2 id="sj-list-title-{{ $listKey }}">{{ __('Daftar Ajuan Jasa') }}</h2>
            <p>{{ __($listTitles[$listKey]) }}</p>
        </div>
        <div class="sj-toolbar">
            @if ($listKey === 'intern')
                <span class="sj-total sj-total--approved">{{ __('Total Dikerjakan PGO/TS') }}<strong data-sj-list-stat="internal">Rp 0</strong></span>
            @elseif ($listKey === 'dibatalkan')
                <span class="sj-total sj-total--cancelled">{{ __('Total Dibatalkan') }}<strong data-sj-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sj-detail-totals" data-sj-detail-totals>
                    <span class="sj-total sj-total--cancelled">{{ __('Dibatalkan') }}<strong data-sj-list-stat="cancelled">Rp 0</strong></span>
                    <span class="sj-total" data-sj-detail-stat hidden>Total<strong data-sj-list-stat="requested">Rp 0</strong></span>
                    <span class="sj-total sj-total--approved" data-sj-detail-stat hidden>{{ __('Disetujui') }}<strong data-sj-list-stat="approved">Rp 0</strong></span>
                </div>
                <button type="button" class="sj-btn" data-sj-detail aria-controls="sj-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>{{ __('Tampilkan Rincian') }}</span></button>
            @endif
            @include('modules.schedule.jasa.actions-export')
        </div>
    </header>

    <div class="sj-scroll" data-sj-summary-table tabindex="0" role="region" aria-label="{{ __($listTitles[$listKey]) }}">
        <table class="sj-table sj-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col">{{ __('Notifikasi') }}</th><th scope="col">{{ __('Program Kerja') }}</th>
                <th scope="col" class="sj-number">{{ __($evaluatedList ? 'Durasi Disetujui' : 'Durasi') }}</th><th scope="col">{{ __('UoM Durasi') }}</th>
                <th scope="col" class="sj-number">{{ __($evaluatedList ? 'Qty Disetujui' : 'Qty') }}</th><th scope="col">{{ __('UoM Qty') }}</th>
                <th scope="col" class="sj-number">{{ __('Harga Satuan') }}</th><th scope="col" class="sj-number">{{ __('Total Harga') }}</th>
                @if (in_array($listKey, ['intern', 'rekap'], true))<th scope="col">{{ __('Status Ajuan') }}</th>@endif
                @if (in_array($listKey, ['disetujui', 'rekap'], true))<th scope="col">{{ __('Proses Pengadaan') }}</th>@endif
                <th scope="col" class="sj-row-actions">{{ __('Aksi') }}</th>
            </tr></thead>
            <tbody data-sj-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.jasa.ajuan-form')
    @endif
    <p class="sj-empty" data-sj-empty hidden>{{ __('Tidak ada ajuan yang cocok dengan filter.') }}</p>
    <footer class="sj-table-foot">
        <span data-sj-summary aria-live="polite"></span>
        <nav class="sj-pager" data-sj-pager aria-label="{{ __('Halaman :label', ['label' => __($listTitles[$listKey])]) }}"></nav>
    </footer>
</section>
