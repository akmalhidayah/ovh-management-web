<dialog class="sf-dialog sf-dialog--wide" data-sf-modal="edit" aria-labelledby="sf-edit-title">
    <header class="sf-dialog-head">
        <span class="sf-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sf-edit-title">{{ __('Kelola Ajuan Fabrikasi') }}</h2>
            <p>{{ __('Rincian material fabrikasi, spesifikasi, dan evaluasi') }}</p>
        </div>
        <span class="sf-dialog-badge" data-sf-edit-mode></span>
        <button type="button" class="sf-icon-btn sf-close" data-sf-close aria-label="{{ __('Tutup kelola ajuan') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sf-edit-form" data-sf-edit-form>
        <div class="sf-dialog-body sf-edit-body">
            <section class="sf-edit-section">
                <h3>{{ __('1. Lokasi & Unit Kerja') }}</h3>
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
                    <label>{{ __('Notifikasi') }}<input name="notification" type="text" placeholder="300002145101"></label>
                </div>
            </section>

            <section class="sf-edit-section">
                <h3>{{ __('2. Material & Spesifikasi Fabrikasi') }}</h3>
                <div class="sf-input-grid sf-input-grid--spec">
                    <label>{{ __('No. Material Master / MDDS') }} <span aria-hidden="true">*</span><input name="material_no" type="text" required placeholder="5100017649"></label>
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
                        <input type="file" data-sf-drawing accept="image/*,.pdf,.dwg">
                        <small data-sf-drawing-name></small>
                    </label>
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
                        <label>ID Equipment BOM<input name="equipment_id" type="text"></label>
                        <label>MRP<input name="mrp_type" type="text"></label>
                        <label>RIF<input name="rif" type="text"></label>
                        <label>Order<input name="order" type="text"></label>
                        <label>{{ __('No. Reservasi') }}<input name="reservation" type="text"></label>
                        <label>Material Group<input name="mat_group" type="text"></label>
                        <label>PO Number<input name="po_ref" type="text"></label>
                        <label>{{ __('Tanggal PO') }}<input name="po_date" type="date"></label>
                        <label>{{ __('Estimasi Pemakaian') }}<input name="usage_plan" type="text"></label>
                    </div>
                    <label>{{ __('Long Text / Spesifikasi Lengkap') }}<textarea name="long_text" rows="3"></textarea></label>
                </div>
            </details>

            <p class="sf-form-error" data-sf-edit-error role="alert" hidden></p>
            <aside class="sf-info"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('Pastikan spesifikasi material dan jumlah kebutuhan sudah benar. Perubahan berlaku selama halaman ini terbuka.') }}</aside>
        </div>

        <footer class="sf-dialog-foot">
            <button type="submit" class="sf-btn sf-btn--draft" data-sf-draft formnovalidate>{{ __('Draf') }}</button>
            <button type="button" class="sf-btn sf-btn--light" data-sf-close>{{ __('Batalkan') }}</button>
            <button type="submit" class="sf-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan') }}</button>
        </footer>
    </form>
</dialog>

<datalist id="sf-unit-options">
    @foreach (array_unique(array_column($sf['budgets'], 'unit')) as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
<datalist id="sf-uom-options"><option value="EA"></option><option value="PCS"></option><option value="SET"></option><option value="UNIT"></option><option value="KG"></option><option value="M2"></option><option value="LOT"></option></datalist>
