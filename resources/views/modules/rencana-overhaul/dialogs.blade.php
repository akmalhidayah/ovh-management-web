<dialog class="rop-dialog" aria-labelledby="rop-schedule-title" data-rop-schedule>
    <header class="rop-dialog-head">
        <span class="rop-dialog-icon"><i class="bi bi-calendar4-week" aria-hidden="true"></i></span>
        <div>
            <h2 id="rop-schedule-title" data-rop-dialog-title></h2>
            <p data-rop-dialog-description></p>
        </div>
        <button type="button" class="rop-btn rop-btn--close" data-rop-close aria-label="Tutup"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="rop-dialog-scroll">
        <div class="rop-editor-filters" data-rop-editor-filters></div>
        <div class="rop-dialog-body">
            <div class="rop-editor-summary" data-rop-editor-summary></div>
            <div class="rop-editor-table-wrap" tabindex="0" role="region" aria-label="Tabel penyunting jadwal" data-rop-editor-table></div>
            <aside class="rop-editor-info" data-rop-editor-info></aside>
        </div>
    </div>
    <footer class="rop-dialog-foot">
        <div class="rop-dialog-copy">
            <p class="rop-dialog-hint" data-rop-editor-hint></p>
            <p class="rop-dialog-message" role="status" data-rop-editor-message></p>
        </div>
        <button type="button" class="rop-btn" data-rop-reset>Atur Ulang</button>
        <button type="button" class="rop-btn" data-rop-close>Batal</button>
        <button type="button" class="rop-btn rop-btn--navy" data-rop-save>Simpan</button>
    </footer>
</dialog>

<dialog class="rop-dialog" aria-labelledby="rop-notes-title" data-rop-records>
    <header class="rop-dialog-head">
        <span class="rop-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="rop-notes-title" data-rop-record-title>Kelola Informasi / Catatan</h2>
            <p data-rop-record-description>Tambahkan informasi atau catatan penting</p>
        </div>
        <button type="button" class="rop-btn rop-btn--close" data-rop-close aria-label="Tutup"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="rop-dialog-scroll rop-record-layout">
        <form method="dialog" class="rop-record-form" data-rop-record-form>
            <button type="button" class="rop-btn rop-btn--teal" data-rop-record-new><i class="bi bi-plus-lg" aria-hidden="true"></i> <span>Tambahkan Catatan</span></button>
            <label data-rop-record-date-label>Tanggal <span aria-hidden="true">*</span>
                <input type="date" name="date" required>
            </label>
            <label><span data-rop-record-label>Catatan</span> <span aria-hidden="true">*</span>
                <textarea name="record" maxlength="500" rows="7" required></textarea>
            </label>
            <p class="rop-record-count" data-rop-record-count>0 / 500 karakter</p>
            <p class="rop-dialog-message" role="status" data-rop-record-message hidden></p>
            <div class="rop-record-actions">
                <button type="reset" class="rop-btn">Atur Ulang</button>
                <button type="submit" class="rop-btn rop-btn--navy"><i class="bi bi-check2" aria-hidden="true"></i> Simpan</button>
            </div>
        </form>
        <section class="rop-record-list" aria-label="Daftar informasi">
            <div class="rop-record-toolbar">
                <label class="rop-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" aria-label="Cari catatan atau program kerja" placeholder="Cari informasi atau catatan..." data-rop-record-search>
                </label>
                <div class="rop-record-export" data-rop-record-export>
                    <button type="button" class="rop-btn rop-btn--danger" data-rop-record-print title="Simpan sebagai PDF melalui dialog cetak"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Unduh PDF</button>
                    <button type="button" class="rop-btn" data-rop-record-print><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                </div>
            </div>
            <div class="rop-editor-table-wrap" tabindex="0" role="region" aria-label="Tabel informasi" data-rop-record-table></div>
            <footer class="rop-pagination">
                <span data-rop-record-summary></span>
                <nav aria-label="Halaman informasi" data-rop-record-pages></nav>
            </footer>
        </section>
    </div>
</dialog>
