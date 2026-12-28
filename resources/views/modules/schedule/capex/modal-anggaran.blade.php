<dialog class="sc-dialog sc-dialog--wide" data-sc-modal="budget" aria-labelledby="sc-budget-modal-title">
    <header class="sc-dialog-head">
        <span class="sc-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sc-budget-modal-title">{{ __('Kelola Rencana Anggaran') }}</h2><p data-sc-budget-mode></p></div>
        <button type="button" class="sc-icon-btn sc-close" data-sc-close aria-label="{{ __('Tutup kelola anggaran') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sc-dialog-body">
        <div class="sc-manage">
            <form class="sc-manage-form" data-sc-budget-form hidden>
                <h3 data-sc-budget-form-title>{{ __('Tambahkan Anggaran') }}</h3>
                <label>{{ __('Tahun') }}<input name="year" type="text" readonly></label>
                <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>{{ __('Pilih pabrik') }}</option>
                        @foreach ($sc['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('Unit Kerja') }} <span aria-hidden="true">*</span><input name="unit" type="text" list="sc-unit-options" required maxlength="120"></label>
                <label>{{ __('Rencana Anggaran (Rp)') }} <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sc-form-error" data-sc-budget-error role="alert" hidden></p>
                <div class="sc-form-actions">
                    <button type="reset" class="sc-btn sc-btn--light">{{ __('Atur Ulang') }}</button>
                    <button type="submit" class="sc-btn sc-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
                </div>
            </form>
            <section class="sc-manage-list" aria-label="{{ __('Daftar anggaran') }}">
                <div class="sc-manage-tools">
                    <label>{{ __('Tahun') }}
                        <select data-sc-budget-year>
                            @foreach ($sc['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sc-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sc-budget-search placeholder="{{ __('Cari unit kerja') }}" aria-label="{{ __('Cari anggaran unit kerja') }}"></label>
                    <button type="button" class="sc-btn sc-btn--light" data-sc-budget-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                    <button type="button" class="sc-btn sc-btn--danger" data-sc-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                    <button type="button" class="sc-btn sc-btn--light" data-sc-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
                </div>
                <p class="sc-manage-total">{{ __('Total Anggaran') }} <strong data-sc-budget-total>Rp 0</strong></p>
                <div class="sc-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel kelola anggaran') }}">
                    <table class="sc-table sc-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col" class="sc-number">{{ __('Rencana Anggaran') }}</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                        <tbody data-sc-budget-body></tbody>
                    </table>
                </div>
                <p class="sc-empty" data-sc-budget-empty hidden>{{ __('Belum ada anggaran yang cocok.') }}</p>
                <div class="sc-table-foot"><span data-sc-budget-summary aria-live="polite"></span><nav class="sc-pager" data-sc-budget-pager aria-label="{{ __('Halaman kelola anggaran') }}"></nav></div>
            </section>
        </div>
        <aside class="sc-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan disimpan langsung ke database.') }}</aside>
    </div>
</dialog>
