@props([
    'name',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'label' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'icon' => null,
    'error' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $errorsBag = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag());
    $hasError = $error || ($name && $errorsBag->has($name));

    $inputClasses = 'w-full rounded-ere-md bg-ere-canvas text-ere-black placeholder:text-slate-400 text-sm sm:text-base border transition-all duration-200 focus:outline-none focus:bg-white '
        . ($icon ? 'pl-11 pr-4 py-3 ' : 'px-4 py-3 ')
        . ($hasError
            ? 'border-ere-danger focus:ring-2 focus:ring-ere-danger/20 '
            : 'border-black/10 focus:border-ere-primary focus:ring-2 focus:ring-ere-primary/25 ')
        . ($disabled ? 'opacity-60 cursor-not-allowed bg-slate-100 ' : '');
@endphp

@if($label)
    <x-ere.form-group :name="$inputId" :label="$label" :required="$required" :hint="$hint" :error="$error">
        <div class="relative w-full">
            @if($icon)
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-ere-muted">
                    <span class="text-base">{{ $icon }}</span>
                </div>
            @endif
            <input
                id="{{ $inputId }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ old($name, $value) }}"
                @if($placeholder) placeholder="{{ $placeholder }}" @endif
                @if($required) required @endif
                @if($disabled) disabled @endif
                @if($readonly) readonly @endif
                {{ $attributes->merge(['class' => $inputClasses]) }}
            >
        </div>
    </x-ere.form-group>
@else
    <div class="relative w-full">
        @if($icon)
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-ere-muted">
                <span class="text-base">{{ $icon }}</span>
            </div>
        @endif
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if($placeholder) placeholder="{{ $placeholder }}" @endif
            @if($required) required @endif
            @if($disabled) disabled @endif
            @if($readonly) readonly @endif
            {{ $attributes->merge(['class' => $inputClasses]) }}
        >
    </div>
@endif
