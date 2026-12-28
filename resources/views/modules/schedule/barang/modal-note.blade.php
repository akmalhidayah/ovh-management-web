<dialog class="sb-dialog" data-sb-modal="note" aria-labelledby="sb-note-title">
    <header class="sb-dialog-head">
        <span class="sb-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sb-note-title">{{ __('Kelola Informasi/Catatan') }}</h2>
            <p data-sb-note-context>{{ __('Tambahkan informasi atau catatan penting') }}</p>
        </div>
        <button type="button" class="sb-icon-btn sb-close" data-sb-close aria-label="{{ __('Tutup kelola catatan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sb-dialog-body sb-manage">
        <form class="sb-manage-form" data-sb-note-form>
            <h3 data-sb-note-form-title>{{ __('Tambahkan Catatan') }}</h3>
            <label>{{ __('Tanggal') }} <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">{{ __('Menunggu') }}</option><option value="In Progress">{{ __('Diproses') }}</option><option value="Selesai">{{ __('Selesai') }}</option><option value="Penting">{{ __('Penting') }}</option></select>
            </label>
            <label>{{ __('Informasi / Catatan') }} <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="{{ __('Tulis informasi atau catatan di sini') }}" required></textarea></label>
            <p class="sb-character-count" data-sb-note-count>0 / 500</p>
            <p class="sb-form-error" data-sb-note-error role="alert" hidden></p>
            <div class="sb-form-actions">
                <button type="reset" class="sb-btn sb-btn--light">{{ __('Atur Ulang') }}</button>
                <button type="submit" class="sb-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
            </div>
        </form>
        <section class="sb-manage-list" aria-label="{{ __('Daftar catatan') }}">
            <div class="sb-manage-tools">
                <label class="sb-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sb-note-search placeholder="{{ __('Cari catatan') }}" aria-label="{{ __('Cari catatan') }}"></label>
                <button type="button" class="sb-btn sb-btn--light" data-sb-note-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                <button type="button" class="sb-btn sb-btn--danger" data-sb-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                <button type="button" class="sb-btn sb-btn--light" data-sb-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
            </div>
            <div class="sb-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel catatan') }}">
                <table class="sb-table sb-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Tanggal') }}</th><th scope="col">{{ __('Informasi / Catatan') }}</th><th scope="col">Status</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                    <tbody data-sb-note-body></tbody>
                </table>
            </div>
            <p class="sb-empty" data-sb-note-empty hidden>{{ __('Belum ada catatan yang cocok.') }}</p>
            <div class="sb-table-foot"><span data-sb-note-summary aria-live="polite"></span><nav class="sb-pager" data-sb-note-pager aria-label="{{ __('Halaman catatan') }}"></nav></div>
        </section>
    </div>
</dialog>
