@php
    $selected = $filters['selected'] ?? [];
@endphp

<x-user.page-header :title="$title" :subtitle="$subtitle" eyebrow="Operasional PGO & TS" />

<x-user.filter-card title="Filter Tugas PGO & TS" subtitle="Saring daftar pekerjaan berdasarkan tahun, plant, pelaksana, status evaluasi, atau kata kunci.">
    <form method="GET" action="{{ route('user.pgo.tasks.index') }}" class="row g-3 align-items-end">
        <div class="col-6 col-md-4 col-xl-2">
            <label class="form-label">Tahun</label>
            <select name="year" class="form-select">
                <option value="">Semua Tahun</option>
                @foreach (($filters['years'] ?? []) as $option)
                    <option value="{{ $option }}" @selected(($selected['year'] ?? '') === (string) $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <label class="form-label">Plant</label>
            <select name="plant" class="form-select">
                <option value="">Semua Plant</option>
                @foreach (($filters['plants'] ?? []) as $option)
                    <option value="{{ $option }}" @selected(($selected['plant'] ?? '') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <label class="form-label">Pelaksana</label>
            <select name="executor" class="form-select">
                <option value="">Semua (PGO &amp; TS)</option>
                @foreach (($filters['executors'] ?? ['PGO', 'TS']) as $option)
                    <option value="{{ $option }}" @selected(($selected['executor'] ?? '') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                @foreach (($filters['statuses'] ?? []) as $option)
                    <option value="{{ $option }}" @selected(($selected['status'] ?? '') === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-8 col-xl-4 d-flex gap-2">
            <div class="flex-grow-1">
                <label class="form-label">Cari</label>
                <input type="search" name="search" class="form-control" value="{{ $selected['search'] ?? '' }}" placeholder="Cari pekerjaan, unit kerja, notifikasi...">
            </div>
            <div class="d-flex align-items-end gap-1">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('user.pgo.tasks.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>
</x-user.filter-card>

<section class="inspector-panel">
    <div class="table-responsive d-none d-lg-block">
        <table class="table align-middle inspector-table mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Pekerjaan</th>
                    <th>Plant</th>
                    <th>Unit Kerja</th>
                    <th>Pelaksana / PIC</th>
                    <th>Hari</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['no'] }}</td>
                        <td>{{ $row['date'] }}</td>
                        <td>
                            <div class="fw-semibold">{{ $row['job'] }}</div>
                            @if (! empty($row['notification']))
                                <small class="text-muted">Notifikasi: {{ $row['notification'] }}</small>
                            @endif
                        </td>
                        <td>{{ $row['plant'] }}</td>
                        <td>{{ $row['area'] }}</td>
                        <td>{{ $row['pic'] }}</td>
                        <td>{{ ! empty($row['days']) ? rtrim(rtrim(number_format((float) $row['days'], 1, ',', '.'), '0'), ',').' hr' : '—' }}</td>
                        <td><x-user.status-badge :status="$row['status']" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">Belum ada tugas PGO &amp; TS yang sesuai dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-grid gap-3 d-lg-none">
        @forelse ($rows as $row)
            <x-user.task-card :task="['job' => $row['job'], 'plant' => $row['plant'], 'area' => $row['area'], 'date' => $row['date'], 'pic' => $row['pic'], 'status' => $row['status']]" />
        @empty
            <div class="text-center text-muted py-4">Belum ada tugas PGO &amp; TS yang sesuai dengan filter.</div>
        @endforelse
    </div>
</section>
