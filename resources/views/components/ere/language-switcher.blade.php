@props([
    'compact' => false,
])

@php
    $translationManager = app(\App\Domains\Localization\Services\TranslationManager::class);
    $barLocales = $translationManager->resolveTopBarLocalesForUser(auth()->user());
    $currentLocale = app()->getLocale();
@endphp

<div class="inline-flex items-center rounded-full bg-[var(--surface)] p-0.5 border border-[var(--line)] text-[11px]" data-language-switcher>
    @foreach($barLocales as $code => $lang)
        @php
            $rawShort = trim((string) ($lang['short_code'] ?? ''));
            $displayCode = mb_strtoupper($rawShort !== '' ? $rawShort : (string) $code, 'UTF-8');
        @endphp
        <a
            href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
            title="{{ $lang['name'] }} ({{ $lang['native'] }})"
            aria-label="{{ $lang['name'] }}"
            class="px-2.5 py-0.5 rounded-full transition whitespace-nowrap tracking-wide {{ $currentLocale === $code ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold' : 'text-[var(--muted)] hover:text-[var(--ink)] font-semibold' }}"
        >{{ $displayCode }}</a>
    @endforeach
</div>
