{{-- Kartu ringkasan template. Variabel: $summary (active, draft, inactive, total). --}}
<div class="aqc-stats">
    <div class="aqc-stat">
        <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
        <div class="min-w-0">
            <div class="aqc-stat-title">{{ __('Template Siap Digunakan') }}</div>
            <div class="aqc-stat-value"><strong>{{ $summary['active'] ?? 0 }}</strong></div>
        </div>
    </div>
    <div class="aqc-stat aqc-stat--blue">
        <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-pencil"></i></span>
        <div class="min-w-0">
            <div class="aqc-stat-title">{{ __('Draf Perlu Review') }}</div>
            <div class="aqc-stat-value"><strong>{{ $summary['draft'] ?? 0 }}</strong></div>
        </div>
    </div>
    <div class="aqc-stat aqc-stat--slate">
        <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-pause-circle"></i></span>
        <div class="min-w-0">
            <div class="aqc-stat-title">{{ __('Template Nonaktif') }}</div>
            <div class="aqc-stat-value"><strong>{{ $summary['inactive'] ?? 0 }}</strong></div>
        </div>
    </div>
    <div class="aqc-stat aqc-stat--teal">
        <span class="aqc-stat-icon" aria-hidden="true"><i class="bi bi-files"></i></span>
        <div class="min-w-0">
            <div class="aqc-stat-title">{{ __('Total Template') }}</div>
            <div class="aqc-stat-value"><strong>{{ $summary['total'] ?? 0 }}</strong></div>
        </div>
    </div>
</div>
