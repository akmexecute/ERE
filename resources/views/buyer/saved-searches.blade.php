<x-app-layout>
    <x-slot name="title">Saved Search Alerts — Ethiopian Real Estate Marketplace</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 text-[#1d1d1f]">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                    <a href="{{ url('/search') }}" class="text-[#315c50] hover:underline font-medium">Marketplace</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">Search Alerts</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#1d1d1f]">
                    Saved Search Alerts
                </h1>
                <p class="text-xs text-[#6e6e73] mt-1">
                    Receive instant, daily, or weekly notifications whenever new listings match your saved filters.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ url('/search') }}"
                    class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-1.5"
                >
                    <span>🔍</span>
                    <span>Search Marketplace</span>
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-[18px] bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($searches->isEmpty())
            <div class="ere-panel p-12 text-center max-w-md mx-auto space-y-4 my-8">
                <div class="w-16 h-16 rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-3xl mx-auto">
                    🔔
                </div>
                <h2 class="text-lg font-bold text-[#1d1d1f]">No Saved Search Alerts</h2>
                <p class="text-xs text-[#6e6e73] leading-relaxed">
                    Set up search alerts from the marketplace filter screen to get notified whenever a matching property is published.
                </p>
                <div class="pt-2">
                    <a
                        href="{{ url('/search') }}"
                        class="inline-block px-6 py-2.5 rounded-full bg-[#1d1d1f] text-white text-xs font-semibold hover:bg-[#315c50] transition"
                    >
                        Browse &amp; Save a Search
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($searches as $search)
                    <div class="ere-panel p-5 flex flex-col justify-between hover:shadow-md transition space-y-4">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wider text-[10px] {{ $search->frequency === 'instant' ? 'bg-rose-50 text-rose-700' : ($search->frequency === 'daily' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#f5f5f7] text-[#1d1d1f]') }}">
                                    ⏱️ {{ $search->frequency }} Alert
                                </span>
                                <span class="flex items-center gap-1 text-[11px] {{ $search->is_active ? 'text-[#315c50] font-semibold' : 'text-[#6e6e73]' }}">
                                    <span class="w-2 h-2 rounded-full {{ $search->is_active ? 'bg-[#315c50]' : 'bg-[#e7e7ea]' }}"></span>
                                    <span>{{ $search->is_active ? 'Active' : 'Paused' }}</span>
                                </span>
                            </div>

                            <h3 class="text-base font-bold text-[#1d1d1f] leading-snug">
                                {{ $search->name }}
                            </h3>

                            <!-- Filters summary -->
                            <div class="p-3.5 bg-[#f5f5f7] border border-[#e7e7ea] rounded-[16px] space-y-1 text-xs">
                                @php
                                    $filters = $search->filters_json ?? [];
                                @endphp
                                @if(!empty($filters['city']))
                                    <div class="flex justify-between text-[#6e6e73]">
                                        <span>Location:</span>
                                        <span class="font-semibold text-[#1d1d1f]">{{ $filters['city'] }}</span>
                                    </div>
                                @endif
                                @if(!empty($filters['transaction_mode']))
                                    <div class="flex justify-between text-[#6e6e73]">
                                        <span>Mode:</span>
                                        <span class="font-semibold text-[#1d1d1f] uppercase">{{ $filters['transaction_mode'] }}</span>
                                    </div>
                                @endif
                                @if(!empty($filters['max_price']))
                                    <div class="flex justify-between text-[#6e6e73]">
                                        <span>Max Price:</span>
                                        <span class="font-semibold text-[#1d1d1f]">{{ \App\Support\Money\EtbFormatter::format((float)$filters['max_price']) }}</span>
                                    </div>
                                @endif
                                @if(!empty($filters['bedrooms']))
                                    <div class="flex justify-between text-[#6e6e73]">
                                        <span>Bedrooms:</span>
                                        <span class="font-semibold text-[#1d1d1f]">{{ $filters['bedrooms'] }}+ Beds</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#e7e7ea] flex items-center justify-between text-xs">
                            <span class="text-[#6e6e73] text-[11px]">
                                {{ $search->last_notified_at ? 'Alerted ' . $search->last_notified_at->diffForHumans(null, true) : 'No alerts yet' }}
                            </span>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('saved-searches.destroy', $search->uuid) }}" onsubmit="return confirm('Delete this search alert?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#6e6e73] hover:text-rose-600 transition" title="Delete Alert">
                                        🗑️
                                    </button>
                                </form>

                                <a
                                    href="{{ url('/search?' . http_build_query($search->filters_json ?? [])) }}"
                                    class="px-3.5 py-1.5 rounded-full bg-[#dce8e2] hover:bg-[#315c50] hover:text-white text-[#315c50] font-semibold transition"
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
</x-app-layout>
