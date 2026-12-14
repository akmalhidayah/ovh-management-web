<div class="sc-dash">
    <section class="sc-overview" aria-label="Ringkasan anggaran dan item ajuan">
        @include('modules.schedule.capex.kpi-anggaran', ['compact' => true])

        <div class="sc-kpis sc-kpis--items">
            @foreach (['items' => ['Total Ajuan', 'folder2-open'], 'approvedCount' => ['Disetujui', 'check-circle'], 'cancelledCount' => ['Dibatalkan', 'x-circle']] as $metric => [$label, $icon])
                <article class="sc-item-card sc-item-card--{{ $metric }}">
                    <span class="sc-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <div><span>{{ $label }}</span><div class="sc-kpi-value"><strong data-sc-stat="{{ $metric }}">0</strong> <small>Item</small></div></div>
                </article>
            @endforeach
        </div>

        <aside class="sc-donut-card">
            <h2>Persentase Anggaran</h2>
            <p>Disetujui dari total rencana anggaran</p>
            <div class="sc-donut" data-sc-donut role="img" aria-label="Persentase anggaran disetujui">
                <span><strong data-sc-stat="approvedPercent">0%</strong><small>Realisasi</small></span>
            </div>
            <dl>
                <div><dt>Disetujui</dt><dd data-sc-stat="approvedCompact">Rp 0</dd></div>
                <div><dt>Ajuan</dt><dd data-sc-stat="requestedCompact">Rp 0</dd></div>
            </dl>
        </aside>
    </section>

    <section class="sc-important sc-card" aria-labelledby="sc-important-title">
        <span class="sc-important-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
        <h2 id="sc-important-title">Catatan Penting</h2>
        <p data-sc-important-preview></p>
        <button type="button" class="sc-btn sc-btn--teal" data-sc-note-open="important"><i class="bi bi-pencil" aria-hidden="true"></i> Kelola Catatan</button>
    </section>

    <div class="sc-dash-charts">
        <section class="sc-insight sc-insight--plants" aria-labelledby="sc-plants-title">
            <header>
                <h2 id="sc-plants-title">Ajuan Tiap Pabrik</h2>
                <span class="sc-insight-total">Total <strong data-sc-plant-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">Pabrik</th><th scope="col">Disetujui</th><th scope="col">Persen (%)</th></tr></thead>
                <tbody data-sc-plant-body></tbody>
            </table>
        </section>

        <section class="sc-insight sc-insight--units" aria-labelledby="sc-units-title">
            <header>
                <h2 id="sc-units-title">Rekap Ajuan Unit Kerja</h2>
                <span class="sc-insight-total">Total <strong data-sc-unit-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">Unit Kerja</th><th scope="col">Disetujui</th><th scope="col">Jumlah Item</th></tr></thead>
                <tbody data-sc-unit-body></tbody>
            </table>
        </section>
    </div>

    @include('modules.schedule.capex.rekap-anggaran', [
        'budgetKey' => 'dashboard',
        'heading' => 'Rekap Ajuan Unit Kerja',
    ])
</div>
