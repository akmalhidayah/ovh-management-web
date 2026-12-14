<dialog class="sc-dialog sc-dialog--wide" data-sc-modal="edit" aria-labelledby="sc-edit-title">
    <header class="sc-dialog-head">
        <span class="sc-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sc-edit-title">Kelola Ajuan Capex</h2>
            <p>Edit ajuan sesuai dengan kebutuhan</p>
        </div>
        <span class="sc-dialog-badge" data-sc-edit-mode></span>
        <button type="button" class="sc-icon-btn sc-close" data-sc-close aria-label="Tutup kelola ajuan"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sc-edit-form" data-sc-edit-form>
        <div class="sc-dialog-body sc-edit-body">
            <section class="sc-edit-section">
                <h3>1. Lokasi &amp; Unit Kerja</h3>
                <div class="sc-input-grid sc-input-grid--location">
                    <label>Tahun <span aria-hidden="true">*</span>
                        <select name="year" required>
                            @foreach ($sc['years'] as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Pabrik <span aria-hidden="true">*</span>
                        <select name="plant" required>
                            <option value="" disabled>Pilih pabrik</option>
                            @foreach ($sc['plants'] as $plant)
                                <option value="{{ $plant }}">{{ $plant }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sc-span-2">Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sc-unit-options" required></label>
                    <label class="sc-span-2">Judul Project<input name="project" type="text" placeholder="Contoh: ST-5 REPLACE PART CRUSHER T5 LC 521.CR01"></label>
                </div>
            </section>

            <section class="sc-edit-section">
                <h3>2. Order Permintaan</h3>
                <div class="sc-order-items" data-sc-order-items></div>
                <div class="sc-order-actions">
                    <button type="button" class="sc-btn sc-btn--teal" data-sc-add-item><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambahkan</button>
                </div>
            </section>

            <section class="sc-edit-section sc-edit-section--tint">
                <h3>3. Evaluasi</h3>
                <div class="sc-eval-grid">
                    <div class="sc-eval-fields">
                        <label>Status Ajuan <span aria-hidden="true">*</span>
                            <select name="status" required>
                                <option value="Pending">Menunggu</option>
                                <option value="Lanjut">Disetujui</option>
                                <option value="Batal">Dibatalkan</option>
                            </select>
                        </label>
                        <label>Proses Pengadaan <span aria-hidden="true">*</span>
                            <select name="process">
                                <option value="">Pilih proses</option>
                                @foreach ($sc['processes'] as $process)
                                    <option value="{{ $process }}">{{ $process }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Status BOM
                            <select name="bom_status"><option value="OK">OK</option><option value="NO">NO</option></select>
                        </label>
                        <label>MRP<input name="mrp_type" type="text" list="sc-mrp-options" placeholder="M01"></label>
                        <label>RIF<input name="rif" type="text" list="sc-rif-options" placeholder="R01"></label>
                        <label>Qty Disetujui<input name="qty_approved" type="number" min="0" step="any"></label>
                        <label>Harga Disetujui (Rp)<input name="price_approved" type="number" min="0" step="1"></label>
                        <label>Total Disetujui (Rp)<input name="approved_total" type="text" readonly tabindex="-1"></label>
                    </div>
                    <label class="sc-eval-note">Catatan <span aria-hidden="true">*</span><textarea name="evaluation_note" rows="5" placeholder="Tuliskan catatan evaluasi tim overhaul"></textarea></label>
                </div>
            </section>

            <details class="sc-edit-section sc-work-notes">
                <summary>Rincian teknis BOM, PO, dan lampiran</summary>
                <div class="sc-tech-body">
                    <div class="sc-input-grid sc-input-grid--tech">
                        <label>Unit Pabrik<input name="plant_section" type="text"></label>
                        <label>Lokasi Fungsional<input name="functional_location" type="text"></label>
                        <label>ID Equipment BOM<input name="equipment_id" type="text"></label>
                        <label>Qty Equipment<input name="qty_bom" type="number" min="0" step="any"></label>
                        <label>UoM BOM<input name="uom_bom" type="text" list="sc-uom-options"></label>
                        <label>Umur Pakai (Bulan)<input name="lifetime" type="number" min="0"></label>
                        <label>Estimasi Pemakaian<input name="usage_plan" type="text"></label>
                        <label>Notifikasi<input name="notification" type="text"></label>
                        <label>Order<input name="order" type="text"></label>
                        <label>No. Reservasi<input name="reservation" type="text"></label>
                        <label>Material Group<input name="mat_group" type="text"></label>
                        <label>Pengiriman (Bulan)<input name="delivery" type="number" min="0"></label>
                        <label>Garansi (Bulan)<input name="warranty" type="number" min="0"></label>
                        <label>Jenis Garansi<input name="warranty_type" type="text"></label>
                        <label>Bukti Asal Barang<input name="coo" type="text"></label>
                        <label>PO Number<input name="po_ref" type="text"></label>
                        <label>Tanggal PO<input name="po_date" type="date"></label>
                        <label>PIC Evaluator<input name="pic" type="text"></label>
                        <label class="sc-span-2">Tautan Pembelian<input name="link" type="url" placeholder="https://"></label>
                        <label class="sc-span-2">Drawing / Foto
                            <input type="file" data-sc-drawing accept="image/*,.pdf,.dwg">
                            <small data-sc-drawing-name></small>
                        </label>
                    </div>
                    <label>Long Text / Spesifikasi Lengkap<textarea name="long_text" rows="3"></textarea></label>
                </div>
            </details>

            <p class="sc-form-error" data-sc-edit-error role="alert" hidden></p>
            <aside class="sc-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Pastikan data yang dimasukkan sudah benar sebelum menyimpan. Perubahan ajuan berlaku selama halaman ini terbuka.</aside>
        </div>

        <footer class="sc-dialog-foot">
            <button type="submit" class="sc-btn sc-btn--draft" data-sc-draft formnovalidate>Draf</button>
            <button type="button" class="sc-btn sc-btn--light" data-sc-close>Batalkan</button>
            <button type="submit" class="sc-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
        </footer>
    </form>
</dialog>

<template data-sc-order-template>
    <div class="sc-order-row" data-sc-order-row>
        <label>No. Item Master <span aria-hidden="true">*</span><input type="text" data-item-field="material_no" required placeholder="1000293841"></label>
        <label class="sc-order-spec">Spesifikasi / Short Text <span aria-hidden="true">*</span><input type="text" data-item-field="short_text" required placeholder="HAMMER FOR LIMESTONE CRUSHER 80D160 TK520"></label>
        <label>Quantity <span aria-hidden="true">*</span><input type="number" data-item-field="qty" min="0.01" step="any" required></label>
        <label>UoM <span aria-hidden="true">*</span><input type="text" data-item-field="uom" list="sc-uom-options" required placeholder="EA"></label>
        <label>Harga Satuan (Rp) <span aria-hidden="true">*</span><input type="number" data-item-field="price" min="0" step="1" required></label>
        <label>Total Harga (Rp)<input type="text" data-item-field="total" readonly tabindex="-1"></label>
        <button type="button" class="sc-icon-btn sc-action-delete sc-order-remove" data-sc-remove-item aria-label="Hapus baris item" title="Hapus baris item"><i class="bi bi-trash3" aria-hidden="true"></i></button>
    </div>
</template>

<datalist id="sc-unit-options">
    @foreach (array_unique(array_column($sc['budgets'], 'unit')) as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
<datalist id="sc-uom-options"><option value="EA"></option><option value="PCE"></option><option value="PCS"></option><option value="UNIT"></option><option value="SET"></option><option value="BAG"></option><option value="MTR"></option><option value="TON"></option><option value="LOT"></option></datalist>
<datalist id="sc-mrp-options"><option value="M01"></option><option value="M02"></option><option value="M03"></option></datalist>
<datalist id="sc-rif-options"><option value="R01"></option><option value="R02"></option><option value="R03"></option></datalist>
