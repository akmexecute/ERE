@props([
    'action' => '',
    'method' => 'GET',
    'resetUrl' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-ere-md border border-ere-border p-4 shadow-xs']) }}>
    <form method="{{ $method }}" action="{{ $action }}" class="flex flex-wrap items-end gap-3 sm:gap-4">
        {{ $slot }}

        @if($resetUrl)
            <a href="{{ $resetUrl }}" class="px-3.5 py-2.5 rounded-ere-sm border border-ere-border text-slate-600 hover:text-ere-black hover:bg-slate-50 text-xs font-medium transition shrink-0">
                {{ __('app.search.reset_all') ?? 'Reset' }}
            </a>
        @endif
    </form>
</div>

