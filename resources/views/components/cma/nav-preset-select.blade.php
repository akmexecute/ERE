@props([
    'presets',
    'placeholder' => __('Choose a built-in route (optional)...'),
])

<select {{ $attributes->merge(['class' => 'haven-select w-full max-w-full min-w-0 text-xs']) }}>
    <option value="">{{ $placeholder }}</option>
    @foreach($presets as $groupName => $items)
        <optgroup label="{{ $groupName }}">
            @foreach($items as $preset)
                <option
                    value="{{ $preset['url'] }}"
                    data-url="{{ $preset['url'] }}"
                    data-en="{{ $preset['label_en'] }}"
                    data-am="{{ $preset['label_am'] }}"
                    data-om="{{ $preset['label_om'] }}"
                >
                    {{ $preset['label_en'] }} ({{ $preset['url'] }})
                </option>
            @endforeach
        </optgroup>
    @endforeach
</select>
