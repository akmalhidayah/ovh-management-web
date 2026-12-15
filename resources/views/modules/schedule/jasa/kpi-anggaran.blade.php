<div class="sj-kpis sj-kpis--budget">
    @foreach (['planned' => [$compact ? 'Rencana Anggaran' : 'Total Rencana', 'briefcase'], 'requested' => ['Total Ajuan', 'folder2-open'], 'approved' => ['Total Disetujui', 'check-circle']] as $metric => [$label, $icon])
        <article class="sj-kpi sj-kpi--{{ $metric }}">
            <span>{{ __($label) }}</span>
            <div class="sj-kpi-value"><strong data-sj-stat="{{ $metric.($compact ? 'Compact' : '') }}">Rp 0</strong></div>
            <span class="sj-kpi-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        </article>
    @endforeach
</div>
