<div class="rop-bottom">
    <section class="rop-program">
        <div class="rop-section-head">
            <h3>{{ __('Program Kerja') }}</h3>
            @if ($planningState['canManage'] ?? false)
                <button type="button" class="rop-btn rop-btn--teal" data-rop-editor="programs"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Kelola Program Kerja') }} <i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            @else
                <button type="button" class="rop-btn rop-btn--teal" data-rop-editor="programs"><i class="bi bi-eye" aria-hidden="true"></i> {{ __('Lihat Program Kerja') }} <i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            @endif
        </div>
        <div class="rop-program-filters">
            <label>{{ __('Pabrik') }} <select data-rop-program-plant></select></label>
            <div role="group" aria-label="{{ __('Filter area program kerja') }}" data-rop-program-areas></div>
        </div>
        <ol class="rop-program-list" data-rop-program-list></ol>
    </section>

    <section class="rop-notes">
        <div class="rop-section-head">
            <h3>{{ __('Catatan Penting') }}</h3>
            @if ($planningState['canManage'] ?? false)
                <button type="button" class="rop-btn rop-btn--teal" data-rop-editor="notes"><i class="bi bi-pencil" aria-hidden="true"></i> {{ __('Kelola Informasi') }} <i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            @endif
        </div>
        <ol class="rop-notes-list" data-rop-notes-list="overhaul"></ol>
        <footer class="rop-notes-foot" data-rop-notes-foot="overhaul">
            <span data-rop-notes-count>{{ __('Menampilkan 0 dari 0 catatan') }}</span>
            <button type="button" class="rop-notes-more" data-rop-editor="notes-view">Lihat Semua (<span data-rop-notes-total>0</span>)</button>
        </footer>
    </section>
</div>
