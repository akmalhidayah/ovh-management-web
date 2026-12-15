<div class="sc-kpis sc-kpis--budget">
    @foreach (['planned' => [$compact ? 'Rencana Anggaran' : 'Total Rencana', 'briefcase'], 'requested' => ['Total Ajuan', 'folder2-open'], 'approved' => ['Total Disetujui', 'check-circle']] as $metric => [$label, $icon])
        <article class="sc-kpi sc-kpi--{{ $metric }}">
            <span>{{ __($label) }}</span>
            <div class="sc-kpi-value"><strong data-sc-stat="{{ $metric.($compact ? 'Compact' : '') }}">Rp 0</strong></div>
            <span class="sc-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        </article>
    @endforeach
</div>
