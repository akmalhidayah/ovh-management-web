<x-user.page-header :title="$title" :subtitle="$subtitle" eyebrow="Monitoring PGO & TS" />

<div class="row g-4">
    @foreach ($cards as $card)
        <div class="col-md-4">
            <article class="inspector-mobile-card h-100">
                <span class="inspector-chip">{{ $card['title'] }}</span>
                <h2 class="mt-3 mb-2">{{ $card['value'] }}</h2>
                <p class="text-muted mb-0">{{ $card['description'] }}</p>
            </article>
        </div>
    @endforeach

    <div class="col-12">
        <x-user.action-card title="Status & Tahapan Pekerjaan" description="Daftar realisasi evaluasi dan tahapan pekerjaan overhaul PGO & TS." icon="bi-bar-chart-steps">
            <div class="table-responsive">
                <table class="table align-middle inspector-table mb-0">
                    <thead>
                        <tr>
                            <th>Pekerjaan</th>
                            <th>Plant</th>
                            <th>Unit Kerja</th>
                            <th>Pelaksana</th>
                            <th>Tahapan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['job'] }}</td>
                                <td>{{ $row['plant'] }}</td>
                                <td>{{ $row['area'] }}</td>
                                <td><span class="badge text-bg-dark">{{ $row['executor'] ?? $row['pic'] }}</span></td>
                                <td>{{ $row['progress'] }}</td>
                                <td><x-user.status-badge :status="$row['status']" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">Belum ada pekerjaan PGO &amp; TS tercatat untuk dimonitor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-user.action-card>
    </div>
</div>
