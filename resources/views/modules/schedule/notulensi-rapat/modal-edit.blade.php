<dialog class="sn-dialog sn-dialog--editor" data-sn-modal="edit" aria-labelledby="sn-edit-title">
    <header class="sn-viewer-head">
        <div>
            <h2 id="sn-edit-title" data-sn-edit-heading>Ubah Notulen Rapat</h2>
            <p data-sn-edit-meta>Isi dan perbarui rincian Minutes of Meeting</p>
        </div>
        <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>Tutup</button>
    </header>

    <form class="sn-editor-form" data-sn-edit-form>
        <div class="sn-editor-subbar">
            <label>Plant
                <select name="plant" required>
                    @foreach ($sn['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tahun
                <select name="year" required>
                    @foreach ($sn['years'] as $year)
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="sn-editor-stage">
            <div class="sn-editor-paper">
                <div class="sn-doc-meta-grid">
                    <div class="sn-doc-logo-box">
                        <img src="{{ $snAssets['logoSt'] }}" alt="Logo PT Semen Tonasa">
                        <small>Logo (tetap)</small>
                    </div>
                    <div class="sn-doc-meta-fields">
                        <input type="text" name="title" class="sn-doc-title-input" required placeholder="RAPAT KOORDINASI OVERHAUL TONASA 5">
                        <label class="sn-meta-row"><span>Hari/Tanggal :</span><input type="date" name="date" required></label>
                        <label class="sn-meta-row"><span>Pukul :</span><input type="text" name="time_label" required placeholder="16:00 Wita - Selesai"></label>
                        <label class="sn-meta-row"><span>Tempat :</span><input type="text" name="location" required placeholder="Ruang Rapat CCR Lantai 2"></label>
                    </div>
                </div>

                <div class="sn-doc-extra-fields">
                    <label class="sn-meta-row"><span>Deskripsi Rapat</span><input type="text" name="description" required placeholder="Rapat Koordinasi Overhaul"></label>
                    <label class="sn-meta-row"><span>Agenda</span><textarea name="agenda" rows="3" required placeholder="Satu baris untuk setiap poin agenda"></textarea></label>
                    <label class="sn-meta-row"><span>Pimpinan Rapat</span><input type="text" name="leader" required placeholder="Sonal Pilo, S.ST"></label>
                    <label class="sn-meta-row"><span>Notulis</span><input type="text" name="secretary" required placeholder="Suaib"></label>
                </div>

                <section class="sn-hse-editor">
                    <h3>Informasi HSE</h3>
                    <textarea name="hse" rows="4" placeholder="Satu baris untuk setiap poin Informasi HSE"></textarea>
                </section>

                <section class="sn-items-editor">
                    <div class="sn-items-head">
                        <h3>Pembahasan &amp; Tindak Lanjut</h3>
                        <button type="button" class="sn-btn sn-btn--light" data-sn-add-row><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambahkan</button>
                    </div>
                    <div class="sn-scroll">
                        <table class="sn-edit-table">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Deskripsi</th>
                                    <th scope="col">Uraian Masalah</th>
                                    <th scope="col">Tindak Lanjut</th>
                                    <th scope="col">Note</th>
                                    <th scope="col">PIC</th>
                                    <th scope="col" aria-label="Hapus"></th>
                                </tr>
                            </thead>
                            <tbody data-sn-edit-rows></tbody>
                        </table>
                    </div>
                </section>

                <section class="sn-footer-note-editor">
                    <label><span>Note :</span><textarea name="footer_note" rows="3" placeholder="Catatan penutup notulen rapat"></textarea></label>
                    <div class="sn-sign-grid">
                        <label>Kota Penandatanganan<input type="text" name="sign_city" placeholder="Pangkep"></label>
                        <label>Tanggal Penandatanganan<input type="date" name="sign_date"></label>
                    </div>
                </section>

                <section class="sn-attach-editor">
                    <h3>Lampiran Dokumentasi &amp; Daftar Hadir</h3>
                    <div class="sn-attach-grid">
                        <label>Foto Dokumentasi 1
                            <input type="file" data-sn-photo="foto1" accept="image/*">
                            <small data-sn-photo-status="foto1">Belum ada foto</small>
                        </label>
                        <label>Foto Dokumentasi 2
                            <input type="file" data-sn-photo="foto2" accept="image/*">
                            <small data-sn-photo-status="foto2">Belum ada foto</small>
                        </label>
                        <label>Foto Daftar Hadir
                            <input type="file" data-sn-photo="daftar_hadir" accept="image/*">
                            <small data-sn-photo-status="daftar_hadir">Belum ada foto</small>
                        </label>
                    </div>
                </section>

                <p class="sn-form-error" data-sn-edit-error role="alert" hidden></p>
            </div>
        </div>

        <footer class="sn-viewer-foot">
            <span class="sn-editor-page-hint">Halaman 1 dari 3</span>
            <div class="sn-editor-actions">
                <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>Batal</button>
                <button type="button" class="sn-btn sn-btn--light" data-sn-edit-preview>Lihat PDF</button>
                <button type="submit" class="sn-btn sn-btn--teal"><i class="bi bi-check-lg" aria-hidden="true"></i> Simpan Perubahan</button>
            </div>
        </footer>
    </form>
</dialog>

<template data-sn-row-template>
    <tr data-sn-item-row>
        <td class="sn-row-no" data-sn-row-no>1</td>
        <td><textarea data-item-col="deskripsi" rows="4" placeholder="Ketik deskripsi..."></textarea></td>
        <td><textarea data-item-col="masalah" rows="4" placeholder="Uraian masalah..."></textarea></td>
        <td><textarea data-item-col="tindak_lanjut" rows="4" placeholder="Tindak lanjut..."></textarea></td>
        <td><textarea data-item-col="note" rows="4" placeholder="Catatan..."></textarea></td>
        <td><textarea data-item-col="pic" rows="4" placeholder="PIC..."></textarea></td>
        <td class="sn-row-del"><button type="button" class="sn-icon-btn sn-action-delete" data-sn-remove-row aria-label="Hapus baris"><i class="bi bi-trash3" aria-hidden="true"></i></button></td>
    </tr>
</template>
