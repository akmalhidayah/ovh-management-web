<dialog class="rop-dialog" aria-labelledby="rop-schedule-title" data-rop-schedule>
    <header class="rop-dialog-head">
        <span class="rop-dialog-icon"><i class="bi bi-calendar4-week" aria-hidden="true"></i></span>
        <div>
            <h2 id="rop-schedule-title" data-rop-dialog-title></h2>
            <p data-rop-dialog-description></p>
        </div>
        <button type="button" class="rop-btn rop-btn--close" data-rop-close aria-label="{{ __('Tutup') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="rop-dialog-scroll">
        <div class="rop-editor-filters" data-rop-editor-filters></div>
        <div class="rop-dialog-body">
            <div class="rop-editor-summary" data-rop-editor-summary></div>
            <div class="rop-editor-table-wrap" tabindex="0" role="region" aria-label="{{ __('Tabel penyunting jadwal') }}" data-rop-editor-table></div>
            <aside class="rop-editor-info" data-rop-editor-info></aside>
        </div>
    </div>
    <footer class="rop-dialog-foot">
        <div class="rop-dialog-copy">
            <p class="rop-dialog-hint" data-rop-editor-hint></p>
            <p class="rop-dialog-message" role="status" data-rop-editor-message></p>
        </div>
        <button type="button" class="rop-btn" data-rop-reset>{{ __('Atur Ulang') }}</button>
        <button type="button" class="rop-btn" data-rop-close>{{ __('Batal') }}</button>
        <button type="button" class="rop-btn rop-btn--navy" data-rop-save>{{ __('Simpan') }}</button>
    </footer>
</dialog>

