<dialog class="sn-dialog sn-dialog--editor" data-sn-modal="tor-edit" aria-labelledby="sn-tor-edit-title">
    <header class="sn-viewer-head">
        <div>
            <h2 id="sn-tor-edit-title" data-sn-tor-edit-heading>{{ __('Tambah Term of Reference (TOR)') }}</h2>
            <p data-sn-tor-edit-meta>{{ __('Isi dokumen kerangka acuan kerja rapat (Format PDF Resmi 2 Halaman)') }}</p>
        </div>
        <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Tutup') }}</button>
    </header>

    <form class="sn-editor-form" data-sn-tor-form>
        <div class="sn-editor-subbar">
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
                <div class="sn-sign-grid">
                    <label class="sn-tor-field"><span>{{ __('Nomor Dokumen TOR') }}</span><input type="text" name="doc_number" placeholder="TOR/OVH/T5/2026/001"></label>
                    <label class="sn-tor-field"><span>{{ __('Tanggal TOR') }} *</span><input type="date" name="tor_date" required></label>
                </div>

                <label class="sn-tor-field"><span>{{ __('Judul Term of Reference (TOR)') }} *</span><input type="text" name="title" required placeholder="{{ __('Contoh: Rapat Kick-Off Persiapan Overhaul Kiln Tonasa 5') }}"></label>

                <label class="sn-tor-field"><span>{{ __('1. Latar Belakang') }}</span><textarea name="background" rows="3" placeholder="{{ __('Uraikan latar belakang kegiatan/rapat...') }}"></textarea></label>
                <label class="sn-tor-field"><span>{{ __('2. Maksud & Tujuan') }}</span><textarea name="objectives" rows="3" placeholder="{{ __('Uraikan maksud dan tujuan pelaksanaan rapat...') }}"></textarea></label>
                <label class="sn-tor-field"><span>{{ __('3. Waktu & Tempat') }}</span><textarea name="schedule_venue" rows="2" placeholder="{{ __('Hari/Tanggal, jam pelaksanaan, dan lokasi rapat...') }}"></textarea></label>
                <label class="sn-tor-field"><span>{{ __('4. Peserta') }}</span><textarea name="participants" rows="2" placeholder="{{ __('Daftar unit kerja/pihak peserta rapat...') }}"></textarea></label>
                <label class="sn-tor-field"><span>{{ __('5. Agenda Pembahasan') }}</span><textarea name="discussion_agenda" rows="3" placeholder="{{ __('Pokok bahasan utama dalam rapat...') }}"></textarea></label>

                <section class="sn-items-editor">
                    <div class="sn-items-head">
                        <h3>{{ __('6. Susunan Acara') }}</h3>
                        <button type="button" class="sn-btn sn-btn--light" data-sn-add-rundown><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Tambah Baris') }}</button>
                    </div>
                    <div class="sn-scroll">
                        <table class="sn-edit-table sn-edit-table--rundown">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">{{ __('Waktu') }}</th>
                                    <th scope="col">{{ __('Kegiatan') }}</th>
                                    <th scope="col">PIC</th>
                                    <th scope="col" aria-label="{{ __('Hapus') }}"></th>
                                </tr>
                            </thead>
                            <tbody data-sn-rundown-rows></tbody>
                        </table>
                    </div>
                </section>

                <label class="sn-tor-field"><span>{{ __('7. Output yang Diharapkan') }}</span><textarea name="expected_output" rows="2" placeholder="{{ __('Hasil dan keputusan yang diharapkan dari rapat...') }}"></textarea></label>
                <label class="sn-tor-field"><span>{{ __('8. Dokumen Pendukung') }}</span><textarea name="supporting_docs" rows="2" placeholder="{{ __('Referensi jadwal, daftar scope, anggaran, dll...') }}"></textarea></label>
                <label class="sn-tor-field"><span>{{ __('9. Penutup') }}</span><textarea name="closing" rows="2" placeholder="{{ __('Kalimat penutup TOR...') }}"></textarea></label>

                <section class="sn-tor-sign-section">
                    <h3>{{ __('Penandatanganan (2 Kolom)') }}</h3>
                    <div class="sn-sign-grid">
                        <label class="sn-tor-field"><span>{{ __('Kota Penandatanganan') }}</span><input type="text" name="sign_city" placeholder="Pangkep"></label>
                        <label class="sn-tor-field"><span>{{ __('Tanggal Penandatanganan') }}</span><input type="date" name="sign_date"></label>
                    </div>
                    <div class="sn-sign-grid">
                        <fieldset class="sn-sign-fieldset">
                            <legend>{{ __('Disusun Oleh') }}</legend>
                            <label class="sn-tor-field"><span>{{ __('Nama') }}</span><input type="text" name="prepared_by_name" placeholder="Nama Penyusun"></label>
                            <label class="sn-tor-field"><span>{{ __('Jabatan') }}</span><input type="text" name="prepared_by_title" placeholder="Jabatan Penyusun"></label>
                        </fieldset>
                        <fieldset class="sn-sign-fieldset">
                            <legend>{{ __('Disetujui Oleh') }}</legend>
                            <label class="sn-tor-field"><span>{{ __('Nama') }}</span><input type="text" name="approved_by_name" placeholder="Nama Pimpinan / Approver"></label>
                            <label class="sn-tor-field"><span>{{ __('Jabatan') }}</span><input type="text" name="approved_by_title" placeholder="Jabatan Approver"></label>
                        </fieldset>
                    </div>
                </section>

                <p class="sn-form-error" data-sn-tor-error role="alert" hidden></p>
            </div>
        </div>

        <footer class="sn-viewer-foot">
            <span class="sn-editor-page-hint">{{ __('Format PDF Resmi 2 Halaman') }}</span>
            <div class="sn-editor-actions">
                <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Batal') }}</button>
                <button type="button" class="sn-btn sn-btn--light" data-sn-tor-save-draft>{{ __('Simpan Draft') }}</button>
                <button type="submit" class="sn-btn sn-btn--teal" data-sn-tor-save-final><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Simpan Final') }}</button>
            </div>
        </footer>
    </form>
</dialog>

<template data-sn-rundown-template>
    <tr data-sn-rundown-row>
        <td class="sn-row-no" data-sn-rundown-no>1</td>
        <td><input type="text" data-rundown-col="waktu" placeholder="09:00 - 09:30"></td>
        <td><input type="text" data-rundown-col="kegiatan" placeholder="{{ __('Paparan rencana kerja...') }}"></td>
        <td><input type="text" data-rundown-col="pic" placeholder="Tim OVH"></td>
        <td class="sn-row-del"><button type="button" class="sn-icon-btn sn-action-delete" data-sn-remove-rundown aria-label="{{ __('Hapus baris') }}"><i class="bi bi-trash3" aria-hidden="true"></i></button></td>
    </tr>
</template>
