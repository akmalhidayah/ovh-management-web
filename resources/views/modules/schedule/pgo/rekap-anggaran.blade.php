<section class="sp-card sp-table-card" data-sp-table="{{ $budgetKey }}" aria-labelledby="sp-budget-title-{{ $budgetKey }}">
    <header class="sp-card-head">
        <h2 id="sp-budget-title-{{ $budgetKey }}">{{ __($heading) }}</h2>
        <div class="sp-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sp-btn sp-btn--light" data-sp-go-budget>{{ __('Lihat Rencana Anggaran') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                @if ($spCanManage ?? true)
                    <button type="button" class="sp-btn" data-sp-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Edit Anggaran') }}</button>
                @endif
                @include('modules.schedule.pgo.actions-export')
            @endif
        </div>
    </header>
    <div class="sp-scroll" tabindex="0" role="region" aria-label="{{ __($heading) }}">
        <table class="sp-table sp-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col" class="sp-number">{{ __('Rencana Anggaran') }}</th><th scope="col" class="sp-number">{{ __('Ajuan') }}</th>
                <th scope="col" class="sp-number">{{ __('Persentase') }}</th><th scope="col">Status</th>
                <th scope="col" class="sp-number sp-th-teal">{{ __('Disetujui') }}</th>
                <th scope="col" class="sp-number sp-th-teal">{{ __('Persentase') }}</th><th scope="col" class="sp-th-teal">Status</th>
            </tr></thead>
            <tbody data-sp-body></tbody>
        </table>
    </div>
    <p class="sp-empty" data-sp-empty hidden>{{ __('Tidak ada anggaran yang cocok dengan filter.') }}</p>
    <footer class="sp-table-foot">
        <span data-sp-summary aria-live="polite"></span>
        <nav class="sp-pager" data-sp-pager aria-label="{{ __('Halaman :label', ['label' => __($heading)]) }}"></nav>
    </footer>
</section>
