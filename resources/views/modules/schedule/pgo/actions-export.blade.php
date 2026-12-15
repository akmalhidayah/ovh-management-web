<details class="sp-export" data-sp-export-menu>
    <summary class="sp-btn sp-btn--light"><i class="bi bi-download" aria-hidden="true"></i> {{ __('Ekspor') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
    <div class="sp-export-options">
        <button type="button" data-sp-pdf title="{{ __('Pilih Simpan sebagai PDF di dialog cetak') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan sebagai PDF') }}</button>
        <button type="button" data-sp-csv><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.csv)</button>
    </div>
</details>
<button type="button" class="sp-btn sp-btn--light" data-sp-print><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
