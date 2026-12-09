@props([
    'items' => [],
])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'haven-breadcrumb py-1.5']) }}>
    <ol class="inline-flex items-center flex-wrap gap-1.5 sm:gap-2">
        @foreach($items as $index => $item)
            <li class="inline-flex items-center gap-1.5 sm:gap-2">
                @if($index > 0)
                    <span class="text-[var(--line-strong)] select-none" aria-hidden="true">/</span>
                @endif

                @if(!empty($item['url']) && !empty($item['label']))
                    <a href="{{ $item['url'] }}" class="text-[var(--muted)] hover:text-[var(--accent)] transition-colors underline-offset-4 hover:underline">
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="text-[var(--ink)] font-semibold truncate max-w-[200px] sm:max-w-md" aria-current="page">
                        {{ $item['label'] ?? '' }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

