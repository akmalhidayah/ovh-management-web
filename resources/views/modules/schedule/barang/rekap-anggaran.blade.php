<section class="sb-card sb-table-card" data-sb-table="{{ $budgetKey }}" aria-labelledby="sb-budget-title-{{ $budgetKey }}">
    <header class="sb-card-head">
        <h2 id="sb-budget-title-{{ $budgetKey }}">{{ __($heading) }}</h2>
        <div class="sb-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sb-btn sb-btn--light" data-sb-go-budget>{{ __('Lihat Rencana Anggaran') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                @if ($sbCanManage ?? true)
                    <button type="button" class="sb-btn" data-sb-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Edit Anggaran') }}</button>
                @endif
                @include('modules.schedule.barang.actions-export')
            @endif
        </div>
    </header>
    <div class="sb-scroll" tabindex="0" role="region" aria-label="{{ __($heading) }}">
        <table class="sb-table sb-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col" class="sb-number">{{ __('Rencana Anggaran') }}</th><th scope="col" class="sb-number">{{ __('Ajuan') }}</th>
                <th scope="col" class="sb-number">{{ __('Persentase') }}</th><th scope="col">Status</th>
                <th scope="col" class="sb-number sb-th-teal">{{ __('Disetujui') }}</th>
                <th scope="col" class="sb-number sb-th-teal">{{ __('Persentase') }}</th><th scope="col" class="sb-th-teal">Status</th>
            </tr></thead>
            <tbody data-sb-body></tbody>
        </table>
    </div>
    <p class="sb-empty" data-sb-empty hidden>{{ __('Tidak ada anggaran yang cocok dengan filter.') }}</p>
    <footer class="sb-table-foot">
        <span data-sb-summary aria-live="polite"></span>
        <nav class="sb-pager" data-sb-pager aria-label="{{ __('Halaman :label', ['label' => __($heading)]) }}"></nav>
    </footer>
</section>
