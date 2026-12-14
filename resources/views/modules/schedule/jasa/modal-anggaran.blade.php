<dialog class="sj-dialog sj-dialog--wide" data-sj-modal="budget" aria-labelledby="sj-budget-modal-title">
    <header class="sj-dialog-head">
        <span class="sj-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sj-budget-modal-title">Kelola Rencana Anggaran</h2><p data-sj-budget-mode></p></div>
        <button type="button" class="sj-icon-btn sj-close" data-sj-close aria-label="Tutup kelola anggaran"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sj-dialog-body">
        <div class="sj-manage">
            <form class="sj-manage-form" data-sj-budget-form hidden>
                <h3 data-sj-budget-form-title>Tambahkan Anggaran</h3>
                <label>Tahun<input name="year" type="text" readonly></label>
                <label>Pabrik <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>Pilih pabrik</option>
                        @foreach ($sj['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sj-unit-options" required maxlength="120"></label>
                <label>Rencana Anggaran (Rp) <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sj-form-error" data-sj-budget-error role="alert" hidden></p>
                <div class="sj-form-actions">
                    <button type="reset" class="sj-btn sj-btn--light">Atur Ulang</button>
                    <button type="submit" class="sj-btn sj-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
                </div>
            </form>
            <section class="sj-manage-list" aria-label="Daftar anggaran">
                <div class="sj-manage-tools">
                    <label>Tahun
                        <select data-sj-budget-year>
                            @foreach ($sj['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sj-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sj-budget-search placeholder="Cari unit kerja" aria-label="Cari anggaran unit kerja"></label>
                    <button type="button" class="sj-btn sj-btn--danger" data-sj-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                    <button type="button" class="sj-btn sj-btn--light" data-sj-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                </div>
                <p class="sj-manage-total">Total Anggaran <strong data-sj-budget-total>Rp 0</strong></p>
                <div class="sj-scroll" tabindex="0" role="region" aria-label="Tabel kelola anggaran">
                    <table class="sj-table sj-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">Unit Kerja</th><th scope="col">Pabrik</th><th scope="col" class="sj-number">Rencana Anggaran</th><th scope="col">Aksi</th></tr></thead>
                        <tbody data-sj-budget-body></tbody>
                    </table>
                </div>
                <p class="sj-empty" data-sj-budget-empty hidden>Belum ada anggaran yang cocok.</p>
                <div class="sj-table-foot"><span data-sj-budget-summary aria-live="polite"></span><nav class="sj-pager" data-sj-budget-pager aria-label="Halaman kelola anggaran"></nav></div>
            </section>
        </div>
        <aside class="sj-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan berlaku selama halaman ini terbuka.</aside>
    </div>
</dialog>
