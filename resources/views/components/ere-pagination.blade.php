@props([
    'paginator' => null,
])

<x-ere.pagination :paginator="$paginator" {{ $attributes }} />

