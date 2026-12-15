<details class="sf-export" data-sf-export-menu>
    <summary class="sf-btn sf-btn--light"><i class="bi bi-download" aria-hidden="true"></i> {{ __('Ekspor') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
    <div class="sf-export-options">
        <button type="button" data-sf-pdf title="{{ __('Pilih Simpan sebagai PDF di dialog cetak') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan sebagai PDF') }}</button>
        <button type="button" data-sf-csv><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.csv)</button>
    </div>
</details>
<button type="button" class="sf-btn sf-btn--light" data-sf-print><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
