@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
@endphp
<section class="sf-card sf-table-card" data-sf-table="{{ $listKey }}" aria-labelledby="sf-list-title-{{ $listKey }}">
    <header class="sf-card-head">
        <div>
            <h2 id="sf-list-title-{{ $listKey }}">Daftar Ajuan Fabrikasi</h2>
            <p>{{ $listTitles[$listKey] }}</p>
        </div>
        <div class="sf-toolbar">
            @if ($listKey === 'dibatalkan')
                <span class="sf-total sf-total--cancelled">Total Dibatalkan<strong data-sf-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sf-detail-totals" data-sf-detail-totals hidden>
                    <span class="sf-total">Total<strong data-sf-list-stat="requested">Rp 0</strong></span>
                    <span class="sf-total sf-total--approved">Disetujui<strong data-sf-list-stat="approved">Rp 0</strong></span>
                    <span class="sf-total sf-total--cancelled">Dibatalkan<strong data-sf-list-stat="cancelled">Rp 0</strong></span>
                </div>
                <button type="button" class="sf-btn" data-sf-detail aria-controls="sf-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>Tampilkan Rincian</span></button>
            @endif
            @include('modules.schedule.fabrikasi.actions-export')
        </div>
    </header>

    <div class="sf-scroll" data-sf-summary-table tabindex="0" role="region" aria-label="{{ $listTitles[$listKey] }}">
        <table class="sf-table sf-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">Pabrik</th><th scope="col">Unit Kerja</th>
                <th scope="col">Notifikasi</th><th scope="col">No. Material Master / MDDS</th>
                <th scope="col">Short Text Material</th>
                <th scope="col" class="sf-number">{{ $listKey === 'disetujui' ? 'Qty Disetujui' : 'Qty' }}</th>
                <th scope="col">UoM</th><th scope="col" class="sf-number">Harga Satuan</th><th scope="col" class="sf-number">Total Harga</th>
                <th scope="col">Ajuan</th>
                @if ($listKey === 'rekap')<th scope="col">Status Ajuan</th>@endif
                <th scope="col" class="sf-row-actions">Aksi</th>
            </tr></thead>
            <tbody data-sf-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.fabrikasi.ajuan-form')
    @endif
    <p class="sf-empty" data-sf-empty hidden>Tidak ada ajuan yang cocok dengan filter.</p>
    <footer class="sf-table-foot">
        <span data-sf-summary aria-live="polite"></span>
        <nav class="sf-pager" data-sf-pager aria-label="Halaman {{ $listTitles[$listKey] }}"></nav>
    </footer>
</section>
