@push('styles')
    <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/user-pgo.css') }}?v={{ filemtime(public_path('assets/css/user-pgo.css')) }}" rel="stylesheet">
@endpush

<div class="inspection-workspace pgo-workspace">
    @if (! empty($stats))
        <section class="inspection-kpi-grid" aria-label="Ringkasan Monitoring PGO & TS">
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
    @endif

    <section class="pgo-list-panel">
        <div class="pgo-list-toolbar">
            <div>
                <span class="inspection-overline">Monitoring PGO &amp; TS</span>
                <h1>{{ $title }}</h1>
                <p>{{ $subtitle }}</p>
            </div>
            <div class="pgo-toolbar-actions">
                <span class="pgo-count-badge"><i class="bi bi-activity"></i>{{ count($rows) }} Item Aktif</span>
                <a href="{{ route('user.pgo.documents.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-folder2-open me-1"></i>Dokumen
                </a>
            </div>
        </div>

        @if (count($rows) > 0)
            <div class="pgo-table-wrap d-none d-md-block">
                <table class="table align-middle pgo-table">
                    <thead>
                        <tr>
                            <th>Pekerjaan</th>
                            <th>Lokasi</th>
                            <th>Pelaksana</th>
                            <th>Tahapan</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $execCode = strtoupper((string) ($row['executor'] ?? $row['pic'] ?? 'PGO'));
                            @endphp
                            <tr>
                                <td>
                                    <span class="pgo-main-text">{{ $row['job'] }}</span>
                                    <small class="pgo-sub-text">{{ ! empty($row['scope']) ? \Illuminate\Support\Str::limit($row['scope'], 75) : $row['date'] }}</small>
                                </td>
                                <td>
                                    <span class="pgo-main-text">{{ $row['plant'] }}</span>
                                    <small class="pgo-sub-text">{{ $row['area'] }}</small>
                                </td>
                                <td>
                                    <span class="pgo-exec-pill {{ $execCode === 'TS' ? 'is-ts' : 'is-pgo' }}">{{ $execCode }}</span>
                                </td>
                                <td>
                                    <span class="pgo-stage-chip">{{ $row['progress'] }}</span>
                                </td>
                                <td class="text-end">
                                    <x-user.status-badge :status="$row['status']" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pgo-mobile-list d-md-none">
                @foreach ($rows as $row)
                    @php
                        $execCode = strtoupper((string) ($row['executor'] ?? $row['pic'] ?? 'PGO'));
                    @endphp
                    <article class="pgo-mobile-item">
                        <div class="pgo-mobile-item-head">
                            <div>
                                <span class="pgo-main-text">{{ $row['job'] }}</span>
                                <small class="pgo-sub-text">{{ $row['plant'] }} · {{ $row['area'] }}</small>
                            </div>
                            <x-user.status-badge :status="$row['status']" />
                        </div>
                        <div class="pgo-mobile-meta">
                            <span><i class="bi bi-person-badge"></i>{{ $execCode }}</span>
                            <span><i class="bi bi-layers"></i>{{ $row['progress'] }}</span>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="pgo-empty-state">
                <span class="pgo-empty-icon"><i class="bi bi-bar-chart-steps"></i></span>
                <p>Belum ada pekerjaan PGO &amp; TS tercatat untuk dimonitor.</p>
                <small>Item monitoring akan tampil setelah ajuan pekerjaan masuk ke daftar evaluasi atau disetujui.</small>
            </div>
        @endif
    </section>
</div>
