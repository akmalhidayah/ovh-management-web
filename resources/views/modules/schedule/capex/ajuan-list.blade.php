@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
@endphp
<section class="sc-card sc-table-card" data-sc-table="{{ $listKey }}" aria-labelledby="sc-list-title-{{ $listKey }}">
    <header class="sc-card-head">
        <div>
            <h2 id="sc-list-title-{{ $listKey }}">{{ __('Daftar Ajuan Capex') }}</h2>
            <p>{{ __($listTitles[$listKey]) }}</p>
        </div>
        <div class="sc-toolbar">
            @if ($listKey === 'dibatalkan')
                <span class="sc-total sc-total--cancelled">{{ __('Total Dibatalkan') }}<strong data-sc-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sc-detail-totals" data-sc-detail-totals hidden>
                    <span class="sc-total">Total<strong data-sc-list-stat="requested">Rp 0</strong></span>
                    <span class="sc-total sc-total--approved">{{ __('Disetujui') }}<strong data-sc-list-stat="approved">Rp 0</strong></span>
                    <span class="sc-total sc-total--cancelled">{{ __('Dibatalkan') }}<strong data-sc-list-stat="cancelled">Rp 0</strong></span>
                </div>
                <button type="button" class="sc-btn" data-sc-detail aria-controls="sc-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>{{ __('Tampilkan Rincian') }}</span></button>
            @endif
            @include('modules.schedule.capex.actions-export')
        </div>
    </header>

    <div class="sc-scroll" data-sc-summary-table tabindex="0" role="region" aria-label="{{ __($listTitles[$listKey]) }}">
        <table class="sc-table sc-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col">MRP</th><th scope="col">{{ __('No. Material') }}</th><th scope="col">Short Text Material</th>
                <th scope="col" class="sc-number">{{ __($listKey === 'disetujui' ? 'Qty Disetujui' : 'Qty') }}</th>
                <th scope="col">UoM</th><th scope="col" class="sc-number">{{ __('Harga Satuan') }}</th><th scope="col" class="sc-number">{{ __('Harga Total') }}</th>
                <th scope="col">{{ __('Status BOM') }}</th><th scope="col">Drawing</th><th scope="col">RIF</th>
                @if ($listKey === 'rekap')<th scope="col">{{ __('Status Ajuan') }}</th>@endif
                <th scope="col" class="sc-row-actions">{{ __('Aksi') }}</th>
            </tr></thead>
            <tbody data-sc-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.capex.ajuan-form')
    @endif
    <p class="sc-empty" data-sc-empty hidden>{{ __('Tidak ada ajuan yang cocok dengan filter.') }}</p>
    <footer class="sc-table-foot">
        <span data-sc-summary aria-live="polite"></span>
        <nav class="sc-pager" data-sc-pager aria-label="{{ __('Halaman :label', ['label' => __($listTitles[$listKey])]) }}"></nav>
    </footer>
</section>
