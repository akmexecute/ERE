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
        class="bg-[#f5f5f7] min-h-screen py-8 px-4 sm:px-6 lg:px-8 text-[#1d1d1f]"
    >
        <div class="max-w-7xl mx-auto space-y-8">

            <!-- Breadcrumbs & Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#315c50] transition">Admin</a>
                        <span>/</span>
                        <span>Monetization</span>
                        <span>/</span>
                        <span class="text-[#1d1d1f] font-semibold">Advertising Management</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight">Multi-Placement Display Advertising (Module 33.6)</h1>
                    <p class="text-xs text-[#6e6e73] mt-1">Manage 7 advertising placements across ERE and moderate customer marketing campaigns.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-xs text-[#315c50] font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('warning'))
                <div class="p-4 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-xs text-[#1d1d1f] font-semibold">
                    {{ session('warning') }}
                </div>
            @endif

            <!-- 7 Standard Placements Overview -->
            <div class="space-y-3">
                <h2 class="text-base font-semibold text-[#1d1d1f]">Configured Placements (7 Surfaces)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($placements as $placement)
                        <div class="ere-panel p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] font-mono">
                                    {{ $placement->placement->value }}
                                </span>
                                <span class="text-[11px] font-semibold text-[#6e6e73]">
                                    {{ $placement->active_campaigns_count }} active
                                </span>
                            </div>

                            <div>
                                <h3 class="font-semibold text-xs text-[#1d1d1f]">{{ $placement->name_en }}</h3>
                                <div class="text-[11px] text-[#6e6e73] mt-0.5">{{ $placement->duration_days }} days &middot; {{ number_format($placement->impression_limit ?? 0) }} max views</div>
                            </div>

                            <div class="pt-2 border-t border-[#e7e7ea] flex items-center justify-between">
                                <span class="text-sm font-semibold text-[#1d1d1f]">{{ number_format((float) $placement->price_etb, 0) }} ETB</span>
                                <span class="text-[11px] font-semibold {{ $placement->is_active ? 'text-[#315c50]' : 'text-[#6e6e73]' }}">
                                    {{ $placement->is_active ? 'Serving' : 'Paused' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Campaigns Moderation Queue -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="px-6 py-4 bg-[#f5f5f7] border-b border-[#e7e7ea] flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-[#1d1d1f]">Campaigns Moderation &amp; Delivery Queue</h2>
                        <p class="text-xs text-[#6e6e73]">Review pending campaigns submitted with subscriptions or direct bookings.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[#e7e7ea] bg-[#f5f5f7]/60 text-[#6e6e73] uppercase text-[11px]">
                                <th class="p-3.5 pl-6 font-semibold">Campaign Details</th>
                                <th class="p-3.5 font-semibold">Advertiser</th>
                                <th class="p-3.5 font-semibold">Placement</th>
                                <th class="p-3.5 font-semibold">Delivery Metrics</th>
                                <th class="p-3.5 font-semibold">Status</th>
                                <th class="p-3.5 pr-6 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($campaigns as $campaign)
                                <tr class="hover:bg-[#f5f5f7]/70 transition">
                                    <td class="p-3.5 pl-6">
                                        <div class="font-semibold text-[#1d1d1f]">{{ $campaign->title ?? 'Untitled Campaign' }}</div>
                                        @if($campaign->target_url)
                                            <a href="{{ $campaign->target_url }}" target="_blank" class="text-[11px] text-[#315c50] hover:underline flex items-center gap-1">
                                                <span>🔗</span> {{ Str::limit($campaign->target_url, 40) }}
                                            </a>
                                        @endif
                                        <div class="text-[10px] text-[#6e6e73] font-mono mt-0.5">UUID: {{ $campaign->uuid }}</div>
                                    </td>
                                    <td class="p-3.5">
                                        <div class="font-semibold text-[#1d1d1f]">{{ $campaign->user?->name ?? 'User #' . $campaign->user_id }}</div>
                                        <div class="text-[11px] text-[#6e6e73]">{{ $campaign->user?->phone ?? $campaign->user?->email }}</div>
                                    </td>
                                    <td class="p-3.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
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
                                                'active' => 'bg-[#dce8e2] text-[#315c50]',
                                                'pending_approval' => 'bg-amber-100 text-amber-800',
                                                'rejected' => 'bg-rose-100 text-rose-800',
                                                'completed' => 'bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]',
                                                default => 'bg-[#f5f5f7] text-[#6e6e73]'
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
                                                <button type="submit" class="px-3 py-1 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white font-semibold text-[11px] transition cursor-pointer">
                                                    Approve
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                @click="openReject({{ $campaign->id }})"
                                                class="px-3 py-1 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-800 font-semibold text-[11px] transition cursor-pointer"
                                            >
                                                Reject
                                            </button>
                                        @else
                                            <span class="text-[#6e6e73] text-[11px]">Reviewed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-6 text-center text-[#6e6e73]">
                                        No ad campaigns submitted yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($campaigns->hasPages())
                    <div class="p-4 border-t border-[#e7e7ea]">
                        {{ $campaigns->links() }}
                    </div>
                @endif
            </div>

            <!-- Reject Campaign Modal -->
            <div
                x-show="rejectCampaignId !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            >
                <div class="ere-panel max-w-md w-full p-6 space-y-4 shadow-xl" @click.outside="rejectCampaignId = null">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Reject Advertising Campaign</h3>
                        <button type="button" @click="rejectCampaignId = null" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                    </div>

                    <form :action="'/admin/advertising/campaigns/' + rejectCampaignId + '/reject'" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Reason for Rejection:</label>
                            <textarea name="rejection_reason" x-model="rejectionReason" required rows="3" placeholder="Explain compliance issues (e.g. misleading copy, broken target URL)..." class="ere-input w-full py-2 text-xs"></textarea>
                        </div>

                        <div class="pt-3 border-t border-[#e7e7ea] flex justify-end gap-2">
                            <button type="button" @click="rejectCampaignId = null" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-rose-600 text-white font-semibold hover:bg-rose-700 transition cursor-pointer">Confirm Rejection</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

