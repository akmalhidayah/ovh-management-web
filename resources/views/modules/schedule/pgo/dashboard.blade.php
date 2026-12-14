<div class="sp-dash">
    <section class="sp-overview" aria-label="Ringkasan anggaran dan item ajuan PGO">
        @include('modules.schedule.pgo.kpi-anggaran', ['compact' => true])

        <div class="sp-kpis sp-kpis--items">
            @foreach (['items' => ['Total Ajuan', 'folder2-open'], 'approvedCount' => ['Disetujui', 'check-circle'], 'cancelledCount' => ['Dibatalkan', 'x-circle']] as $metric => [$label, $icon])
                <article class="sp-item-card sp-item-card--{{ $metric }}">
                    <span class="sp-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <div><span>{{ $label }}</span><div class="sp-kpi-value"><strong data-sp-stat="{{ $metric }}">0</strong> <small>Item</small></div></div>
                </article>
            @endforeach
        </div>

        <aside class="sp-donut-card">
            <h2>Persentase Anggaran</h2>
            <p>Disetujui dari total rencana anggaran</p>
            <div class="sp-donut" data-sp-donut role="img" aria-label="Persentase anggaran disetujui">
                <span><strong data-sp-stat="approvedPercent">0%</strong><small>Realisasi</small></span>
            </div>
            <dl>
                <div><dt>Disetujui</dt><dd data-sp-stat="approvedCompact">Rp 0</dd></div>
                <div><dt>Ajuan</dt><dd data-sp-stat="requestedCompact">Rp 0</dd></div>
            </dl>
        </aside>
    </section>

    <section class="sp-important sp-card" aria-labelledby="sp-important-title">
        <span class="sp-important-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
        <h2 id="sp-important-title">Catatan Penting</h2>
        <p data-sp-important-preview></p>
        <button type="button" class="sp-btn sp-btn--teal" data-sp-note-open="important"><i class="bi bi-pencil" aria-hidden="true"></i> Kelola Catatan</button>
    </section>

    <div class="sp-dash-charts">
        <section class="sp-insight sp-insight--plants" aria-labelledby="sp-plants-title">
            <header>
                <h2 id="sp-plants-title">Ajuan Tiap Pabrik</h2>
                <span class="sp-insight-total">Total <strong data-sp-plant-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">Pabrik</th><th scope="col">Disetujui</th><th scope="col">Persen (%)</th></tr></thead>
                <tbody data-sp-plant-body></tbody>
            </table>
        </section>

        <section class="sp-insight sp-insight--stages" aria-labelledby="sp-stages-title">
            <header>
                <h2 id="sp-stages-title">Tahap Ajuan</h2>
                <div class="sp-switch" role="group" aria-label="Satuan grafik tahap ajuan">
                    <button type="button" data-sp-stage-mode="money" aria-label="Rupiah" aria-pressed="true">Rp</button>
                    <button type="button" data-sp-stage-mode="percent" aria-label="Persen" aria-pressed="false">%</button>
                </div>
            </header>
            <ul class="sp-bars" data-sp-stages></ul>
        </section>
    </div>

    @include('modules.schedule.pgo.rekap-anggaran', [
        'budgetKey' => 'dashboard',
        'heading' => 'Rekap Ajuan Unit Kerja',
    ])
</div>
