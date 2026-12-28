<dialog class="sf-dialog" data-sf-modal="note" aria-labelledby="sf-note-title">
    <header class="sf-dialog-head">
        <span class="sf-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sf-note-title">{{ __('Kelola Informasi/Catatan') }}</h2>
            <p data-sf-note-context>{{ __('Tambahkan informasi atau catatan penting') }}</p>
        </div>
        <button type="button" class="sf-icon-btn sf-close" data-sf-close aria-label="{{ __('Tutup kelola catatan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sf-dialog-body sf-manage">
        <form class="sf-manage-form" data-sf-note-form>
            <h3 data-sf-note-form-title>{{ __('Tambahkan Catatan') }}</h3>
            <label>{{ __('Tanggal') }} <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">{{ __('Menunggu') }}</option><option value="In Progress">{{ __('Diproses') }}</option><option value="Selesai">{{ __('Selesai') }}</option><option value="Penting">{{ __('Penting') }}</option></select>
            </label>
            <label>{{ __('Informasi / Catatan') }} <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="{{ __('Tulis informasi atau catatan di sini') }}" required></textarea></label>
            <p class="sf-character-count" data-sf-note-count>0 / 500</p>
            <p class="sf-form-error" data-sf-note-error role="alert" hidden></p>
            <div class="sf-form-actions">
                <button type="reset" class="sf-btn sf-btn--light">{{ __('Atur Ulang') }}</button>
                <button type="submit" class="sf-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
            </div>
        </form>
        <section class="sf-manage-list" aria-label="{{ __('Daftar catatan') }}">
            <div class="sf-manage-tools">
                <label class="sf-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sf-note-search placeholder="{{ __('Cari catatan') }}" aria-label="{{ __('Cari catatan') }}"></label>
                <button type="button" class="sf-btn sf-btn--light" data-sf-note-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                <button type="button" class="sf-btn sf-btn--danger" data-sf-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                <button type="button" class="sf-btn sf-btn--light" data-sf-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
            </div>
            <div class="sf-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel catatan') }}">
                <table class="sf-table sf-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Tanggal') }}</th><th scope="col">{{ __('Informasi / Catatan') }}</th><th scope="col">Status</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                    <tbody data-sf-note-body></tbody>
                </table>
            </div>
            <p class="sf-empty" data-sf-note-empty hidden>{{ __('Belum ada catatan yang cocok.') }}</p>
            <div class="sf-table-foot"><span data-sf-note-summary aria-live="polite"></span><nav class="sf-pager" data-sf-note-pager aria-label="{{ __('Halaman catatan') }}"></nav></div>
        </section>
    </div>
</dialog>
