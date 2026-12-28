<dialog class="sn-dialog sn-dialog--editor" data-sn-modal="edit" aria-labelledby="sn-edit-title">
    <header class="sn-viewer-head">
        <div>
            <h2 id="sn-edit-title" data-sn-edit-heading>{{ __('Ubah Notulen Rapat') }}</h2>
            <p data-sn-edit-meta>{{ __('Isi dan perbarui rincian Minutes of Meeting (4 Halaman PDF)') }}</p>
        </div>
        <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Tutup') }}</button>
    </header>

    <form class="sn-editor-form" data-sn-edit-form enctype="multipart/form-data">
        <div class="sn-editor-subbar">
            <label>{{ __('Kategori') }}
                <select name="category" required>
                    <option value="persiapan">{{ __('Persiapan') }}</option>
                    <option value="overhaul">{{ __('Overhaul') }}</option>
                </select>
            </label>
            <label>Plant
                <select name="plant" required>
                    @foreach ($sn['plants'] as $plant)
                        <option value="{{ $plant }}">{{ $plant }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('Tahun') }}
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
                        <small>{{ __('Logo resmi (tetap)') }}</small>
                    </div>
                    <div class="sn-doc-meta-fields">
                        <input type="text" name="title" class="sn-doc-title-input" required placeholder="RAPAT KOORDINASI OVERHAUL TONASA 5">
                        <label class="sn-meta-row"><span>{{ __('Hari/Tanggal :') }}</span><input type="date" name="meeting_date" required></label>
                        <label class="sn-meta-row"><span>{{ __('Pukul :') }}</span><input type="text" name="time_label" required placeholder="16:00 WITA - Selesai"></label>
                        <label class="sn-meta-row"><span>Tempat :</span><input type="text" name="location" required placeholder="Ruang Rapat CCR Lantai 2"></label>
                    </div>
                </div>

                <div class="sn-doc-extra-fields">
                    <label class="sn-meta-row"><span>{{ __('Deskripsi Rapat') }}</span><input type="text" name="description" required placeholder="{{ __('Rapat Koordinasi Overhaul') }}"></label>
                    <label class="sn-meta-row"><span>Agenda</span><textarea name="agenda" rows="3" required placeholder="{{ __('Satu baris untuk setiap poin agenda') }}"></textarea></label>
                    <label class="sn-meta-row"><span>{{ __('Pimpinan Rapat') }}</span><input type="text" name="leader" required placeholder="Nama Pimpinan Rapat"></label>
                    <label class="sn-meta-row"><span>{{ __('Notulis') }}</span><input type="text" name="secretary" required placeholder="Nama Notulis"></label>
                </div>

                <section class="sn-hse-editor">
                    <h3>{{ __('Informasi HSE') }}</h3>
                    <textarea name="hse" rows="4" placeholder="{{ __('Satu baris untuk setiap poin Informasi HSE') }}"></textarea>
                </section>

                <section class="sn-items-editor">
                    <div class="sn-items-head">
                        <h3>{{ __('Pembahasan & Tindak Lanjut') }}</h3>
                        <button type="button" class="sn-btn sn-btn--light" data-sn-add-row><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambahkan') }}</button>
                    </div>
                    <div class="sn-scroll">
                        <table class="sn-edit-table">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">{{ __('Deskripsi') }}</th>
                                    <th scope="col">{{ __('Uraian Masalah') }}</th>
                                    <th scope="col">{{ __('Tindak Lanjut') }}</th>
                                    <th scope="col">Note</th>
                                    <th scope="col">PIC</th>
                                    <th scope="col" aria-label="{{ __('Hapus') }}"></th>
                                </tr>
                            </thead>
                            <tbody data-sn-edit-rows></tbody>
                        </table>
                    </div>
                </section>

                <section class="sn-footer-note-editor">
                    <label><span>Note :</span><textarea name="footer_note" rows="3" placeholder="{{ __('Catatan penutup notulen rapat') }}"></textarea></label>
                    <div class="sn-sign-grid">
                        <label>{{ __('Kota Penandatanganan') }}<input type="text" name="sign_city" placeholder="Pangkep"></label>
                        <label>{{ __('Tanggal Penandatanganan') }}<input type="date" name="sign_date"></label>
                    </div>
                </section>

                <section class="sn-attach-editor">
                    <div class="sn-items-head">
                        <h3>{{ __('Lampiran Dokumentasi & Daftar Hadir') }}</h3>
                        <span class="sn-attach-hint">{{ __('Format JPG/PNG/WEBP · Maks. 5 MB per berkas') }}</span>
                    </div>
                    <div class="sn-attach-grid">
                        <div class="sn-attach-slot" data-sn-photo-slot="foto1">
                            <label>{{ __('Foto Dokumentasi 1 (Hal. 3)') }}
                                <input type="file" name="foto1" data-sn-photo="foto1" accept="image/jpeg,image/png,image/webp">
                            </label>
                            <div class="sn-attach-thumb" data-sn-photo-thumb="foto1" hidden></div>
                            <div class="sn-attach-meta">
                                <small data-sn-photo-status="foto1">{{ __('Belum ada foto') }}</small>
                                <button type="button" class="sn-link-btn sn-link-btn--danger" data-sn-photo-remove="foto1" hidden>{{ __('Hapus foto') }}</button>
                            </div>
                        </div>
                        <div class="sn-attach-slot" data-sn-photo-slot="foto2">
                            <label>{{ __('Foto Dokumentasi 2 (Hal. 3)') }}
                                <input type="file" name="foto2" data-sn-photo="foto2" accept="image/jpeg,image/png,image/webp">
                            </label>
                            <div class="sn-attach-thumb" data-sn-photo-thumb="foto2" hidden></div>
                            <div class="sn-attach-meta">
                                <small data-sn-photo-status="foto2">{{ __('Belum ada foto') }}</small>
                                <button type="button" class="sn-link-btn sn-link-btn--danger" data-sn-photo-remove="foto2" hidden>{{ __('Hapus foto') }}</button>
                            </div>
                        </div>
                        <div class="sn-attach-slot" data-sn-photo-slot="daftar_hadir">
                            <label>{{ __('Foto Daftar Hadir (Hal. 4)') }}
                                <input type="file" name="daftar_hadir" data-sn-photo="daftar_hadir" accept="image/jpeg,image/png,image/webp">
                            </label>
                            <div class="sn-attach-thumb" data-sn-photo-thumb="daftar_hadir" hidden></div>
                            <div class="sn-attach-meta">
                                <small data-sn-photo-status="daftar_hadir">{{ __('Belum ada foto') }}</small>
                                <button type="button" class="sn-link-btn sn-link-btn--danger" data-sn-photo-remove="daftar_hadir" hidden>{{ __('Hapus foto') }}</button>
                            </div>
                        </div>
                    </div>
                </section>

                <p class="sn-form-error" data-sn-edit-error role="alert" hidden></p>
            </div>
        </div>

        <footer class="sn-viewer-foot">
            <span class="sn-editor-page-hint">{{ __('Format PDF Resmi 4 Halaman') }}</span>
            <div class="sn-editor-actions">
                <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Batal') }}</button>
                <button type="button" class="sn-btn sn-btn--light" data-sn-edit-preview>{{ __('Lihat PDF') }}</button>
                <button type="button" class="sn-btn sn-btn--light" data-sn-save-draft>{{ __('Simpan Draft') }}</button>
                <button type="submit" class="sn-btn sn-btn--teal" data-sn-save-final><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan Final') }}</button>
            </div>
        </footer>
    </form>
</dialog>

<template data-sn-row-template>
    <tr data-sn-item-row>
        <td class="sn-row-no" data-sn-row-no>1</td>
        <td><textarea data-item-col="deskripsi" rows="4" placeholder="{{ __('Ketik deskripsi...') }}"></textarea></td>
        <td><textarea data-item-col="masalah" rows="4" placeholder="{{ __('Uraian masalah...') }}"></textarea></td>
        <td><textarea data-item-col="tindak_lanjut" rows="4" placeholder="{{ __('Tindak lanjut...') }}"></textarea></td>
        <td><textarea data-item-col="note" rows="4" placeholder="{{ __('Catatan...') }}"></textarea></td>
        <td><textarea data-item-col="pic" rows="4" placeholder="PIC..."></textarea></td>
        <td class="sn-row-del"><button type="button" class="sn-icon-btn sn-action-delete" data-sn-remove-row aria-label="{{ __('Hapus baris') }}"><i class="bi bi-trash3" aria-hidden="true"></i></button></td>
    </tr>
</template>
