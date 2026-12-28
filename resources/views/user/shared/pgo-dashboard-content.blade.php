@push('styles')
    <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/user-pgo.css') }}?v={{ filemtime(public_path('assets/css/user-pgo.css')) }}" rel="stylesheet">
@endpush

<div class="inspection-workspace pgo-workspace">
    <section class="inspection-command-bar">
        <div class="inspection-command-copy">
            <span class="inspection-overline">{{ $hero['note'] }}</span>
            <h1>{{ $hero['title'] }}</h1>
            <p>{{ $hero['subtitle'] }}</p>
        </div>

        <div class="inspection-action-strip">
            @foreach (($hero['actions'] ?? []) as $action)
                <a href="{{ route($action['route']) }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-outline-secondary' }}">
                    <i class="bi {{ $action['icon'] }}"></i>
                    <span>{{ $action['label'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="inspection-kpi-grid" aria-label="Ringkasan PGO & TS">
        @foreach ($stats as $stat)
            <article class="inspection-kpi-card accent-{{ $stat['accent'] }}">
                <span class="inspection-kpi-icon"><i class="bi {{ $stat['icon'] }}"></i></span>
                <div>
                    <p>{{ $stat['label'] }}</p>
                    <strong>{{ $stat['value'] }}</strong>
                    @if (! empty($stat['meta']))
                        <small class="inspection-kpi-meta">{{ $stat['meta'] }}</small>
                    @endif
                </div>
            </article>
        @endforeach
    </section>

    <section class="pgo-list-panel">
        <div class="pgo-list-toolbar">
            <div>
                <span class="inspection-overline">Penugasan Operasional</span>
                <h2>Daftar Pekerjaan PGO &amp; TS Terbaru</h2>
                <p>Pekerjaan Rencana Kerja PGO &amp; TS serta pelimpahan pekerjaan Jasa Overhaul.</p>
            </div>
            <div class="pgo-toolbar-actions">
                <a href="{{ route('user.pgo.tasks.index') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-list-check me-1"></i>Lihat Semua Tugas
                </a>
            </div>
        </div>

        @if (count($tasks) > 0)
            <div class="pgo-table-wrap d-none d-md-block">
                <table class="table align-middle pgo-table">
                    <thead>
                        <tr>
                            <th>Pekerjaan</th>
                            <th>Lokasi</th>
                            <th>Pelaksana</th>
                            <th>Durasi</th>
                            <th>Tahapan</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            @php
                                $execCode = strtoupper((string) ($task['executor'] ?? 'PGO'));
                            @endphp
                            <tr>
                                <td>
                                    <span class="pgo-main-text">{{ $task['job'] }}</span>
                                    <small class="pgo-sub-text">
                                        {{ ! empty($task['notification']) ? 'Notifikasi: '.$task['notification'].' · ' : '' }}{{ $task['date'] }}
                                    </small>
                                </td>
                                <td>
                                    <span class="pgo-main-text">{{ $task['plant'] }}</span>
                                    <small class="pgo-sub-text">{{ $task['area'] }}</small>
                                </td>
                                <td>
                                    <span class="pgo-exec-pill {{ $execCode === 'TS' ? 'is-ts' : 'is-pgo' }}">{{ $execCode }}</span>
                                </td>
                                <td>
                                    {{ ! empty($task['days']) ? rtrim(rtrim(number_format((float) $task['days'], 1, ',', '.'), '0'), ',').' hari' : '—' }}
                                </td>
                                <td>
                                    <span class="pgo-stage-chip">{{ $task['progress'] }}</span>
                                </td>
                                <td class="text-end">
                                    <x-user.status-badge :status="$task['status']" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pgo-mobile-list d-md-none">
                @foreach ($tasks as $task)
                    @php
                        $execCode = strtoupper((string) ($task['executor'] ?? 'PGO'));
                    @endphp
                    <article class="pgo-mobile-item">
                        <div class="pgo-mobile-item-head">
                            <div>
                                <span class="pgo-main-text">{{ $task['job'] }}</span>
                                <small class="pgo-sub-text">{{ $task['plant'] }} · {{ $task['area'] }}</small>
                            </div>
                            <x-user.status-badge :status="$task['status']" />
                        </div>
                        <div class="pgo-mobile-meta">
                            <span><i class="bi bi-person-badge"></i>{{ $execCode }}</span>
                            <span><i class="bi bi-layers"></i>{{ $task['progress'] }}</span>
                            <span><i class="bi bi-calendar3"></i>{{ $task['date'] }}</span>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="pgo-empty-state">
                <span class="pgo-empty-icon"><i class="bi bi-inbox"></i></span>
                <p>Belum ada penugasan pekerjaan PGO &amp; TS yang tercatat.</p>
                <small>Data akan otomatis tampil ketika ajuan PGO &amp; TS atau pelimpahan Jasa dikirim pada Rencana Kerja.</small>
            </div>
        @endif
    </section>

    <div class="inspection-bottom-grid">
        <section class="inspection-panel">
            <div class="inspection-panel-head">
                <div>
                    <span class="inspection-overline">Monitoring</span>
                    <h2>Tahapan Pekerjaan Aktif</h2>
                </div>
                <a href="{{ route('user.pgo.monitoring.index') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-activity"></i>
                    <span>Buka Monitoring</span>
                </a>
            </div>

            @if (count($monitoring) > 0)
                <div class="inspection-list-stack">
                    @foreach ($monitoring as $row)
                        <article class="inspection-list-row">
                            <div>
                                <span class="inspection-row-kicker">{{ strtoupper((string) ($row['executor'] ?? 'PGO')) }} · {{ $row['progress'] }}</span>
                                <h3>{{ $row['job'] }}</h3>
                                <p>{{ $row['plant'] }} / {{ $row['area'] }}</p>
                            </div>
                            <x-user.status-badge :status="$row['status']" />
                        </article>
                    @endforeach
                </div>
            @else
                <div class="pgo-empty-state py-4">
                    <p>Belum ada tahapan pekerjaan aktif.</p>
                </div>
            @endif
        </section>

        <section class="inspection-panel">
            <div class="inspection-panel-head">
                <div>
                    <span class="inspection-overline">Riwayat</span>
                    <h2>Pembaruan Terbaru</h2>
                </div>
                <a href="{{ route('user.pgo.history.index') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-clock-history"></i>
                    <span>Buka Riwayat</span>
                </a>
            </div>

            @if (count($history) > 0)
                <div class="inspection-list-stack">
                    @foreach ($history as $item)
                        <article class="inspection-list-row">
                            <div>
                                <span class="inspection-row-kicker">{{ $item['time'] }}</span>
                                <h3>{{ $item['activity'] }}</h3>
                            </div>
                            <x-user.status-badge :status="$item['status']" />
                        </article>
                    @endforeach
                </div>
            @else
                <div class="pgo-empty-state py-4">
                    <p>Belum ada riwayat aktivitas PGO &amp; TS.</p>
                </div>
            @endif
        </section>
    </div>
</div>