<dialog class="rop-dialog" aria-labelledby="rop-notes-title" data-rop-records>
    <header class="rop-dialog-head">
        <span class="rop-dialog-icon"><i class="bi bi-chat-left-text" aria-hidden="true"></i></span>
        <div>
            <h2 id="rop-notes-title" data-rop-record-title>{{ __('Kelola Informasi / Catatan') }}</h2>
            <p data-rop-record-description>{{ __('Tambahkan informasi atau catatan penting') }}</p>
        </div>
        <button type="button" class="rop-btn rop-btn--close" data-rop-close aria-label="{{ __('Tutup') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="rop-dialog-scroll rop-record-layout" data-rop-record-layout>
        <form method="dialog" class="rop-record-form" data-rop-record-form novalidate>
            <button type="button" class="rop-btn rop-btn--teal" data-rop-record-new><i class="bi bi-plus-lg" aria-hidden="true"></i> <span>{{ __('Tambahkan Catatan') }}</span></button>
            <label data-rop-record-date-label>{{ __('Tanggal') }} <span aria-hidden="true">*</span>
                <input type="date" name="date" min="2000-01-01" max="2199-12-31">
            </label>

            {{-- Field khusus Program Kerja (PPT hal. 29): Tahun, Pabrik, Area, beberapa Pekerjaan. --}}
            <div class="rop-program-fields" data-rop-program-fields hidden>
                <label>{{ __('Tahun') }} <span aria-hidden="true">*</span>
                    <input type="number" name="program_year" min="2000" max="2199" step="1" inputmode="numeric">
                </label>
                <div class="rop-program-pair">
                    <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                        <input type="text" name="program_plant" maxlength="160" list="rop-plant-options" autocomplete="off">
                    </label>
                    <label>Area <span aria-hidden="true">*</span>
                        <input type="text" name="program_area" maxlength="160" list="rop-area-options" autocomplete="off">
                    </label>
                </div>
                <datalist id="rop-plant-options" data-rop-plant-options></datalist>
                <datalist id="rop-area-options" data-rop-area-options></datalist>
                <div class="rop-program-items-head">
                    <span>{{ __('Pekerjaan') }} <span aria-hidden="true">*</span></span>
                    <small data-rop-program-count></small>
                </div>
                <ol class="rop-program-items" data-rop-program-items></ol>
                <button type="button" class="rop-btn rop-btn--outline" data-rop-program-item-add><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah baris') }}</button>
            </div>

            <label data-rop-record-text-label><span data-rop-record-label>{{ __('Catatan') }}</span> <span aria-hidden="true">*</span>
                <textarea name="record" maxlength="500" rows="7"></textarea>
            </label>
            <p class="rop-record-count" data-rop-record-count>{{ __('0 / 500 karakter') }}</p>
            <p class="rop-dialog-message" role="status" data-rop-record-message hidden></p>
            <div class="rop-record-actions">
                <button type="reset" class="rop-btn">{{ __('Atur Ulang') }}</button>
                <button type="submit" class="rop-btn rop-btn--navy"><i class="bi bi-check2" aria-hidden="true"></i> {{ __('Simpan') }}</button>
            </div>
        </form>
        <section class="rop-record-list" aria-label="{{ __('Daftar informasi') }}">
            <div class="rop-record-toolbar">
                <label class="rop-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" aria-label="{{ __('Cari catatan atau program kerja') }}" placeholder="{{ __('Cari informasi atau catatan...') }}" data-rop-record-search>
                </label>
                <label class="rop-record-status" data-rop-record-status-wrap hidden>
                    <span class="visually-hidden">Filter status</span>
                    <select data-rop-record-status aria-label="{{ __('Filter status program kerja') }}">
                        <option value="">{{ __('Semua Status') }}</option>
                        <option value="menunggu">{{ __('Menunggu') }}</option>
                        <option value="dikonfirmasi">{{ __('Dikonfirmasi') }}</option>
                    </select>
                </label>
                <div class="rop-record-export" data-rop-record-export>
                    <button type="button" class="rop-btn rop-btn--teal" data-rop-record-manage hidden><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Kelola') }}</button>
                    <button type="button" class="rop-btn rop-btn--danger" data-rop-record-print title="{{ __('Simpan sebagai PDF A4 melalui dialog cetak') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('Unduh PDF') }}</button>
                    <button type="button" class="rop-btn" data-rop-record-print><i class="bi bi-printer" aria-hidden="true"></i> {{ __('Cetak') }}</button>
                </div>
            </div>
            <div class="rop-editor-table-wrap" tabindex="0" role="region" aria-label="{{ __('Tabel informasi') }}" data-rop-record-table></div>
            <footer class="rop-pagination">
                <span data-rop-record-summary></span>
                <nav aria-label="{{ __('Halaman informasi') }}" data-rop-record-pages></nav>
            </footer>
        </section>
    </div>
</dialog>

{{-- Riwayat & perbandingan revisi (PPT: jumlah revisi, tanggal & informasi perubahan, bandingkan dengan revisi sebelumnya). --}}
<dialog class="rop-dialog rop-dialog--revisions" aria-labelledby="rop-revisions-title" data-rop-revisions>
    <header class="rop-dialog-head">
        <span class="rop-dialog-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
        <div>
            <h2 id="rop-revisions-title">{{ __('Riwayat Revisi') }}</h2>
            <p data-rop-revisions-description></p>
        </div>
        <button type="button" class="rop-btn rop-btn--close" data-rop-close aria-label="{{ __('Tutup') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div class="rop-dialog-scroll rop-revisions-body">
        <div class="rop-editor-table-wrap" tabindex="0" role="region" aria-label="{{ __('Daftar revisi') }}" data-rop-revisions-list></div>
        <div class="rop-compare-head">
            <h3 data-rop-compare-title>{{ __('Perbandingan Revisi') }}</h3>
            <div class="rop-compare-controls" data-rop-compare-controls></div>
        </div>
        <div class="rop-compare-summary" data-rop-compare-summary></div>
        <div class="rop-editor-table-wrap" tabindex="0" role="region" aria-label="{{ __('Perbandingan revisi') }}" data-rop-compare-table></div>
    </div>
    <footer class="rop-dialog-foot">
        <button type="button" class="rop-btn" data-rop-close>{{ __('Tutup') }}</button>
    </footer>
</dialog>
