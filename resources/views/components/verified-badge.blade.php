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
        <svg class="w-3.5 h-3.5 shrink-0 text-[var(--accent)]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
        </svg>
        @if($showText)
            <span>{{ $intLevel >= 2 ? $label : 'Verified' }}</span>
        @endif
    </span>
@endif

