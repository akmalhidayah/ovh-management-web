@props(['rows' => []])

<div>
    <div class="table-responsive d-none d-lg-block">
        <table class="table align-middle inspector-table mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Dokumen</th>
                    <th>Terkait Form / Notifikasi</th>
                    <th>Equipment / Unit</th>
                    <th>Kategori</th>
                    <th>Tanggal Upload</th>
                    <th>Format</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php
                        $previewHref = $row['preview_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                        $downloadHref = $row['download_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                    @endphp
                    <tr>
                        <td>{{ $row['no'] }}</td>
                        <td class="fw-semibold">{{ $row['name'] }}</td>
                        <td>{{ $row['form'] }}</td>
                        <td>{{ $row['equipment'] }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td>{{ $row['uploaded_at'] }}</td>
                        <td>{{ $row['size'] }}</td>
                        <td><x-user.status-badge :status="$row['status']" /></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ $previewHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">Lihat</a>
                                <a href="{{ $downloadHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">Unduh</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">Belum ada dokumen atau lampiran teknis yang diunggah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-grid gap-3 d-lg-none">
        @forelse ($rows as $row)
            @php
                $previewHref = $row['preview_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
                $downloadHref = $row['download_url'] ?? (isset($row['file']) ? asset($row['file']) : '#');
            @endphp
            <article class="inspector-mobile-card">
                <div class="d-flex justify-content-between gap-3 mb-3">
                    <div>
                        <span class="inspector-chip">{{ $row['form'] }}</span>
                        <h3 class="mt-2">{{ $row['name'] }}</h3>
                    </div>
                    <x-user.status-badge :status="$row['status']" />
                </div>
                <p class="mb-1"><strong>Equipment / Unit:</strong> {{ $row['equipment'] }}</p>
                <p class="mb-1"><strong>Kategori:</strong> {{ $row['category'] }}</p>
                <p class="mb-3"><strong>Format:</strong> {{ $row['size'] }}</p>
                <small class="text-muted d-block mb-3">Diunggah {{ $row['uploaded_at'] }}</small>
                <div class="d-grid gap-2">
                    <a href="{{ $previewHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary">Lihat Lampiran</a>
                    <a href="{{ $downloadHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary">Unduh</a>
                </div>
            </article>
        @empty
            <div class="text-center text-muted py-4">Belum ada dokumen atau lampiran teknis yang diunggah.</div>
        @endforelse
    </div>
</div>
