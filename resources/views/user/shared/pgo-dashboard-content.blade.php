@push('styles')
    <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
@endpush

<div class="inspection-workspace">
    <section class="inspection-command-bar">
        <div class="inspection-command-copy">
            <span class="inspection-overline">{{ $hero['note'] }}</span>
            <h1>{{ $hero['title'] }}</h1>
            <p>{{ $hero['subtitle'] }}</p>
        </div>

        <div class="inspection-action-strip flex-wrap">
            @foreach (($hero['actions'] ?? []) as $action)
                <a href="{{ route($action['route']) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-outline-secondary' }}">
                    <i class="bi {{ $action['icon'] }}"></i>
                    <span>{{ $action['label'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="inspection-kpi-grid" aria-label="Ringkasan PGO">
        @foreach ($stats as $stat)
            <article class="inspection-kpi-card accent-{{ $stat['accent'] }}">
                <span class="inspection-kpi-icon"><i class="bi {{ $stat['icon'] }}"></i></span>
                <div>
                    <p>{{ $stat['label'] }}</p>
                    <strong>{{ $stat['value'] }}</strong>
                </div>
            </article>
        @endforeach
    </section>

    <div class="row g-4">
        <div class="col-xl-6">
            <x-user.action-card title="Daftar Tugas PGO & TS" description="Pekerjaan Rencana Kerja PGO & TS serta pelimpahan pekerjaan Jasa Overhaul." icon="bi-list-check">
                @if (count($tasks) > 0)
                    <div class="d-grid gap-3">
                        @foreach ($tasks as $task)
                            <x-user.task-card :task="['job' => $task['job'], 'plant' => $task['plant'], 'area' => $task['area'], 'date' => $task['date'], 'pic' => $task['pic'], 'status' => $task['status']]">
                                <a href="{{ route('user.pgo.tasks.index') }}" class="btn btn-sm btn-outline-primary w-100">Buka Daftar Tugas</a>
                            </x-user.task-card>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                        <p class="mb-0">Belum ada penugasan pekerjaan PGO &amp; TS yang tercatat.</p>
                    </div>
                @endif
            </x-user.action-card>
        </div>

        <div class="col-xl-6">
            <x-user.action-card title="Monitoring Pekerjaan" description="Ringkasan status kesiapan dan tahapan pekerjaan PGO & TS." icon="bi-activity">
                <div class="table-responsive">
                    <table class="table align-middle inspector-table mb-0">
                        <thead>
                            <tr>
                                <th>Pekerjaan</th>
                                <th>Plant</th>
                                <th>Unit Kerja</th>
                                <th>Tahap / Pelaksana</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($monitoring as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['job'] }}</td>
                                    <td>{{ $row['plant'] }}</td>
                                    <td>{{ $row['area'] }}</td>
                                    <td>{{ $row['progress'] }}</td>
                                    <td><x-user.status-badge :status="$row['status']" /></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada data monitoring pekerjaan PGO &amp; TS.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-user.action-card>
        </div>

        <div class="col-12">
            <x-user.action-card title="Riwayat Pembaruan Terbaru" description="Jejak pembaruan ajuan dan evaluasi pekerjaan PGO & TS." icon="bi-clock-history">
                @if (count($history) > 0)
                    <div class="row g-3">
                        @foreach ($history as $item)
                            <div class="col-lg-4">
                                <article class="inspector-mobile-card h-100">
                                    <small class="text-muted d-block mb-2">{{ $item['time'] }}</small>
                                    <h3 class="mb-3 fs-6">{{ $item['activity'] }}</h3>
                                    <x-user.status-badge :status="$item['status']" />
                                </article>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-muted py-4">
                        <p class="mb-0">Belum ada riwayat aktivitas PGO &amp; TS.</p>
                    </div>
                @endif
            </x-user.action-card>
        </div>
    </div>
</div>
