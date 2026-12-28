<dialog class="sn-dialog sn-dialog--viewer" data-sn-modal="preview" aria-labelledby="sn-preview-title">
    <header class="sn-viewer-head">
        <div>
            <h2 id="sn-preview-title" data-sn-preview-heading>{{ __('Pratinjau Dokumen PDF') }}</h2>
            <p data-sn-preview-meta>{{ __('Minutes of Meeting / Term of Reference') }}</p>
        </div>
        <div class="sn-viewer-actions">
            <a class="sn-btn sn-btn--teal" data-sn-download-pdf href="#" hidden>
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Unduh PDF') }}
            </a>
            <button type="button" class="sn-btn sn-btn--light" data-sn-preview-print="print">
                <i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak Dokumen') }}
            </button>
            <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Tutup') }}</button>
        </div>
    </header>

    <div class="sn-viewer-stage" data-sn-preview-stage>
        <div class="sn-paper-stack" data-sn-preview-pages></div>
        <span class="sn-page-floating" data-sn-preview-badge>{{ __('Halaman 1 / 4') }}</span>
    </div>

    <footer class="sn-viewer-foot">
        <div class="sn-viewer-pager">
            <button type="button" class="sn-btn sn-btn--light" data-sn-page-step="-1" aria-label="{{ __('Halaman sebelumnya') }}"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
            <span data-sn-preview-page-label>{{ __('Halaman 1 dari 4') }}</span>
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
