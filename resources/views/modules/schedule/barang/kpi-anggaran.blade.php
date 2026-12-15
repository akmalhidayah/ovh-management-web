<div class="sb-kpis sb-kpis--budget">
    @foreach (['planned' => [$compact ? 'Rencana Anggaran' : 'Total Rencana', 'briefcase'], 'requested' => ['Total Ajuan', 'folder2-open'], 'approved' => ['Total Disetujui', 'check-circle']] as $metric => [$label, $icon])
        <article class="sb-kpi sb-kpi--{{ $metric }}">
            <span>{{ __($label) }}</span>
            <div class="sb-kpi-value">
                <strong data-sb-stat="{{ $metric.($compact ? 'Billion' : '') }}">Rp 0</strong>
                @if ($compact)<small class="sb-kpi-unit">{{ __('Miliar') }}</small>@endif
            </div>
            <span class="sb-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        </article>
    @endforeach
</div>
