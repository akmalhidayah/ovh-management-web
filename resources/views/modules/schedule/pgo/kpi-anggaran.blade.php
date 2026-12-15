<div class="sp-kpis sp-kpis--budget">
    @foreach (['planned' => [$compact ? 'Rencana Anggaran' : 'Total Rencana', 'briefcase'], 'requested' => ['Total Ajuan', 'folder2-open'], 'approved' => ['Total Disetujui', 'check-circle']] as $metric => [$label, $icon])
        <article class="sp-kpi sp-kpi--{{ $metric }}">
            <span>{{ __($label) }}</span>
            <div class="sp-kpi-value"><strong data-sp-stat="{{ $metric.($compact ? 'Compact' : '') }}">Rp 0</strong></div>
            <span class="sp-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        </article>
    @endforeach
</div>
