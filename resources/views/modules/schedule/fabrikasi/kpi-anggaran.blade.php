<div class="sf-kpis sf-kpis--budget">
    @foreach (['planned' => [$compact ? 'Rencana Anggaran' : 'Total Rencana', 'briefcase'], 'requested' => ['Total Ajuan', 'folder2-open'], 'approved' => ['Total Disetujui', 'check-circle']] as $metric => [$label, $icon])
        <article class="sf-kpi sf-kpi--{{ $metric }}">
            <span>{{ __($label) }}</span>
            <div class="sf-kpi-value"><strong data-sf-stat="{{ $metric.($compact ? 'Compact' : '') }}">Rp 0</strong></div>
            <span class="sf-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        </article>
    @endforeach
</div>
