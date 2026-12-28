<div class="sn-dash" data-sn-category-view="{{ $snCategory }}">
    <section class="sn-kpis" aria-label="{{ __('Ringkasan notulensi rapat') }}">
        <article class="sn-kpi sn-kpi--plant">
            <span>{{ __('Pabrik') }}</span>
            <strong data-sn-stat="plantLabel">{{ $sn['selectedPlant'] !== '' ? strtoupper($sn['selectedPlant']) : __('SEMUA PLANT') }}</strong>
            <small>{{ $snCategory === 'overhaul' ? __('Notulen Rapat Overhaul') : __('Notulen Rapat Persiapan') }}</small>
        </article>
        <article class="sn-kpi sn-kpi--total">
            <span>Total MOM</span>
            <strong data-sn-stat="totalMom">0</strong>
            <span class="sn-kpi-tag sn-kpi-tag--teal" data-sn-stat="statusBreakdown">{{ __('0 Final · 0 Draf') }}</span>
        </article>
        <article class="sn-kpi sn-kpi--latest">
            <span>{{ __('Rapat Terakhir') }}</span>
            <strong data-sn-stat="latestDate">—</strong>
            <span class="sn-kpi-tag sn-kpi-tag--navy" data-sn-stat="latestTime">{{ __('Belum ada rapat') }}</span>
        </article>
        <article class="sn-kpi sn-kpi--pdf">
            <span>{{ __('Dokumen PDF') }}</span>
            <strong data-sn-stat="pdfCount">0</strong>
            <span class="sn-kpi-tag sn-kpi-tag--green">{{ __('4 halaman siap unduh') }}</span>
        </article>
    </section>

    <section class="sn-card sn-table-card" aria-labelledby="sn-list-title-{{ $snCategory }}">
        <header class="sn-card-head">
            <h2 id="sn-list-title-{{ $snCategory }}">{{ $snListTitle }}</h2>
            <span class="sn-head-plant" data-sn-plant-badge>{{ $sn['selectedPlant'] !== '' ? $sn['selectedPlant'] : __('Semua Plant') }}</span>
        </header>

        <div class="sn-scroll" tabindex="0" role="region" aria-label="{{ $snListTitle }}">
            <table class="sn-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Plant</th>
                        <th scope="col">{{ __('Tanggal') }}</th>
                        <th scope="col">{{ __('Pukul') }}</th>
                        <th scope="col">{{ __('Deskripsi') }}</th>
                        <th scope="col">Agenda</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col" class="sn-col-action">Action</th>
                    </tr>
                </thead>
                <tbody data-sn-body></tbody>
            </table>
        </div>
        <p class="sn-empty" data-sn-empty hidden>{{ __('Belum ada notulen rapat tercatat untuk filter ini.') }}</p>
        <footer class="sn-table-foot">
            <span data-sn-summary aria-live="polite"></span>
            <nav class="sn-pager" data-sn-pager aria-label="{{ __('Halaman daftar notulen rapat') }}"></nav>
        </footer>
    </section>
</div>
