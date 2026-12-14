<dialog class="sp-dialog sp-dialog--wide" data-sp-modal="budget" aria-labelledby="sp-budget-modal-title">
    <header class="sp-dialog-head">
        <span class="sp-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sp-budget-modal-title">Kelola Rencana Anggaran</h2><p data-sp-budget-mode></p></div>
        <button type="button" class="sp-icon-btn sp-close" data-sp-close aria-label="Tutup kelola anggaran"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sp-dialog-body">
        <div class="sp-manage">
            <form class="sp-manage-form" data-sp-budget-form hidden>
                <h3 data-sp-budget-form-title>Tambahkan Anggaran</h3>
                <label>Tahun<input name="year" type="text" readonly></label>
                <label>Pabrik <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>Pilih pabrik</option>
                        @foreach ($sp['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sp-unit-options" required maxlength="120"></label>
                <label>Rencana Anggaran (Rp) <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sp-form-error" data-sp-budget-error role="alert" hidden></p>
                <div class="sp-form-actions">
                    <button type="reset" class="sp-btn sp-btn--light">Atur Ulang</button>
                    <button type="submit" class="sp-btn sp-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
                </div>
            </form>
            <section class="sp-manage-list" aria-label="Daftar anggaran">
                <div class="sp-manage-tools">
                    <label>Tahun
                        <select data-sp-budget-year>
                            @foreach ($sp['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sp-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sp-budget-search placeholder="Cari unit kerja" aria-label="Cari anggaran unit kerja"></label>
                    <button type="button" class="sp-btn sp-btn--danger" data-sp-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                    <button type="button" class="sp-btn sp-btn--light" data-sp-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                </div>
                <p class="sp-manage-total">Total Anggaran <strong data-sp-budget-total>Rp 0</strong></p>
                <div class="sp-scroll" tabindex="0" role="region" aria-label="Tabel kelola anggaran">
                    <table class="sp-table sp-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">Unit Kerja</th><th scope="col">Pabrik</th><th scope="col" class="sp-number">Rencana Anggaran</th><th scope="col">Aksi</th></tr></thead>
                        <tbody data-sp-budget-body></tbody>
                    </table>
                </div>
                <p class="sp-empty" data-sp-budget-empty hidden>Belum ada anggaran yang cocok.</p>
                <div class="sp-table-foot"><span data-sp-budget-summary aria-live="polite"></span><nav class="sp-pager" data-sp-budget-pager aria-label="Halaman kelola anggaran"></nav></div>
            </section>
        </div>
        <aside class="sp-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan berlaku selama halaman ini terbuka.</aside>
    </div>
</dialog>
