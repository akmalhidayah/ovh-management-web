@php
    $detailGroups = [
        'BOM' => [
            'unit' => 'Unit Kerja', 'plant_section' => 'Unit Pabrik', 'plant' => 'Pabrik',
            'program' => 'Program Kerja', 'functional_location' => 'Lokasi Fungsional',
            'equipment_description' => 'Deskripsi Peralatan', 'equipment_id' => 'ID Peralatan',
            'qty_bom' => 'QTY Peralatan (BOM)', 'uom_bom' => 'Satuan', 'lifetime' => 'Umur Pakai (Bulan)',
            'usage_plan' => 'Estimasi Waktu Pemakaian Suku Cadang', 'mat_group' => 'Grup Material',
            'mat_group_description' => 'Deskripsi Material Grup', 'mrp_type' => 'MRP', 'equipment_type' => 'Tipe',
        ],
        'Spesifikasi Teknis' => [
            'notification' => 'No. Notifikasi', 'order' => 'No. Order', 'reservation' => 'No. Reservasi',
            'material_no' => 'No. Material Master', 'short_text' => 'Deskripsi Singkat Material', 'long_text' => 'Deskripsi Lengkap Material',
            'qty' => 'Jumlah Kebutuhan', 'uom' => 'Satuan', 'brand_policy' => 'Penggunaan Merek', 'brand_reference' => 'Referensi Merek',
            'delivery' => 'Jangka Waktu Pengiriman (Bulan)', 'warranty' => 'Masa Garansi (Bulan)', 'warranty_type' => 'Jenis Garansi',
            'coo' => 'Bukti Asal Barang', 'documents' => 'Kelengkapan Dokumen', 'drawing' => 'Unggah Gambar/Foto',
        ],
        'Harga Perkiraan Perancang (HPP)' => [
            'po_ref' => 'No. PO', 'po_date' => 'Tanggal PO', 'price' => 'Harga Satuan', 'link' => 'Tautan Pembelian E-Commerce/RFI',
        ],
        'Total Rencana Anggaran' => ['qty' => 'Jumlah', 'total' => 'Total Harga'],
        'Evaluasi' => [
            'bom_status' => 'Status BOM', 'material_category' => 'Kategori Material', 'qty_approved' => 'Jumlah Disetujui',
            'price_approved' => 'Harga Satuan Disetujui', 'approvedTotal' => 'Total Harga Disetujui',
            'status' => 'Status Ajuan', 'stage' => 'Tahap Ajuan', 'category' => 'Kategori Ajuan',
        ],
    ];
    $numericFields = ['qty_bom', 'lifetime', 'qty', 'delivery', 'warranty', 'price', 'total', 'qty_approved', 'price_approved', 'approvedTotal'];
@endphp

<div class="sb-scroll" id="sb-rekap-detail" data-sb-detail-table tabindex="0" role="region" aria-label="Rincian lengkap ajuan barang" hidden>
    <table class="sb-table sb-table--wide">
        <colgroup><col class="sb-col-index"></colgroup>
        @foreach ($detailGroups as $columns)
            <colgroup>
                @foreach ($columns as $field => $label)
                    <col data-sb-detail-col="{{ $field }}">
                @endforeach
            </colgroup>
        @endforeach
        <colgroup><col class="sb-col-note"><col class="sb-col-edit"></colgroup>
        <thead>
            <tr>
                <th rowspan="2" scope="col" class="sb-number">No.</th>
                @foreach ($detailGroups as $label => $columns)
                    <th colspan="{{ count($columns) }}" scope="colgroup">{{ $label }}</th>
                @endforeach
                <th rowspan="2" scope="col" class="sb-row-note">Catatan</th>
                <th rowspan="2" scope="col" class="sb-row-edit">Ubah</th>
            </tr>
            <tr>
                @foreach ($detailGroups as $columns)
                    @foreach ($columns as $field => $label)
                        <th scope="col" data-sb-detail-field="{{ $field }}" @class(['sb-number' => in_array($field, $numericFields, true)])>{{ $label }}</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody data-sb-detail-body></tbody>
    </table>
</div>
