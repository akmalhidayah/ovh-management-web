@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
@endphp
<section class="sb-card sb-table-card" data-sb-table="{{ $listKey }}" aria-labelledby="sb-list-title-{{ $listKey }}">
    <header class="sb-card-head">
        <div>
            <h2 id="sb-list-title-{{ $listKey }}">{{ __('Daftar Ajuan Barang') }}</h2>
            <p>{{ __($listTitles[$listKey]) }}</p>
        </div>
        <div class="sb-toolbar">
            @if ($listKey === 'dibatalkan')
                <span class="sb-total sb-total--cancelled">{{ __('Total Dibatalkan') }}<strong data-sb-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sb-detail-totals" data-sb-detail-totals hidden>
                    <span class="sb-total">Total<strong data-sb-list-stat="requested">Rp 0</strong></span>
                    <span class="sb-total sb-total--approved">{{ __('Disetujui') }}<strong data-sb-list-stat="approved">Rp 0</strong></span>
                    <span class="sb-total sb-total--cancelled">{{ __('Dibatalkan') }}<strong data-sb-list-stat="cancelled">Rp 0</strong></span>
                </div>
                <button type="button" class="sb-btn" data-sb-detail aria-controls="sb-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>{{ __('Tampilkan Rincian') }}</span></button>
            @endif
            @include('modules.schedule.barang.actions-export')
        </div>
    </header>

    <div class="sb-scroll" data-sb-summary-table tabindex="0" role="region" aria-label="{{ __($listTitles[$listKey]) }}">
        <table class="sb-table sb-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col">{{ __('No. Material Master') }}</th><th scope="col">{{ __('Deskripsi Singkat Material') }}</th>
                <th scope="col">{{ __($listKey === 'disetujui' ? 'Jumlah Disetujui' : 'Jumlah') }}</th>
                <th scope="col">{{ __('Satuan') }}</th><th scope="col" class="sb-number">{{ __('Harga Satuan') }}</th><th scope="col" class="sb-number">{{ __('Total Harga') }}</th>
                @if ($listKey === 'rekap')<th scope="col">{{ __('Status Ajuan') }}</th>@endif
                @if ($listKey !== 'dibatalkan')<th scope="col">{{ __('Tahap Ajuan') }}</th>@endif
                <th scope="col" class="sb-row-note">{{ __('Catatan') }}</th><th scope="col" class="sb-row-edit">{{ __('Ubah') }}</th>
            </tr></thead>
            <tbody data-sb-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.barang.ajuan-form')
    @endif
    <p class="sb-empty" data-sb-empty hidden>{{ __('Tidak ada ajuan yang cocok dengan filter.') }}</p>
    <footer class="sb-table-foot">
        <span data-sb-summary aria-live="polite"></span>
        <nav class="sb-pager" data-sb-pager aria-label="{{ __('Halaman :label', ['label' => __($listTitles[$listKey])]) }}"></nav>
    </footer>
</section>
