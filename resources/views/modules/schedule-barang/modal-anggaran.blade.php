<dialog class="sb-dialog sb-dialog--wide" data-sb-modal="budget" aria-labelledby="sb-budget-modal-title">
    <header class="sb-dialog-head">
        <span class="sb-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sb-budget-modal-title">Kelola Rencana Anggaran</h2><p data-sb-budget-mode></p></div>
        <button type="button" class="sb-icon-btn sb-close" data-sb-close aria-label="Tutup kelola anggaran"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sb-dialog-body">
        <div class="sb-manage">
            <form class="sb-manage-form" data-sb-budget-form hidden>
                <h3 data-sb-budget-form-title>Tambahkan Anggaran</h3>
                <label>Tahun<input name="year" type="text" readonly></label>
                <label>Pabrik <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>Pilih pabrik</option>
                        @foreach ($sb['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sb-unit-options" required maxlength="120"></label>
                <label>Rencana Anggaran (Rp) <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sb-form-error" data-sb-budget-error role="alert" hidden></p>
                <div class="sb-form-actions">
                    <button type="reset" class="sb-btn sb-btn--light">Atur Ulang</button>
                    <button type="submit" class="sb-btn sb-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
                </div>
            </form>
            <section class="sb-manage-list" aria-label="Daftar anggaran">
                <div class="sb-manage-tools">
                    <label>Tahun
                        <select data-sb-budget-year>
                            @foreach ($sb['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sb-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sb-budget-search placeholder="Cari unit kerja" aria-label="Cari anggaran unit kerja"></label>
                    <button type="button" class="sb-btn sb-btn--danger" data-sb-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                    <button type="button" class="sb-btn sb-btn--light" data-sb-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                </div>
                <p class="sb-manage-total">Total Anggaran <strong data-sb-budget-total>Rp 0</strong></p>
                <div class="sb-scroll" tabindex="0" role="region" aria-label="Tabel kelola anggaran">
                    <table class="sb-table sb-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">Unit Kerja</th><th scope="col">Pabrik</th><th scope="col" class="sb-number">Rencana Anggaran</th><th scope="col">Aksi</th></tr></thead>
                        <tbody data-sb-budget-body></tbody>
                    </table>
                </div>
                <p class="sb-empty" data-sb-budget-empty hidden>Belum ada anggaran yang cocok.</p>
                <div class="sb-table-foot"><span data-sb-budget-summary aria-live="polite"></span><nav class="sb-pager" data-sb-budget-pager aria-label="Halaman kelola anggaran"></nav></div>
            </section>
        </div>
        <aside class="sb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan berlaku selama halaman ini terbuka.</aside>
    </div>
</dialog>
