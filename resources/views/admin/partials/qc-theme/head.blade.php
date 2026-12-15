{{--
    Tema bersama halaman admin QC, Commissioning, dan Template Form.
    Memuat font + CSS tema (prefix .aqc) dan menampilkan tab navigasi antar menu.
--}}
@php
    $aqcCssPath = 'assets/css/admin-qc-theme.css';
    $aqcUser = auth()->user();
    $aqcTabs = collect([
        ['key' => 'qc_commissioning.qc', 'label' => 'Quality Control', 'route' => 'admin.qc', 'active' => ['admin.qc', 'admin.qc.submissions.*']],
        ['key' => 'qc_commissioning.template-qc', 'label' => 'Template Form QC', 'route' => 'admin.template-form-qc.index', 'active' => ['admin.template-form-qc.*']],
        ['key' => 'qc_commissioning.commissioning', 'label' => 'Commissioning', 'route' => 'admin.commissioning', 'active' => ['admin.commissioning', 'admin.commissioning.submissions.*']],
        ['key' => 'qc_commissioning.template-commissioning', 'label' => 'Template Form Commissioning', 'route' => 'admin.template-form-commissioning.index', 'active' => ['admin.template-form-commissioning.*']],
    ])->filter(fn (array $tab) => \App\Support\AdminMenuPermissions::canSee($aqcUser, $tab['key']))->values();
@endphp

@once
    @push('styles')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="{{ asset($aqcCssPath) }}?v={{ file_exists(public_path($aqcCssPath)) ? filemtime(public_path($aqcCssPath)) : time() }}" rel="stylesheet">
    @endpush
@endonce

@if ($aqcTabs->count() > 1)
    <nav class="aqc-tabs" aria-label="{{ __('Navigasi QC & Commissioning') }}">
        @foreach ($aqcTabs as $tab)
            @php $isActive = request()->routeIs(...$tab['active']); @endphp
            <a href="{{ route($tab['route']) }}" class="aqc-tab {{ $isActive ? 'is-active' : '' }}" @if ($isActive) aria-current="page" @endif>
                {{ __($tab['label']) }}
            </a>
        @endforeach
    </nav>
@endif
