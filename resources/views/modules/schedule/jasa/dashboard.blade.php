<div class="sj-dash">
    <section class="sj-overview" aria-label="Ringkasan anggaran dan item ajuan">
        @include('modules.schedule.jasa.kpi-anggaran', ['compact' => true])

        <div class="sj-kpis sj-kpis--items">
            @foreach ([
                'items' => ['Total Ajuan', 'folder2-open'],
                'approvedCount' => ['Disetujui', 'check-circle'],
                'internalCount' => ['Dikerjakan PGO & TS', 'tools'],
                'cancelledCount' => ['Dibatalkan', 'x-circle'],
            ] as $metric => [$label, $icon])
                <article class="sj-item-card sj-item-card--{{ $metric }}">
                    <span class="sj-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <div><span>{{ $label }}</span><div class="sj-kpi-value"><strong data-sj-stat="{{ $metric }}">0</strong> <small>Item</small></div></div>
                </article>
            @endforeach
        </div>

        <aside class="sj-donut-card">
            <h2>Persentase Anggaran</h2>
            <p>Disetujui dari total rencana anggaran</p>
            <div class="sj-donut" data-sj-donut role="img" aria-label="Persentase anggaran disetujui">
                <span><strong data-sj-stat="approvedPercent">0%</strong><small>Realisasi</small></span>
            </div>
            <dl>
                <div><dt>Disetujui</dt><dd data-sj-stat="approvedCompact">Rp 0</dd></div>
                <div><dt>Ajuan</dt><dd data-sj-stat="requestedCompact">Rp 0</dd></div>
            </dl>
        </aside>
    </section>

    <section class="sj-important sj-card" aria-labelledby="sj-important-title">
        <span class="sj-important-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
        <h2 id="sj-important-title">Catatan Penting</h2>
        <p data-sj-important-preview></p>
        <button type="button" class="sj-btn sj-btn--teal" data-sj-note-open="important"><i class="bi bi-pencil" aria-hidden="true"></i> Kelola Catatan</button>
    </section>

    <div class="sj-dash-charts">
        <section class="sj-insight sj-insight--plants" aria-labelledby="sj-plants-title">
            <header>
                <h2 id="sj-plants-title">Ajuan Tiap Pabrik</h2>
                <span class="sj-insight-total">Total <strong data-sj-plant-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">Pabrik</th><th scope="col">Disetujui</th><th scope="col">Persen (%)</th></tr></thead>
                <tbody data-sj-plant-body></tbody>
            </table>
        </section>

        <section class="sj-insight sj-insight--processes" aria-labelledby="sj-processes-title">
            <header>
                <h2 id="sj-processes-title">Proses Pengadaan</h2>
                <span class="sj-insight-total">Total <strong data-sj-process-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">Proses Pengadaan</th><th scope="col">Disetujui</th><th scope="col">Persen (%)</th></tr></thead>
                <tbody data-sj-process-body></tbody>
            </table>
        </section>
    </div>

    @include('modules.schedule.jasa.rekap-anggaran', [
        'budgetKey' => 'dashboard',
        'heading' => 'Rekap Ajuan Unit Kerja',
    ])
</div>
