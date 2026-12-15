{{--
    Tombol aksi baris template. Variabel: $template, $routePrefix
    ('admin.template-form-qc' atau 'admin.template-form-commissioning').
    Route & form identik dengan versi sebelumnya; hanya tampilan yang berubah.
--}}
<div class="aqc-template-actions">
    <a href="{{ route($routePrefix.'.preview', $template) }}" class="aqc-action-btn aqc-action-btn--preview">
        <i class="bi bi-eye" aria-hidden="true"></i>
        <span>Preview</span>
    </a>
    <a href="{{ route($routePrefix.'.edit', $template) }}" class="aqc-action-btn {{ $template->status === 'draft' ? 'aqc-action-btn--primary' : '' }}">
        <i class="bi bi-pencil" aria-hidden="true"></i>
        <span>{{ __($template->status === 'draft' ? 'Review & Rapikan' : 'Review/Edit') }}</span>
    </a>
    <div class="dropdown">
        <button class="aqc-action-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            {{ __('Lainnya') }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route($routePrefix.'.show', $template) }}">{{ __('Detail') }}</a></li>
            <li>
                <form action="{{ route($routePrefix.'.duplicate', $template) }}" method="POST">
                    @csrf
                    <button type="submit" class="dropdown-item">Duplicate</button>
                </form>
            </li>
            @if ($template->status === 'active')
                <li>
                    <form action="{{ route($routePrefix.'.toggle-status', $template) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dropdown-item">{{ __('Nonaktifkan') }}</button>
                    </form>
                </li>
            @else
                <li>
                    <form action="{{ route($routePrefix.'.publish', $template) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dropdown-item">{{ __('Publish / Aktifkan') }}</button>
                    </form>
                </li>
            @endif
            <li><hr class="dropdown-divider"></li>
            <li>
                <form action="{{ route($routePrefix.'.destroy', $template) }}" method="POST" data-confirm-message="{{ __('Hapus template ini?') }}" onsubmit="return confirm(this.dataset.confirmMessage)">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="dropdown-item text-danger">{{ __('Hapus') }}</button>
                </form>
            </li>
        </ul>
    </div>
</div>
