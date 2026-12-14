<section class="sp-card sp-table-card" data-sp-table="{{ $budgetKey }}" aria-labelledby="sp-budget-title-{{ $budgetKey }}">
    <header class="sp-card-head">
        <h2 id="sp-budget-title-{{ $budgetKey }}">{{ $heading }}</h2>
        <div class="sp-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sp-btn sp-btn--light" data-sp-go-budget>Lihat Rencana Anggaran <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                <button type="button" class="sp-btn" data-sp-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit Anggaran</button>
                @include('modules.schedule.pgo.actions-export')
            @endif
        </div>
    </header>
    <div class="sp-scroll" tabindex="0" role="region" aria-label="{{ $heading }}">
        <table class="sp-table sp-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">Unit Kerja</th>
                <th scope="col" class="sp-number">Rencana Anggaran</th><th scope="col" class="sp-number">Ajuan</th>
                <th scope="col" class="sp-number">Persentase</th><th scope="col">Status</th>
                <th scope="col" class="sp-number sp-th-teal">Disetujui</th>
                <th scope="col" class="sp-number sp-th-teal">Persentase</th><th scope="col" class="sp-th-teal">Status</th>
            </tr></thead>
            <tbody data-sp-body></tbody>
        </table>
    </div>
    <p class="sp-empty" data-sp-empty hidden>Tidak ada anggaran yang cocok dengan filter.</p>
    <footer class="sp-table-foot">
        <span data-sp-summary aria-live="polite"></span>
        <nav class="sp-pager" data-sp-pager aria-label="Halaman {{ $heading }}"></nav>
    </footer>
</section>
