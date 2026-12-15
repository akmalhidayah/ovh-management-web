<details class="sb-export" data-sb-export-menu>
    <summary class="sb-btn sb-btn--light"><i class="bi bi-download" aria-hidden="true"></i> {{ __('Ekspor') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
    <div class="sb-export-options">
        <button type="button" data-sb-pdf title="{{ __('Pilih Simpan sebagai PDF di dialog cetak') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan sebagai PDF') }}</button>
        <button type="button" data-sb-csv><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.csv)</button>
    </div>
</details>
<button type="button" class="sb-btn sb-btn--light" data-sb-print><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
