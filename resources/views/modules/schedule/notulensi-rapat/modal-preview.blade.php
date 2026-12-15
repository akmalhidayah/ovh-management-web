<dialog class="sn-dialog sn-dialog--viewer" data-sn-modal="preview" aria-labelledby="sn-preview-title">
    <header class="sn-viewer-head">
        <div>
            <h2 id="sn-preview-title">{{ __('Pratinjau Notulen PDF') }}</h2>
            <p data-sn-preview-meta>{{ __('Rapat Koordinasi Overhaul') }}</p>
        </div>
        <div class="sn-viewer-actions">
            <details class="sn-export" data-sn-export-menu>
                <summary class="sn-btn sn-btn--light"><i class="bi bi-download" aria-hidden="true"></i> Export <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                <div class="sn-export-options">
                    <button type="button" data-sn-preview-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan sebagai PDF') }}</button>
                    <button type="button" data-sn-preview-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak Dokumen') }}</button>
                </div>
            </details>
            <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Tutup') }}</button>
        </div>
    </header>

    <div class="sn-viewer-stage" data-sn-preview-stage>
        <div class="sn-paper-stack" data-sn-preview-pages></div>
        <span class="sn-page-floating" data-sn-preview-badge>{{ __('Halaman 1 / 3') }}</span>
    </div>

    <footer class="sn-viewer-foot">
        <div class="sn-viewer-pager">
            <button type="button" class="sn-btn sn-btn--light" data-sn-page-step="-1" aria-label="{{ __('Halaman sebelumnya') }}"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
            <span data-sn-preview-page-label>{{ __('Halaman 1 dari 3') }}</span>
            <button type="button" class="sn-btn sn-btn--light" data-sn-page-step="1" aria-label="{{ __('Halaman berikutnya') }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
        </div>
        <div class="sn-viewer-zoom">
            <button type="button" class="sn-icon-btn" data-sn-zoom="-10" aria-label="{{ __('Perkecil pratinjau') }}"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
            <strong data-sn-zoom-label>100%</strong>
            <button type="button" class="sn-icon-btn" data-sn-zoom="10" aria-label="{{ __('Perbesar pratinjau') }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
        </div>
        <button type="button" class="sn-link-btn" data-sn-open-tab>{{ __('Buka di tab baru') }}</button>
    </footer>
</dialog>
