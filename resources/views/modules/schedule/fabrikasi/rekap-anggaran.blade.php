<section class="sf-card sf-table-card" data-sf-table="{{ $budgetKey }}" aria-labelledby="sf-budget-title-{{ $budgetKey }}">
    <header class="sf-card-head">
        <h2 id="sf-budget-title-{{ $budgetKey }}">{{ __($heading) }}</h2>
        <div class="sf-toolbar">
            @if ($budgetKey === 'dashboard')
                <button type="button" class="sf-btn sf-btn--light" data-sf-go-budget>{{ __('Lihat Rencana Anggaran') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            @else
                @if ($sfCanManage ?? true)
                    <button type="button" class="sf-btn" data-sf-budget-open="edit"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Edit Anggaran') }}</button>
                @endif
                @include('modules.schedule.fabrikasi.actions-export')
            @endif
        </div>
    </header>
    <div class="sf-scroll" tabindex="0" role="region" aria-label="{{ __($heading) }}">
        <table class="sf-table sf-table--budget">
            <thead><tr>
                <th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th>
                <th scope="col" class="sf-number">{{ __('Rencana Anggaran') }}</th><th scope="col" class="sf-number">{{ __('Ajuan') }}</th>
                <th scope="col" class="sf-number">{{ __('Persentase') }}</th><th scope="col">Status</th>
                <th scope="col" class="sf-number sf-th-teal">{{ __('Disetujui') }}</th>
                <th scope="col" class="sf-number sf-th-teal">{{ __('Persentase') }}</th><th scope="col" class="sf-th-teal">Status</th>
            </tr></thead>
            <tbody data-sf-body></tbody>
        </table>
    </div>
    <p class="sf-empty" data-sf-empty hidden>{{ __('Tidak ada anggaran yang cocok dengan filter.') }}</p>
    <footer class="sf-table-foot">
        <span data-sf-summary aria-live="polite"></span>
        <nav class="sf-pager" data-sf-pager aria-label="{{ __('Halaman :label', ['label' => __($heading)]) }}"></nav>
    </footer>
</section>
