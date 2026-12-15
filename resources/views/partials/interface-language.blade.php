@php
    $languages = \App\Http\Middleware\SetInterfaceLocale::LANGUAGES;
    $currentLanguage = app()->getLocale();
@endphp

<div class="dropdown" data-interface-language>
    <button class="btn {{ $buttonClass }}" type="button" data-bs-toggle="dropdown" aria-expanded="false"
        aria-label="{{ __('Bahasa') }} ({{ $languages[$currentLanguage] ?? $currentLanguage }})" title="{{ __('Bahasa') }}">
        <i class="bi bi-translate" aria-hidden="true"></i>
    </button>
    <form class="dropdown-menu dropdown-menu-end" method="POST" action="{{ route('preferences.language') }}">
        @csrf
        @foreach ($languages as $code => $label)
            <button type="submit" class="dropdown-item @if ($code === $currentLanguage) active @endif" name="locale" value="{{ $code }}"
                lang="{{ $code }}" @if ($code === $currentLanguage) aria-current="true" @endif>{{ $label }}</button>
        @endforeach
    </form>
</div>
