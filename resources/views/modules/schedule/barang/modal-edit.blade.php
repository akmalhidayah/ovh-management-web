<dialog class="sb-dialog sb-dialog--wide" data-sb-modal="edit" aria-labelledby="sb-edit-title">
    <header class="sb-dialog-head">
        <span class="sb-dialog-icon"><i class="bi bi-pencil" aria-hidden="true"></i></span>
        <div>
            <h2 id="sb-edit-title">Kelola Ajuan Barang</h2>
            <p>Rincian material dan evaluasi ajuan</p>
        </div>
        <span class="sb-dialog-badge" data-sb-edit-mode></span>
        <button type="button" class="sb-icon-btn sb-close" data-sb-close aria-label="Tutup kelola ajuan"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <form class="sb-edit-form" data-sb-edit-form>
        <div class="sb-dialog-body sb-edit-body">
            <section class="sb-edit-section sb-edit-section--tint">
                <h3>1. BOM</h3>
                <div class="sb-input-grid">
                    <label>Tahun<input name="year" type="text" readonly></label>
                    <label class="sb-span-2">Unit Kerja <span aria-hidden="true">*</span><input name="unit" type="text" list="sb-unit-options" required></label>
                    <label>Unit Pabrik<input name="plant_section" type="text"></label>
                    <label>Pabrik <span aria-hidden="true">*</span>
                        <select name="plant" required>
                            <option value="" disabled>Pilih pabrik</option>
                            @foreach ($sb['plants'] as $plant)
                                <option value="{{ $plant }}">{{ $plant }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="sb-span-3">Program Kerja<input name="program" type="text"></label>
                    <label class="sb-span-2">Lokasi Fungsional<input name="functional_location" type="text"></label>
                    <label class="sb-span-2">Deskripsi Peralatan<input name="equipment_description" type="text"></label>
                    <label>ID Peralatan<input name="equipment_id" type="text"></label>
                    <label>Jumlah Peralatan (BOM)<input name="qty_bom" type="number" min="0" step="any"></label>
                    <label>Satuan<input name="uom_bom" type="text"></label>
                    <label>Umur Pakai (Bulan)<input name="lifetime" type="number" min="0"></label>
                    <label>Estimasi Waktu Pemakaian Suku Cadang<input name="usage_plan" type="text"></label>
                    <label>Grup Material<input name="mat_group" type="text"></label>
                    <label>Deskripsi Material Grup<input name="mat_group_description" type="text"></label>
                    <label>MRP / Tipe<input name="mrp_type" type="text"></label>
                </div>
            </section>

            <section class="sb-edit-section">
                <h3>2. Spesifikasi</h3>
                <div class="sb-spec-grid">
                    <div class="sb-input-grid sb-input-grid--spec">
                        <label>No. Notifikasi<input name="notification" type="text"></label>
                        <label>No. Perintah Kerja<input name="order" type="text"></label>
                        <label>No. Reservasi<input name="reservation" type="text"></label>
                        <label>No. Material Master<input name="material_no" type="text"></label>
                        <label class="sb-span-2">Deskripsi Singkat Material <span aria-hidden="true">*</span><input name="short_text" type="text" required></label>
                        <label>Jumlah Kebutuhan <span aria-hidden="true">*</span><input name="qty" type="number" min="0.01" step="any" required></label>
                        <label>Satuan<input name="uom" type="text"></label>
                        <label>Penggunaan Merek
                            <select name="brand_policy">
                                <option value="">Pilih ketentuan</option>
                                <option value="Open Brand">Merek Bebas</option>
                                <option value="Specific Brand">Merek Tertentu</option>
                            </select>
                        </label>
                        <label>Referensi Merek<input name="brand_reference" type="text"></label>
                        <label>Jangka Waktu Pengiriman (Bulan)<input name="delivery" type="number" min="0"></label>
                        <label>Masa Garansi (Bulan)<input name="warranty" type="number" min="0"></label>
                        <label class="sb-span-2">Jenis Garansi<input name="warranty_type" type="text"></label>
                        <label class="sb-span-2">Bukti Asal Barang<input name="coo" type="text"></label>
                        <label class="sb-span-2">Kelengkapan Dokumen<input name="documents" type="text"></label>
                        <div class="sb-span-full">
                            <span class="sb-file-label" id="sb-drawing-label">Gambar/Foto</span>
                            <div class="sb-file-control">
                                <input type="file" id="sb-drawing" class="visually-hidden" data-sb-drawing accept="image/*,.pdf,.dwg"
                                       aria-labelledby="sb-drawing-action sb-drawing-label" aria-describedby="sb-drawing-name">
                                <label for="sb-drawing" id="sb-drawing-action" class="sb-btn sb-btn--light"><i class="bi bi-folder2-open" aria-hidden="true"></i> Pilih Berkas</label>
                                <small id="sb-drawing-name" data-sb-drawing-name aria-live="polite">Belum ada berkas dipilih</small>
                            </div>
                        </div>
                    </div>
                    <label class="sb-long-text">Deskripsi Lengkap Material<textarea name="long_text" rows="6"></textarea></label>
                </div>
            </section>

            <section class="sb-edit-section">
                <h3>3. Harga Perkiraan Perancang (HPP)</h3>
                <div class="sb-input-grid">
                    <label class="sb-span-2">No. PO<input name="po_ref" type="text"></label>
                    <label class="sb-span-2">Tanggal PO<input name="po_date" type="date"></label>
                    <label class="sb-span-2">Harga Satuan (Rp) <span aria-hidden="true">*</span><input name="price" type="number" min="0" step="1" required></label>
                    <label class="sb-span-4">Tautan Pembelian E-Commerce/RFI<input name="link" type="url" placeholder="https://"></label>
                </div>
            </section>

            <div class="sb-edit-last">
                <section class="sb-edit-section">
                    <h3>4. Total Rencana Anggaran</h3>
                    <div class="sb-input-grid sb-input-grid--total">
                        <label>Jumlah<input name="qty_price" type="text" readonly tabindex="-1"></label>
                        <label>Total Harga (Rp)<input name="total" type="text" readonly tabindex="-1"></label>
                    </div>
                </section>
                <section class="sb-edit-section sb-edit-section--tint">
                    <h3>5. Evaluasi</h3>
                    <div class="sb-input-grid sb-input-grid--spec">
                        <label>Status BOM<select name="bom_status"><option value="OK">Sesuai</option><option value="NO">Tidak Sesuai</option></select></label>
                        <label>Kategori Material<input name="material_category" type="text"></label>
                        <label>Jumlah Disetujui<input name="qty_approved" type="number" min="0" step="any"></label>
                        <label>Harga Satuan Disetujui (Rp)<input name="price_approved" type="number" min="0" step="1"></label>
                        <label>Total Harga Disetujui (Rp)<input name="approved_total" type="text" readonly tabindex="-1"></label>
                        <label>Status Ajuan
                            <select name="status"><option value="Pending">Menunggu</option><option value="Lanjut">Disetujui</option><option value="Batal">Dibatalkan</option></select>
                        </label>
                        <label>Kategori Ajuan
                            <select name="category">
                                <option value="Critical Sparepart">Suku Cadang Kritis</option>
                                <option value="Consumable">Barang Habis Pakai</option>
                                <option value="Capital Spare">Suku Cadang Kapital</option>
                                <option value="Insurance Spare">Suku Cadang Siaga</option>
                            </select>
                        </label>
                        <label>Tahap Ajuan
                            <select name="stage">
                                <option value="">Pilih tahap</option>
                                @foreach ($sb['stages'] as $stage)
                                    <option value="{{ $stage }}">{{ match ($stage) {
                                        'Fire bricks' => 'Bata Tahan Api',
                                        'Castable' => 'Beton Tahan Api',
                                        'Anchor' => 'Angkur',
                                        default => $stage,
                                    } }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="sb-span-4">Catatan Evaluasi<input name="evaluation_note" type="text"></label>
                    </div>
                </section>
            </div>
            <p class="sb-form-error" data-sb-edit-error role="alert" hidden></p>
            <aside class="sb-info"><i class="bi bi-info-circle" aria-hidden="true"></i> Perubahan ajuan berlaku selama halaman ini terbuka. Nama berkas yang dipilih ditampilkan sebagai nama lampiran.</aside>
        </div>

        <footer class="sb-dialog-foot">
            <button type="submit" class="sb-btn sb-btn--draft" data-sb-draft formnovalidate>Draf</button>
            <button type="button" class="sb-btn sb-btn--light" data-sb-close>Batalkan</button>
            <button type="submit" class="sb-btn"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan</button>
        </footer>
    </form>
</dialog>

<datalist id="sb-unit-options">
    @foreach (array_unique(array_column($sb['budgets'], 'unit')) as $unit)
        <option value="{{ $unit }}"></option>
    @endforeach
</datalist>
