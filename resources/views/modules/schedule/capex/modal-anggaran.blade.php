<dialog class="sc-dialog sc-dialog--wide" data-sc-modal="budget" aria-labelledby="sc-budget-modal-title">
    <header class="sc-dialog-head">
        <span class="sc-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sc-budget-modal-title">Kelola Rencana Anggaran</h2><p data-sc-budget-mode></p></div>
        <button type="button" class="sc-icon-btn sc-close" data-sc-close aria-label="Tutup kelola anggaran"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sc-dialog-body">
        <div class="sc-manage">
            <form class="sc-manage-form" data-sc-budget-form hidden>
                <h3 data-sc-budget-form-title>Tambahkan Anggaran</h3>
                <label>Tahun<input name="year" type="text" readonly></label>
                <label>Pabrik <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>Pilih pabrik</option>
                        @foreach ($sc['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sc-unit-options" required maxlength="120"></label>
                <label>Rencana Anggaran (Rp) <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sc-form-error" data-sc-budget-error role="alert" hidden></p>
                <div class="sc-form-actions">
                    <button type="reset" class="sc-btn sc-btn--light">Atur Ulang</button>
                    <button type="submit" class="sc-btn sc-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
                </div>
            </form>
            <section class="sc-manage-list" aria-label="Daftar anggaran">
                <div class="sc-manage-tools">
                    <label>Tahun
                        <select data-sc-budget-year>
                            @foreach ($sc['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sc-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sc-budget-search placeholder="Cari unit kerja" aria-label="Cari anggaran unit kerja"></label>
                    <button type="button" class="sc-btn sc-btn--danger" data-sc-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                    <button type="button" class="sc-btn sc-btn--light" data-sc-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                </div>
                <p class="sc-manage-total">Total Anggaran <strong data-sc-budget-total>Rp 0</strong></p>
                <div class="sc-scroll" tabindex="0" role="region" aria-label="Tabel kelola anggaran">
                    <table class="sc-table sc-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">Unit Kerja</th><th scope="col">Pabrik</th><th scope="col" class="sc-number">Rencana Anggaran</th><th scope="col">Aksi</th></tr></thead>
                        <tbody data-sc-budget-body></tbody>
                    </table>
                </div>
                <p class="sc-empty" data-sc-budget-empty hidden>Belum ada anggaran yang cocok.</p>
                <div class="sc-table-foot"><span data-sc-budget-summary aria-live="polite"></span><nav class="sc-pager" data-sc-budget-pager aria-label="Halaman kelola anggaran"></nav></div>
            </section>
        </div>
        <aside class="sc-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan berlaku selama halaman ini terbuka.</aside>
    </div>
</dialog>
