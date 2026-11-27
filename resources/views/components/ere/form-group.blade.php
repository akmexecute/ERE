@props([
    'name' => null,
    'label' => null,
    'required' => false,
    'hint' => null,
    'error' => null,
])

@php
    $errorsBag = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag());
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if($label)
        <label @if($name) for="{{ $name }}" @endif class="block text-xs sm:text-sm font-semibold text-ere-black mb-1.5 select-none">
            {{ $label }}
            @if($required)
                <span class="text-ere-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if($hint && ! $error && ! ($name && $errorsBag->has($name)))
        <p class="mt-1 text-xs text-ere-muted">{{ $hint }}</p>
    @endif

    @if($error)
        <p class="mt-1 text-xs text-ere-danger font-medium" role="alert">{{ $error }}</p>
    @elseif($name && $errorsBag->has($name))
        <p class="mt-1 text-xs text-ere-danger font-medium" role="alert">{{ $errorsBag->first($name) }}</p>
    @endif
</div>
