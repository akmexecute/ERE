<x-ere.dashboard-shell
    :title="__('Saved Search Alerts')"
    :subtitle="__('Receive instant, daily, or weekly notifications whenever new listings match your saved filters.')"
    activeWorkspace="personal"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => 'Marketplace', 'url' => url('/search')],
        ['label' => __('Search Alerts')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ url('/search') }}"
            class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs whitespace-nowrap"
        >
            <x-ere.icon name="search" />
            <span>{{ __('Search Marketplace') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">
            @if (session('success'))
                <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if($searches->isEmpty())
                <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                    <div class="w-16 h-16 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center mx-auto">
                        <x-ere.icon name="bell" />
                    </div>
                    <h2 class="text-lg font-bold text-[var(--ink)] font-display">No Saved Search Alerts</h2>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        Set up search alerts from the marketplace filter screen to get notified whenever a matching property is published.
                    </p>
                    <div class="pt-2">
                        <a
                            href="{{ url('/search') }}"
                            class="btn btn-primary haven-btn-press inline-flex"
                        >
                            Browse &amp; Save a Search
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                    @foreach($searches as $search)
                        <div class="haven-card haven-card-hover p-5 sm:p-6 flex flex-col justify-between space-y-4">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="px-2.5 py-0.5 rounded-full inline-flex items-center gap-1 font-bold uppercase tracking-wider text-[10px] {{ $search->frequency === 'instant' ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300' : ($search->frequency === 'daily' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] text-[var(--ink)]') }}">
                                        <x-ere.icon name="clock" />
                                        <span>{{ $search->frequency }} Alert</span>
                                    </span>
                                    <span class="flex items-center gap-1.5 text-[11px] {{ $search->is_active ? 'text-[var(--accent)] font-semibold' : 'text-[var(--muted)]' }}">
                                        <span class="w-2 h-2 rounded-full {{ $search->is_active ? 'bg-[var(--accent)]' : 'bg-[var(--line)]' }}"></span>
                                        <span>{{ $search->is_active ? 'Active' : 'Paused' }}</span>
                                    </span>
                                </div>

                                <h3 class="text-base font-bold text-[var(--ink)] leading-snug">
                                    {{ $search->name }}
                                </h3>

                                <!-- Filters summary -->
                                <div class="p-3.5 haven-card-muted space-y-1.5 text-xs">
                                    @php
                                        $filters = $search->filters_json ?? [];
                                    @endphp
                                    @if(!empty($filters['city']))
                                        <div class="flex justify-between text-[var(--muted)]">
                                            <span>Location:</span>
                                            <span class="font-semibold text-[var(--ink)]">{{ $filters['city'] }}</span>
                                        </div>
                                    @endif
                                    @if(!empty($filters['transaction_mode']))
                                        <div class="flex justify-between text-[var(--muted)]">
                                            <span>Mode:</span>
                                            <span class="font-semibold text-[var(--ink)] uppercase">{{ $filters['transaction_mode'] }}</span>
                                        </div>
                                    @endif
                                    @if(!empty($filters['max_price']))
                                        <div class="flex justify-between text-[var(--muted)]">
                                            <span>Max Price:</span>
                                            <span class="font-semibold text-[var(--ink)] tabular-nums">{{ \App\Support\Money\EtbFormatter::format((float)$filters['max_price']) }}</span>
                                        </div>
                                    @endif
                                    @if(!empty($filters['bedrooms']))
                                        <div class="flex justify-between text-[var(--muted)]">
                                            <span>Bedrooms:</span>
                                            <span class="font-semibold text-[var(--ink)]">{{ $filters['bedrooms'] }}+ Beds</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="pt-3.5 border-t border-[var(--line)] flex items-center justify-between text-xs">
                                <span class="text-[var(--muted)] text-[11px]">
                                    {{ $search->last_notified_at ? 'Alerted ' . $search->last_notified_at->diffForHumans(null, true) : 'No alerts yet' }}
                                </span>

                                <div class="flex items-center gap-2.5">
                                    <form method="POST" action="{{ route('saved-searches.destroy', $search->uuid) }}" onsubmit="return confirm('Delete this search alert?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[var(--muted)] hover:text-rose-600 transition inline-flex items-center cursor-pointer" title="Delete Alert" aria-label="Delete Alert">
                                            <x-ere.icon name="trash" />
                                        </button>
                                    </form>

                                    <a
                                        href="{{ url('/search?' . http_build_query($search->filters_json ?? [])) }}"
                                        class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] hover:text-white text-[var(--accent)] font-semibold transition haven-btn-press"
                                    >
                                        Run Search →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
    </div>
</x-ere.dashboard-shell>
