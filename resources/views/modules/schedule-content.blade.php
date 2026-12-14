@php
    $scheduleView = match ($workType ?? 'barang') {
        'jasa' => 'modules.schedule-jasa.tabs',
        'capex' => 'modules.schedule-capex.tabs',
        'fabrikasi' => 'modules.schedule-fabrikasi.index',
        'pgo' => 'modules.schedule-pgo.index',
        'notulensi-rapat' => 'modules.schedule-notulensi-rapat.index',
        default => 'modules.schedule-barang.tabs',
    };
@endphp

@include($scheduleView)
