@php
    $currentUser = auth()->user();
    $adminNotifications = $currentUser?->hasAdminPanelAccess()
        ? \App\Support\AdminTopbarNotifications::make()
        : ['count' => 0, 'items' => collect()];
    $notificationCount = (int) ($adminNotifications['count'] ?? 0);
    $notificationItems = collect($adminNotifications['items'] ?? []);
@endphp

<header class="ovh-topbar">
    <div class="topbar-context">
        <button class="btn topbar-toggle" type="button" data-sidebar-toggle aria-controls="ovhSidebar" aria-label="{{ __('Atur sidebar') }}">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <div class="topbar-title">
            <div class="topbar-heading text-truncate">
                @hasSection('breadcrumb_parent')
                    <span class="topbar-parent">@yield('breadcrumb_parent') <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                @endif
                @yield('page_title', 'Dashboard')
            </div>
            <small class="topbar-subtitle text-truncate">Overhaul PT Semen Tonasa</small>
        </div>
    </div>

    <div class="topbar-actions">
        <div class="dropdown">
            <button class="btn topbar-notification-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                aria-label="{{ $notificationCount > 0 ? __('Notifikasi, :count baru', ['count' => $notificationCount]) : __('Notifikasi') }}">
                <i class="bi bi-bell" aria-hidden="true"></i>
                @if ($notificationCount > 0)
                    <span class="topbar-notification-badge" aria-hidden="true"></span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end topbar-notification-menu">
                <div class="topbar-notification-head">
                    <div>
                        <strong>{{ __('Notifikasi') }}</strong>
                        <span>{{ __(':count baru', ['count' => $notificationCount]) }}</span>
                    </div>
                    @if ($notificationCount > 0)
                        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="topbar-notification-read-all">{{ __('Tandai dibaca') }}</button>
                        </form>
                    @endif
                </div>
                @forelse ($notificationItems as $item)
                    <a class="topbar-notification-item" href="{{ $item['url'] }}" target="_blank">
                        <span class="topbar-notification-type topbar-notification-type-{{ strtolower((string) $item['type']) }}">{{ $item['type'] }}</span>
                        <span class="topbar-notification-body">
                            <strong>{{ $item['title'] }}</strong>
                            @if (! empty($item['description']))
                                <small>{{ $item['description'] }}</small>
                            @endif
                            @if ($item['meta'])
                                <small>{{ $item['meta'] }}</small>
                            @endif
                            <time>{{ $item['notified_at']?->format('d M Y H:i') }}</time>
                        </span>
                    </a>
                @empty
                    <div class="topbar-notification-empty">{{ __('Belum ada submission baru.') }}</div>
                @endforelse
            </div>
        </div>
        @include('partials.interface-language', ['buttonClass' => 'topbar-language-btn'])
        <div class="dropdown">
            <button class="btn topbar-account-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                aria-label="{{ __('Menu akun :name', ['name' => $currentUser->name]) }}">
                <i class="bi bi-person-circle" aria-hidden="true"></i>
                <span class="topbar-account-copy">
                    <strong class="text-truncate">{{ $currentUser->name }}</strong>
                    <small>{{ $currentUser->isAdminApproval() ? 'Approval' : 'OVH Manager' }}</small>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-muted">{{ $currentUser->email }}</span></li>
                @if ($currentUser?->hasMultipleAccessModes())
                    <li>
                        <form method="POST" action="{{ route('access.switch') }}">
                            @csrf
                            <input type="hidden" name="mode" value="user:{{ $currentUser->activeUserRole() }}">
                            <button class="dropdown-item" type="submit">
                                <i class="bi bi-person-workspace me-2"></i>{{ __('Kembali ke User') }}
                            </button>
                        </form>
                    </li>
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item" type="submit">
                            <i class="bi bi-box-arrow-right me-2"></i>{{ __('Logout') }}
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
