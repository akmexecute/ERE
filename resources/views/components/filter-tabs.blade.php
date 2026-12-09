@props([
    'tabs' => [
        '' => 'All Listings',
        'BUY' => 'Buy',
        'RENT' => 'Rent',
        'LEASE' => 'Commercial Lease',
        'STAY' => 'Short Stays',
    ],
    'active' => '',
    'paramName' => 'mode',
    'asLinks' => true,
    'model' => null,
])

<div {{ $attributes->merge(['class' => 'inline-flex items-center p-1 rounded-full bg-[var(--surface)] border border-[var(--line)] overflow-x-auto max-w-full shadow-xs']) }}>
    @foreach($tabs as $val => $label)
        @php
            $isActive = (string) $active === (string) $val;
            $activeClass = 'bg-[var(--accent)] text-[var(--on-accent)] font-bold shadow-xs';
            $inactiveClass = 'text-[var(--muted)] hover:text-[var(--ink)] font-medium';
            $baseClass = 'px-4 py-1.5 rounded-full text-xs sm:text-sm whitespace-nowrap transition-all duration-200 cursor-pointer select-none';
        @endphp

        @if($asLinks && !$model)
            <a
                href="{{ request()->fullUrlWithQuery([$paramName => $val ?: null, 'page' => null]) }}"
                class="{{ $baseClass }} {{ $isActive ? $activeClass : $inactiveClass }}"
            >
                {{ $label }}
            </a>
        @elseif($model)
            <button
                type="button"
                @click="{{ $model }} = '{{ $val }}'"
                :class="{{ $model }} === '{{ $val }}' ? '{{ $activeClass }}' : '{{ $inactiveClass }}'"
                class="{{ $baseClass }}"
            >
                {{ $label }}
            </button>
        @else
            <button
                type="button"
                class="{{ $baseClass }} {{ $isActive ? $activeClass : $inactiveClass }}"
            >
                {{ $label }}
            </button>
        @endif
    @endforeach
</div>

