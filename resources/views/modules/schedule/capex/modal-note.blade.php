<dialog class="sc-dialog" data-sc-modal="note" aria-labelledby="sc-note-title">
    <header class="sc-dialog-head">
        <span class="sc-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sc-note-title">{{ __('Kelola Informasi/Catatan') }}</h2>
            <p data-sc-note-context>{{ __('Tambahkan informasi atau catatan penting') }}</p>
        </div>
        <button type="button" class="sc-icon-btn sc-close" data-sc-close aria-label="{{ __('Tutup kelola catatan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sc-dialog-body sc-manage">
        <form class="sc-manage-form" data-sc-note-form>
            <h3 data-sc-note-form-title>{{ __('Tambahkan Catatan') }}</h3>
            <label>{{ __('Tanggal') }} <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">{{ __('Menunggu') }}</option><option value="In Progress">{{ __('Diproses') }}</option><option value="Selesai">{{ __('Selesai') }}</option><option value="Penting">{{ __('Penting') }}</option></select>
            </label>
            <label>{{ __('Informasi / Catatan') }} <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="{{ __('Tulis informasi atau catatan di sini') }}" required></textarea></label>
            <p class="sc-character-count" data-sc-note-count>0 / 500</p>
            <p class="sc-form-error" data-sc-note-error role="alert" hidden></p>
            <div class="sc-form-actions">
                <button type="reset" class="sc-btn sc-btn--light">{{ __('Atur Ulang') }}</button>
                <button type="submit" class="sc-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
            </div>
        </form>
        <section class="sc-manage-list" aria-label="{{ __('Daftar catatan') }}">
            <div class="sc-manage-tools">
                <label class="sc-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sc-note-search placeholder="{{ __('Cari catatan') }}" aria-label="{{ __('Cari catatan') }}"></label>
                <button type="button" class="sc-btn sc-btn--light" data-sc-note-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                <button type="button" class="sc-btn sc-btn--danger" data-sc-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                <button type="button" class="sc-btn sc-btn--light" data-sc-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
            </div>
            <div class="sc-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel catatan') }}">
                <table class="sc-table sc-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Tanggal') }}</th><th scope="col">{{ __('Informasi / Catatan') }}</th><th scope="col">Status</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                    <tbody data-sc-note-body></tbody>
                </table>
            </div>
            <p class="sc-empty" data-sc-note-empty hidden>{{ __('Belum ada catatan yang cocok.') }}</p>
            <div class="sc-table-foot"><span data-sc-note-summary aria-live="polite"></span><nav class="sc-pager" data-sc-note-pager aria-label="{{ __('Halaman catatan') }}"></nav></div>
        </section>
    </div>
</dialog>
