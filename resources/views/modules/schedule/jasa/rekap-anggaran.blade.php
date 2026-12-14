<section class="sj-card sj-table-card" data-sj-table="{{ $budgetKey }}" aria-labelledby="sj-budget-title-{{ $budgetKey }}">
    <header class="sj-card-head">
        <h2 id="sj-budget-title-{{ $budgetKey }}">{{ $heading }}</h2>
        <div class="sj-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sj-btn sj-btn--light" data-sj-go-budget>Lihat Rencana Anggaran <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                <button type="button" class="sj-btn" data-sj-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> Edit Anggaran</button>
                @include('modules.schedule.jasa.actions-export')
            @endif
        </div>
    </header>
    <div class="sj-scroll" tabindex="0" role="region" aria-label="{{ $heading }}">
        <table class="sj-table sj-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">Unit Kerja</th>
                <th scope="col" class="sj-number">Rencana Anggaran</th><th scope="col" class="sj-number">Ajuan</th>
                <th scope="col" class="sj-number">Persentase</th><th scope="col">Status</th>
                <th scope="col" class="sj-number sj-th-teal">Disetujui</th>
                <th scope="col" class="sj-number sj-th-teal">Persentase</th><th scope="col" class="sj-th-teal">Status</th>
            </tr></thead>
            <tbody data-sj-body></tbody>
        </table>
    </div>
    <p class="sj-empty" data-sj-empty hidden>Tidak ada anggaran yang cocok dengan filter.</p>
    <footer class="sj-table-foot">
        <span data-sj-summary aria-live="polite"></span>
        <nav class="sj-pager" data-sj-pager aria-label="Halaman {{ $heading }}"></nav>
    </footer>
</section>
