<x-ere.dashboard-shell {{ $attributes }}>
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>
    {{ $slot }}
</x-ere.dashboard-shell>

