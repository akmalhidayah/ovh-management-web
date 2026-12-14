<dialog class="sj-dialog" data-sj-modal="note" aria-labelledby="sj-note-title">
    <header class="sj-dialog-head">
        <span class="sj-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="sj-note-title">Kelola Informasi/Catatan</h2>
            <p data-sj-note-context>Tambahkan informasi atau catatan penting</p>
        </div>
        <button type="button" class="sj-icon-btn sj-close" data-sj-close aria-label="Tutup kelola catatan"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sj-dialog-body sj-manage">
        <form class="sj-manage-form" data-sj-note-form>
            <h3 data-sj-note-form-title>Tambahkan Catatan</h3>
            <label>Tanggal <span aria-hidden="true">*</span><input type="date" name="date" required></label>
            <label>Status
                <select name="status"><option value="Pending">Menunggu</option><option value="In Progress">Diproses</option><option>Selesai</option><option>Penting</option></select>
            </label>
            <label>Informasi / Catatan <span aria-hidden="true">*</span><textarea name="text" rows="6" maxlength="500" placeholder="Tulis informasi atau catatan di sini" required></textarea></label>
            <p class="sj-character-count" data-sj-note-count>0 / 500</p>
            <p class="sj-form-error" data-sj-note-error role="alert" hidden></p>
            <div class="sj-form-actions">
                <button type="reset" class="sj-btn sj-btn--light">Atur Ulang</button>
                <button type="submit" class="sj-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
            </div>
        </form>
        <section class="sj-manage-list" aria-label="Daftar catatan">
            <div class="sj-manage-tools">
                <label class="sj-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sj-note-search placeholder="Cari catatan" aria-label="Cari catatan"></label>
                <button type="button" class="sj-btn sj-btn--danger" data-sj-note-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                <button type="button" class="sj-btn sj-btn--light" data-sj-note-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
            </div>
            <div class="sj-scroll" tabindex="0" role="region" aria-label="Tabel catatan">
                <table class="sj-table sj-table--notes">
                    <thead><tr><th scope="col">No.</th><th scope="col">Tanggal</th><th scope="col">Informasi / Catatan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                    <tbody data-sj-note-body></tbody>
                </table>
            </div>
            <p class="sj-empty" data-sj-note-empty hidden>Belum ada catatan yang cocok.</p>
            <div class="sj-table-foot"><span data-sj-note-summary aria-live="polite"></span><nav class="sj-pager" data-sj-note-pager aria-label="Halaman catatan"></nav></div>
        </section>
    </div>
</dialog>
