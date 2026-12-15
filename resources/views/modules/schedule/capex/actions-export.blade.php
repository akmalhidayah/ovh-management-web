<details class="sc-export" data-sc-export-menu>
    <summary class="sc-btn sc-btn--light"><i class="bi bi-download" aria-hidden="true"></i> {{ __('Ekspor') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
    <div class="sc-export-options">
        <button type="button" data-sc-pdf title="{{ __('Pilih Simpan sebagai PDF di dialog cetak') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan sebagai PDF') }}</button>
        <button type="button" data-sc-csv><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.csv)</button>
    </div>
</details>
<button type="button" class="sc-btn sc-btn--light" data-sc-print><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
