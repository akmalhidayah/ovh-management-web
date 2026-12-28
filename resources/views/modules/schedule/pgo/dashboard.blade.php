<div class="sp-dash">
    <section class="sp-overview" aria-label="{{ __('Ringkasan anggaran dan item ajuan PGO') }}">
        @include('modules.schedule.pgo.kpi-anggaran', ['compact' => true])

        <div class="sp-kpis sp-kpis--items">
            @foreach (['items' => ['Total Ajuan', 'folder2-open'], 'approvedCount' => ['Disetujui', 'check-circle'], 'cancelledCount' => ['Dibatalkan', 'x-circle']] as $metric => [$label, $icon])
                <article class="sp-item-card sp-item-card--{{ $metric }}">
                    <span class="sp-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <div><span>{{ __($label) }}</span><div class="sp-kpi-value"><strong data-sp-stat="{{ $metric }}">0</strong> <small>Item</small></div></div>
                </article>
            @endforeach
        </div>

        <aside class="sp-donut-card">
            <h2>{{ __('Persentase Anggaran') }}</h2>
            <p data-sp-percent-source>{{ __('Disetujui dari total rencana anggaran') }}</p>
            <div class="sp-donut" data-sp-donut role="img" aria-label="{{ __('Persentase anggaran disetujui') }}">
                <span><strong data-sp-stat="approvedPercent">0%</strong><small>{{ __('Realisasi') }}</small></span>
            </div>
            <dl>
                <div><dt>{{ __('Disetujui') }}</dt><dd data-sp-stat="approvedCompact">Rp 0</dd></div>
                <div><dt>{{ __('Ajuan') }}</dt><dd data-sp-stat="requestedCompact">Rp 0</dd></div>
            </dl>
        </aside>
    </section>

    <section class="sp-important sp-card" aria-labelledby="sp-important-title">
        <span class="sp-important-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
        <h2 id="sp-important-title">{{ __('Catatan Penting') }}</h2>
        <p data-sp-important-preview></p>
        <button type="button" class="sp-btn sp-btn--teal" data-sp-note-open="important"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Kelola Catatan') }}</button>
    </section>

    <div class="sp-dash-charts">
        <section class="sp-insight sp-insight--plants" aria-labelledby="sp-plants-title">
            <header>
                <h2 id="sp-plants-title">{{ __('Ajuan Tiap Pabrik') }}</h2>
                <span class="sp-insight-total">Total <strong data-sp-plant-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">{{ __('Pabrik') }}</th><th scope="col">{{ __('Disetujui') }}</th><th scope="col">{{ __('Persen (%)') }}</th></tr></thead>
                <tbody data-sp-plant-body></tbody>
            </table>
        </section>

        <section class="sp-insight sp-insight--stages" aria-labelledby="sp-stages-title">
            <header>
                <h2 id="sp-stages-title">{{ __('Tahap Ajuan') }}</h2>
                <div class="sp-switch" role="group" aria-label="{{ __('Satuan grafik tahap ajuan') }}">
                    <button type="button" data-sp-stage-mode="money" aria-label="{{ __('Rupiah') }}" aria-pressed="true">Rp</button>
                    <button type="button" data-sp-stage-mode="percent" aria-label="{{ __('Persen') }}" aria-pressed="false">%</button>
                </div>
            </header>
            <ul class="sp-bars" data-sp-stages></ul>
            <div class="sp-executor-summary" aria-label="{{ __('Ringkasan eksekutor PGO dan TS') }}">
                <div class="sp-executor-card sp-executor-card--pgo">
                    <span>{{ __('Dikerjakan PGO') }}</span>
                    <div><strong data-sp-stat="pgoCount">0</strong> <small>Item</small></div>
                    <small data-sp-stat="pgoApproved">Rp 0</small>
                </div>
                <div class="sp-executor-card sp-executor-card--ts">
                    <span>{{ __('Dikerjakan TS') }}</span>
                    <div><strong data-sp-stat="tsCount">0</strong> <small>Item</small></div>
                    <small data-sp-stat="tsApproved">Rp 0</small>
                </div>
            </div>
        </section>
    </div>

    @include('modules.schedule.pgo.rekap-anggaran', [
        'budgetKey' => 'dashboard',
        'heading' => 'Rekap Ajuan Unit Kerja',
    ])
</div>
