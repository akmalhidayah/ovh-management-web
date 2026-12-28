<x-user.page-header :title="$title" :subtitle="$subtitle" eyebrow="Riwayat PGO & TS" />

<section class="inspector-panel">
    @if (count($rows) > 0)
        <div class="row g-3">
            @foreach ($rows as $row)
                <div class="col-lg-4">
                    <article class="inspector-mobile-card h-100">
                        <small class="text-muted d-block mb-2">{{ $row['time'] }}</small>
                        <h3 class="mb-3 fs-6">{{ $row['activity'] }}</h3>
                        <x-user.status-badge :status="$row['status']" />
                    </article>
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center text-muted py-5">
            <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
            <p class="mb-0">Belum ada riwayat aktivitas pekerjaan PGO &amp; TS.</p>
        </div>
    @endif
</section>
