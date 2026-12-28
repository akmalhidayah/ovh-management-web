<div class="sf-dash">
    <section class="sf-overview" aria-label="{{ __('Ringkasan anggaran dan item ajuan fabrikasi') }}">
        @include('modules.schedule.fabrikasi.kpi-anggaran', ['compact' => true])

        <div class="sf-kpis sf-kpis--items">
            @foreach (['items' => ['Total Ajuan', 'folder2-open'], 'approvedCount' => ['Disetujui', 'check-circle'], 'cancelledCount' => ['Dibatalkan', 'x-circle']] as $metric => [$label, $icon])
                <article class="sf-item-card sf-item-card--{{ $metric }}">
                    <span class="sf-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <div><span>{{ __($label) }}</span><div class="sf-kpi-value"><strong data-sf-stat="{{ $metric }}">0</strong> <small>Item</small></div></div>
                </article>
            @endforeach
        </div>

        <aside class="sf-donut-card">
            <h2>{{ __('Persentase Anggaran') }}</h2>
            <p data-sf-percent-source>{{ __('Disetujui dari total rencana anggaran') }}</p>
            <div class="sf-donut" data-sf-donut role="img" aria-label="{{ __('Persentase anggaran disetujui') }}">
                <span><strong data-sf-stat="approvedPercent">0%</strong><small>{{ __('Realisasi') }}</small></span>
            </div>
            <dl>
                <div><dt>{{ __('Disetujui') }}</dt><dd data-sf-stat="approvedCompact">Rp 0</dd></div>
                <div><dt>{{ __('Ajuan') }}</dt><dd data-sf-stat="requestedCompact">Rp 0</dd></div>
            </dl>
        </aside>
    </section>

    <section class="sf-important sf-card" aria-labelledby="sf-important-title">
        <span class="sf-important-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
        <h2 id="sf-important-title">{{ __('Catatan Penting') }}</h2>
        <p data-sf-important-preview></p>
        <button type="button" class="sf-btn sf-btn--teal" data-sf-note-open="important"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Kelola Catatan') }}</button>
    </section>

    <div class="sf-dash-charts">
        <section class="sf-insight sf-insight--plants" aria-labelledby="sf-plants-title">
            <header>
                <h2 id="sf-plants-title">{{ __('Ajuan Tiap Pabrik') }}</h2>
                <span class="sf-insight-total">Total <strong data-sf-plant-total>Rp 0</strong></span>
            </header>
            <table>
                <thead><tr><th scope="col">{{ __('Fabrikasi') }}</th><th scope="col">{{ __('Disetujui') }}</th><th scope="col">{{ __('Persen (%)') }}</th></tr></thead>
                <tbody data-sf-plant-fab-body></tbody>
            </table>
            <table>
                <thead><tr><th scope="col">{{ __('Jasa Fabrikasi') }}</th><th scope="col">{{ __('Disetujui') }}</th><th scope="col">{{ __('Persen (%)') }}</th></tr></thead>
                <tbody data-sf-plant-service-body></tbody>
            </table>
        </section>

        <section class="sf-insight sf-insight--stages" aria-labelledby="sf-stages-title">
            <header>
                <h2 id="sf-stages-title">{{ __('Tahap Pengerjaan Fabrikasi') }}</h2>
                <div class="sf-switch" role="group" aria-label="{{ __('Satuan grafik tahap pengerjaan fabrikasi') }}">
                    <button type="button" data-sf-stage-mode="money" aria-label="{{ __('Rupiah') }}" aria-pressed="true">Rp</button>
                    <button type="button" data-sf-stage-mode="percent" aria-label="{{ __('Persen') }}" aria-pressed="false">%</button>
                </div>
            </header>
            <ul class="sf-bars" data-sf-stages></ul>
            <div class="sf-executor-summary" aria-label="{{ __('Ringkasan eksekutor BMS dan PKM') }}">
                <div class="sf-executor-card sf-executor-card--bms">
                    <span>{{ __('Dikerjakan BMS') }}</span>
                    <div><strong data-sf-stat="bmsCount">0</strong> <small>Item</small></div>
                    <small data-sf-stat="bmsApproved">Rp 0</small>
                </div>
                <div class="sf-executor-card sf-executor-card--pkm">
                    <span>{{ __('Dikerjakan PKM') }}</span>
                    <div><strong data-sf-stat="pkmCount">0</strong> <small>Item</small></div>
                    <small data-sf-stat="pkmApproved">Rp 0</small>
                </div>
            </div>
        </section>
    </div>

    @include('modules.schedule.fabrikasi.rekap-anggaran', [
        'budgetKey' => 'dashboard',
        'heading' => 'Rekap Ajuan Unit Kerja',
    ])
</div>
