@props([
    'action' => '',
    'method' => 'GET',
    'resetUrl' => null,
])

<div {{ $attributes->merge(['class' => 'bg-[var(--surface)] rounded-[22px] border border-[var(--line)] p-4 shadow-xs']) }}>
    <form method="{{ $method }}" action="{{ $action }}" class="flex flex-wrap items-end gap-3 sm:gap-4">
        {{ $slot }}

        @if($resetUrl)
            <a href="{{ $resetUrl }}" class="px-3.5 py-2.5 rounded-full border border-[var(--line)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] text-xs font-medium transition shrink-0">
                {{ __('app.search.reset_all') ?? 'Reset' }}
            </a>
        @endif
    </form>
</div>

