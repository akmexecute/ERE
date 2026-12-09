@props([
    'name',
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'label' => null,
    'required' => false,
    'disabled' => false,
    'icon' => null,
    'error' => null,
    'hint' => null,
])

@php
    $selectId = $id ?? $name;
    $errorsBag = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag());
    $hasError = $error || ($name && $errorsBag->has($name));
    $currentVal = old($name, $selected);

    $selectClasses = 'w-full rounded-[14px] bg-ere-canvas text-[var(--ink)] text-sm sm:text-base border transition-all duration-200 focus:outline-none focus:bg-[var(--surface)] appearance-none cursor-pointer '
        . ($icon ? 'pl-11 pr-10 py-3 ' : 'px-4 pr-10 py-3 ')
        . ($hasError
            ? 'border-ere-danger focus:ring-2 focus:ring-ere-danger/20 '
            : 'border-[var(--line)] focus:border-[var(--accent)] focus:ring-2 focus:ring-[var(--accent)]/25 ')
        . ($disabled ? 'opacity-60 cursor-not-allowed bg-[var(--surface-2)] ' : '');
@endphp

@if($label)
    <x-ere.form-group :name="$selectId" :label="$label" :required="$required" :hint="$hint" :error="$error">
        <div class="relative w-full">
            @if($icon)
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-ere-muted">
                    <span class="text-base">{{ $icon }}</span>
                </div>
            @endif
            <select
                id="{{ $selectId }}"
                name="{{ $name }}"
                @if($required) required @endif
                @if($disabled) disabled @endif
                {{ $attributes->merge(['class' => $selectClasses]) }}
            >
                @if($placeholder)
                    <option value="" @if($currentVal === null || $currentVal === '') selected @endif disabled>{{ $placeholder }}</option>
                @endif

                @if(!empty($options))
                    @foreach($options as $key => $optionLabel)
                        <option value="{{ $key }}" @if((string) $currentVal === (string) $key) selected @endif>
                            {{ $optionLabel }}
                        </option>
                    @endforeach
                @else
                    {{ $slot }}
                @endif
            </select>
            <!-- Custom Dropdown Chevron -->
            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-ere-muted">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>
    </x-ere.form-group>
@else
    <div class="relative w-full">
        @if($icon)
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-ere-muted">
                <span class="text-base">{{ $icon }}</span>
            </div>
        @endif
        <select
            id="{{ $selectId }}"
            name="{{ $name }}"
            @if($required) required @endif
            @if($disabled) disabled @endif
            {{ $attributes->merge(['class' => $selectClasses]) }}
        >
            @if($placeholder)
                <option value="" @if($currentVal === null || $currentVal === '') selected @endif disabled>{{ $placeholder }}</option>
            @endif

            @if(!empty($options))
                @foreach($options as $key => $optionLabel)
                    <option value="{{ $key }}" @if((string) $currentVal === (string) $key) selected @endif>
                        {{ $optionLabel }}
                    </option>
                @endforeach
            @else
                {{ $slot }}
            @endif
        </select>
        <!-- Custom Dropdown Chevron -->
        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-ere-muted">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </div>
@endif
