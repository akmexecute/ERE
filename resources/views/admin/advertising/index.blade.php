<x-app-layout>
    <div
        x-data="{
            rejectCampaignId: null,
            rejectionReason: '',
            openReject(id) {
                this.rejectCampaignId = id;
                this.rejectionReason = '';
            }
        }"
        class="bg-[var(--bg)] min-h-screen text-[var(--ink)]"
    >
        <!-- Full-Width Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <div class="flex flex-wrap items-end justify-between gap-4 haven-reveal">
                    <div>
                        <nav class="haven-breadcrumb mb-3 text-white/75">
                            <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">Admin</a>
                            <span class="text-white/40">/</span>
                            <span>Monetization</span>
                            <span class="text-white/40">/</span>
                            <span class="text-white font-semibold">Advertising Management</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display text-white tracking-tight">Multi-Placement Display Advertising (Module 33.6)</h1>
                        <p class="text-sm text-white/75 mt-1.5">Manage 7 advertising placements across ERE and moderate customer marketing campaigns.</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-xs text-[var(--accent)] font-semibold haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('warning'))
                <div class="haven-card-muted p-4 text-xs text-[var(--ink)] font-semibold haven-fade">
                    {{ session('warning') }}
                </div>
            @endif

            <!-- 7 Standard Placements Overview -->
            <div class="space-y-3 haven-reveal">
                <h2 class="text-base font-semibold font-display text-[var(--ink)]">Configured Placements (7 Surfaces)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 haven-stagger">
                    @foreach($placements as $placement)
                        <div class="haven-card-hover p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="haven-pill-neutral text-[10px] uppercase tracking-wider font-mono">
                                    {{ $placement->placement->value }}
                                </span>
                                <span class="text-[11px] font-semibold text-[var(--muted)]">
                                    {{ $placement->active_campaigns_count }} active
                                </span>
                            </div>

                            <div>
                                <h3 class="font-semibold text-xs text-[var(--ink)]">{{ $placement->name_en }}</h3>
                                <div class="text-[11px] text-[var(--muted)] mt-0.5">{{ $placement->duration_days }} days &middot; {{ number_format($placement->impression_limit ?? 0) }} max views</div>
                            </div>

                            <div class="pt-2 border-t border-[var(--line)] flex items-center justify-between">
                                <span class="text-sm font-semibold text-[var(--ink)]">{{ number_format((float) $placement->price_etb, 0) }} ETB</span>
                                <span class="text-[11px] font-semibold {{ $placement->is_active ? 'text-[var(--accent)]' : 'text-[var(--muted)]' }}">
                                    {{ $placement->is_active ? 'Serving' : 'Paused' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Campaigns Moderation Queue -->
            <div class="haven-table-wrap haven-reveal">
                <div class="px-6 py-4 bg-[var(--surface-2)] border-b border-[var(--line)] flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold font-display text-[var(--ink)]">Campaigns Moderation &amp; Delivery Queue</h2>
                        <p class="text-xs text-[var(--muted)]">Review pending campaigns submitted with subscriptions or direct bookings.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[var(--line)] bg-[var(--surface-2)]/60 text-[var(--muted)] uppercase text-[11px]">
                                <th class="p-3.5 pl-6 font-semibold">Campaign Details</th>
                                <th class="p-3.5 font-semibold">Advertiser</th>
                                <th class="p-3.5 font-semibold">Placement</th>
                                <th class="p-3.5 font-semibold">Delivery Metrics</th>
                                <th class="p-3.5 font-semibold">Status</th>
                                <th class="p-3.5 pr-6 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)]">
                            @forelse($campaigns as $campaign)
                                <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                    <td class="p-3.5 pl-6">
                                        <div class="font-semibold text-[var(--ink)]">{{ $campaign->title ?? 'Untitled Campaign' }}</div>
                                        @if($campaign->target_url)
                                            <a href="{{ $campaign->target_url }}" target="_blank" class="text-[11px] text-[var(--accent)] hover:underline flex items-center gap-1">
                                                <span>🔗</span> {{ Str::limit($campaign->target_url, 40) }}
                                            </a>
                                        @endif
                                        <div class="text-[10px] text-[var(--muted)] font-mono mt-0.5">UUID: {{ $campaign->uuid }}</div>
                                    </td>
                                    <td class="p-3.5">
                                        <div class="font-semibold text-[var(--ink)]">{{ $campaign->user?->name ?? 'User #' . $campaign->user_id }}</div>
                                        <div class="text-[11px] text-[var(--muted)]">{{ $campaign->user?->phone ?? $campaign->user?->email }}</div>
                                    </td>
                                    <td class="p-3.5">
                                        <span class="haven-pill-neutral text-[10px] uppercase tracking-wider">
                                            {{ $campaign->placement ?? $campaign->placement?->placement?->value }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 font-mono text-[11px]">
                                        <div>👁 {{ number_format($campaign->impressions_count) }} views</div>
                                        <div>👆 {{ number_format($campaign->clicks_count) }} clicks</div>
                                    </td>
                                    <td class="p-3.5">
                                        @php
                                            $badgeClass = match($campaign->status->value) {
                                                'active' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                                'pending_approval' => 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300',
                                                'rejected' => 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300',
                                                'completed' => 'bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)]',
                                                default => 'bg-[var(--surface-2)] text-[var(--muted)]'
                                            };
                                        @endphp
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold uppercase tracking-wider {{ $badgeClass }}">
                                            {{ $campaign->status->value }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 pr-6 text-right whitespace-nowrap space-x-2">
                                        @if($campaign->status->value === 'pending_approval' || $campaign->status->value === 'draft')
                                            <form method="POST" action="{{ route('admin.advertising.campaigns.approve', $campaign) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1 rounded-full bg-[var(--accent)] hover:bg-[var(--ink)] text-white font-semibold text-[11px] transition cursor-pointer haven-btn-press">
                                                    Approve
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                @click="openReject({{ $campaign->id }})"
                                                class="px-3 py-1 rounded-full bg-rose-100 dark:bg-rose-950/40 hover:bg-rose-200 dark:hover:bg-rose-900/50 text-rose-800 dark:text-rose-300 font-semibold text-[11px] transition cursor-pointer haven-btn-press"
                                            >
                                                Reject
                                            </button>
                                        @else
                                            <span class="text-[var(--muted)] text-[11px]">Reviewed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-6 text-center text-[var(--muted)]">
                                        No ad campaigns submitted yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($campaigns->hasPages())
                    <div class="p-4 border-t border-[var(--line)]">
                        {{ $campaigns->links() }}
                    </div>
                @endif
            </div>

            <!-- Reject Campaign Modal -->
            <div
                x-show="rejectCampaignId !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            >
                <div class="haven-card max-w-md w-full p-6 space-y-4 shadow-xl haven-modal-in" @click.outside="rejectCampaignId = null">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Reject Advertising Campaign</h3>
                        <button type="button" @click="rejectCampaignId = null" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                    </div>

                    <form :action="'/admin/advertising/campaigns/' + rejectCampaignId + '/reject'" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Reason for Rejection:</label>
                            <textarea name="rejection_reason" x-model="rejectionReason" required rows="3" placeholder="Explain compliance issues (e.g. misleading copy, broken target URL)..." class="haven-textarea w-full py-2 text-xs"></textarea>
                        </div>

                        <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                            <button type="button" @click="rejectCampaignId = null" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 transition cursor-pointer haven-btn-press">Confirm Rejection</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

