<section class="sj-card sj-table-card" data-sj-table="{{ $budgetKey }}" aria-labelledby="sj-budget-title-{{ $budgetKey }}">
    <header class="sj-card-head">
        <h2 id="sj-budget-title-{{ $budgetKey }}">{{ __($heading) }}</h2>
        <div class="sj-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sj-btn sj-btn--light" data-sj-go-budget>{{ __('Lihat Rencana Anggaran') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                @if ($sjCanManage ?? true)
                    <button type="button" class="sj-btn" data-sj-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Edit Anggaran') }}</button>
                @endif
                @include('modules.schedule.jasa.actions-export')
            @endif
        </div>
    </header>
    <div class="sj-scroll" tabindex="0" role="region" aria-label="{{ __($heading) }}">
        <table class="sj-table sj-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col" class="sj-number">{{ __('Rencana Anggaran') }}</th><th scope="col" class="sj-number">{{ __('Ajuan') }}</th>
                <th scope="col" class="sj-number">{{ __('Persentase') }}</th><th scope="col">Status</th>
                <th scope="col" class="sj-number sj-th-teal">{{ __('Disetujui') }}</th>
                <th scope="col" class="sj-number sj-th-teal">{{ __('Persentase') }}</th><th scope="col" class="sj-th-teal">Status</th>
            </tr></thead>
            <tbody data-sj-body></tbody>
        </table>
    </div>
    <p class="sj-empty" data-sj-empty hidden>{{ __('Tidak ada anggaran yang cocok dengan filter.') }}</p>
    <footer class="sj-table-foot">
        <span data-sj-summary aria-live="polite"></span>
        <nav class="sj-pager" data-sj-pager aria-label="{{ __('Halaman :label', ['label' => __($heading)]) }}"></nav>
    </footer>
</section>
