<x-app-layout>
    <div class="ere-detail-theme bg-[var(--bg)] min-h-screen pb-12 haven-fade">
        <!-- Dark Architectural Navy Agent Profile Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-5">
                <nav class="haven-breadcrumb mb-0">
                    <a href="{{ route('home') }}">{{ __('Home') }}</a>
                    <span>/</span>
                    <a href="{{ route('agents.index') }}">{{ __('Licensed Agents') }}</a>
                    <span>/</span>
                    <span class="font-semibold">{{ $user->name ?? 'Agent' }}</span>
                </nav>

                <div class="flex flex-col md:flex-row gap-6 md:items-center justify-between">
                    <div class="flex items-start gap-5">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-[22px] bg-[#f15a24]/20 text-[#ff8e66] flex items-center justify-center text-2xl font-extrabold shrink-0 border border-white/20">
                            {{ strtoupper(substr($user->name ?? 'A', 0, 2)) }}
                        </div>

                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight font-display">
                                    {{ $user->name ?? 'Licensed Agent' }}
                                </h1>

                                @if($agent->is_verified_agent)
                                    <span class="haven-pill inline-flex items-center gap-1">
                                        <x-ere.icon name="check" />
                                        <span>Procl. 1357/2024 Verified</span>
                                    </span>
                                @else
                                    <span class="haven-pill-neutral">
                                        Standard Listing Agent
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-xs text-white/80">
                                <span class="font-mono font-bold text-white">{{ $agent->agent_code }}</span>
                                @if($company)
                                    <span>•</span>
                                    <span class="font-medium text-white">{{ $company->trade_name ?: $company->legal_name }}</span>
                                @endif
                                @if($branch)
                                    <span>•</span>
                                    <span class="font-medium text-white">{{ $branch->name_en }}</span>
                                @endif
                            </div>

                            @if($agent->license_number)
                                <p class="text-[11px] text-white/70 font-mono">
                                    Professional Reg. No: {{ $agent->license_number }} (Proclamation No. 1357/2024 Metadata)
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 shrink-0">
                        <a href="{{ route('messages.inbox', ['agent' => $agent->agent_code]) }}" class="viva-btn-orange px-6 py-3 rounded-full text-xs font-bold text-center">
                            Send Inquiry ↗
                        </a>

                        @auth
                            @if(auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('verification_officer'))
                                @if(! $agent->is_verified_agent)
                                    <form method="POST" action="{{ route('admin.agents.verify', $agent->agent_code) }}">
                                        @csrf
                                        <button type="submit" class="btn small w-full justify-center">
                                            Approve Verification
                                        </button>
                                    </form>
                                @endif
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">
            <!-- Performance Metrics Strip -->
            <div class="haven-card p-6 sm:p-8">
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-4 haven-stagger">
                    <div class="p-4 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)]">
                        <span class="text-[11px] font-semibold text-[var(--muted)] block">Client Rating</span>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            <span class="text-2xl font-extrabold text-[var(--ink)]">{{ number_format((float) $agent->average_rating, 1) }}</span>
                            <x-ere.icon name="star" :filled="true" class="text-[var(--accent)]" />
                            <span class="text-[11px] text-[var(--muted)]">({{ $agent->reviews_count }})</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)]">
                        <span class="text-[11px] font-semibold text-[var(--muted)] block">Closed Transactions</span>
                        <span class="text-2xl font-extrabold text-[var(--ink)] block mt-1.5">{{ $agent->closed_deals_count }} <span class="text-xs font-normal text-[var(--muted)]">deals</span></span>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)]">
                        <span class="text-[11px] font-semibold text-[var(--muted)] block">Active Listings</span>
                        <span class="text-2xl font-extrabold text-[var(--ink)] block mt-1.5">{{ $agent->active_listings_count }} <span class="text-xs font-normal text-[var(--muted)]">props</span></span>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)]">
                        <span class="text-[11px] font-semibold text-[var(--muted)] block">Response Rate</span>
                        <span class="text-2xl font-extrabold text-[var(--accent)] block mt-1.5">{{ $agent->response_rate_pct }}%</span>
                    </div>

                    <div class="p-4 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)] col-span-2 sm:col-span-1">
                        <span class="text-[11px] font-semibold text-[var(--muted)] block">Avg Response Time</span>
                        <span class="text-2xl font-extrabold text-[var(--ink)] block mt-1.5">{{ $agent->avg_response_minutes }} <span class="text-xs font-normal text-[var(--muted)]">mins</span></span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 space-y-6">
                    <div class="haven-card haven-reveal p-6 sm:p-8 space-y-4">
                        <h2 class="text-lg font-bold text-[var(--ink)]">Professional Biography</h2>
                        @if($agent->bio_en)
                            <p class="text-sm text-[var(--muted)] leading-relaxed">{{ $agent->bio_en }}</p>
                        @endif
                        @if($agent->bio_am)
                            <div class="pt-4 border-t border-[var(--line)] text-[var(--ink)] text-sm leading-relaxed" lang="am">
                                <span class="text-xs font-semibold text-[var(--muted)] block mb-1">ስለ ወኪሉ በአማርኛ፦</span>
                                <p>{{ $agent->bio_am }}</p>
                            </div>
                        @endif
                        @if($agent->bio_om)
                            <div class="pt-4 border-t border-[var(--line)] text-[var(--ink)] text-sm leading-relaxed" lang="om">
                                <span class="text-xs font-semibold text-[var(--muted)] block mb-1">Waa'ee Bakka Bu'aa Afaan Oromootiin:</span>
                                <p>{{ $agent->bio_om }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="haven-card haven-reveal p-6 sm:p-8 space-y-5">
                        <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                            <h2 class="text-lg font-bold text-[var(--ink)]">Active Listings</h2>
                            <span class="haven-pill">{{ $listings->count() }} listed</span>
                        </div>

                        @if($listings->isEmpty())
                            <div class="p-10 text-center bg-[var(--surface-2)] rounded-[20px] border border-dashed border-[var(--line-strong)] text-xs text-[var(--muted)]">
                                No active listings currently published by this agent.
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 haven-stagger">
                                @foreach($listings as $item)
                                    <a href="{{ route('listings.show', $item->slug) }}" class="p-5 rounded-[20px] border border-[var(--line)] hover:border-[var(--accent)] hover:-translate-y-0.5 transition-all block space-y-2.5 bg-[var(--surface-2)] hover:bg-[var(--surface)] shadow-xs group">
                                        <div class="text-sm font-bold text-[var(--ink)] group-hover:text-[var(--accent)] line-clamp-1">
                                            {{ $item->property?->title_en ?? $item->slug }}
                                        </div>
                                        <div class="text-sm text-[var(--accent)] font-bold font-mono">
                                            ETB {{ number_format((float) $item->price_etb) }}
                                        </div>
                                        <span class="haven-pill-neutral text-[10px] py-0.5 px-3 uppercase">
                                            {{ $item->transaction_mode }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="haven-card haven-reveal p-6 space-y-3">
                        <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Branch Affiliation</h3>
                        @if($branch)
                            <div class="space-y-1">
                                <strong class="text-base text-[var(--ink)] font-bold block">{{ $branch->name_en }}</strong>
                                <span class="text-xs font-mono text-[var(--muted)] block">Code: {{ $branch->branch_code }}</span>
                                @if($branch->address_line)
                                    <p class="text-xs text-[var(--muted)] mt-1">{{ $branch->address_line }}</p>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-[var(--muted)]">Independent Licensed Associate</p>
                        @endif
                    </div>

                    <div class="haven-card haven-reveal p-6 space-y-3">
                        <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Spoken Languages</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach($agent->languages_json ?? ['en', 'am'] as $lang)
                                <span class="haven-pill-neutral uppercase">
                                    {{ $lang }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    @if($locations && $locations->isNotEmpty())
                        <div class="haven-card haven-reveal p-6 space-y-3">
                            <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Service Coverage</h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach($locations as $loc)
                                    <span class="haven-pill">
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
