@props([
    'type' => 'card',
    'count' => 1,
    'lines' => 3,
])

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @for($i = 0; $i < $count; $i++)
        @if($type === 'card')
            <div class="ere-card flex flex-col h-full bg-ere-surface border border-ere-border rounded-[10px] overflow-hidden animate-pulse mb-6">
                <!-- Image skeleton -->
                <div class="w-full aspect-[16/10] bg-ere-bg relative">
                    <div class="absolute top-3 left-3 w-16 h-5 rounded-full bg-ere-border/50"></div>
                    <div class="absolute bottom-3 left-3 w-28 h-6 rounded bg-ere-border/60"></div>
                </div>
                <!-- Body skeleton -->
                <div class="p-4 sm:p-5 space-y-3 flex-1 flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="h-5 w-3/4 bg-ere-border/60 rounded"></div>
                        <div class="h-3 w-1/2 bg-ere-border/40 rounded"></div>
                    </div>
                    <div class="pt-3 border-t border-ere-border flex gap-3">
                        <div class="h-4 w-12 bg-ere-border/40 rounded"></div>
                        <div class="h-4 w-12 bg-ere-border/40 rounded"></div>
                        <div class="h-4 w-16 bg-ere-border/40 rounded"></div>
                    </div>
                    <div class="pt-3 border-t border-ere-border flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-full bg-ere-border/50"></div>
                            <div class="w-20 h-3 bg-ere-border/40 rounded"></div>
                        </div>
                        <div class="w-10 h-3 bg-ere-border/50 rounded"></div>
                    </div>
                </div>
            </div>
        @elseif($type === 'image')
            <div class="w-full h-full min-h-[200px] bg-ere-bg border border-ere-border rounded-[10px] animate-pulse"></div>
        @elseif($type === 'avatar')
            <div class="w-10 h-10 rounded-full bg-ere-border/50 animate-pulse"></div>
        @else
            <div class="space-y-2 animate-pulse">
                @for($l = 0; $l < $lines; $l++)
                    <div class="h-4 bg-ere-border/50 rounded {{ $l === $lines - 1 ? 'w-2/3' : 'w-full' }}"></div>
                @endfor
            </div>
        @endif
    @endfor
</div>

