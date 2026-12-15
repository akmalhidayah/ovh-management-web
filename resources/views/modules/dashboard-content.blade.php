{{-- Dashboard admin. Data disiapkan oleh App\Support\AdminDashboardPageData (masih dummy). --}}
@php
    $gaugeCircumference = 2 * M_PI * 42;
    $nearestPercent = $nearest['totalDays'] > 0 ? min(100, max(0, ($nearest['days'] / $nearest['totalDays']) * 100)) : 0;
    $assetVersion = fn (string $path) => file_exists(public_path($path)) ? filemtime(public_path($path)) : time();
@endphp

@push('styles')
    <link href="{{ asset('assets/css/admin-dashboard.css') }}?v={{ $assetVersion('assets/css/admin-dashboard.css') }}" rel="stylesheet">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/admin-dashboard.js') }}?v={{ $assetVersion('assets/js/admin-dashboard.js') }}"></script>
@endpush

<div class="adash">
    {{-- Hero --}}
    <section class="adash-hero" style="--adash-hero-image: url('{{ asset('assets/images/illustrations/bg-login.jpg') }}')">
        <div class="adash-hero-copy">
            <span class="adash-hero-eyebrow">{{ __('Selamat Datang') }}</span>
            <h1>{{ auth()->user()?->name ?? 'Admin Overhaul' }}</h1>
            <p>Dashboard - Overhaul PT Semen Tonasa</p>
        </div>
    </section>

    {{-- Filter --}}
    <form class="adash-filter" method="GET" action="{{ route('admin.dashboard') }}" data-adash-filter>
        <label class="adash-field">
            <span>{{ __('Tahun') }}</span>
            <select name="year" aria-label="{{ __('Tahun') }}" data-adash-year>
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected($year === $selectedYear)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <div class="adash-filter-actions">
            <span class="adash-updated">{{ __('Data diperbarui :time', ['time' => $updatedAt]) }}</span>
            <button type="submit" class="adash-btn">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                <span>{{ __('Segarkan') }}</span>
            </button>
        </div>
    </form>

    {{-- Kartu anggaran --}}
    <div class="adash-budgets">
        @foreach ($budgets as $budget)
            @php $percent = min(100, max(0, (int) $budget['percent'])); @endphp
            <article class="adash-budget adash-budget--{{ $budget['key'] }}">
                <h2 class="adash-budget-title">{{ strtoupper(__($budget['title'])) }}</h2>
                <div class="adash-budget-body">
                    <dl class="adash-budget-rows">
                        @foreach ($budget['rows'] as [$label, $value])
                            <div class="adash-budget-row">
                                <dt>{{ __($label) }}</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <div class="adash-gauge" role="img" aria-label="{{ __('Realisasi :title :percent%', ['title' => __($budget['title']), 'percent' => $percent]) }}">
                        <svg viewBox="0 0 100 100" aria-hidden="true">
                            <circle class="adash-gauge-track" cx="50" cy="50" r="42"></circle>
                            <circle class="adash-gauge-bar" cx="50" cy="50" r="42"
                                stroke-dasharray="{{ round($gaugeCircumference, 2) }}"
                                stroke-dashoffset="{{ round($gaugeCircumference * (1 - $percent / 100), 2) }}"></circle>
                        </svg>
                        <div class="adash-gauge-label">
                            <strong>{{ $percent }}%</strong>
                            <span>{{ __('Realisasi') }}</span>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Status terdekat + grafik --}}
    <div class="adash-row">
        <section class="adash-nearest">
            <h2 class="adash-nearest-title">{{ __('Status Overhaul Terdekat') }}</h2>
            <p class="adash-nearest-name">{{ strtoupper($nearest['name']) }}</p>
            <div class="adash-nearest-body">
                <div class="adash-countdown" role="img" aria-label="{{ __(':days hari menuju overhaul', ['days' => $nearest['days']]) }}">
                    <svg viewBox="0 0 100 100" aria-hidden="true">
                        <circle class="adash-gauge-track" cx="50" cy="50" r="42"></circle>
                        <circle class="adash-gauge-bar" cx="50" cy="50" r="42"
                            stroke-dasharray="{{ round($gaugeCircumference, 2) }}"
                            stroke-dashoffset="{{ round($gaugeCircumference * (1 - $nearestPercent / 100), 2) }}"></circle>
                    </svg>
                    <div class="adash-gauge-label">
                        <strong>{{ $nearest['days'] }}</strong>
                        <span>{{ __('Hari') }}</span>
                    </div>
                </div>
                <div class="adash-nearest-copy">
                    <p>{{ __('Hitung mundur menuju jadwal overhaul') }}</p>
                    <span class="adash-pill adash-pill--teal">{{ __($nearest['status']) }}</span>
                </div>
            </div>
        </section>

        <section class="adash-chart-card adash-chart-card--procurement">
            <h2 class="adash-chart-title">{{ __('Progres Pengadaan') }}</h2>
            <div class="adash-chart-canvas">
                <canvas data-adash-chart='@json($charts['procurement'])' aria-label="{{ __('Grafik progres pengadaan per pabrik') }}" role="img"></canvas>
            </div>
        </section>

        <section class="adash-chart-card adash-chart-card--readiness">
            <h2 class="adash-chart-title">{{ __('Progres Kesiapan') }}</h2>
            <div class="adash-chart-canvas">
                <canvas data-adash-chart='@json($charts['readiness'])' aria-label="{{ __('Grafik progres kesiapan per pabrik') }}" role="img"></canvas>
            </div>
        </section>
    </div>

    {{-- Overhaul berikutnya + informasi --}}
    <div class="adash-row adash-row--bottom">
        <section class="adash-card adash-next">
            <h2 class="adash-card-title">{{ __('Overhaul Berikutnya') }}</h2>
            <ol class="adash-timeline">
                @foreach ($upcoming as $item)
                    <li class="adash-timeline-item {{ $loop->first ? 'is-active' : '' }}">
                        <span class="adash-timeline-dot" aria-hidden="true"></span>
                        <div class="adash-next-card">
                            <strong>{{ strtoupper($item['plant']) }}</strong>
                            <span class="adash-next-date">{{ $item['schedule'] }}</span>
                            <small>{{ __(':days Hari lagi', ['days' => $item['days']]) }}</small>
                            <span class="adash-pill {{ $loop->first ? 'adash-pill--teal' : '' }}">{{ __($item['status']) }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="adash-card adash-info">
            <div class="adash-info-head">
                <h2 class="adash-card-title">{{ __('Informasi') }}</h2>
                @if ($canManageNotes)
                    <button type="button" class="adash-info-btn" data-bs-toggle="modal" data-bs-target="#adashNotesModal">
                        <i class="bi bi-pencil" aria-hidden="true"></i>
                        <span>{{ __('Kelola Informasi') }}</span>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
            <ul class="adash-info-list" data-adash-news>
                @forelse ($news as $item)
                    <li class="adash-info-item adash-info-item--{{ $item['type'] }}">
                        <span class="adash-info-icon" aria-hidden="true"><i class="bi {{ $item['icon'] }}"></i></span>
                        <div class="adash-info-body">
                            <div class="adash-info-meta">
                                <strong>{{ __($item['title']) }}</strong>
                                <time datetime="{{ $item['iso'] }}">{{ $item['date'] }}</time>
                            </div>
                            <p>{{ $item['text'] }}</p>
                        </div>
                    </li>
                @empty
                    <li class="adash-info-empty">{{ __('Belum ada informasi.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    @if ($canManageNotes)
    {{-- Modal Kelola Informasi / Catatan: tersimpan di server (Catatan Penting Rencana Overhaul & Pengadaan). --}}
    <div class="modal fade adash-notes-modal" id="adashNotesModal" tabindex="-1" aria-labelledby="adashNotesModalTitle" aria-hidden="true"
        data-adash-notes='@json($notes)' data-adash-note-sources='@json($noteSources)' data-adash-notes-api="{{ $notesApi }}">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="adash-notes-header">
                    <span class="adash-notes-header-icon" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
                    <div class="adash-notes-header-copy">
                        <h2 id="adashNotesModalTitle">{{ __('Kelola Informasi / Catatan') }}</h2>
                        <p>{{ __('Tambahkan informasi atau catatan penting') }}</p>
                    </div>
                    <button type="button" class="adash-notes-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"><i class="bi bi-x-lg"></i></button>
                </div>

                <div class="adash-notes-body">
                    {{-- Form --}}
                    <form class="adash-notes-form" data-adash-notes-form novalidate>
                        <button type="button" class="adash-notes-add" data-adash-notes-new>
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>{{ __('Tambahkan Catatan') }}</span>
                        </button>

                        <p class="adash-notes-mode" data-adash-notes-mode hidden>{{ __('Mengubah catatan') }}</p>

                        <label class="adash-notes-label" for="adashNoteContext">{{ __('Kategori') }} <span>*</span></label>
                        <select id="adashNoteContext" class="adash-notes-input" name="context" data-adash-notes-context>
                            @foreach ($noteSources as $key => $source)
                                <option value="{{ $key }}">{{ $source['title'] }}</option>
                            @endforeach
                        </select>

                        <label class="adash-notes-label" for="adashNoteDate">{{ __('Tanggal') }} <span>*</span></label>
                        <input type="date" id="adashNoteDate" class="adash-notes-input" name="date" required data-adash-notes-date>

                        <label class="adash-notes-label" for="adashNoteText">{{ __('Catatan') }} <span>*</span></label>
                        <textarea id="adashNoteText" class="adash-notes-input adash-notes-textarea" name="text" maxlength="500" required
                            placeholder="{{ __('Tulis informasi atau catatan penting...') }}" data-adash-notes-text></textarea>
                        <div class="adash-notes-counter"><span data-adash-notes-count>0</span> {{ __('/ 500 karakter') }}</div>
                        <div class="adash-notes-error" data-adash-notes-error role="alert" hidden></div>

                        <div class="adash-notes-actions">
                            <button type="reset" class="adash-notes-btn adash-notes-btn--outline">{{ __('Atur Ulang') }}</button>
                            <button type="submit" class="adash-notes-btn adash-notes-btn--navy">
                                <i class="bi bi-check2" aria-hidden="true"></i>
                                <span>{{ __('Simpan') }}</span>
                            </button>
                        </div>
                    </form>

                    {{-- Daftar --}}
                    <section class="adash-notes-panel">
                        <div class="adash-notes-toolbar">
                            <label class="adash-notes-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" placeholder="{{ __('Cari informasi atau catatan...') }}" aria-label="{{ __('Cari informasi atau catatan') }}" data-adash-notes-search>
                            </label>
                            <button type="button" class="adash-notes-btn adash-notes-btn--red" data-adash-notes-pdf>
                                <i class="bi bi-file-earmark-pdf-fill" aria-hidden="true"></i>
                                <span>{{ __('Unduh PDF') }}</span>
                            </button>
                            <button type="button" class="adash-notes-btn adash-notes-btn--outline" data-adash-notes-print>
                                <i class="bi bi-printer" aria-hidden="true"></i>
                                <span>{{ __('Cetak') }}</span>
                            </button>
                        </div>

                        <div class="adash-notes-table-wrap">
                            <table class="adash-notes-table">
                                <thead>
                                    <tr>
                                        <th scope="col" class="is-no">No</th>
                                        <th scope="col" class="is-date">{{ __('Tanggal') }}</th>
                                        <th scope="col">{{ __('Informasi/Catatan') }}</th>
                                        <th scope="col" class="is-action">{{ __('Aksi') }}</th>
                                    </tr>
                                </thead>
                                <tbody data-adash-notes-rows></tbody>
                            </table>
                        </div>

                        <div class="adash-notes-footer">
                            <span data-adash-notes-summary>{{ __('Menampilkan 0 catatan') }}</span>
                            <nav class="adash-notes-pager" aria-label="{{ __('Halaman catatan') }}" data-adash-notes-pager></nav>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
