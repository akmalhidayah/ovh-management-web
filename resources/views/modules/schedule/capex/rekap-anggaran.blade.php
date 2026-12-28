<section class="sc-card sc-table-card" data-sc-table="{{ $budgetKey }}" aria-labelledby="sc-budget-title-{{ $budgetKey }}">
    <header class="sc-card-head">
        <h2 id="sc-budget-title-{{ $budgetKey }}">{{ __($heading) }}</h2>
        <div class="sc-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sc-btn sc-btn--light" data-sc-go-budget>{{ __('Lihat Rencana Anggaran') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                @if ($scCanManage ?? true)
                    <button type="button" class="sc-btn" data-sc-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Edit Anggaran') }}</button>
                @endif
                @include('modules.schedule.capex.actions-export')
            @endif
        </div>
    </header>
    <div class="sc-scroll" tabindex="0" role="region" aria-label="{{ __($heading) }}">
        <table class="sc-table sc-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col" class="sc-number">{{ __('Rencana Anggaran') }}</th><th scope="col" class="sc-number">{{ __('Ajuan') }}</th>
                <th scope="col" class="sc-number">{{ __('Persentase') }}</th><th scope="col">Status</th>
                <th scope="col" class="sc-number sc-th-teal">{{ __('Disetujui') }}</th>
                <th scope="col" class="sc-number sc-th-teal">{{ __('Persentase') }}</th><th scope="col" class="sc-th-teal">Status</th>
            </tr></thead>
            <tbody data-sc-body></tbody>
        </table>
    </div>
    <p class="sc-empty" data-sc-empty hidden>{{ __('Tidak ada anggaran yang cocok dengan filter.') }}</p>
    <footer class="sc-table-foot">
        <span data-sc-summary aria-live="polite"></span>
        <nav class="sc-pager" data-sc-pager aria-label="{{ __('Halaman :label', ['label' => __($heading)]) }}"></nav>
    </footer>
</section>
