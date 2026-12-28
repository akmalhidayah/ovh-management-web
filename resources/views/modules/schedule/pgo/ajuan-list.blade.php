@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
@endphp
<section class="sp-card sp-table-card" data-sp-table="{{ $listKey }}" aria-labelledby="sp-list-title-{{ $listKey }}">
    <header class="sp-card-head">
        <div>
            <h2 id="sp-list-title-{{ $listKey }}">{{ __('Daftar Ajuan PGO') }}</h2>
            <p>{{ __($listTitles[$listKey]) }}</p>
        </div>
        <div class="sp-toolbar">
            @if ($listKey === 'disetujui')
                <span class="sp-total sp-total--approved">{{ __('Total PGO') }}<strong data-sp-list-stat="pgoApproved">Rp 0</strong></span>
                <span class="sp-total sp-total--ts">{{ __('Total TS') }}<strong data-sp-list-stat="tsApproved">Rp 0</strong></span>
            @elseif ($listKey === 'dibatalkan')
                <span class="sp-total sp-total--cancelled">{{ __('Total Dibatalkan') }}<strong data-sp-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sp-detail-totals" data-sp-detail-totals hidden>
                    <span class="sp-total">Total<strong data-sp-list-stat="requested">Rp 0</strong></span>
                    <span class="sp-total sp-total--approved">{{ __('Disetujui') }}<strong data-sp-list-stat="approved">Rp 0</strong></span>
                    <span class="sp-total sp-total--cancelled">{{ __('Dibatalkan') }}<strong data-sp-list-stat="cancelled">Rp 0</strong></span>
                </div>
                <button type="button" class="sp-btn" data-sp-detail aria-controls="sp-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>{{ __('Tampilkan Rincian') }}</span></button>
            @endif
            @include('modules.schedule.pgo.actions-export')
        </div>
    </header>

    <div class="sp-scroll" data-sp-summary-table tabindex="0" role="region" aria-label="{{ __($listTitles[$listKey]) }}">
        <table class="sp-table sp-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col">{{ __('Eksekutor') }}</th><th scope="col">{{ __('Notifikasi') }}</th><th scope="col">{{ __('No. Material') }}</th>
                <th scope="col">Short Text Material / Pekerjaan</th>
                <th scope="col" class="sp-number">{{ __('Hari') }}</th>
                <th scope="col" class="sp-number">{{ __($listKey === 'disetujui' ? 'Qty Disetujui' : 'Qty') }}</th>
                <th scope="col">UoM</th><th scope="col" class="sp-number">{{ __('Harga Satuan') }}</th><th scope="col" class="sp-number">{{ __('Total Harga') }}</th>
                @if ($listKey === 'rekap')<th scope="col">{{ __('Status Ajuan') }}</th>@endif
                @if ($listKey !== 'dibatalkan')<th scope="col">{{ __('Tahap Ajuan') }}</th>@endif
                <th scope="col" class="sp-row-actions">{{ __('Aksi') }}</th>
            </tr></thead>
            <tbody data-sp-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.pgo.ajuan-form')
    @endif
    <p class="sp-empty" data-sp-empty hidden>{{ __('Tidak ada ajuan yang cocok dengan filter.') }}</p>
    <footer class="sp-table-foot">
        <span data-sp-summary aria-live="polite"></span>
        <nav class="sp-pager" data-sp-pager aria-label="{{ __('Halaman :label', ['label' => __($listTitles[$listKey])]) }}"></nav>
    </footer>
</section>
