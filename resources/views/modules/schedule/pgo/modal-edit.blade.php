<dialog class="sp-dialog sp-dialog--wide" data-sp-modal="edit" aria-labelledby="sp-edit-title">
    <header class="sp-dialog-head">
        <span class="sp-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sp-edit-title">Kelola Ajuan PGO</h2>
            <p>Rincian pekerjaan, kebutuhan material, dan evaluasi PGO</p>
        </div>
        <span class="sp-dialog-badge" data-sp-edit-mode></span>
        <button type="button" class="sp-icon-btn sp-close" data-sp-close aria-label="Tutup kelola ajuan"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sp-edit-form" data-sp-edit-form>
        <div class="sp-dialog-body sp-edit-body">
            <section class="sp-edit-section">
                <h3>1. Lokasi &amp; Unit Kerja</h3>
                <div class="sp-input-grid sp-input-grid--location">
                    <label>Tahun <span aria-hidden="true">*</span>
                        <select name="year" required>
                            @foreach ($sp['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Pabrik <span aria-hidden="true">*</span>
                        <select name="plant" required>
                            <option value="" disabled>Pilih pabrik</option>
                            @foreach ($sp['plants'] as $plant)
                                <option value="{{ $plant }}">{{ $plant }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sp-span-2">Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sp-unit-options" required></label>
                    <label>Notifikasi<input name="notification" type="text" placeholder="4000018211"></label>
                    <label>Tahap Ajuan
                        <select name="stage">
                            <option value="">Pilih tahap</option>
                            @foreach ($sp['stages'] as $stage)
                                <option value="{{ $stage }}">{{ $stage }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </section>

            <section class="sp-edit-section">
                <h3>2. Kebutuhan Material &amp; Pekerjaan PGO</h3>
                <div class="sp-input-grid sp-input-grid--spec">
                    <label>No. Material <span aria-hidden="true">*</span><input name="material_no" type="text" required placeholder="6100024101"></label>
                    <label class="sp-span-2">Short Text Material / Pekerjaan <span aria-hidden="true">*</span><input name="short_text" type="text" required></label>
                    <label>Qty <span aria-hidden="true">*</span><input name="qty" type="number" min="0.01" step="any" required></label>
                    <label>UoM <span aria-hidden="true">*</span><input name="uom" type="text" list="sp-uom-options" required placeholder="SET"></label>
                    <label>Harga Satuan (Rp) <span aria-hidden="true">*</span><input name="price" type="number" min="0" step="1" required></label>
                    <label>Total Harga (Rp)<input name="total" type="text" readonly tabindex="-1"></label>
                    <label class="sp-span-2">Drawing / Lampiran
                        <input type="file" data-sp-drawing accept="image/*,.pdf,.dwg">
                        <small data-sp-drawing-name></small>
                    </label>
                </div>
            </section>

            <section class="sp-edit-section sp-edit-section--tint">
                <h3>3. Evaluasi Tim PGO / OVH</h3>
                <div class="sp-eval-grid">
                    <div class="sp-eval-fields">
                        <label>Status Ajuan <span aria-hidden="true">*</span>
                            <select name="status" required>
                                <option value="Pending">Menunggu</option>
                                <option value="Lanjut">Disetujui</option>
                                <option value="Batal">Dibatalkan</option>
                            </select>
                        </label>
                        <label>Status BOM
                            <select name="bom_status"><option value="OK">OK</option><option value="NO">NO</option></select>
                        </label>
                        <label>Qty Disetujui<input name="qty_approved" type="number" min="0" step="any"></label>
                        <label>Harga Disetujui (Rp)<input name="price_approved" type="number" min="0" step="1"></label>
                        <label>Total Disetujui (Rp)<input name="approved_total" type="text" readonly tabindex="-1"></label>
                        <label>PIC Evaluator<input name="pic" type="text"></label>
                    </div>
                    <label class="sp-eval-note">Catatan Evaluasi<textarea name="evaluation_note" rows="5" placeholder="Tuliskan catatan evaluasi PGO"></textarea></label>
                </div>
            </section>

            <details class="sp-edit-section sp-work-notes">
                <summary>Rincian teknis BOM, PO, dan lingkup lengkap</summary>
                <div class="sp-tech-body">
                    <div class="sp-input-grid sp-input-grid--tech">
                        <label>Unit Pabrik<input name="plant_section" type="text"></label>
                        <label>Lokasi Fungsional<input name="functional_location" type="text"></label>
                        <label>ID Equipment BOM<input name="equipment_id" type="text"></label>
                        <label>MRP<input name="mrp_type" type="text"></label>
                        <label class="sp-span-2">Program Kerja<input name="program" type="text"></label>
                        <label>Order<input name="order" type="text"></label>
                        <label>No. Reservasi<input name="reservation" type="text"></label>
                        <label>PO Number<input name="po_ref" type="text"></label>
                        <label>Tanggal PO<input name="po_date" type="date"></label>
                        <label class="sp-span-2">Estimasi Pemakaian<input name="usage_plan" type="text"></label>
                    </div>
                    <label>Long Text / Spesifikasi Lengkap<textarea name="long_text" rows="3"></textarea></label>
                </div>
            </details>

            <p class="sp-form-error" data-sp-edit-error role="alert" hidden></p>
            <aside class="sp-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Pastikan data yang dimasukkan sudah benar sebelum menyimpan. Perubahan berlaku selama halaman ini terbuka.</aside>
        </div>

        <footer class="sp-dialog-foot">
            <button type="submit" class="sp-btn sp-btn--draft" data-sp-draft formnovalidate>Draf</button>
            <button type="button" class="sp-btn sp-btn--light" data-sp-close>Batalkan</button>
            <button type="submit" class="sp-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
        </footer>
    </form>
</dialog>

<datalist id="sp-unit-options">
    @foreach (array_unique(array_column($sp['budgets'], 'unit')) as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
<datalist id="sp-uom-options"><option value="SET"></option><option value="PCS"></option><option value="BAG"></option><option value="UNIT"></option><option value="EA"></option><option value="LOT"></option></datalist>
