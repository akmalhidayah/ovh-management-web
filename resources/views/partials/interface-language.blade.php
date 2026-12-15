@php
    $languages = \App\Http\Middleware\SetInterfaceLocale::LANGUAGES;
    $currentLanguage = app()->getLocale();
@endphp

<form class="ovh-language-switch" data-interface-language method="POST" action="{{ route('preferences.language') }}"
    role="group" aria-label="{{ __('Bahasa') }}">
    @csrf
    @foreach ($languages as $code => $label)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" title="{{ $label }}"
            aria-label="{{ $label }}" aria-pressed="{{ $code === $currentLanguage ? 'true' : 'false' }}">
            <span class="ovh-language-flag" aria-hidden="true">{{ $code === 'id' ? '🇮🇩' : '🇬🇧' }}</span>
            <span class="ovh-language-code" aria-hidden="true">{{ strtoupper($code) }}</span>
        </button>
    @endforeach
</form>
