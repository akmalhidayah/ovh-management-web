<div class="sb-dash">
    @include('modules.schedule.barang.kpi-anggaran', ['compact' => false])
    @include('modules.schedule.barang.rekap-anggaran', [
        'budgetKey' => 'anggaran',
        'heading' => 'Rencana Anggaran Unit Kerja',
    ])
</div>
