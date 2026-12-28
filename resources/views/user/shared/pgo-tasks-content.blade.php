@push('styles')
    <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/user-pgo.css') }}?v={{ filemtime(public_path('assets/css/user-pgo.css')) }}" rel="stylesheet">
@endpush

@php
    $selected = $filters['selected'] ?? [];
    $hasActiveFilter = ($selected['year'] ?? '') !== ''
        || ($selected['plant'] ?? '') !== ''
        || ($selected['executor'] ?? '') !== ''
        || ($selected['status'] ?? '') !== ''
        || ($selected['search'] ?? '') !== '';
@endphp

<section class="pgo-list-panel">
    <div class="pgo-list-toolbar">
        <div>
            <span class="inspection-overline">Operasional PGO &amp; TS</span>
            <h1>{{ $title }}</h1>
            <p>{{ $subtitle }}</p>
        </div>
        <div class="pgo-toolbar-actions">
            <span class="pgo-count-badge"><i class="bi bi-list-check"></i>{{ count($rows) }} Pekerjaan</span>
            <a href="{{ route('user.pgo.monitoring.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-activity me-1"></i>Monitoring
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('user.pgo.tasks.index') }}" class="pgo-filter-bar">
        <label class="pgo-filter-field">
            <span>Tahun</span>
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Tahun</option>
                @foreach (($filters['years'] ?? []) as $option)
                    <option value="{{ $option }}" @selected(($selected['year'] ?? '') === (string) $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="pgo-filter-field">
            <span>Plant</span>
            <select name="plant" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Plant</option>
                @foreach (($filters['plants'] ?? []) as $option)
                    <option value="{{ $option }}" @selected(($selected['plant'] ?? '') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="pgo-filter-field">
            <span>Pelaksana</span>
            <select name="executor" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua (PGO &amp; TS)</option>
                @foreach (($filters['executors'] ?? ['PGO', 'TS']) as $option)
                    <option value="{{ $option }}" @selected(($selected['executor'] ?? '') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="pgo-filter-field">
            <span>Status</span>
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach (($filters['statuses'] ?? []) as $option)
                    <option value="{{ $option }}" @selected(($selected['status'] ?? '') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <div class="d-flex align-items-end gap-2">
            <label class="pgo-filter-field flex-grow-1">
                <span>Cari</span>
                <input type="search" name="search" class="form-control form-control-sm" value="{{ $selected['search'] ?? '' }}" placeholder="Cari pekerjaan, unit kerja, notifikasi...">
            </label>
            <div class="pgo-filter-actions">
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if ($hasActiveFilter)
                    <a href="{{ route('user.pgo.tasks.index') }}" class="btn btn-sm btn-light" title="Reset filter"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </div>
    </form>

    @if (count($rows) > 0)
        <div class="pgo-table-wrap d-none d-md-block">
            <table class="table align-middle pgo-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Pekerjaan &amp; Notifikasi</th>
                        <th>Lokasi</th>
                        <th>Pelaksana / PIC</th>
                        <th>Durasi</th>
                        <th>Tanggal</th>
                        <th class="text-end">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $execCode = strtoupper((string) ($row['executor'] ?? 'PGO'));
                        @endphp
                        <tr>
                            <td>{{ $row['no'] }}</td>
                            <td>
                                <span class="pgo-main-text">{{ $row['job'] }}</span>
                                <small class="pgo-sub-text">
                                    {{ ! empty($row['notification']) ? 'Notifikasi: '.$row['notification'] : ($row['scope'] ? \Illuminate\Support\Str::limit($row['scope'], 70) : 'Tanpa nomor notifikasi') }}
                                </small>
                            </td>
                            <td>
                                <span class="pgo-main-text">{{ $row['plant'] }}</span>
                                <small class="pgo-sub-text">{{ $row['area'] }}</small>
                            </td>
                            <td>
                                <span class="pgo-exec-pill {{ $execCode === 'TS' ? 'is-ts' : 'is-pgo' }}">{{ $execCode }}</span>
                                @if (! empty($row['pic']) && strtoupper($row['pic']) !== $execCode)
                                    <small class="pgo-sub-text">{{ $row['pic'] }}</small>
                                @endif
                            </td>
                            <td>{{ ! empty($row['days']) ? rtrim(rtrim(number_format((float) $row['days'], 1, ',', '.'), '0'), ',').' hari' : '—' }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td class="text-end"><x-user.status-badge :status="$row['status']" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pgo-mobile-list d-md-none">
            @foreach ($rows as $row)
                @php
                    $execCode = strtoupper((string) ($row['executor'] ?? 'PGO'));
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
                        @if (! empty($row['days']))
                            <span><i class="bi bi-clock"></i>{{ rtrim(rtrim(number_format((float) $row['days'], 1, ',', '.'), '0'), ',') }} hari</span>
                        @endif
                        <span><i class="bi bi-calendar3"></i>{{ $row['date'] }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="pgo-empty-state">
            <span class="pgo-empty-icon"><i class="bi bi-clipboard-x"></i></span>
            <p>Belum ada tugas PGO &amp; TS yang sesuai dengan filter.</p>
            <small>Ubah pilihan filter di atas atau tunggu penugasan baru pada Rencana Kerja PGO &amp; TS.</small>
        </div>
    @endif
</section>
