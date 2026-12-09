<x-app-layout>
    <div
        x-data="{
            selectedPlanId: {{ $plans->where('code', 'agent_pro')->first()->id ?? $plans->first()->id ?? 1 }},
            selectedPlanCode: '{{ $plans->where('code', 'agent_pro')->first()->code ?? $plans->first()->code ?? 'free' }}',
            selectedPlanPrice: {{ (float) ($plans->where('code', 'agent_pro')->first()->price_etb ?? 0) }},
            selectedPlanName: '{{ $plans->where('code', 'agent_pro')->first()->name_en ?? 'Selected Plan' }}',
            selectedPlanDuration: {{ (int) ($plans->where('code', 'agent_pro')->first()->duration_days ?? 30) }},
            
            selectedPromoId: '',
            selectedPromoPrice: 0.00,
            selectedPromoTitle: '',
            targetListingId: '',
            
            selectedAdId: '',
            selectedAdPrice: 0.00,
            selectedAdTitle: '',
            targetAdTitle: '',
            targetAdUrl: '',
            
            paymentMethod: 'telebirr',
            
            isPlanFree() {
                return this.selectedPlanPrice <= 0 || this.selectedPlanCode === 'free';
            },

            selectPlan(plan) {
                this.selectedPlanId = plan.id;
                this.selectedPlanCode = plan.code;
                this.selectedPlanPrice = parseFloat(plan.price_etb);
                this.selectedPlanName = plan.name_en;
                this.selectedPlanDuration = parseInt(plan.duration_days);

                if (this.isPlanFree()) {
                    this.selectedPromoId = '';
                    this.selectedPromoPrice = 0.00;
                    this.selectedAdId = '';
                    this.selectedAdPrice = 0.00;
                }
            },

            selectPromo(pkg) {
                if (this.isPlanFree()) return;
                if (!pkg || this.selectedPromoId === pkg.id) {
                    this.selectedPromoId = '';
                    this.selectedPromoPrice = 0.00;
                    this.selectedPromoTitle = '';
                } else {
                    this.selectedPromoId = pkg.id;
                    this.selectedPromoPrice = parseFloat(pkg.price_etb);
                    this.selectedPromoTitle = pkg.name_en;
                }
            },

            selectAd(ad) {
                if (this.isPlanFree()) return;
                if (!ad || this.selectedAdId === ad.id) {
                    this.selectedAdId = '';
                    this.selectedAdPrice = 0.00;
                    this.selectedAdTitle = '';
                } else {
                    this.selectedAdId = ad.id;
                    this.selectedAdPrice = parseFloat(ad.price_etb);
                    this.selectedAdTitle = ad.name_en;
                }
            },

            subtotal() {
                return this.selectedPlanPrice + this.selectedPromoPrice + this.selectedAdPrice;
            },

            vatAmount() {
                return this.isPlanFree() ? 0.00 : +(this.subtotal() * 0.15).toFixed(2);
            },

            grandTotal() {
                return +(this.subtotal() + this.vatAmount()).toFixed(2);
            },

            formatMoney(val) {
                return new Intl.NumberFormat('en-ET', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(val);
            }
        }"
        class="bg-[var(--bg)] min-h-screen text-[var(--ink)] pb-16"
    >
        <!-- Haven Page Hero -->
        <section class="haven-page-hero mb-10">
            <div class="wrap text-center max-w-3xl mx-auto space-y-4">
                <span class="haven-pill-neutral">
                    <span class="h-2 w-2 rounded-full bg-[var(--accent)]"></span>
                    የአባላት ዕቅዶች &middot; Membership &amp; Monetization Engine
                </span>
                <h1 class="text-3xl sm:text-5xl font-bold text-[var(--ink)] tracking-tight font-display">
                    Scale Your Real Estate Reach Across Ethiopia
                </h1>
                <p class="text-[var(--muted)] text-sm sm:text-base leading-relaxed">
                    Designed for independent brokers, accredited agencies, property developers, short-stay hosts, and private owners. Choose the right tier to expand your listings, publish 360° virtual tours, and access advanced PostGIS neighborhood heatmaps.
                </p>

                @if($activeSubscription)
                    <div class="mt-4 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-left inline-flex items-center gap-3 haven-fade">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--accent)] text-white"><x-ere.icon name="check" /></span>
                        <div>
                            <div class="text-xs font-bold text-[var(--accent)]">Current Active Subscription: <span class="font-mono text-[var(--ink)]">{{ $activeSubscription->plan?->name_en ?? 'Active Plan' }}</span></div>
                            <div class="text-[11px] text-[var(--ink-2)]">Valid until: <strong>{{ $activeSubscription->expires_at?->format('d M Y') }}</strong> ({{ $activeSubscription->expires_at?->diffForHumans() }})</div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <div class="wrap space-y-12">

            <!-- Dynamic Plans Grid (Database-Driven) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 haven-stagger">
                @foreach($plans as $plan)
                    <div
                        data-plan-code="{{ $plan->code }}"
                        @click="selectPlan({{ \Illuminate\Support\Js::from($plan) }})"
                        :class="selectedPlanId === {{ $plan->id }} ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] shadow-md bg-[var(--surface)]' : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--accent)]/40'"
                        class="haven-card haven-card-hover p-4 sm:p-5 flex flex-col justify-between cursor-pointer relative"
                    >
                        @if($plan->code === 'agent_pro')
                            <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-3 py-0.5 rounded-full bg-[var(--ink)] text-[var(--bg)] text-[10px] font-bold tracking-wide shadow-xs">
                                Popular
                            </div>
                        @endif

                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-[var(--ink)] text-base">{{ $plan->name_en }}</h3>
                                <div
                                    :class="selectedPlanId === {{ $plan->id }} ? 'bg-[var(--accent)] border-[var(--accent)] text-white' : 'border-[var(--line)] text-transparent'"
                                    class="h-5 w-5 rounded-full border flex items-center justify-center shrink-0 transition-colors"
                                >
                                    <x-ere.icon name="check" />
                                </div>
                            </div>

                            @if($plan->name_am)
                                <div class="text-xs text-[var(--muted)] font-medium font-ethiopic">{{ $plan->name_am }}</div>
                            @endif

                            <div class="pt-2.5 border-t border-[var(--line)]">
                                @if((float) $plan->price_etb <= 0)
                                    <div class="text-2xl font-extrabold text-[var(--ink)] font-display">Free</div>
                                    <div class="text-[11px] text-[var(--muted)]">No payment required</div>
                                @else
                                    <div class="text-2xl font-extrabold text-[var(--ink)] tabular-nums">
                                        {{ number_format((float) $plan->price_etb, 0) }} <span class="text-xs font-semibold text-[var(--muted)]">ETB</span>
                                    </div>
                                    <div class="text-[11px] text-[var(--muted)]">per {{ $plan->duration_days }} days</div>
                                @endif
                            </div>

                            <p class="text-xs text-[var(--muted)] leading-snug min-h-[48px]">
                                {{ $plan->description_en }}
                            </p>

                            <!-- Mini Feature Highlights -->
                            <ul class="text-[11px] space-y-1.5 pt-2.5 border-t border-[var(--line)] text-[var(--muted)]">
                                @php
                                    $valMap = $plan->featureValues->keyBy('feature_id');
                                @endphp
                                @foreach($features->take(4) as $f)
                                    @php
                                        $val = $valMap->get($f->id)?->value ?? $f->default_value;
                                    @endphp
                                    <li class="flex items-center gap-1.5 truncate">
                                        @if($val === 'true')
                                            <x-ere.icon name="check" class="text-[var(--accent)]" />
                                            <span class="truncate text-[var(--ink)]">{{ $f->name_en }}</span>
                                        @elseif($val === 'false' || empty($val))
                                            <span class="text-[var(--muted)]/50">&ndash;</span>
                                            <span class="text-[var(--muted)]/70 truncate">{{ $f->name_en }}</span>
                                        @else
                                            <span class="font-bold text-[var(--ink)]">{{ $val }}</span>
                                            <span class="truncate">{{ $f->name_en }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <button
                            type="button"
                            :class="selectedPlanId === {{ $plan->id }} ? 'bg-[var(--accent)] text-white' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent)]'"
                            class="mt-4 w-full py-2.5 px-3 rounded-full text-xs font-semibold transition haven-btn-press"
                        >
                            <span x-text="selectedPlanId === {{ $plan->id }} ? 'Selected' : 'Select Plan'"></span>
                        </button>
                    </div>
                @endforeach
            </div>

            <!-- Complete Feature Comparison Matrix (Module 33.1) -->
            <div class="haven-table-wrap haven-reveal">
                <div class="px-6 py-5 bg-gradient-to-r from-[#091829] via-[#0e2238] to-[#173454] text-white flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold font-display">Feature Comparison Matrix</h2>
                        <p class="text-xs text-white/75">Detailed breakdown of quotas and privileges across all tiers.</p>
                    </div>
                    <span class="text-xs bg-white/10 px-3 py-1 rounded-full text-white font-mono border border-white/15">SRS Module 33</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[var(--line)] bg-[var(--surface-2)] text-[var(--ink)]">
                                <th class="p-4 pl-6 font-semibold w-1/4">Platform Capability / Feature</th>
                                @foreach($plans as $plan)
                                    <th class="p-4 text-center font-bold {{ $plan->code === 'agent_pro' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : '' }}">
                                        {{ $plan->name_en }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)]">
                            @foreach($features as $f)
                                <tr>
                                    <td class="p-4 pl-6">
                                        <div class="font-semibold text-[var(--ink)]">{{ $f->name_en }}</div>
                                        @if($f->name_am)
                                            <div class="text-[11px] text-[var(--muted)] font-ethiopic">{{ $f->name_am }}</div>
                                        @endif
                                        <div class="text-[11px] text-[var(--muted)]">{{ $f->description_en }}</div>
                                    </td>

                                    @foreach($plans as $plan)
                                        @php
                                            $fv = $plan->featureValues->firstWhere('feature_id', $f->id);
                                            $val = $fv ? $fv->value : $f->default_value;
                                        @endphp
                                        <td class="p-4 text-center {{ $plan->code === 'agent_pro' ? 'bg-[var(--accent-soft)]/40' : '' }}">
                                            @if($f->value_type->value === 'boolean')
                                                @if($val === 'true' || $val === '1')
                                                    <span class="inline-flex items-center justify-center h-6 w-6 rounded-full bg-[var(--accent-soft)] text-[var(--accent)]"><x-ere.icon name="check" /></span>
                                                @else
                                                    <span class="text-[var(--muted)]/40 font-bold text-base">&times;</span>
                                                @endif
                                            @elseif($val === 'unlimited')
                                                <span class="haven-pill text-[11px]">Unlimited</span>
                                            @else
                                                <span class="font-bold text-[var(--ink)]">{{ $val }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Interactive Checkout Configuration Drawer / Form -->
            <form method="POST" action="{{ route('subscriptions.checkout') }}" class="haven-card haven-reveal p-6 sm:p-8 space-y-8">
                @csrf
                <input type="hidden" name="plan_id" :value="selectedPlanId">
                <input type="hidden" name="promotion_package_id" :value="selectedPromoId">
                <input type="hidden" name="ad_placement_id" :value="selectedAdId">
                <input type="hidden" name="payment_method" :value="paymentMethod">

                <div class="border-b border-[var(--line)] pb-4">
                    <h2 class="text-xl sm:text-2xl font-bold text-[var(--ink)] font-display">Configure Subscription Checkout</h2>
                    <p class="text-xs sm:text-sm text-[var(--muted)] mt-1">Review selected tier, add optional promotional marketing boosts, and complete payment.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Left: Selected Plan & Add-ons Options (8 cols) -->
                    <div class="lg:col-span-8 space-y-7">

                        <!-- Selected Plan Summary Card -->
                        <div class="p-5 rounded-2xl border border-[var(--line)] bg-[var(--accent-soft)]/50 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <span class="text-xs font-semibold text-[var(--accent)]">Selected Plan</span>
                                <div class="text-lg font-bold text-[var(--ink)]" x-text="selectedPlanName"></div>
                                <div class="text-xs text-[var(--muted)]">Validity: <span x-text="selectedPlanDuration"></span> days &middot; Currency: ETB</div>
                            </div>
                            <div class="text-right">
                                <div class="text-xl font-black text-[var(--ink)] tabular-nums" x-text="isPlanFree() ? 'Free' : formatMoney(selectedPlanPrice) + ' ETB'"></div>
                                <div class="text-[11px] text-[var(--muted)]">Base membership fee</div>
                            </div>
                        </div>

                        <!-- Optional Promoted Listing Upgrade Section (Module 33.5) -->
                        <div class="space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-[var(--ink)] flex items-center gap-2">
                                    <x-ere.icon name="send" class="text-[var(--accent)]" />
                                    <span>Promoted Listing Upgrade (Optional)</span>
                                </h3>
                                <span class="text-xs text-[var(--muted)]">Higher rank &amp; visual badges</span>
                            </div>

                            <template x-if="isPlanFree()">
                                <div class="haven-card-muted p-4 text-xs text-[var(--muted)]">
                                    <span class="font-semibold text-[var(--ink)]">Notice:</span> Standard Free tier listings are indexed at base relevance. Promotional ranking packages and highlight badges require an Agent Pro, Agency, Developer, or Enterprise plan.
                                </div>
                            </template>

                            <template x-if="!isPlanFree()">
                                <div class="space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                                        @foreach($promotionPackages->where('tier.value', '!=', 'standard') as $promo)
                                            <div
                                                @click="selectPromo({{ \Illuminate\Support\Js::from($promo) }})"
                                                :class="selectedPromoId == {{ $promo->id }} ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] bg-[var(--accent-soft)]/35' : 'border-[var(--line)] hover:border-[var(--accent)]/40 bg-[var(--surface)]'"
                                                class="rounded-2xl border p-3.5 cursor-pointer transition flex flex-col justify-between"
                                            >
                                                <div>
                                                    <div class="flex items-center justify-between gap-1">
                                                        <span class="font-bold text-xs text-[var(--ink)]">{{ $promo->name_en }}</span>
                                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)]">+{{ $promo->ranking_weight }} wt</span>
                                                    </div>
                                                    <div class="text-[11px] text-[var(--muted)] mt-1">{{ $promo->duration_days }} days validity</div>
                                                </div>
                                                <div class="mt-2 pt-2 border-t border-[var(--line)] flex items-center justify-between">
                                                    <span class="font-extrabold text-[var(--ink)] text-xs tabular-nums">+{{ number_format((float) $promo->price_etb, 0) }} ETB</span>
                                                    <span class="text-xs" :class="selectedPromoId == {{ $promo->id }} ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                                        <span x-text="selectedPromoId == {{ $promo->id }} ? 'Added' : '+ Add'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if(auth()->check() && $userListings->count() > 0)
                                        <div x-show="selectedPromoId" class="pt-2 haven-fade">
                                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Apply Promotion to Property Listing:</label>
                                            <select name="target_listing_id" x-model="targetListingId" class="haven-select text-xs">
                                                <option value="">-- Select Listing to Boost --</option>
                                                @foreach($userListings as $listing)
                                                    <option value="{{ $listing->id }}">#{{ $listing->id }} - {{ $listing->title_en }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>
                            </template>
                        </div>

                        <!-- Optional Multi-Placement Advertising Section (Module 33.6) -->
                        <div class="space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-[var(--ink)] flex items-center gap-2">
                                    <x-ere.icon name="megaphone" class="text-[var(--accent)]" />
                                    <span>Multi-Placement Display Advertising (Optional)</span>
                                </h3>
                                <span class="text-xs text-[var(--muted)]">Homepage, Search &amp; Category Banners</span>
                            </div>

                            <template x-if="isPlanFree()">
                                <div class="haven-card-muted p-4 text-xs text-[var(--muted)]">
                                    <span class="font-semibold text-[var(--ink)]">Notice:</span> Display advertising slots across ERE high-traffic surfaces are exclusive to active commercial members.
                                </div>
                            </template>

                            <template x-if="!isPlanFree()">
                                <div class="space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                        @foreach($adPlacements->take(6) as $ad)
                                            <div
                                                @click="selectAd({{ \Illuminate\Support\Js::from($ad) }})"
                                                :class="selectedAdId == {{ $ad->id }} ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] bg-[var(--accent-soft)]/35' : 'border-[var(--line)] hover:border-[var(--accent)]/40 bg-[var(--surface)]'"
                                                class="rounded-2xl border p-3.5 cursor-pointer transition flex flex-col justify-between"
                                            >
                                                <div>
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-bold text-xs text-[var(--ink)]">{{ $ad->name_en }}</span>
                                                    </div>
                                                    <div class="text-[11px] text-[var(--muted)] mt-0.5">{{ $ad->duration_days }} days &middot; {{ number_format($ad->impression_limit ?? 0) }} max views</div>
                                                </div>
                                                <div class="mt-2 pt-2 border-t border-[var(--line)] flex items-center justify-between">
                                                    <span class="font-extrabold text-[var(--ink)] text-xs tabular-nums">+{{ number_format((float) $ad->price_etb, 0) }} ETB</span>
                                                    <span class="text-xs" :class="selectedAdId == {{ $ad->id }} ? 'text-[var(--accent)] font-bold' : 'text-[var(--muted)]'">
                                                        <span x-text="selectedAdId == {{ $ad->id }} ? 'Added' : '+ Add'"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div x-show="selectedAdId" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 haven-fade">
                                        <div>
                                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Ad Campaign Headline:</label>
                                            <input type="text" name="target_ad_title" x-model="targetAdTitle" placeholder="e.g. Luxury Bole Villas - 15% Off Off-Plan" class="haven-input text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Destination Web Link (URL):</label>
                                            <input type="url" name="target_ad_url" x-model="targetAdUrl" placeholder="https://..." class="haven-input text-xs">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Payment Method Selection -->
                        <div x-show="!isPlanFree()" class="space-y-3.5 haven-fade">
                            <h3 class="text-sm font-bold text-[var(--ink)]">Select Ethiopian Payment Gateway</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <label
                                    @click="paymentMethod = 'telebirr'"
                                    :class="paymentMethod === 'telebirr' ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] bg-[var(--accent-soft)]/35' : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--accent)]/40'"
                                    class="border rounded-2xl p-3.5 flex flex-col items-center justify-center text-center cursor-pointer transition"
                                >
                                    <span class="mb-1 text-[var(--accent)]"><x-ere.icon name="smartphone" /></span>
                                    <span class="font-bold text-xs text-[var(--ink)]">Telebirr</span>
                                    <span class="text-[10px] text-[var(--muted)]">Ethio Telecom</span>
                                </label>

                                <label
                                    @click="paymentMethod = 'cbe_birr'"
                                    :class="paymentMethod === 'cbe_birr' ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] bg-[var(--accent-soft)]/35' : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--accent)]/40'"
                                    class="border rounded-2xl p-3.5 flex flex-col items-center justify-center text-center cursor-pointer transition"
                                >
                                    <span class="mb-1 text-[var(--accent)]"><x-ere.icon name="landmark" /></span>
                                    <span class="font-bold text-xs text-[var(--ink)]">CBE Birr</span>
                                    <span class="text-[10px] text-[var(--muted)]">Commercial Bank</span>
                                </label>

                                <label
                                    @click="paymentMethod = 'chapa'"
                                    :class="paymentMethod === 'chapa' ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] bg-[var(--accent-soft)]/35' : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--accent)]/40'"
                                    class="border rounded-2xl p-3.5 flex flex-col items-center justify-center text-center cursor-pointer transition"
                                >
                                    <span class="mb-1 text-[var(--accent)]"><x-ere.icon name="credit-card" /></span>
                                    <span class="font-bold text-xs text-[var(--ink)]">Chapa</span>
                                    <span class="text-[10px] text-[var(--muted)]">Cards &amp; Amole</span>
                                </label>

                                <label
                                    @click="paymentMethod = 'bank_transfer'"
                                    :class="paymentMethod === 'bank_transfer' ? 'ring-2 ring-[var(--accent)] border-[var(--accent)] bg-[var(--accent-soft)]/35' : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--accent)]/40'"
                                    class="border rounded-2xl p-3.5 flex flex-col items-center justify-center text-center cursor-pointer transition"
                                >
                                    <span class="mb-1 text-[var(--accent)]"><x-ere.icon name="receipt" /></span>
                                    <span class="font-bold text-xs text-[var(--ink)]">Bank Transfer</span>
                                    <span class="text-[10px] text-[var(--muted)]">CBE / Awash / Dashen</span>
                                </label>
                            </div>
                        </div>

                    </div>

                    <!-- Right: Live Pricing Ledger & Checkout CTA -->
                    <div class="lg:col-span-4 bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-[24px] border border-white/10 p-6 space-y-5 flex flex-col justify-between sticky top-24 shadow-md">
                        <div class="space-y-4">
                            <h3 class="font-bold text-white text-base pb-3 border-b border-white/10 font-display">
                                Order Summary &middot; የክፍያ ማጠቃለያ
                            </h3>

                            <div class="space-y-2.5 text-xs">
                                <div class="flex justify-between text-white/75">
                                    <span x-text="selectedPlanName + ' Plan'"></span>
                                    <span class="font-mono font-medium text-white tabular-nums" x-text="isPlanFree() ? '0.00 ETB' : formatMoney(selectedPlanPrice) + ' ETB'"></span>
                                </div>

                                <div x-show="selectedPromoPrice > 0" class="flex justify-between text-white/75">
                                    <span>Promotion: <span x-text="selectedPromoTitle"></span></span>
                                    <span class="font-mono font-medium text-white tabular-nums" x-text="formatMoney(selectedPromoPrice) + ' ETB'"></span>
                                </div>

                                <div x-show="selectedAdPrice > 0" class="flex justify-between text-white/75">
                                    <span>Ad: <span x-text="selectedAdTitle"></span></span>
                                    <span class="font-mono font-medium text-white tabular-nums" x-text="formatMoney(selectedAdPrice) + ' ETB'"></span>
                                </div>

                                <div class="pt-2.5 border-t border-white/10 flex justify-between text-white">
                                    <span>Subtotal (Excl. Tax)</span>
                                    <span class="font-mono font-bold tabular-nums" x-text="formatMoney(subtotal()) + ' ETB'"></span>
                                </div>

                                <div class="flex justify-between text-white/70">
                                    <span>Ethiopian VAT (15%)</span>
                                    <span class="font-mono tabular-nums" x-text="formatMoney(vatAmount()) + ' ETB'"></span>
                                </div>

                                <div class="pt-3 border-t border-white/15 flex items-baseline justify-between">
                                    <span class="font-bold text-white text-sm">Grand Total (ጠቅላላ ድምር)</span>
                                    <span class="text-xl font-black text-[#ff8e66] font-mono tabular-nums" x-text="formatMoney(grandTotal()) + ' ETB'"></span>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10 text-[11px] text-white/75 space-y-1">
                                <div class="font-semibold text-white">Financial Ledger Assurance (Module 32)</div>
                                <div>Automatic double-entry posting to account <code>4020 Listing &amp; Subscription Revenue</code> upon payment verification.</div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-white/10">
                            @guest
                                <a
                                    href="{{ route('login') }}"
                                    class="btn btn-primary w-full justify-center haven-btn-press"
                                >
                                    Sign In to Complete Subscription &rarr;
                                </a>
                            @else
                                <button
                                    type="submit"
                                    class="btn btn-primary w-full justify-center haven-btn-press"
                                >
                                    <span x-show="isPlanFree()">Activate Standard Free Plan Now</span>
                                    <span x-show="!isPlanFree()">Proceed to Payment &middot; <span x-text="formatMoney(grandTotal()) + ' ETB'"></span></span>
                                </button>
                            @endguest
                            <div class="text-[10px] text-white/55 text-center mt-2.5">
                                By confirming, you agree to ERE's Subscription &amp; Advertising Terms of Service.
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>

