@props([
    'viewing',
    'role' => 'buyer', // 'buyer' or 'seller'
])

@php
    $statusColors = match ($viewing->status) {
        'confirmed' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
        'completed' => 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]',
        'cancelled', 'no_show' => 'bg-rose-500/10 text-rose-600 dark:text-rose-300 border border-rose-500/25',
        default => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/25',
    };
@endphp

<div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
    <div class="space-y-1 min-w-0">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-semibold text-[var(--ink)]">{{ $viewing->property?->title_en ?? $viewing->listing?->title_en ?? 'Property Viewing #' . $viewing->id }}</span>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $statusColors }}">
                {{ ucfirst(str_replace('_', ' ', (string) $viewing->status)) }}
            </span>
        </div>
        <p class="text-[var(--muted)]">
            Scheduled: <strong class="text-[var(--ink)]">{{ $viewing->scheduled_at?->format('M d, Y H:i') }}</strong>
            @if($role === 'seller' && $viewing->client)
                • Visitor: <strong class="text-[var(--ink)]">{{ $viewing->client->name }}</strong>
            @elseif($role === 'buyer' && $viewing->agent)
                • Representative: <strong class="text-[var(--ink)]">{{ $viewing->agent->name }}</strong>
            @endif
            @if($viewing->notes)
                • {{ Str::limit($viewing->notes, 90) }}
            @endif
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
        @if($viewing->listing && $viewing->listing->slug)
            <a href="{{ route('listings.show', $viewing->listing->slug) }}" class="btn ghost small">
                View Listing
            </a>
        @endif

        @if($role === 'seller' && $viewing->status === 'requested')
            <form method="POST" action="{{ route('viewings.status.update', $viewing->id) }}" class="inline">
                @csrf
                <input type="hidden" name="status" value="confirmed">
                <button type="submit" class="btn btn-primary small inline-flex items-center gap-1.5">
                    <x-ere.icon name="check" />
                    <span>Confirm Slot</span>
                </button>
            </form>
        @endif

        @if($role === 'seller' && in_array($viewing->status, ['requested', 'confirmed'], true))
            <form method="POST" action="{{ route('viewings.status.update', $viewing->id) }}" class="inline">
                @csrf
                <input type="hidden" name="status" value="completed">
                <button type="submit" class="btn small">
                    Complete
                </button>
            </form>
        @endif

        @if(in_array($viewing->status, ['requested', 'confirmed'], true))
            <form method="POST" action="{{ route('viewings.status.update', $viewing->id) }}" class="inline">
                @csrf
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="px-3 py-1.5 rounded-full border border-rose-500/30 text-rose-600 dark:text-rose-300 hover:bg-rose-500/10 font-semibold transition cursor-pointer">
                    Cancel
                </button>
            </form>
        @endif
    </div>
</div>
