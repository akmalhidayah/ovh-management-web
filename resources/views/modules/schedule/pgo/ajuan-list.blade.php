@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
@endphp
<section class="sp-card sp-table-card" data-sp-table="{{ $listKey }}" aria-labelledby="sp-list-title-{{ $listKey }}">
    <header class="sp-card-head">
        <div>
            <h2 id="sp-list-title-{{ $listKey }}">Daftar Ajuan PGO</h2>
            <p>{{ $listTitles[$listKey] }}</p>
        </div>
        <div class="sp-toolbar">
            @if ($listKey === 'dibatalkan')
                <span class="sp-total sp-total--cancelled">Total Dibatalkan<strong data-sp-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sp-detail-totals" data-sp-detail-totals hidden>
                    <span class="sp-total">Total<strong data-sp-list-stat="requested">Rp 0</strong></span>
                    <span class="sp-total sp-total--approved">Disetujui<strong data-sp-list-stat="approved">Rp 0</strong></span>
                    <span class="sp-total sp-total--cancelled">Dibatalkan<strong data-sp-list-stat="cancelled">Rp 0</strong></span>
                </div>
                <button type="button" class="sp-btn" data-sp-detail aria-controls="sp-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>Tampilkan Rincian</span></button>
            @endif
            @include('modules.schedule.pgo.actions-export')
        </div>
    </header>

    <div class="sp-scroll" data-sp-summary-table tabindex="0" role="region" aria-label="{{ $listTitles[$listKey] }}">
        <table class="sp-table sp-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">Pabrik</th><th scope="col">Unit Kerja</th>
                <th scope="col">Notifikasi</th><th scope="col">No. Material</th>
                <th scope="col">Short Text Material / Pekerjaan</th>
                <th scope="col" class="sp-number">{{ $listKey === 'disetujui' ? 'Qty Disetujui' : 'Qty' }}</th>
                <th scope="col">UoM</th><th scope="col" class="sp-number">Harga Satuan</th><th scope="col" class="sp-number">Total Harga</th>
                @if ($listKey === 'rekap')<th scope="col">Status Ajuan</th>@endif
                @if ($listKey !== 'dibatalkan')<th scope="col">Tahap Ajuan</th>@endif
                <th scope="col" class="sp-row-actions">Aksi</th>
            </tr></thead>
            <tbody data-sp-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.pgo.ajuan-form')
    @endif
    <p class="sp-empty" data-sp-empty hidden>Tidak ada ajuan yang cocok dengan filter.</p>
    <footer class="sp-table-foot">
        <span data-sp-summary aria-live="polite"></span>
        <nav class="sp-pager" data-sp-pager aria-label="Halaman {{ $listTitles[$listKey] }}"></nav>
    </footer>
</section>
