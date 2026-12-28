@push('styles')
    <link href="{{ asset('assets/css/inspection-dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/user-pgo.css') }}?v={{ filemtime(public_path('assets/css/user-pgo.css')) }}" rel="stylesheet">
@endpush

<section class="pgo-list-panel">
    <div class="pgo-list-toolbar">
        <h1>{{ $title }}</h1>
        <div class="pgo-toolbar-actions">
            <span class="pgo-count-badge"><i class="bi bi-clock-history"></i>{{ count($rows) }} Aktivitas</span>
        </div>
    </div>

    @if (count($rows) > 0)
        <div class="pgo-table-wrap d-none d-md-block">
            <table class="table align-middle pgo-table">
                <thead>
                    <tr>
                        <th style="width: 190px;">Waktu</th>
                        <th>Aktivitas</th>
                        <th class="text-end" style="width: 160px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="text-muted fw-semibold">{{ $row['time'] }}</td>
                            <td><span class="pgo-main-text">{{ $row['activity'] }}</span></td>
                            <td class="text-end"><x-user.status-badge :status="$row['status']" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pgo-mobile-list d-md-none">
            @foreach ($rows as $row)
                <article class="pgo-mobile-item">
                    <div class="pgo-mobile-item-head">
                        <span class="pgo-main-text">{{ $row['activity'] }}</span>
                        <x-user.status-badge :status="$row['status']" />
                    </div>
                    <div class="pgo-mobile-meta">
                        <span><i class="bi bi-clock"></i>{{ $row['time'] }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="pgo-empty-state">
            <span class="pgo-empty-icon"><i class="bi bi-clock-history"></i></span>
            <p>Belum ada riwayat aktivitas.</p>
        </div>
    @endif
</section>
