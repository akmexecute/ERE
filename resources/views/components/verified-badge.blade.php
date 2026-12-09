@props([
    'level' => 1,
    'verified' => true,
    'size' => 'sm',
    'showText' => true,
])

@php
    $intLevel = (int) $level;
    $isVerified = (bool) $verified && $intLevel > 0;

    $label = match($intLevel) {
        3 => 'Title Deed Verified (L3)',
        2 => 'Agent Verified (L2)',
        1 => 'Verified (L1)',
        default => 'Unverified',
    };

    $sizeClasses = match($size) {
        'xs' => 'text-[10px] px-2 py-0.5 gap-1',
        'sm' => 'text-xs px-2.5 py-0.5 gap-1.5',
        'md' => 'text-xs px-3 py-1 gap-2',
        default => 'text-xs px-2.5 py-0.5 gap-1.5',
    };
@endphp

@if($isVerified)
    <span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/25 font-semibold tracking-wide {$sizeClasses} select-none backdrop-blur-xs"]) }} title="{{ $label }}">
        <x-ere.icon name="check-circle" class="text-[var(--accent)]" />
        @if($showText)
            <span>{{ $intLevel >= 2 ? $label : 'Verified' }}</span>
        @endif
    </span>
@endif

