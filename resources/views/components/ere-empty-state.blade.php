@props([
    'title' => 'No Results Found',
    'description' => 'Try adjusting your search criteria or removing filters.',
    'icon' => 'search',
    'actionText' => null,
    'actionUrl' => null,
])

<x-ere.empty-state
    :title="$title"
    :description="$description"
    :icon="$icon"
    :action-text="$actionText"
    :action-url="$actionUrl"
    {{ $attributes }}
>
    {{ $slot }}
</x-ere.empty-state>

