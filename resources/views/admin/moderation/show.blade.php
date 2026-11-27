<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <!-- Top Bar -->
        <nav class="text-xs text-[#6e6e73] flex flex-wrap items-center justify-between gap-2">
            <div>
                <a href="{{ route('admin.moderation.index') }}" class="text-[#315c50] hover:underline font-medium">← Back to Moderation Workbench</a> /
                <span class="font-mono text-[#1d1d1f] font-semibold">{{ $listing->listing_code }}</span>
            </div>
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-semibold uppercase
                    {{ ($listing->status->value ?? (string) $listing->status) === 'published' ? 'bg-[#dce8e2] text-[#315c50]' : '' }}
                    {{ ($listing->status->value ?? (string) $listing->status) === 'pending_review' ? 'bg-amber-100 text-amber-800' : '' }}
                    {{ ($listing->status->value ?? (string) $listing->status) === 'suspended' ? 'bg-rose-100 text-rose-800' : '' }}
                    {{ ($listing->status->value ?? (string) $listing->status) === 'rejected' ? 'bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]' : '' }}
                ">
                    Status: {{ $listing->status instanceof \BackedEnum ? $listing->status->value : $listing->status }}
                </span>
            </div>
        </nav>

        @if(session('error'))
            <div class="p-4 rounded-2xl border bg-rose-50 border-rose-200 text-rose-800 text-sm font-medium flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <span class="text-rose-600 font-bold">⚠️</span>
                    <span>{{ session('error') }}</span>
                </span>
            </div>
        @endif
        @if(session('success'))
            <div class="p-4 rounded-2xl border bg-[#dce8e2]/65 border-[#315c50]/20 text-[#315c50] text-sm font-medium flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <span class="font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </span>
            </div>
        @endif

        <!-- Listing Header -->
        <div class="ere-panel p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <span class="text-xs font-mono text-[#6e6e73]">{{ $property->property_code }}</span>
                <h1 class="text-xl sm:text-2xl font-semibold text-[#1d1d1f] break-words">{{ $property->title_en }}</h1>
                <p class="text-xs text-[#6e6e73] mt-1">
                    Seller: <strong class="text-[#1d1d1f]">{{ $property->owner->name }}</strong> ({{ $property->owner->phone }}) •
                    Location: {{ $property->subcity?->name_en ?? 'Subcity' }}, {{ $property->city?->name_en ?? 'City' }}
                </p>
            </div>
            <div class="sm:text-right">
                <div class="text-xs text-[#6e6e73]">Asking Price</div>
                <div class="text-2xl font-semibold text-[#315c50]">
                    {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                </div>
            </div>
        </div>

        <!-- Automated Fraud Signals Section (SRS Section 134) -->
        <div class="ere-panel p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider flex items-center gap-2">
                    <span>🚨</span>
                    <span>Automated Fraud & Duplicate Signals (Moderation-Assistance Only)</span>
                </h2>
                <span class="text-xs text-[#6e6e73]">Human review required before action</span>
            </div>

            <div class="space-y-3">
                @forelse($listing->fraudSignals as $signal)
                    <div class="p-4 rounded-2xl border {{ $signal->status === 'open' ? 'border-amber-300 bg-amber-50/50' : 'border-[#e7e7ea] bg-[#f5f5f7]' }} space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-[#1d1d1f] uppercase tracking-tight">
                                    {{ str_replace('_', ' ', $signal->signal_type) }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    {{ $signal->severity === 'critical' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}
                                ">
                                    Severity: {{ $signal->severity }}
                                </span>
                                <span class="text-[#6e6e73]">Confidence: <strong class="text-[#1d1d1f]">{{ $signal->confidence_score }}%</strong></span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $signal->status === 'open' ? 'bg-amber-200 text-amber-900' : 'bg-white border border-[#e7e7ea] text-[#6e6e73]' }}">
                                {{ $signal->status }}
                            </span>
                        </div>

                        <!-- Structured Evidence View -->
                        @if(!empty($signal->evidence_json))
                            <div class="p-3 bg-white rounded-xl border border-[#e7e7ea] font-mono text-[11px] text-[#1d1d1f] overflow-x-auto">
                                <pre>{{ json_encode($signal->evidence_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            </div>
                        @endif

                        @if($signal->status === 'open')
                            <div class="pt-2 flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('admin.fraud_signals.resolve', $signal) }}" class="inline-flex flex-wrap gap-2 items-center">
                                    @csrf
                                    <input type="text" name="notes" placeholder="Reason for dismissing..." class="ere-input text-xs py-1.5 px-3">
                                    <input type="hidden" name="resolution" value="dismissed">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-white border border-[#e7e7ea] hover:bg-[#f5f5f7] text-[#1d1d1f] font-semibold transition cursor-pointer">
                                        Dismiss as False Positive
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.fraud_signals.resolve', $signal) }}" class="inline-flex gap-2 items-center">
                                    @csrf
                                    <input type="hidden" name="resolution" value="confirmed_fraud">
                                    <input type="hidden" name="notes" value="Confirmed fraud violation by moderator">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold transition cursor-pointer">
                                        Confirm Fraud Violation
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-[#6e6e73] py-2">No automated fraud signals detected for this listing.</p>
                @endforelse
            </div>
        </div>

        <!-- Public User Reports Section (SRS Section 117) -->
        @if($reports->count() > 0)
            <div class="ere-panel p-6 space-y-4">
                <h2 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider flex items-center gap-2">
                    <span>🚩</span>
                    <span>Public Reports Submitted ({{ $reports->count() }})</span>
                </h2>

                <div class="space-y-3 text-xs">
                    @foreach($reports as $rep)
                        <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-rose-700 uppercase">Reason: {{ str_replace('_', ' ', $rep->reason_code) }}</span>
                                <span class="text-[#6e6e73]">{{ $rep->created_at->diffForHumans() }} • Status: <strong class="text-[#1d1d1f]">{{ $rep->status }}</strong></span>
                            </div>
                            <p class="text-[#1d1d1f]">{{ $rep->description ?? 'No detailed description.' }}</p>

                            @if($rep->status === 'open')
                                <form method="POST" action="{{ route('admin.reports.review', $rep) }}" class="pt-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="decision" class="ere-input text-xs py-1.5 px-3">
                                        <option value="investigating">Mark as Investigating</option>
                                        <option value="resolved">Mark as Resolved</option>
                                        <option value="dismissed">Dismiss Report</option>
                                    </select>
                                    <button type="submit" class="px-4 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition cursor-pointer">
                                        Update Report Status
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @php
            $canOverride = auth()->check() && app(\App\Domains\Moderation\Actions\ModerateListingAction::class)->canOverrideSubscriptionQuota(auth()->user());
        @endphp

        <!-- Moderator Decision Workbench Panel -->
        <div class="ere-panel p-6 space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[#315c50]">
                Moderator Review Decision
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- 1. Approve & Publish -->
                <form method="POST" action="{{ route('admin.listings.approve', $listing) }}"
                      x-data="{ bypassQuota: false }"
                      class="p-4 rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/45 space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-[#1d1d1f] text-sm">Approve &amp; Publish</div>
                        <p class="text-xs text-[#315c50] mt-1">Listing is clear and ready for the public marketplace.</p>

                        @if($canOverride)
                            <div class="mt-3 pt-2 border-t border-[#315c50]/15">
                                <label class="flex items-start gap-1.5 text-[11px] text-[#1d1d1f] font-semibold cursor-pointer">
                                    <input type="checkbox" name="bypass_quota" value="1" x-model="bypassQuota" class="mt-0.5 rounded border-[#315c50]/30 text-[#315c50] focus:ring-[#315c50]">
                                    <span>Administrative Override: Bypass seller quota</span>
                                </label>
                                <p class="text-[10px] text-[#315c50] mt-0.5 pl-5 leading-tight">
                                    Authorized exception for this listing only. Will not upgrade seller plan.
                                </p>

                                <div x-show="bypassQuota" x-cloak class="mt-2 space-y-1">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-[#1d1d1f]">
                                        Override Reason <span class="text-rose-600">*</span>
                                    </label>
                                    <textarea name="override_reason"
                                              :required="bypassQuota"
                                              rows="2"
                                              placeholder="e.g. Platform-approved demonstration listing..."
                                              class="ere-input w-full text-xs p-2"></textarea>
                                </div>
                            </div>
                        @endif
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white font-semibold text-xs transition cursor-pointer">
                        ✓ Approve Listing
                    </button>
                </form>

                <!-- 2. Request Corrections -->
                <form method="POST" action="{{ route('admin.listings.request_correction', $listing) }}" class="p-4 rounded-2xl border border-[#e7e7ea] bg-[#f5f5f7] space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-[#1d1d1f] text-sm">Request Corrections</div>
                        <p class="text-xs text-[#6e6e73] mt-1">Send back to seller draft with actionable feedback.</p>
                        <textarea name="feedback_to_seller" required placeholder="Specify needed changes..." class="ere-input mt-2 w-full text-xs p-2 h-16"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition cursor-pointer">
                        ✎ Request Changes
                    </button>
                </form>

                <!-- 3. Suspend -->
                <form method="POST" action="{{ route('admin.listings.suspend', $listing) }}" class="p-4 rounded-2xl border border-amber-200 bg-amber-50/60 space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-amber-900 text-sm">Suspend Listing</div>
                        <p class="text-xs text-amber-800 mt-1">Remove from search while investigating fraud or disputes.</p>
                        <input type="text" name="feedback_to_seller" required placeholder="Suspension reason..." class="ere-input mt-2 w-full text-xs p-2">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs transition cursor-pointer">
                        ⏸ Suspend Listing
                    </button>
                </form>

                <!-- 4. Reject -->
                <form method="POST" action="{{ route('admin.listings.reject', $listing) }}" class="p-4 rounded-2xl border border-rose-200 bg-rose-50/60 space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-rose-900 text-sm">Reject Listing</div>
                        <p class="text-xs text-rose-700 mt-1">Permanently reject non-compliant listing.</p>
                        <input type="text" name="feedback_to_seller" required placeholder="Rejection reason..." class="ere-input mt-2 w-full text-xs p-2">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition cursor-pointer">
                        ✕ Reject Listing
                    </button>
                </form>
            </div>
        </div>

        <!-- Moderation Audit Trail -->
        @if($listing->moderationActions->count() > 0)
            <div class="ere-panel p-6 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
                    Moderation History Audit Trail
                </h2>
                <div class="space-y-2 text-xs">
                    @foreach($listing->moderationActions as $act)
                        <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold uppercase text-[#1d1d1f]">{{ $act->action_type }}</span>
                                <span class="text-[#6e6e73]">({{ $act->from_status }} → {{ $act->to_status }}) by <strong class="text-[#1d1d1f]">{{ $act->moderator->name }}</strong></span>
                                @if($act->feedback_to_seller)
                                    <div class="text-[#6e6e73] italic mt-0.5">Note: "{{ $act->feedback_to_seller }}"</div>
                                @endif
                            </div>
                            <span class="text-[#6e6e73]">{{ $act->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
