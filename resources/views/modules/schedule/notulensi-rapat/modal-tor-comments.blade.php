<dialog class="sn-dialog sn-dialog--comments" data-sn-modal="tor-comments" aria-labelledby="sn-comments-title">
    <header class="sn-viewer-head">
        <div>
            <h2 id="sn-comments-title">{{ __('Komentar Review TOR') }}</h2>
            <p data-sn-comments-meta>{{ __('Catatan review dokumen Term of Reference') }}</p>
        </div>
        <button type="button" class="sn-btn sn-btn--ghost" data-sn-close>{{ __('Tutup') }}</button>
    </header>

    <div class="sn-comments-body">
        @if ($snCanManage)
            <form class="sn-comment-form" data-sn-comment-form>
                <input type="hidden" name="comment_id" value="">
                <div class="sn-comment-form-grid">
                    <label class="sn-tor-field"><span>{{ __('Tanggal') }}</span><input type="date" name="comment_date" required></label>
                    <label class="sn-tor-field"><span>{{ __('Pemberi Komentar') }}</span><input type="text" name="author_name" required maxlength="160" placeholder="{{ __('Nama reviewer') }}"></label>
                    <label class="sn-tor-field"><span>{{ __('Status') }}</span>
                        <select name="status" required>
                            <option value="Open">Open</option>
                            <option value="Ditindaklanjuti">Ditindaklanjuti</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </label>
                </div>
                <label class="sn-tor-field">
                    <span class="sn-comment-label-row">
                        <span>{{ __('Isi Komentar Review') }}</span>
                        <small data-sn-comment-counter>0 / 1000</small>
                    </span>
                    <textarea name="content" rows="3" maxlength="1000" required placeholder="{{ __('Tulis catatan atau masukan review TOR (maks. 1.000 karakter)...') }}"></textarea>
                </label>
                <p class="sn-form-error" data-sn-comment-error role="alert" hidden></p>
                <div class="sn-comment-form-actions">
                    <button type="button" class="sn-btn sn-btn--ghost" data-sn-comment-cancel-edit hidden>{{ __('Batal Ubah') }}</button>
                    <button type="submit" class="sn-btn sn-btn--teal" data-sn-comment-submit><i class="bi bi-chat-left-text" aria-hidden="true"></i> <span data-sn-comment-submit-label>{{ __('Tambah Komentar') }}</span></button>
                </div>
            </form>
        @endif

        <section class="sn-comment-list-wrap">
            <header class="sn-items-head">
                <h3>{{ __('Daftar Komentar Review') }}</h3>
                <span class="sn-head-plant" data-sn-comments-count-label>0 komentar</span>
            </header>
            <div class="sn-comment-list" data-sn-comment-list></div>
            <p class="sn-empty" data-sn-comment-empty hidden>{{ __('Belum ada komentar review pada TOR ini.') }}</p>
        </section>
    </div>
</dialog>
