@props(['rows' => []])

<div>
    @if (count($rows) > 0)
        <div class="table-responsive d-none d-lg-block">
            <table class="table align-middle pgo-table inspector-table mb-0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Berkas</th>
                        <th>Notifikasi / Referensi</th>
                        <th>Equipment / Unit</th>
                        <th>Kategori</th>
                        <th>Diunggah</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $previewHref = $row['preview_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                            $downloadHref = $row['download_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                        @endphp
                        <tr>
                            <td>{{ $row['no'] }}</td>
                            <td>
                                <span class="fw-bold text-dark d-block">{{ $row['name'] }}</span>
                                <small class="text-muted">Format: {{ $row['size'] }}</small>
                            </td>
                            <td>{{ $row['form'] }}</td>
                            <td>{{ $row['equipment'] }}</td>
                            <td>{{ $row['category'] }}</td>
                            <td>{{ $row['uploaded_at'] }}</td>
                            <td><x-user.status-badge :status="$row['status']" /></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ $previewHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light" title="Lihat Berkas">
                                        <i class="bi bi-eye me-1"></i>Lihat
                                    </a>
                                    <a href="{{ $downloadHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary" title="Unduh Berkas">
                                        <i class="bi bi-download me-1"></i>Unduh
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-grid gap-2 d-lg-none">
            @foreach ($rows as $row)
                @php
                    $previewHref = $row['preview_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                    $downloadHref = $row['download_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                @endphp
                <article class="inspector-mobile-card p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <span class="inspector-chip">{{ $row['form'] }}</span>
                            <h3 class="mt-2 mb-0 fs-6 fw-bold">{{ $row['name'] }}</h3>
                        </div>
                        <x-user.status-badge :status="$row['status']" />
                    </div>
                    <small class="text-muted d-block mb-3">{{ $row['equipment'] }} · {{ $row['category'] }} · {{ $row['size'] }} · {{ $row['uploaded_at'] }}</small>
                    <div class="d-flex gap-2">
                        <a href="{{ $previewHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light flex-grow-1">
                            <i class="bi bi-eye me-1"></i>Lihat
                        </a>
                        <a href="{{ $downloadHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary flex-grow-1">
                            <i class="bi bi-download me-1"></i>Unduh
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="text-center text-muted py-5">
            <i class="bi bi-folder2-open fs-3 d-block mb-2"></i>
            <p class="fw-bold text-dark mb-1">Belum ada dokumen atau lampiran teknis yang diunggah.</p>
            <small>Foto lokasi pekerjaan dan drawing teknis pada Rencana Kerja PGO &amp; TS akan tampil di sini.</small>
        </div>
    @endif
</div>
