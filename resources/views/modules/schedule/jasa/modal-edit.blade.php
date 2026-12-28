<dialog class="sj-dialog sj-dialog--wide" data-sj-modal="edit" aria-labelledby="sj-edit-title">
    <header class="sj-dialog-head">
        <span class="sj-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sj-edit-title">{{ __('Kelola Ajuan Jasa') }}</h2>
            <p>{{ __('Lokasi pekerjaan, order permintaan, dan evaluasi') }}</p>
        </div>
        <span class="sj-dialog-badge" data-sj-edit-mode></span>
        <button type="button" class="sj-icon-btn sj-close" data-sj-close aria-label="{{ __('Tutup kelola ajuan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sj-edit-form" data-sj-edit-form>
        <div class="sj-dialog-body sj-edit-body">
            <section class="sj-edit-section">
                <h3>{{ __('1. Lokasi & Unit Kerja') }}</h3>
                <div class="sj-input-grid sj-input-grid--location">
                    <label>{{ __('Tahun') }} <span aria-hidden="true">*</span>
                        <select name="year" required>
                            @foreach ($sj['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                        <select name="plant" required>
                            <option value="" disabled>{{ __('Pilih pabrik') }}</option>
                            @foreach ($sj['plants'] as $plant)
                                <option value="{{ $plant }}">{{ $plant }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Area <span aria-hidden="true">*</span><input name="area" type="text" list="sj-area-options" required></label>
                    <label>Functional Location <span aria-hidden="true">*</span><input name="functional_location" type="text" required></label>
                    <label>{{ __('Nama Peralatan') }} <span aria-hidden="true">*</span><input name="equipment_name" type="text" required></label>
                    <label>{{ __('ID Peralatan') }} <span aria-hidden="true">*</span><input name="equipment_id" type="text" list="sj-equipment-options" autocomplete="off" required></label>
                    <label>{{ __('Unit Kerja') }} <span aria-hidden="true">*</span><input name="unit" type="text" list="sj-unit-options" required></label>
                </div>
            </section>

            <section class="sj-edit-section">
                <h3>{{ __('2. Order Permintaan') }}</h3>
                <div class="sj-input-grid sj-input-grid--order">
                    <label>{{ __('Notifikasi') }} <span aria-hidden="true">*</span><input name="notification" type="text" inputmode="numeric" required></label>
                    <label class="sj-field-primary">{{ __('Program Kerja') }} <span aria-hidden="true">*</span><input name="description" type="text" required></label>
                    <label>{{ __('Durasi') }} <span aria-hidden="true">*</span><input name="duration" type="number" min="0.01" step="any" required></label>
                    <label>{{ __('UoM Durasi') }} <span aria-hidden="true">*</span><input name="uom_duration" type="text" list="sj-duration-options" required></label>
                    <label>Quantity <span aria-hidden="true">*</span><input name="qty" type="number" min="0.01" step="any" required></label>
                    <label>{{ __('UoM Qty') }} <span aria-hidden="true">*</span><input name="uom_qty" type="text" list="sj-quantity-options" required></label>
                    <label>{{ __('Harga Satuan (Rp)') }} <span aria-hidden="true">*</span><input name="price" type="number" min="0" step="1" required></label>
                    <label>{{ __('Total Harga (Rp)') }}<input name="total" type="text" readonly tabindex="-1"></label>
                </div>
            </section>

            <section class="sj-edit-section sj-edit-section--tint">
                <h3>{{ __('3. Evaluasi') }}</h3>
                <div class="sj-input-grid sj-input-grid--evaluation">
                    <label>{{ __('Durasi Disetujui') }}<input name="duration_approved" type="number" min="0" step="any"></label>
                    <label>{{ __('UoM Durasi') }}<input name="uom_duration_approved" type="text" list="sj-duration-options"></label>
                    <label>{{ __('Qty Disetujui') }}<input name="qty_approved" type="number" min="0" step="any"></label>
                    <label>{{ __('UoM Qty') }}<input name="uom_qty_approved" type="text" list="sj-quantity-options"></label>
                    <label>{{ __('Harga Satuan Disetujui (Rp)') }}<input name="price_approved" type="number" min="0" step="1"></label>
                    <label>{{ __('Total Harga Disetujui (Rp)') }}<input name="approved_total" type="text" readonly tabindex="-1"></label>
                    <label>{{ __('Status Ajuan') }} <span aria-hidden="true">*</span>
                        <select name="status" required>
                            <option value="Pending">{{ __('Menunggu') }}</option>
                            <option value="Lanjut">{{ __('Disetujui') }}</option>
                            @foreach ($sj['internalStatuses'] as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
                            @endforeach
                            <option value="Batal">{{ __('Dibatalkan') }}</option>
                        </select>
                    </label>
                    <label class="sj-field-primary">{{ __('Proses Pengadaan') }}
                        <select name="process">
                            <option value="">{{ __('Pilih proses') }}</option>
                            @foreach ($sj['processes'] as $process)
                                <option value="{{ $process }}">{{ $process }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </section>
            <details class="sj-edit-section sj-work-notes">
                <summary>{{ __('Rincian pekerjaan dan catatan evaluasi') }}</summary>
                <div>
                    <label>{{ __('Rincian Lingkup Pekerjaan') }}<textarea name="detail" rows="3"></textarea></label>
                    <label>{{ __('Catatan Evaluasi') }}<textarea name="evaluation_note" rows="3"></textarea></label>
                </div>
            </details>
            <p class="sj-form-error" data-sj-edit-error role="alert" hidden></p>
            <aside class="sj-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Data ajuan disimpan langsung ke database. Status Lanjut masuk ke Disetujui, PGO/TS/BMS masuk ke Dikerjakan PGO & TS, dan Batal masuk ke Dibatalkan.') }}</aside>
        </div>

        <footer class="sj-dialog-foot">
            <button type="button" class="sj-btn sj-btn--draft" data-sj-draft>{{ __('Draf') }}</button>
            <button type="button" class="sj-btn sj-btn--light" data-sj-close>{{ __('Batalkan') }}</button>
            <button type="submit" class="sj-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
        </footer>
    </form>
</dialog>

<datalist id="sj-unit-options">
    @foreach ($sj['units'] ?? [] as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
<datalist id="sj-equipment-options">
    @foreach ($sj['equipmentCatalog'] ?? [] as $item)
        <option value="{{ $item['equipment_id'] }}" label="{{ $item['equipment_name'] }}"></option>
    @endforeach
</datalist>
<datalist id="sj-area-options"><option value="Finish Mill"></option><option value="Raw Mill"></option><option value="Kiln"></option><option value="Turbin"></option><option value="Bengkel"></option></datalist>
<datalist id="sj-duration-options"><option value="Hari"></option><option value="Jam"></option><option value="Minggu"></option><option value="Bulan"></option></datalist>
<datalist id="sj-quantity-options"><option value="LOT"></option><option value="UNIT"></option><option value="M2"></option><option value="M3"></option></datalist>
