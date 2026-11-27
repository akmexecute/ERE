@props([
    'title' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-ere-md border border-ere-border p-6 shadow-xs space-y-4']) }}>
    @if($title || $badge)
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            @if($title)
                <h3 class="text-sm font-bold text-ere-black font-display">{{ $title }}</h3>
            @endif
            @if($badge)
                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">{{ $badge }}</span>
            @endif
        </div>
    @endif

    <div class="space-y-3">
        {{ $slot }}
    </div>
</div>

