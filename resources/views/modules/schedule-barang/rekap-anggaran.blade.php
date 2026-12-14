<section class="sb-card sb-table-card" data-sb-table="{{ $budgetKey }}" aria-labelledby="sb-budget-title-{{ $budgetKey }}">
    <header class="sb-card-head">
        <h2 id="sb-budget-title-{{ $budgetKey }}">{{ $heading }}</h2>
        <div class="sb-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sb-btn sb-btn--light" data-sb-go-budget>Lihat Rencana Anggaran <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                <button type="button" class="sb-btn" data-sb-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit Anggaran</button>
                @include('modules.schedule-barang.actions-export')
            @endif
        </div>
    </header>
    <div class="sb-scroll" tabindex="0" role="region" aria-label="{{ $heading }}">
        <table class="sb-table sb-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">Unit Kerja</th>
                <th scope="col" class="sb-number">Rencana Anggaran</th><th scope="col" class="sb-number">Ajuan</th>
                <th scope="col" class="sb-number">Persentase</th><th scope="col">Status</th>
                <th scope="col" class="sb-number sb-th-teal">Disetujui</th>
                <th scope="col" class="sb-number sb-th-teal">Persentase</th><th scope="col" class="sb-th-teal">Status</th>
            </tr></thead>
            <tbody data-sb-body></tbody>
        </table>
    </div>
    <p class="sb-empty" data-sb-empty hidden>Tidak ada anggaran yang cocok dengan filter.</p>
    <footer class="sb-table-foot">
        <span data-sb-summary aria-live="polite"></span>
        <nav class="sb-pager" data-sb-pager aria-label="Halaman {{ $heading }}"></nav>
    </footer>
</section>
