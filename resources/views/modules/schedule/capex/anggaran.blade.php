<div class="sc-dash">
    @include('modules.schedule.capex.kpi-anggaran', ['compact' => false])
    @include('modules.schedule.capex.rekap-anggaran', [
        'budgetKey' => 'anggaran',
        'heading' => 'Rencana Anggaran Unit Kerja',
    ])
</div>
