<div class="sj-dash">
    @include('modules.schedule.jasa.kpi-anggaran', ['compact' => false])
    @include('modules.schedule.jasa.rekap-anggaran', [
        'budgetKey' => 'anggaran',
        'heading' => 'Rencana Anggaran Unit Kerja',
    ])
</div>
