<div class="sn-dash" data-sn-tor-view>
    <section class="sn-kpis" aria-label="{{ __('Ringkasan Term of Reference') }}">
        <article class="sn-kpi sn-kpi--plant">
            <span>{{ __('Pabrik') }}</span>
            <strong data-sn-tor-stat="plantLabel">{{ $sn['selectedPlant'] !== '' ? strtoupper($sn['selectedPlant']) : __('SEMUA PLANT') }}</strong>
            <small>{{ __('Kerangka Acuan Kerja (TOR)') }}</small>
        </article>
        <article class="sn-kpi sn-kpi--total">
            <span>Total TOR</span>
            <strong data-sn-tor-stat="totalTor">0</strong>
            <span class="sn-kpi-tag sn-kpi-tag--teal" data-sn-tor-stat="statusBreakdown">{{ __('0 Final · 0 Draf') }}</span>
        </article>
        <article class="sn-kpi sn-kpi--latest">
            <span>{{ __('TOR Terbaru') }}</span>
            <strong data-sn-tor-stat="latestDate">—</strong>
            <span class="sn-kpi-tag sn-kpi-tag--navy" data-sn-tor-stat="latestMeta">{{ __('Belum ada dokumen') }}</span>
        </article>
        <article class="sn-kpi sn-kpi--pdf">
            <span>{{ __('Komentar Review') }}</span>
            <strong data-sn-tor-stat="commentsCount">0</strong>
            <span class="sn-kpi-tag sn-kpi-tag--green">{{ __('PDF 2 halaman siap unduh') }}</span>
        </article>
    </section>

    <section class="sn-card sn-table-card" aria-labelledby="sn-tor-list-title">
        <header class="sn-card-head">
            <h2 id="sn-tor-list-title">{{ __('Daftar Term of Reference (TOR)') }}</h2>
            <span class="sn-head-plant" data-sn-tor-plant-badge>{{ $sn['selectedPlant'] !== '' ? $sn['selectedPlant'] : __('Semua Plant') }}</span>
        </header>

        <div class="sn-scroll" tabindex="0" role="region" aria-label="{{ __('Daftar Term of Reference (TOR)') }}">
            <table class="sn-table sn-table--tor">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Plant</th>
                        <th scope="col">{{ __('Tanggal') }}</th>
                        <th scope="col">{{ __('Nomor & Judul TOR') }}</th>
                        <th scope="col">{{ __('Penandatangan') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col" class="sn-col-action">{{ __('Review') }}</th>
                        <th scope="col" class="sn-col-action">Action</th>
                    </tr>
                </thead>
                <tbody data-sn-tor-body></tbody>
            </table>
        </div>
        <p class="sn-empty" data-sn-tor-empty hidden>{{ __('Belum ada dokumen Term of Reference (TOR) untuk filter ini.') }}</p>
        <footer class="sn-table-foot">
            <span data-sn-tor-summary aria-live="polite"></span>
            <nav class="sn-pager" data-sn-tor-pager aria-label="{{ __('Halaman daftar TOR') }}"></nav>
        </footer>
    </section>
</div>
