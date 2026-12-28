@php
    $currentUser = auth()->user();
    $profilePhotoUrl = $currentUser?->profilePhotoUrl();
    $roleSlug = (string) ($roleUi['role'] ?? 'qc');
    $activeModeKey = 'user:'.($roleUi['role_key'] ?? str_replace('-', '_', $roleSlug));

    $switchableModes = collect($currentUser?->availableAccessModes() ?? [])
        ->reject(fn (string $mode): bool => $mode === $activeModeKey)
        ->map(function (string $mode) use ($currentUser): array {
            if ($mode === 'admin') {
                return [
                    'mode' => 'admin',
                    'label' => $currentUser?->isAdminApproval() ? __('Masuk Admin Monitoring') : __('Masuk Admin Panel'),
                    'icon' => 'bi-display',
                ];
            }

            $targetRole = str($mode)->after('user:')->toString();

            return [
                'mode' => $mode,
                'label' => match ($targetRole) {
                    'qc' => __('Pindah ke Quality Control'),
                    'commissioning' => __('Pindah ke Commissioning'),
                    'rencana_kerja' => __('Pindah ke Rencana Kerja'),
                    'pgo' => __('Pindah ke PGO'),
                    'approval' => __('Pindah ke Approval'),
                    default => __('Pindah Akses'),
                },
                'icon' => match ($targetRole) {
                    'rencana_kerja' => 'bi-clipboard2-data',
                    'commissioning' => 'bi-check2-circle',
                    'qc' => 'bi-shield-check',
                    default => 'bi-arrow-left-right',
                },
            ];
        })
        ->values();
@endphp

<div class="offcanvas offcanvas-start inspector-offcanvas" tabindex="-1" id="userRoleMobileMenu" aria-labelledby="userRoleMobileMenuLabel">
    <div class="offcanvas-header">
        <div class="d-flex align-items-center gap-3">
            <span class="user-brand-mark">
                <img src="{{ asset('assets/images/logo/logo-st2.png') }}" alt="Semen Tonasa">
            </span>
            <div>
                <h5 class="offcanvas-title mb-0" id="userRoleMobileMenuLabel">{{ $roleUi['brand_title'] }}</h5>
                <small class="text-muted">Sistem Overhaul Management</small>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Tutup') }}"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-4">
        <div class="user-company-logos mobile">
            <img src="{{ asset('assets/images/logo/logo-sig.png') }}" alt="SIG">
            <span></span>
            <img src="{{ asset('assets/images/logo/logo-st2.png') }}" alt="Semen Tonasa">
        </div>

        <div class="inspector-search">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" placeholder="{{ __('Cari halaman atau dokumen...') }}">
        </div>

        <nav class="d-grid gap-2" aria-label="{{ __('Navigasi mobile user role') }}">
            @foreach ($roleUi['nav'] as $item)
                <a href="{{ route($item['route']) }}" class="inspector-mobile-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                    <i class="bi {{ $item['icon'] }}"></i>
                    <span>{{ __($item['label']) }}</span>
                </a>
            @endforeach
            @if (\Illuminate\Support\Facades\Route::has('user.'.$roleSlug.'.profile'))
                <a href="{{ route('user.'.$roleSlug.'.profile') }}" class="inspector-mobile-link {{ request()->routeIs('user.'.$roleSlug.'.profile') ? 'active' : '' }}">
                    <i class="bi bi-person-circle"></i>
                    <span>{{ __('Profil') }}</span>
                </a>
            @endif
        </nav>

        @if ($switchableModes->isNotEmpty())
            <div class="border-top pt-3">
                <small class="text-uppercase fw-bold text-muted d-block mb-2">{{ __('Pindah Akses') }}</small>
                <div class="d-grid gap-2">
                    @foreach ($switchableModes as $switchItem)
                        <form method="POST" action="{{ route('access.switch') }}">
                            @csrf
                            <input type="hidden" name="mode" value="{{ $switchItem['mode'] }}">
                            <button type="submit" class="inspector-mobile-link w-100 border-0 text-start">
                                <i class="bi {{ $switchItem['icon'] }}"></i>
                                <span>{{ $switchItem['label'] }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="inspector-mobile-profile mt-auto">
            <div class="d-flex align-items-center gap-3">
                <span class="inspector-avatar">
                    @if ($profilePhotoUrl)
                        <img src="{{ $profilePhotoUrl }}" alt="{{ $currentUser->name }}">
                    @else
                        {{ strtoupper(substr($currentUser->name ?? 'U', 0, 1)) }}
                    @endif
                </span>
                <div>
                    <strong class="d-block">{{ $currentUser->name }}</strong>
                    <small class="text-muted">{{ $currentUser->email }}</small>
                </div>
            </div>
        </div>
    </div>
</div>
