<div class="sb-dash">
    <section class="sb-overview" aria-label="Ringkasan anggaran dan item ajuan">
        @include('modules.schedule-barang.kpi-anggaran', ['compact' => true])

        <div class="sb-kpis sb-kpis--items">
            @foreach (['items' => ['Total Ajuan', 'folder2-open'], 'approvedCount' => ['Disetujui', 'check-circle'], 'cancelledCount' => ['Dibatalkan', 'x-circle']] as $metric => [$label, $icon])
                <article class="sb-item-card sb-item-card--{{ $metric }}">
                    <span class="sb-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <div><span>{{ $label }}</span><div class="sb-kpi-value"><strong data-sb-stat="{{ $metric }}">0</strong> <small>Item</small></div></div>
                </article>
            @endforeach
        </div>

        <aside class="sb-donut-card">
            <h2>Persentase Anggaran</h2>
            <p>Disetujui dari total rencana anggaran</p>
            <div class="sb-donut" data-sb-donut role="img" aria-label="Persentase anggaran disetujui">
                <span><strong data-sb-stat="approvedPercent">0%</strong><small>Realisasi</small></span>
            </div>
            <dl>
                <div><dt>Disetujui</dt><dd data-sb-stat="approvedCompact">Rp 0</dd></div>
                <div><dt>Ajuan</dt><dd data-sb-stat="requestedCompact">Rp 0</dd></div>
            </dl>
        </aside>
    </section>

    <section class="sb-important sb-card" aria-labelledby="sb-important-title">
        <span class="sb-important-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
        <h2 id="sb-important-title">Catatan Penting</h2>
        <p data-sb-important-preview></p>
        <button type="button" class="sb-btn sb-btn--teal" data-sb-note-open="important"><i class="bi bi-pencil" aria-hidden="true"></i> Kelola Catatan</button>
    </section>

    <div class="sb-dash-charts">
        <section class="sb-insight sb-insight--plants" aria-labelledby="sb-plants-title">
            <header>
                <h2 id="sb-plants-title">Ajuan Tiap Pabrik</h2>
                <span class="sb-insight-total">Total <strong data-sb-plant-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">Pabrik</th><th scope="col">Disetujui</th><th scope="col">Persen (%)</th></tr></thead>
                <tbody data-sb-plant-body></tbody>
            </table>
        </section>

        <section class="sb-insight sb-insight--stages" aria-labelledby="sb-stages-title">
            <header>
                <h2 id="sb-stages-title">Tahap Ajuan</h2>
                <div class="sb-switch" role="group" aria-label="Satuan grafik tahap ajuan">
                    <button type="button" data-sb-stage-mode="money" aria-label="Rupiah" aria-pressed="true">Rp</button>
                    <button type="button" data-sb-stage-mode="percent" aria-label="Persen" aria-pressed="false">%</button>
                </div>
            </header>
            <ul class="sb-bars" data-sb-stages></ul>
        </section>
    </div>

    @include('modules.schedule-barang.rekap-anggaran', [
        'budgetKey' => 'dashboard',
        'heading' => 'Rekap Ajuan Unit Kerja',
    ])
</div>
