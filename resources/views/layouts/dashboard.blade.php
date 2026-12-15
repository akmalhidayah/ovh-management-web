<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Overhaul PT. Semen Tonasa</title>
    @include('partials.tonasa-meta')
    @include('partials.upload-limits-meta')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/ovh-dashboard.css') }}?v={{ file_exists(public_path('assets/css/ovh-dashboard.css')) ? filemtime(public_path('assets/css/ovh-dashboard.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('assets/css/interface-language.css') }}?v={{ filemtime(public_path('assets/css/interface-language.css')) }}" rel="stylesheet">
    @if (request()->routeIs('admin.dashboard', 'admin.schedule', 'admin.kalender-overhaul', 'admin.qc', 'admin.commissioning', 'admin.template-form-qc.*', 'admin.template-form-commissioning.*'))
        <script>
            (() => {
                const copy = {{ \Illuminate\Support\Js::from(app('translation.loader')->load(app()->getLocale(), '*', '*')) }};
                window.ovhText = (key, values = {}) => {
                    const label = Object.hasOwn(copy, key) ? copy[key] : key;
                    return typeof label === 'string'
                        ? label.replace(/:([a-zA-Z][a-zA-Z0-9_]*)/g, (match, name) => Object.hasOwn(values, name) ? values[name] : match)
                        : label;
                };
            })();
        </script>
    @endif
    @stack('styles')
</head>
<body>
    <div class="ovh-shell">
        @include('partials.sidebar')

        <div class="sidebar-backdrop" data-sidebar-close></div>

        <div class="ovh-main">
            @include('partials.topbar')

            <main class="ovh-content">
                @yield('content')
            </main>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/global-upload-guard.js') }}"></script>
    <script src="{{ asset('assets/js/ovh-dashboard.js') }}"></script>
    @stack('scripts')
</body>
</html>
