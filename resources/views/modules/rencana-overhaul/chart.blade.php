<section class="rop-card" aria-labelledby="rop-chart-{{ $kind }}">
    <div class="rop-chart-head">
        <div>
            <h2 id="rop-chart-{{ $kind }}">{{ $kind === 'kalender' ? 'Kalender Overhaul' : 'Timeline Pekerjaan (Gantt Chart)' }}</h2>
            @if ($kind !== 'kalender')
                <div class="rop-legend" aria-label="Legenda status">
                    <span>Status</span><span><i class="is-plan"></i> Plan (P)</span>
                    <span><i class="is-actual"></i> Actual (A)</span><span><i class="is-delay"></i> Delay</span>
                </div>
            @endif
        </div>
        <div class="rop-toolbar" aria-label="Kontrol jadwal {{ $label }}">
            @if ($planningState['canManage'] ?? false)
                <button type="button" class="rop-btn rop-btn--outline" data-rop-editor="actual"><i class="bi bi-pencil" aria-hidden="true"></i> Update Gantt Chart</button>
                <button type="button" class="rop-btn rop-btn--navy" data-rop-editor="plan"><i class="bi bi-plus-lg" aria-hidden="true"></i> Buat Jadwal</button>
            @endif
            <details class="rop-export">
                <summary class="rop-btn"><i class="bi bi-download" aria-hidden="true"></i> Export <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                <div class="rop-export-menu">
                    <span>Unduh sebagai</span>
                    <button type="button" data-rop-export="pdf" title="Simpan sebagai PDF melalui dialog cetak"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Export PDF</button>
                    <button type="button" data-rop-export="excel"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Export Excel</button>
                    <button type="button" data-rop-export="png"><i class="bi bi-image" aria-hidden="true"></i> Export Gambar (PNG)</button>
                </div>
            </details>
            <div class="rop-range">
                <button type="button" class="rop-btn rop-btn--icon" data-rop-range="-1" aria-label="Periode sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <span data-rop-range-label></span>
                <button type="button" class="rop-btn rop-btn--icon" data-rop-range="1" aria-label="Periode berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
            @if ($kind !== 'kalender')
                <div class="rop-scale" role="group" aria-label="Skala timeline">
                    <button type="button" data-rop-scale="week" aria-pressed="false">Minggu</button>
                    <button type="button" data-rop-scale="month" aria-pressed="{{ $kind === 'overhaul' ? 'false' : 'true' }}">Bulan</button>
                    @if ($kind === 'overhaul')
                        <button type="button" data-rop-scale="year" aria-pressed="true">Tahun</button>
                    @endif
                </div>
            @endif
            <button type="button" class="rop-btn" data-rop-fullscreen aria-pressed="false" title="Tampilkan tabel satu layar penuh">
                <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> <span>Layar Penuh</span>
            </button>
        </div>
    </div>

    <div class="rop-chart-scroll" tabindex="0" role="region" aria-label="Tabel jadwal {{ $label }}" data-rop-chart></div>
    <footer class="rop-pagination">
        <span data-rop-page-summary></span>
        @if ($kind === 'overhaul')
            <label class="rop-page-size">Data per halaman
                <select data-rop-page-size>
                    <option>5</option>
                    <option>10</option>
                    <option>20</option>
                </select>
            </label>
        @endif
        <nav aria-label="Halaman jadwal {{ $label }}" data-rop-pages></nav>
    </footer>
</section>
