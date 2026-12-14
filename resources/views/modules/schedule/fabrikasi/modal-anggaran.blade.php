<dialog class="sf-dialog sf-dialog--wide" data-sf-modal="budget" aria-labelledby="sf-budget-modal-title">
    <header class="sf-dialog-head">
        <span class="sf-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sf-budget-modal-title">Kelola Rencana Anggaran</h2><p data-sf-budget-mode></p></div>
        <button type="button" class="sf-icon-btn sf-close" data-sf-close aria-label="Tutup kelola anggaran"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sf-dialog-body">
        <div class="sf-manage">
            <form class="sf-manage-form" data-sf-budget-form hidden>
                <h3 data-sf-budget-form-title>Tambahkan Anggaran</h3>
                <label>Tahun<input name="year" type="text" readonly></label>
                <label>Pabrik <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>Pilih pabrik</option>
                        @foreach ($sf['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sf-unit-options" required maxlength="120"></label>
                <label>Rencana Anggaran (Rp) <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sf-form-error" data-sf-budget-error role="alert" hidden></p>
                <div class="sf-form-actions">
                    <button type="reset" class="sf-btn sf-btn--light">Atur Ulang</button>
                    <button type="submit" class="sf-btn sf-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
                </div>
            </form>
            <section class="sf-manage-list" aria-label="Daftar anggaran">
                <div class="sf-manage-tools">
                    <label>Tahun
                        <select data-sf-budget-year>
                            @foreach ($sf['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sf-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sf-budget-search placeholder="Cari unit kerja" aria-label="Cari anggaran unit kerja"></label>
                    <button type="button" class="sf-btn sf-btn--danger" data-sf-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Simpan PDF</button>
                    <button type="button" class="sf-btn sf-btn--light" data-sf-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
                </div>
                <p class="sf-manage-total">Total Anggaran <strong data-sf-budget-total>Rp 0</strong></p>
                <div class="sf-scroll" tabindex="0" role="region" aria-label="Tabel kelola anggaran">
                    <table class="sf-table sf-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">Unit Kerja</th><th scope="col">Pabrik</th><th scope="col" class="sf-number">Rencana Anggaran</th><th scope="col">Aksi</th></tr></thead>
                        <tbody data-sf-budget-body></tbody>
                    </table>
                </div>
                <p class="sf-empty" data-sf-budget-empty hidden>Belum ada anggaran yang cocok.</p>
                <div class="sf-table-foot"><span data-sf-budget-summary aria-live="polite"></span><nav class="sf-pager" data-sf-budget-pager aria-label="Halaman kelola anggaran"></nav></div>
            </section>
        </div>
        <aside class="sf-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan berlaku selama halaman ini terbuka.</aside>
    </div>
</dialog>
