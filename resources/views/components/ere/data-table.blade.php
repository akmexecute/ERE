@props([
    'headers' => [],
    'striped' => false,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-[24px] border border-black/5 shadow-sm overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-700">
            @if(!empty($headers))
                <thead class="bg-[#F6F7F9] border-b border-black/5 text-[#5A626A] font-bold tracking-wider uppercase text-[11px]">
                    <tr>
                        @foreach($headers as $header)
                            <th scope="col" class="px-6 py-4 whitespace-nowrap">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-black/5 {{ $striped ? '[&>tr:nth-child(even)]:bg-[#F6F7F9]/50' : '' }}">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>

