<div class="sp-dash">
    @include('modules.schedule.pgo.kpi-anggaran', ['compact' => false])
    @include('modules.schedule.pgo.rekap-anggaran', [
        'budgetKey' => 'anggaran',
        'heading' => 'Rencana Anggaran Unit Kerja',
    ])
</div>
