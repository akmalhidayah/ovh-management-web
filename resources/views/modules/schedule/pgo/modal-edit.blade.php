<dialog class="sp-dialog sp-dialog--wide" data-sp-modal="edit" aria-labelledby="sp-edit-title">
    <header class="sp-dialog-head">
        <span class="sp-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sp-edit-title">{{ __('Kelola Ajuan PGO') }}</h2>
            <p>{{ __('Rincian pekerjaan PGO & TS, foto lokasi, scope pekerjaan, dan evaluasi') }}</p>
        </div>
        <span class="sp-dialog-badge" data-sp-edit-mode></span>
        <button type="button" class="sp-icon-btn sp-close" data-sp-close aria-label="{{ __('Tutup kelola ajuan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sp-edit-form" data-sp-edit-form>
        <div class="sp-dialog-body sp-edit-body">
            <section class="sp-edit-section">
                <h3>{{ __('1. Lokasi, Unit Kerja & Eksekutor') }}</h3>
                <div class="sp-input-grid sp-input-grid--location">
                    <label>{{ __('Tahun') }} <span aria-hidden="true">*</span>
                        <select name="year" required>
                            @foreach ($sp['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                        <select name="plant" required>
                            <option value="" disabled>{{ __('Pilih pabrik') }}</option>
                            @foreach ($sp['plants'] as $plant)
                                <option value="{{ $plant }}">{{ $plant }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sp-span-2">{{ __('Unit Kerja') }} <span aria-hidden="true">*</span><input name="unit" type="text" list="sp-unit-options" required></label>
                    <label>{{ __('Eksekutor') }} <span aria-hidden="true">*</span>
                        <select name="executor" required>
                            @foreach ($sp['executors'] ?? ['PGO', 'TS'] as $exec)
                                <option value="{{ $exec }}">{{ $exec }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Notifikasi') }}<input name="notification" type="text" placeholder="4000018211"></label>
                    <label>{{ __('Tahap Ajuan') }}
                        <select name="stage">
                            <option value="">{{ __('Pilih tahap') }}</option>
                            @foreach ($sp['stages'] as $stage)
                                <option value="{{ $stage }}">{{ $stage }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </section>

            <section class="sp-edit-section">
                <h3>{{ __('2. Kebutuhan Material, Scope Pekerjaan & Lampiran') }}</h3>
                <div class="sp-input-grid sp-input-grid--spec">
                    <label>{{ __('No. Material') }} <span aria-hidden="true">*</span><input name="material_no" type="text" list="sp-material-options" autocomplete="off" required placeholder="6100024101"></label>
                    <label class="sp-span-2">Short Text Material / Pekerjaan <span aria-hidden="true">*</span><input name="short_text" type="text" required></label>
                    <label>{{ __('Hari') }}<input name="days" type="number" min="0" step="any" placeholder="0"></label>
                    <label>Qty <span aria-hidden="true">*</span><input name="qty" type="number" min="0.01" step="any" required></label>
                    <label>UoM <span aria-hidden="true">*</span><input name="uom" type="text" list="sp-uom-options" required placeholder="SET"></label>
                    <label>{{ __('Harga Satuan (Rp)') }} <span aria-hidden="true">*</span><input name="price" type="number" min="0" step="1" required></label>
                    <label>{{ __('Total Harga (Rp)') }}<input name="total" type="text" readonly tabindex="-1"></label>
                    <label class="sp-span-2">{{ __('Foto Lokasi Pekerjaan') }}
                        <input type="file" data-sp-location-photo accept=".jpg,.jpeg,.png,.webp">
                        <span class="sp-file-meta">
                            <small data-sp-location-photo-name></small>
                            <a data-sp-location-photo-link target="_blank" rel="noopener noreferrer" hidden>{{ __('Lihat foto tersimpan') }}</a>
                        </span>
                    </label>
                    <label class="sp-span-2">{{ __('Drawing / Lampiran Teknis') }}
                        <input type="file" data-sp-drawing accept=".jpg,.jpeg,.png,.webp,.pdf,.dwg">
                        <span class="sp-file-meta">
                            <small data-sp-drawing-name></small>
                            <a data-sp-drawing-link target="_blank" rel="noopener noreferrer" hidden>{{ __('Lihat file tersimpan') }}</a>
                        </span>
                    </label>
                    <label class="sp-span-full">
                        <span class="sp-scope-header">
                            <span>{{ __('Scope Pekerjaan') }}</span>
                            <small class="sp-scope-lock" data-sp-scope-lock hidden><i class="bi bi-lock-fill" aria-hidden="true"></i> {{ __('Hanya baca saat evaluasi') }}</small>
                        </span>
                        <textarea name="scope_of_work" rows="3" placeholder="{{ __('Jelaskan lingkup pekerjaan PGO & TS secara rinci') }}"></textarea>
                    </label>
                </div>
            </section>

            <section class="sp-edit-section sp-edit-section--tint">
                <h3>{{ __('3. Evaluasi Tim PGO / OVH') }}</h3>
                <div class="sp-eval-grid">
                    <div class="sp-eval-fields">
                        <label>{{ __('Status Ajuan') }} <span aria-hidden="true">*</span>
                            <select name="status" required>
                                <option value="Pending">{{ __('Menunggu') }}</option>
                                <option value="Lanjut">{{ __('Disetujui') }}</option>
                                <option value="Batal">{{ __('Dibatalkan') }}</option>
                            </select>
                        </label>
                        <label>{{ __('Status BOM') }}
                            <select name="bom_status"><option value="OK">OK</option><option value="NO">NO</option></select>
                        </label>
                        <label>{{ __('Qty Disetujui') }}<input name="qty_approved" type="number" min="0" step="any"></label>
                        <label>{{ __('Harga Disetujui (Rp)') }}<input name="price_approved" type="number" min="0" step="1"></label>
                        <label>{{ __('Total Disetujui (Rp)') }}<input name="approved_total" type="text" readonly tabindex="-1"></label>
                        <label>PIC Evaluator<input name="pic" type="text"></label>
                    </div>
                    <label class="sp-eval-note">{{ __('Catatan Evaluasi') }}<textarea name="evaluation_note" rows="5" placeholder="{{ __('Tuliskan catatan evaluasi PGO & TS') }}"></textarea></label>
                </div>
            </section>

            <details class="sp-edit-section sp-work-notes">
                <summary>{{ __('Rincian teknis BOM, PO, dan lingkup lengkap') }}</summary>
                <div class="sp-tech-body">
                    <div class="sp-input-grid sp-input-grid--tech">
                        <label>{{ __('Unit Pabrik') }}<input name="plant_section" type="text"></label>
                        <label>{{ __('Lokasi Fungsional') }}<input name="functional_location" type="text"></label>
                        <label>ID Equipment BOM<input name="equipment_id" type="text" list="sp-equipment-options" autocomplete="off"></label>
                        <label>MRP<input name="mrp_type" type="text"></label>
                        <label class="sp-span-2">{{ __('Program Kerja') }}<input name="program" type="text"></label>
                        <label>Order<input name="order" type="text"></label>
                        <label>{{ __('No. Reservasi') }}<input name="reservation" type="text"></label>
                        <label>PO Number<input name="po_ref" type="text"></label>
                        <label>{{ __('Tanggal PO') }}<input name="po_date" type="date"></label>
                        <label class="sp-span-2">{{ __('Estimasi Pemakaian') }}<input name="usage_plan" type="text"></label>
                    </div>
                    <label>{{ __('Long Text / Spesifikasi Lengkap') }}<textarea name="long_text" rows="3"></textarea></label>
                </div>
            </details>

            <p class="sp-form-error" data-sp-edit-error role="alert" hidden></p>
            <aside class="sp-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Data ajuan PGO & TS, foto lokasi pekerjaan, dan drawing disimpan langsung ke database.') }}</aside>
        </div>

        <footer class="sp-dialog-foot">
            <button type="submit" class="sp-btn sp-btn--draft" data-sp-draft formnovalidate>{{ __('Draf') }}</button>
            <button type="button" class="sp-btn sp-btn--light" data-sp-close>{{ __('Batalkan') }}</button>
            <button type="submit" class="sp-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
        </footer>
    </form>
</dialog>

<datalist id="sp-unit-options">
    @foreach ($sp['units'] ?? [] as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
<datalist id="sp-equipment-options">
    @foreach ($sp['equipmentCatalog'] ?? [] as $item)
        <option value="{{ $item['equipment_id'] }}" label="{{ $item['equipment_description'] }}"></option>
    @endforeach
</datalist>
<datalist id="sp-material-options">
    @foreach ($sp['materialCatalog'] ?? [] as $item)
        <option value="{{ $item['material_no'] }}" label="{{ $item['short_text'] }}"></option>
    @endforeach
</datalist>
<datalist id="sp-uom-options"><option value="SET"></option><option value="PCS"></option><option value="BAG"></option><option value="UNIT"></option><option value="EA"></option><option value="LOT"></option></datalist>
