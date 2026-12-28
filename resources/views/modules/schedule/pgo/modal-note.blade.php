<dialog class="sp-dialog" data-sp-modal="note" aria-labelledby="sp-note-title">
    <header class="sp-dialog-head">
        <span class="sp-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sp-note-title">{{ __('Kelola Informasi/Catatan') }}</h2>
            <p data-sp-note-context>{{ __('Tambahkan informasi atau catatan penting') }}</p>
        </div>
        <button type="button" class="sp-icon-btn sp-close" data-sp-close aria-label="{{ __('Tutup kelola catatan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sp-dialog-body sp-manage">
        <form class="sp-manage-form" data-sp-note-form>
            <h3 data-sp-note-form-title>{{ __('Tambahkan Catatan') }}</h3>
            <label>{{ __('Tanggal') }} <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">{{ __('Menunggu') }}</option><option value="In Progress">{{ __('Diproses') }}</option><option value="Selesai">{{ __('Selesai') }}</option><option value="Penting">{{ __('Penting') }}</option></select>
            </label>
            <label>{{ __('Informasi / Catatan') }} <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="{{ __('Tulis informasi atau catatan di sini') }}" required></textarea></label>
            <p class="sp-character-count" data-sp-note-count>0 / 500</p>
            <p class="sp-form-error" data-sp-note-error role="alert" hidden></p>
            <div class="sp-form-actions">
                <button type="reset" class="sp-btn sp-btn--light">{{ __('Atur Ulang') }}</button>
                <button type="submit" class="sp-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
            </div>
        </form>
        <section class="sp-manage-list" aria-label="{{ __('Daftar catatan') }}">
            <div class="sp-manage-tools">
                <label class="sp-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sp-note-search placeholder="{{ __('Cari catatan') }}" aria-label="{{ __('Cari catatan') }}"></label>
                <button type="button" class="sp-btn sp-btn--light" data-sp-note-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                <button type="button" class="sp-btn sp-btn--danger" data-sp-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                <button type="button" class="sp-btn sp-btn--light" data-sp-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
            </div>
            <div class="sp-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel catatan') }}">
                <table class="sp-table sp-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Tanggal') }}</th><th scope="col">{{ __('Informasi / Catatan') }}</th><th scope="col">Status</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                    <tbody data-sp-note-body></tbody>
                </table>
            </div>
            <p class="sp-empty" data-sp-note-empty hidden>{{ __('Belum ada catatan yang cocok.') }}</p>
            <div class="sp-table-foot"><span data-sp-note-summary aria-live="polite"></span><nav class="sp-pager" data-sp-note-pager aria-label="{{ __('Halaman catatan') }}"></nav></div>
        </section>
    </div>
</dialog>
