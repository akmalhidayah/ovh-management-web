@php
    $listTitles = ['disetujui' => 'Ajuan Disetujui', 'intern' => 'Ajuan Dikerjakan PGO & TS', 'dibatalkan' => 'Ajuan Dibatalkan', 'rekap' => 'Rekap Ajuan'];
    $evaluatedList = in_array($listKey, ['disetujui', 'intern'], true);
@endphp
<section class="sj-card sj-table-card" data-sj-table="{{ $listKey }}" aria-labelledby="sj-list-title-{{ $listKey }}">
    <header class="sj-card-head">
        <div>
            <h2 id="sj-list-title-{{ $listKey }}">Daftar Ajuan Jasa</h2>
            <p>{{ $listTitles[$listKey] }}</p>
        </div>
        <div class="sj-toolbar">
            @if ($listKey === 'intern')
                <span class="sj-total sj-total--approved">Total Dikerjakan PGO/TS<strong data-sj-list-stat="internal">Rp 0</strong></span>
            @elseif ($listKey === 'dibatalkan')
                <span class="sj-total sj-total--cancelled">Total Dibatalkan<strong data-sj-list-stat="cancelled">Rp 0</strong></span>
            @elseif ($listKey === 'rekap')
                <div class="sj-detail-totals" data-sj-detail-totals>
                    <span class="sj-total sj-total--cancelled">Dibatalkan<strong data-sj-list-stat="cancelled">Rp 0</strong></span>
                    <span class="sj-total" data-sj-detail-stat hidden>Total<strong data-sj-list-stat="requested">Rp 0</strong></span>
                    <span class="sj-total sj-total--approved" data-sj-detail-stat hidden>Disetujui<strong data-sj-list-stat="approved">Rp 0</strong></span>
                </div>
                <button type="button" class="sj-btn" data-sj-detail aria-controls="sj-rekap-detail" aria-expanded="false"><i class="bi bi-eye" aria-hidden="true"></i> <span>Tampilkan Rincian</span></button>
            @endif
            @include('modules.schedule.jasa.actions-export')
        </div>
    </header>

    <div class="sj-scroll" data-sj-summary-table tabindex="0" role="region" aria-label="{{ $listTitles[$listKey] }}">
        <table class="sj-table sj-table--requests">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">Pabrik</th><th scope="col">Unit Kerja</th>
                <th scope="col">Notifikasi</th><th scope="col">Program Kerja</th>
                <th scope="col" class="sj-number">{{ $evaluatedList ? 'Durasi Disetujui' : 'Durasi' }}</th><th scope="col">UoM Durasi</th>
                <th scope="col" class="sj-number">{{ $evaluatedList ? 'Qty Disetujui' : 'Qty' }}</th><th scope="col">UoM Qty</th>
                <th scope="col" class="sj-number">Harga Satuan</th><th scope="col" class="sj-number">Total Harga</th>
                @if (in_array($listKey, ['intern', 'rekap'], true))<th scope="col">Status Ajuan</th>@endif
                @if (in_array($listKey, ['disetujui', 'rekap'], true))<th scope="col">Proses Pengadaan</th>@endif
                <th scope="col" class="sj-row-actions">Aksi</th>
            </tr></thead>
            <tbody data-sj-body></tbody>
        </table>
    </div>
    @if ($listKey === 'rekap')
        @include('modules.schedule.jasa.ajuan-form')
    @endif
    <p class="sj-empty" data-sj-empty hidden>Tidak ada ajuan yang cocok dengan filter.</p>
    <footer class="sj-table-foot">
        <span data-sj-summary aria-live="polite"></span>
        <nav class="sj-pager" data-sj-pager aria-label="Halaman {{ $listTitles[$listKey] }}"></nav>
    </footer>
</section>
