<x-app-layout>
    <div class="bg-[#f5f5f7] min-h-screen py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Agent Overview Card -->
            <div class="bg-white rounded-[28px] border border-[#e7e7ea] p-6 sm:p-10 shadow-xs">
                <div class="flex flex-col md:flex-row gap-6 md:items-start justify-between">
                    <div class="flex items-start gap-5">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-[22px] bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-2xl font-bold shrink-0">
                            {{ strtoupper(substr($user->name ?? 'A', 0, 2)) }}
                        </div>

                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl sm:text-3xl font-bold text-[#1d1d1f] tracking-[-0.04em]">
                                    {{ $user->name ?? 'Licensed Agent' }}
                                </h1>

                                @if($agent->is_verified_agent)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                                        ✓ Procl. 1357/2024 Verified
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                        Standard Listing Agent
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73]">
                                <span class="font-mono font-bold text-[#1d1d1f]">{{ $agent->agent_code }}</span>
                                @if($company)
                                    <span>•</span>
                                    <span class="font-medium text-[#1d1d1f]">{{ $company->trade_name ?: $company->legal_name }}</span>
                                @endif
                                @if($branch)
                                    <span>•</span>
                                    <span class="font-medium text-[#1d1d1f]">{{ $branch->name_en }}</span>
                                @endif
                            </div>

                            @if($agent->license_number)
                                <p class="text-[11px] text-[#6e6e73] font-mono">
                                    Professional Reg. No: {{ $agent->license_number }} (Proclamation No. 1357/2024 Metadata)
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 shrink-0">
                        <a href="{{ route('messages.inbox', ['agent' => $agent->agent_code]) }}" class="btn">
                            Send Inquiry ↗
                        </a>

                        @auth
                            @if(auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('verification_officer'))
                                @if(! $agent->is_verified_agent)
                                    <form method="POST" action="{{ route('admin.agents.verify', $agent->agent_code) }}">
                                        @csrf
                                        <button type="submit" class="btn small w-full justify-center bg-[#315c50] hover:bg-[#25463d]">
                                            Approve Verification
                                        </button>
                                    </form>
                                @endif
                            @endif
                        @endauth
                    </div>
                </div>

                <!-- Performance Metrics Strip -->
                <div class="mt-8 pt-6 border-t border-[#e7e7ea] grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-4">
                    <div class="p-4 rounded-[20px] bg-[#f5f5f7] border border-[#e7e7ea]">
                        <span class="text-[11px] font-semibold text-[#6e6e73] block">Client Rating</span>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <span class="text-2xl font-bold text-[#1d1d1f]">{{ number_format((float) $agent->average_rating, 1) }}</span>
                            <span class="text-xs text-[#315c50] font-bold">★</span>
                            <span class="text-[11px] text-[#6e6e73]">({{ $agent->reviews_count }})</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[#f5f5f7] border border-[#e7e7ea]">
                        <span class="text-[11px] font-semibold text-[#6e6e73] block">Closed Transactions</span>
                        <span class="text-2xl font-bold text-[#1d1d1f] block mt-1.5">{{ $agent->closed_deals_count }} <span class="text-xs font-normal text-[#6e6e73]">deals</span></span>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[#f5f5f7] border border-[#e7e7ea]">
                        <span class="text-[11px] font-semibold text-[#6e6e73] block">Active Listings</span>
                        <span class="text-2xl font-bold text-[#1d1d1f] block mt-1.5">{{ $agent->active_listings_count }} <span class="text-xs font-normal text-[#6e6e73]">props</span></span>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[#f5f5f7] border border-[#e7e7ea]">
                        <span class="text-[11px] font-semibold text-[#6e6e73] block">Response Rate</span>
                        <span class="text-2xl font-bold text-[#315c50] block mt-1.5">{{ $agent->response_rate_pct }}%</span>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[#f5f5f7] border border-[#e7e7ea] col-span-2 sm:col-span-1">
                        <span class="text-[11px] font-semibold text-[#6e6e73] block">Avg Response Time</span>
                        <span class="text-2xl font-bold text-[#1d1d1f] block mt-1.5">{{ $agent->avg_response_minutes }} <span class="text-xs font-normal text-[#6e6e73]">mins</span></span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 space-y-6">
                    <div class="ere-panel p-6 sm:p-8 space-y-4">
                        <h2 class="text-lg font-bold text-[#1d1d1f]">Professional Biography</h2>
                        @if($agent->bio_en)
                            <p class="text-sm text-[#6e6e73] leading-relaxed">{{ $agent->bio_en }}</p>
                        @endif
                        @if($agent->bio_am)
                            <div class="pt-4 border-t border-[#e7e7ea] text-[#1d1d1f] text-sm leading-relaxed" lang="am">
                                <span class="text-xs font-semibold text-[#6e6e73] block mb-1">ስለ ወኪሉ በአማርኛ፦</span>
                                <p>{{ $agent->bio_am }}</p>
                            </div>
                        @endif
                        @if($agent->bio_om)
                            <div class="pt-4 border-t border-[#e7e7ea] text-[#1d1d1f] text-sm leading-relaxed" lang="om">
                                <span class="text-xs font-semibold text-[#6e6e73] block mb-1">Waa'ee Bakka Bu'aa Afaan Oromootiin:</span>
                                <p>{{ $agent->bio_om }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="ere-panel p-6 sm:p-8 space-y-5">
                        <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                            <h2 class="text-lg font-bold text-[#1d1d1f]">Active Listings</h2>
                            <span class="text-xs font-bold text-[#315c50] bg-[#dce8e2] px-3 py-1 rounded-full">{{ $listings->count() }} listed</span>
                        </div>

                        @if($listings->isEmpty())
                            <div class="p-10 text-center bg-[#f5f5f7] rounded-[20px] border border-dashed border-[#d0d0d5] text-xs text-[#6e6e73]">
                                No active listings currently published by this agent.
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($listings as $item)
                                    <a href="{{ route('listings.show', $item->slug) }}" class="p-5 rounded-[20px] border border-[#e7e7ea] hover:border-[#c2d2c9] transition-all block space-y-2.5 bg-[#f5f5f7] hover:bg-white shadow-xs group">
                                        <div class="text-sm font-bold text-[#1d1d1f] group-hover:text-[#315c50] line-clamp-1">
                                            {{ $item->property?->title_en ?? $item->slug }}
                                        </div>
                                        <div class="text-sm text-[#315c50] font-bold font-mono">
                                            ETB {{ number_format((float) $item->price_etb) }}
                                        </div>
                                        <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-white text-[#6e6e73] border border-[#e7e7ea]">
                                            {{ $item->transaction_mode }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="ere-panel p-6 space-y-3">
                        <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Branch Affiliation</h3>
                        @if($branch)
                            <div class="space-y-1">
                                <strong class="text-base text-[#1d1d1f] font-bold block">{{ $branch->name_en }}</strong>
                                <span class="text-xs font-mono text-[#6e6e73] block">Code: {{ $branch->branch_code }}</span>
                                @if($branch->address_line)
                                    <p class="text-xs text-[#6e6e73] mt-1">{{ $branch->address_line }}</p>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-[#6e6e73]">Independent Licensed Associate</p>
                        @endif
                    </div>

                    <div class="ere-panel p-6 space-y-3">
                        <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Spoken Languages</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach($agent->languages_json ?? ['en', 'am'] as $lang)
                                <span class="px-3 py-1 rounded-full bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold uppercase border border-[#e7e7ea]">
                                    {{ $lang }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    @if($locations && $locations->isNotEmpty())
                        <div class="ere-panel p-6 space-y-3">
                            <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Service Coverage</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach($locations as $loc)
                                    <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-semibold">
                                        {{ $loc->name_en }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
