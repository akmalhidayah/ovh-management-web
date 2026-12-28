<dialog class="sb-dialog sb-dialog--wide" data-sb-modal="budget" aria-labelledby="sb-budget-modal-title">
    <header class="sb-dialog-head">
        <span class="sb-dialog-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
        <div><h2 id="sb-budget-modal-title">{{ __('Kelola Rencana Anggaran') }}</h2><p data-sb-budget-mode></p></div>
        <button type="button" class="sb-icon-btn sb-close" data-sb-close aria-label="{{ __('Tutup kelola anggaran') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="sb-dialog-body">
        <div class="sb-manage">
            <form class="sb-manage-form" data-sb-budget-form hidden>
                <h3 data-sb-budget-form-title>{{ __('Tambahkan Anggaran') }}</h3>
                <label>{{ __('Tahun') }}<input name="year" type="text" readonly></label>
                <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                    <select name="plant" required>
                        <option value="" disabled>{{ __('Pilih pabrik') }}</option>
                        @foreach ($sb['plants'] as $plant)
                            <option value="{{ $plant }}">{{ $plant }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('Unit Kerja') }} <span aria-hidden="true">*</span><input name="unit" type="text" list="sb-unit-options" required maxlength="120"></label>
                <label>{{ __('Rencana Anggaran (Rp)') }} <span aria-hidden="true">*</span><input name="amount" type="number" min="1" max="999999999999999" step="1" required></label>
                <p class="sb-form-error" data-sb-budget-error role="alert" hidden></p>
                <div class="sb-form-actions">
                    <button type="reset" class="sb-btn sb-btn--light">{{ __('Atur Ulang') }}</button>
                    <button type="submit" class="sb-btn sb-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
                </div>
            </form>
            <section class="sb-manage-list" aria-label="{{ __('Daftar anggaran') }}">
                <div class="sb-manage-tools">
                    <label>{{ __('Tahun') }}
                        <select data-sb-budget-year>
                            @foreach ($sb['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sb-search-box"><i class="bi bi-search" aria-hidden="true"></i><input type="search" data-sb-budget-search placeholder="{{ __('Cari unit kerja') }}" aria-label="{{ __('Cari anggaran unit kerja') }}"></label>
                    <button type="button" class="sb-btn sb-btn--light" data-sb-budget-excel><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</button>
                    <button type="button" class="sb-btn sb-btn--danger" data-sb-budget-print="pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Simpan PDF') }}</button>
                    <button type="button" class="sb-btn sb-btn--light" data-sb-budget-print="print"><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
                </div>
                <p class="sb-manage-total">{{ __('Total Anggaran') }} <strong data-sb-budget-total>Rp 0</strong></p>
                <div class="sb-scroll" tabindex="0" role="region" aria-label="{{ __('Tabel kelola anggaran') }}">
                    <table class="sb-table sb-table--manage">
                        <thead><tr><th scope="col">No.</th><th scope="col">{{ __('Unit Kerja') }}</th><th scope="col">{{ __('Pabrik') }}</th><th scope="col" class="sb-number">{{ __('Rencana Anggaran') }}</th><th scope="col">{{ __('Aksi') }}</th></tr></thead>
                        <tbody data-sb-budget-body></tbody>
                    </table>
                </div>
                <p class="sb-empty" data-sb-budget-empty hidden>{{ __('Belum ada anggaran yang cocok.') }}</p>
                <div class="sb-table-foot"><span data-sb-budget-summary aria-live="polite"></span><nav class="sb-pager" data-sb-budget-pager aria-label="{{ __('Halaman kelola anggaran') }}"></nav></div>
            </section>
        </div>
        <aside class="sb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Satu rencana anggaran per unit kerja, pabrik, dan tahun. Perubahan disimpan langsung ke database.') }}</aside>
    </div>
    <datalist id="sb-unit-options">
        @foreach ($sb['units'] ?? [] as $unit)
            <option value="{{ $unit }}"></option>
        @endforeach
    </datalist>
</dialog>
