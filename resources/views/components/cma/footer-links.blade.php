@props(['items', 'dark' => false])

@foreach($items as $fItem)
    <li>
        <a
            href="{{ url($fItem->url) }}"
            target="{{ $fItem->target }}"
            @if($fItem->target === '_blank') rel="noopener noreferrer" @endif
            class="{{ $dark ? 'hover:text-[#ff8e66]' : 'hover:text-[var(--accent)]' }} transition inline-flex items-center gap-1.5"
        >
            <span>{{ $fItem->localizedLabel() }}</span>
            @if($fItem->badge_text)
                <span class="text-[9px] uppercase px-1.5 py-0.5 rounded-full font-semibold {{ $fItem->badgeClasses() }}">
                    {{ $fItem->badge_text }}
                </span>
            @endif
        </a>
    </li>
@endforeach
