<dialog class="sj-dialog" data-sj-modal="note" aria-labelledby="sj-note-title">
    <header class="sj-dialog-head">
        <span class="sj-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sj-note-title">{{ __('Kelola Informasi/Catatan') }}</h2>
            <p data-sj-note-context>{{ __('Tambahkan informasi atau catatan penting') }}</p>
        </div>
        <button type="button" class="sj-icon-btn sj-close" data-sj-close aria-label="{{ __('Tutup kelola catatan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sj-dialog-body sj-manage">
        <form class="sj-manage-form" data-sj-note-form>
            <h3 data-sj-note-form-title>{{ __('Tambahkan Catatan') }}</h3>
            <label>{{ __('Tanggal') }} <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">{{ __('Menunggu') }}</option><option value="In Progress">{{ __('Diproses') }}</option><option value="Selesai">{{ __('Selesai') }}</option><option value="Penting">{{ __('Penting') }}</option></select>
            </label>
            <label>{{ __('Informasi / Catatan') }} <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="{{ __('Tulis informasi atau catatan di sini') }}" required></textarea></label>
            <p class="sj-character-count" data-sj-note-count>0 / 500</p>
            <p class="sj-form-error" data-sj-note-error role="alert" hidden></p>
            <div class="sj-form-actions">
                <button type="reset" class="sj-btn sj-btn--light">{{ __('Atur Ulang') }}</button>
                <button type="submit" class="sj-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
            </div>
        </form>
        <section class="sj-manage-list" aria-label="{{ __('Daftar catatan') }}">
            <div class="sj-manage-tools">
                <label class="sj-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sj-note-search placeholder="{{ __('Cari catatan') }}" aria-label="{{ __('Cari catatan') }}"></label>
                <button type="button" class="sj-btn sj-btn--light" data-sj-note-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                <button type="button" class="sj-btn sj-btn--danger" data-sj-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                <button type="button" class="sj-btn sj-btn--light" data-sj-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
            </div>
            <div class="sj-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel catatan') }}">
                <table class="sj-table sj-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Tanggal') }}</th><th scope="col">{{ __('Informasi / Catatan') }}</th><th scope="col">Status</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                    <tbody data-sj-note-body></tbody>
                </table>
            </div>
            <p class="sj-empty" data-sj-note-empty hidden>{{ __('Belum ada catatan yang cocok.') }}</p>
            <div class="sj-table-foot"><span data-sj-note-summary aria-live="polite"></span><nav class="sj-pager" data-sj-note-pager aria-label="{{ __('Halaman catatan') }}"></nav></div>
        </section>
    </div>
</dialog>
