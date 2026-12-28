<dialog class="sf-dialog sf-dialog--wide" data-sf-modal="edit" aria-labelledby="sf-edit-title">
    <header class="sf-dialog-head">
        <span class="sf-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sf-edit-title">{{ __('Kelola Ajuan Fabrikasi') }}</h2>
            <p>{{ __('Rincian material fabrikasi, scope pekerjaan, dan evaluasi') }}</p>
        </div>
        <span class="sf-dialog-badge" data-sf-edit-mode></span>
        <button type="button" class="sf-icon-btn sf-close" data-sf-close aria-label="{{ __('Tutup kelola ajuan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sf-edit-form" data-sf-edit-form>
        <div class="sf-dialog-body sf-edit-body">
            <section class="sf-edit-section">
                <h3>{{ __('1. Lokasi, Unit Kerja & Kontak User') }}</h3>
                <div class="sf-input-grid sf-input-grid--location">
                    <label>{{ __('Tahun') }} <span aria-hidden="true">*</span>
                        <select name="year" required>
                            @foreach ($sf['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Pabrik') }} <span aria-hidden="true">*</span>
                        <select name="plant" required>
                            <option value="" disabled>{{ __('Pilih pabrik') }}</option>
                            @foreach ($sf['plants'] as $plant)
                                <option value="{{ $plant }}">{{ $plant }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sf-span-2">{{ __('Unit Kerja') }} <span aria-hidden="true">*</span><input name="unit" type="text" list="sf-unit-options" required></label>
                    <label>{{ __('Jenis Ajuan') }} <span aria-hidden="true">*</span>
                        <select name="work_type" required>
                            @foreach ($sf['workTypes'] as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Dikerjakan Oleh') }}
                        <select name="executor">
                            <option value="">{{ __('Pilih eksekutor') }}</option>
                            @foreach ($sf['executors'] ?? ['BMS', 'PKM'] as $exec)
                                <option value="{{ $exec }}">{{ $exec }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('Notifikasi') }}<input name="notification" type="text" placeholder="300002145101"></label>
                    <label>{{ __('Penanggung Jawab User') }}<input name="pic_user" type="text" placeholder="{{ __('Nama PIC unit kerja') }}"></label>
                    <label>{{ __('No. HP') }}<input name="pic_phone" type="tel" placeholder="08xxxxxxxxxx"></label>
                </div>
            </section>

            <section class="sf-edit-section">
                <h3>{{ __('2. Material, Scope Pekerjaan & Spesifikasi Fabrikasi') }}</h3>
                <div class="sf-input-grid sf-input-grid--spec">
                    <label>{{ __('No. Material Master / MDDS') }} <span aria-hidden="true">*</span><input name="material_no" type="text" list="sf-material-options" autocomplete="off" required placeholder="5100017649"></label>
                    <label class="sf-span-2">Short Text Material <span aria-hidden="true">*</span><input name="short_text" type="text" required placeholder="PLATE,STEEL;8X1200X2400MM;A36/SS400"></label>
                    <label>Qty <span aria-hidden="true">*</span><input name="qty" type="number" min="0.01" step="any" required></label>
                    <label>UoM <span aria-hidden="true">*</span><input name="uom" type="text" list="sf-uom-options" required placeholder="EA"></label>
                    <label>{{ __('Harga Satuan (Rp)') }} <span aria-hidden="true">*</span><input name="price" type="number" min="0" step="1" required></label>
                    <label>{{ __('Total Harga (Rp)') }}<input name="total" type="text" readonly tabindex="-1"></label>
                    <label class="sf-span-2">{{ __('Tahap Pengerjaan') }}
                        <select name="stage">
                            @foreach ($sf['stages'] as $stage)
                                <option value="{{ $stage }}">{{ $stage }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sf-span-2">{{ __('Drawing / Gambar Kerja') }}
                        <input type="file" data-sf-drawing accept=".jpg,.jpeg,.png,.webp,.pdf,.dwg">
                        <span class="sf-drawing-meta">
                            <span class="sf-pill sf-pill--pending" data-sf-drawing-status>{{ __('Belum Diunggah') }}</span>
                            <small data-sf-drawing-name></small>
                            <a data-sf-drawing-link target="_blank" rel="noopener noreferrer" hidden>{{ __('Lihat file tersimpan') }}</a>
                        </span>
                    </label>
                    <label class="sf-span-full">
                        <span class="sf-scope-header">
                            <span>{{ __('Scope Pekerjaan') }}</span>
                            <small class="sf-scope-lock" data-sf-scope-lock hidden><i class="bi bi-lock-fill" aria-hidden="true"></i> {{ __('Hanya baca saat evaluasi') }}</small>
                        </span>
                        <textarea name="scope_of_work" rows="3" placeholder="{{ __('Jelaskan lingkup pekerjaan fabrikasi secara rinci') }}"></textarea>
                    </label>
                </div>

                <div class="sf-material-box">
                    <div class="sf-material-head">
                        <div>
                            <h4>{{ __('Rincian Kebutuhan Material') }}</h4>
                            <p>{{ __('Opsional — jika diisi, Total Harga otomatis dihitung dari jumlah seluruh rincian material.') }}</p>
                        </div>
                        <div class="sf-material-tools">
                            <span class="sf-material-sum">{{ __('Total Material:') }} <strong data-sf-materials-total>Rp 0</strong></span>
                            <button type="button" class="sf-btn sf-btn--teal" data-sf-add-material><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Material') }}</button>
                        </div>
                    </div>
                    <div class="sf-material-rows" data-sf-materials></div>
                </div>
            </section>

            <section class="sf-edit-section sf-edit-section--tint">
                <h3>{{ __('3. Evaluasi Tim OVH') }}</h3>
                <div class="sf-eval-grid">
                    <div class="sf-eval-fields">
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
                    <label class="sf-eval-note">{{ __('Catatan Evaluasi') }}<textarea name="evaluation_note" rows="5" placeholder="{{ __('Tuliskan catatan evaluasi fabrikasi') }}"></textarea></label>
                </div>
            </section>

            <details class="sf-edit-section sf-work-notes">
                <summary>{{ __('Rincian teknis BOM, PO, dan spesifikasi lengkap') }}</summary>
                <div class="sf-tech-body">
                    <div class="sf-input-grid sf-input-grid--tech">
                        <label>{{ __('Unit Pabrik') }}<input name="plant_section" type="text"></label>
                        <label class="sf-span-2">{{ __('Program Kerja') }}<input name="program" type="text"></label>
                        <label>ID Equipment BOM<input name="equipment_id" type="text" list="sf-equipment-options" autocomplete="off"></label>
                        <label>Qty Equipment<input name="qty_bom" type="number" min="0" step="any"></label>
                        <label>UoM BOM<input name="uom_bom" type="text" list="sf-uom-options"></label>
                        <label>MRP<input name="mrp_type" type="text"></label>
                        <label>RIF<input name="rif" type="text"></label>
                        <label>Order<input name="order" type="text"></label>
                        <label>{{ __('No. Reservasi') }}<input name="reservation" type="text"></label>
                        <label>Material Group<input name="mat_group" type="text"></label>
                        <label>{{ __('Umur Pakai (Bulan)') }}<input name="lifetime" type="number" min="0"></label>
                        <label>PO Number<input name="po_ref" type="text"></label>
                        <label>{{ __('Tanggal PO') }}<input name="po_date" type="date"></label>
                        <label>{{ __('Estimasi Pemakaian') }}<input name="usage_plan" type="text"></label>
                    </div>
                    <label>{{ __('Long Text / Spesifikasi Lengkap') }}<textarea name="long_text" rows="3"></textarea></label>
                </div>
            </details>

            <p class="sf-form-error" data-sf-edit-error role="alert" hidden></p>
            <aside class="sf-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Data ajuan fabrikasi dan rincian kebutuhan material disimpan langsung ke database.') }}</aside>
        </div>

        <footer class="sf-dialog-foot">
            <button type="submit" class="sf-btn sf-btn--draft" data-sf-draft formnovalidate>{{ __('Draf') }}</button>
            <button type="button" class="sf-btn sf-btn--light" data-sf-close>{{ __('Batalkan') }}</button>
            <button type="submit" class="sf-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
        </footer>
    </form>
</dialog>

<template data-sf-material-template>
    <div class="sf-material-row" data-sf-material-row>
        <label>{{ __('No. Material') }}<input type="text" data-mat-field="material_no" list="sf-material-options" placeholder="5100017649"></label>
        <label class="sf-material-desc">{{ __('Deskripsi Material') }} <span aria-hidden="true">*</span><input type="text" data-mat-field="description" placeholder="PLATE,STEEL;8X1200X2400MM"></label>
        <label>Qty <span aria-hidden="true">*</span><input type="number" data-mat-field="qty" min="0.01" step="any" value="1"></label>
        <label>UoM<input type="text" data-mat-field="uom" list="sf-uom-options" value="EA"></label>
        <label>{{ __('Harga Satuan (Rp)') }}<input type="number" data-mat-field="unit_price" min="0" step="1" value="0"></label>
        <label>{{ __('Total (Rp)') }}<input type="text" data-mat-field="total" readonly tabindex="-1"></label>
        <button type="button" class="sf-icon-btn sf-action-delete sf-material-remove" data-sf-remove-material aria-label="{{ __('Hapus baris material') }}" title="{{ __('Hapus baris material') }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
    </div>
</template>

<datalist id="sf-unit-options">
    @foreach ($sf['units'] ?? [] as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
<datalist id="sf-equipment-options">
    @foreach ($sf['equipmentCatalog'] ?? [] as $item)
        <option value="{{ $item['equipment_id'] }}" label="{{ $item['equipment_description'] }}"></option>
    @endforeach
</datalist>
<datalist id="sf-material-options">
    @foreach ($sf['materialCatalog'] ?? [] as $item)
        <option value="{{ $item['material_no'] }}" label="{{ $item['short_text'] }}"></option>
    @endforeach
</datalist>
<datalist id="sf-uom-options"><option value="EA"></option><option value="PCS"></option><option value="SET"></option><option value="UNIT"></option><option value="KG"></option><option value="M2"></option><option value="LOT"></option></datalist>
