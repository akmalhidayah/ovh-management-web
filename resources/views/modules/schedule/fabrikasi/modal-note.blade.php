<dialog class="sf-dialog" data-sf-modal="note" aria-labelledby="sf-note-title">
    <header class="sf-dialog-head">
        <span class="sf-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sf-note-title">Kelola Informasi/Catatan</h2>
            <p data-sf-note-context>Tambahkan informasi atau catatan penting</p>
        </div>
        <button type="button" class="sf-icon-btn sf-close" data-sf-close aria-label="Tutup kelola catatan"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sf-dialog-body sf-manage">
        <form class="sf-manage-form" data-sf-note-form>
            <h3 data-sf-note-form-title>Tambahkan Catatan</h3>
            <label>Tanggal <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">Menunggu</option><option value="In Progress">Diproses</option><option>Selesai</option><option>Penting</option></select>
            </label>
            <label>Informasi / Catatan <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="Tulis informasi atau catatan di sini" required></textarea></label>
            <p class="sf-character-count" data-sf-note-count>0 / 500</p>
            <p class="sf-form-error" data-sf-note-error role="alert" hidden></p>
            <div class="sf-form-actions">
                <button type="reset" class="sf-btn sf-btn--light">Atur Ulang</button>
                <button type="submit" class="sf-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
            </div>
        </form>
        <section class="sf-manage-list" aria-label="Daftar catatan">
            <div class="sf-manage-tools">
                <label class="sf-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sf-note-search placeholder="Cari catatan" aria-label="Cari catatan"></label>
                <button type="button" class="sf-btn sf-btn--danger" data-sf-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                <button type="button" class="sf-btn sf-btn--light" data-sf-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
            </div>
            <div class="sf-scroll" tabindex="0" role="region" aria-label="Tabel catatan">
                <table class="sf-table sf-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">Tanggal</th><th scope="col">Informasi / Catatan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                    <tbody data-sf-note-body></tbody>
                </table>
            </div>
            <p class="sf-empty" data-sf-note-empty hidden>Belum ada catatan yang cocok.</p>
            <div class="sf-table-foot"><span data-sf-note-summary aria-live="polite"></span><nav class="sf-pager" data-sf-note-pager aria-label="Halaman catatan"></nav></div>
        </section>
    </div>
</dialog>
