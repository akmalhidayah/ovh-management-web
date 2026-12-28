<dialog class="sj-dialog sj-dialog--wide" data-sj-modal="budget" aria-labelledby="sj-budget-modal-title">
    <header class="sj-dialog-head">
        <span class="sj-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sj-budget-modal-title">{{ __('Kelola Rencana Anggaran') }}</h2><p data-sj-budget-mode></p></div>
        <button type="button" class="sj-icon-btn sj-close" data-sj-close aria-label="{{ __('Tutup kelola anggaran') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sj-dialog-body">
        <div class="sj-manage">
            <form class="sj-manage-form" data-sj-budget-form hidden>
                <h3 data-sj-budget-form-title>{{ __('Tambahkan Anggaran') }}</h3>
                <label>{{ __('Tahun') }}<input name="year" type="text" readonly></label>
                <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>{{ __('Pilih pabrik') }}</option>
                        @foreach ($sj['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('Unit Kerja') }} <span aria-hidden="true">*</span><input name="unit" type="text" list="sj-unit-options" required maxlength="120"></label>
                <label>{{ __('Rencana Anggaran (Rp)') }} <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sj-form-error" data-sj-budget-error role="alert" hidden></p>
                <div class="sj-form-actions">
                    <button type="reset" class="sj-btn sj-btn--light">{{ __('Atur Ulang') }}</button>
                    <button type="submit" class="sj-btn sj-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
                </div>
            </form>
            <section class="sj-manage-list" aria-label="{{ __('Daftar anggaran') }}">
                <div class="sj-manage-tools">
                    <label>{{ __('Tahun') }}
                        <select data-sj-budget-year>
                            @foreach ($sj['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sj-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sj-budget-search placeholder="{{ __('Cari unit kerja') }}" aria-label="{{ __('Cari anggaran unit kerja') }}"></label>
                    <button type="button" class="sj-btn sj-btn--light" data-sj-budget-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                    <button type="button" class="sj-btn sj-btn--danger" data-sj-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                    <button type="button" class="sj-btn sj-btn--light" data-sj-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
                </div>
                <p class="sj-manage-total">{{ __('Total Anggaran') }} <strong data-sj-budget-total>Rp 0</strong></p>
                <div class="sj-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel kelola anggaran') }}">
                    <table class="sj-table sj-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col" class="sj-number">{{ __('Rencana Anggaran') }}</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                        <tbody data-sj-budget-body></tbody>
                    </table>
                </div>
                <p class="sj-empty" data-sj-budget-empty hidden>{{ __('Belum ada anggaran yang cocok.') }}</p>
                <div class="sj-table-foot"><span data-sj-budget-summary aria-live="polite"></span><nav class="sj-pager" data-sj-budget-pager aria-label="{{ __('Halaman kelola anggaran') }}"></nav></div>
            </section>
        </div>
        <aside class="sj-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan disimpan langsung ke database.') }}</aside>
    </div>
</dialog>
