@props([
    'headers' => [],
    'striped' => false,
])

<div {{ $attributes->merge(['class' => 'bg-[var(--surface)] rounded-[22px] border border-[var(--line)] shadow-xs overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-[var(--ink-2)]">
            @if(!empty($headers))
                <thead class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] font-bold tracking-wider uppercase text-[11px]">
                    <tr>
                        @foreach($headers as $header)
                            <th scope="col" class="px-6 py-4 whitespace-nowrap">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-[var(--line)] {{ $striped ? '[&>tr:nth-child(even)]:bg-[var(--surface-2)]' : '' }}">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>

