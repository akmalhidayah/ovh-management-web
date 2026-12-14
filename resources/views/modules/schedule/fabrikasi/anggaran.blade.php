<div class="sf-dash">
    @include('modules.schedule.fabrikasi.kpi-anggaran', ['compact' => false])
    @include('modules.schedule.fabrikasi.rekap-anggaran', [
        'budgetKey' => 'anggaran',
        'heading' => 'Rencana Anggaran Unit Kerja',
    ])
</div>
