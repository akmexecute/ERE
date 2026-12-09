<x-app-layout>
    <div class="bg-[var(--bg)] min-h-screen">
        <!-- Edge-to-Edge Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10 space-y-4">
                <nav class="haven-breadcrumb flex flex-wrap items-center justify-between gap-2 text-white/75">
                    <div>
                        <a href="{{ route('admin.moderation.index') }}" class="text-[#ff9c73] hover:text-white font-medium transition-colors">← Back to Moderation Workbench</a>
                        <span class="text-white/40 mx-1">/</span>
                        <span class="font-mono text-white font-semibold">{{ $listing->listing_code }}</span>
                    </div>
                    <div>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold uppercase
                            {{ ($listing->status->value ?? (string) $listing->status) === 'published' ? 'bg-[#f15a24]/25 text-[#ff9c73] border border-[#f15a24]/30' : '' }}
                            {{ ($listing->status->value ?? (string) $listing->status) === 'pending_review' ? 'bg-amber-500/20 text-amber-200 border border-amber-400/30' : '' }}
                            {{ ($listing->status->value ?? (string) $listing->status) === 'suspended' ? 'bg-rose-500/20 text-rose-200 border border-rose-400/30' : '' }}
                            {{ ($listing->status->value ?? (string) $listing->status) === 'rejected' ? 'bg-white/10 text-white/75 border border-white/15' : '' }}
                        ">
                            Status: {{ $listing->status instanceof \BackedEnum ? $listing->status->value : $listing->status }}
                        </span>
                    </div>
                </nav>

                <div class="flex flex-wrap items-end justify-between gap-4 haven-reveal">
                    <div class="min-w-0">
                        <span class="text-xs font-mono text-[#ff8e66]">{{ $property->property_code }}</span>
                        <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl font-normal text-white break-words mt-1">{{ $property->title_en }}</h1>
                        <p class="text-sm text-white/75 mt-1.5">
                            Seller: <strong class="text-white">{{ $property->owner->name }}</strong> ({{ $property->owner->phone }}) •
                            Location: {{ $property->subcity?->name_en ?? 'Subcity' }}, {{ $property->city?->name_en ?? 'City' }}
                        </p>
                    </div>
                    <div class="sm:text-right shrink-0">
                        <div class="text-xs text-[#ff8e66] uppercase tracking-wider font-semibold">Asking Price</div>
                        <div class="font-display text-2xl sm:text-3xl font-normal text-white tabular-nums mt-0.5">
                            {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">
        @if(session('error'))
            <div class="haven-fade p-4 rounded-2xl border bg-rose-50 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-sm font-medium flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <span class="text-rose-600 dark:text-rose-400 font-bold">⚠️</span>
                    <span>{{ session('error') }}</span>
                </span>
            </div>
        @endif
        @if(session('success'))
            <div class="haven-fade p-4 rounded-2xl border bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <span class="font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </span>
            </div>
        @endif

        <!-- Automated Fraud Signals Section (SRS Section 134) -->
        <div class="haven-card p-6 space-y-4 haven-reveal">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider flex items-center gap-2">
                    <span>🚨</span>
                    <span>Automated Fraud & Duplicate Signals (Moderation-Assistance Only)</span>
                </h2>
                <span class="text-xs text-[var(--muted)]">Human review required before action</span>
            </div>

            <div class="space-y-3">
                @forelse($listing->fraudSignals as $signal)
                    <div class="p-4 rounded-2xl border {{ $signal->status === 'open' ? 'border-amber-300 dark:border-amber-700 bg-amber-50/50 dark:bg-amber-950/20' : 'border-[var(--line)] bg-[var(--surface-2)]' }} space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-[var(--ink)] uppercase tracking-tight">
                                    {{ str_replace('_', ' ', $signal->signal_type) }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                    {{ $signal->severity === 'critical' ? 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300' : 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300' }}
                                ">
                                    Severity: {{ $signal->severity }}
                                </span>
                                <span class="text-[var(--muted)]">Confidence: <strong class="text-[var(--ink)]">{{ $signal->confidence_score }}%</strong></span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase {{ $signal->status === 'open' ? 'bg-amber-200 dark:bg-amber-900/50 text-amber-900 dark:text-amber-200' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)]' }}">
                                {{ $signal->status }}
                            </span>
                        </div>

                        <!-- Structured Evidence View -->
                        @if(!empty($signal->evidence_json))
                            <div class="p-3 bg-[var(--surface)] rounded-xl border border-[var(--line)] font-mono text-[11px] text-[var(--ink)] overflow-x-auto">
                                <pre>{{ json_encode($signal->evidence_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            </div>
                        @endif

                        @if($signal->status === 'open')
                            <div class="pt-2 flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('admin.fraud_signals.resolve', $signal) }}" class="inline-flex flex-wrap gap-2 items-center">
                                    @csrf
                                    <input type="text" name="notes" placeholder="Reason for dismissing..." class="haven-input text-xs py-1.5 px-3">
                                    <input type="hidden" name="resolution" value="dismissed">
                                    <button type="submit" class="btn haven-btn-press px-3.5 py-1.5 text-xs cursor-pointer">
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
                    <p class="text-xs text-[var(--muted)] py-2">No automated fraud signals detected for this listing.</p>
                @endforelse
            </div>
        </div>

        <!-- Public User Reports Section (SRS Section 117) -->
        @if($reports->count() > 0)
            <div class="haven-card p-6 space-y-4 haven-reveal">
                <h2 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider flex items-center gap-2">
                    <span>🚩</span>
                    <span>Public Reports Submitted ({{ $reports->count() }})</span>
                </h2>

                <div class="space-y-3 text-xs">
                    @foreach($reports as $rep)
                        <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-rose-600 dark:text-rose-400 uppercase">Reason: {{ str_replace('_', ' ', $rep->reason_code) }}</span>
                                <span class="text-[var(--muted)]">{{ $rep->created_at->diffForHumans() }} • Status: <strong class="text-[var(--ink)]">{{ $rep->status }}</strong></span>
                            </div>
                            <p class="text-[var(--ink)]">{{ $rep->description ?? 'No detailed description.' }}</p>

                            @if($rep->status === 'open')
                                <form method="POST" action="{{ route('admin.reports.review', $rep) }}" class="pt-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="decision" class="haven-select text-xs py-1.5 px-3">
                                        <option value="investigating">Mark as Investigating</option>
                                        <option value="resolved">Mark as Resolved</option>
                                        <option value="dismissed">Dismiss Report</option>
                                    </select>
                                    <button type="submit" class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs cursor-pointer">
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
        <div class="haven-card p-6 space-y-4 haven-reveal">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--accent)]">
                Moderator Review Decision
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 haven-stagger">
                <!-- 1. Approve & Publish -->
                <form method="POST" action="{{ route('admin.listings.approve', $listing) }}"
                      x-data="{ bypassQuota: false }"
                      class="p-4 rounded-2xl border border-[var(--accent)]/25 bg-[var(--accent-soft)]/50 space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-[var(--ink)] text-sm">Approve &amp; Publish</div>
                        <p class="text-xs text-[var(--accent)] mt-1">Listing is clear and ready for the public marketplace.</p>

                        <div class="mt-3 pt-2 border-t border-[var(--accent)]/15">
                            <label class="flex items-start gap-1.5 text-[11px] text-[var(--ink)] font-semibold cursor-pointer">
                                <input type="checkbox" name="verify_property_ownership" value="1" {{ ($property && $property->documents->isNotEmpty()) ? 'checked' : '' }} class="mt-0.5 rounded border-[var(--accent)]/30 text-[var(--accent)] focus:ring-[var(--accent)]">
                                <span>Verify ownership &amp; selling authority ({{ $property?->documents?->count() ?? 0 }} docs)</span>
                            </label>
                        </div>

                        @if($canOverride)
                            <div class="mt-3 pt-2 border-t border-[var(--accent)]/15">
                                <label class="flex items-start gap-1.5 text-[11px] text-[var(--ink)] font-semibold cursor-pointer">
                                    <input type="checkbox" name="bypass_quota" value="1" x-model="bypassQuota" class="mt-0.5 rounded border-[var(--accent)]/30 text-[var(--accent)] focus:ring-[var(--accent)]">
                                    <span>Administrative Override: Bypass seller quota</span>
                                </label>
                                <p class="text-[10px] text-[var(--accent)] mt-0.5 pl-5 leading-tight">
                                    Authorized exception for this listing only. Will not upgrade seller plan.
                                </p>

                                <div x-show="bypassQuota" x-cloak class="haven-fade mt-2 space-y-1">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-[var(--ink)]">
                                        Override Reason <span class="text-rose-600 dark:text-rose-400">*</span>
                                    </label>
                                    <textarea name="override_reason"
                                              :required="bypassQuota"
                                              rows="2"
                                              placeholder="e.g. Platform-approved demonstration listing..."
                                              class="haven-textarea w-full text-xs p-2"></textarea>
                                </div>
                            </div>
                        @endif
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-[var(--accent)] hover:bg-[var(--ink)] text-white font-semibold text-xs transition cursor-pointer">
                        ✓ Approve Listing
                    </button>
                </form>

                <!-- 2. Request Corrections -->
                <form method="POST" action="{{ route('admin.listings.request_correction', $listing) }}" class="p-4 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)] space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-[var(--ink)] text-sm">Request Corrections</div>
                        <p class="text-xs text-[var(--muted)] mt-1">Send back to seller draft with actionable feedback.</p>
                        <textarea name="feedback_to_seller" required placeholder="Specify needed changes..." class="haven-textarea mt-2 w-full text-xs p-2 h-16"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary haven-btn-press w-full text-xs cursor-pointer">
                        ✎ Request Changes
                    </button>
                </form>

                <!-- 3. Suspend -->
                <form method="POST" action="{{ route('admin.listings.suspend', $listing) }}" class="p-4 rounded-2xl border border-amber-200 dark:border-amber-800/50 bg-amber-50/60 dark:bg-amber-950/20 space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-amber-900 dark:text-amber-200 text-sm">Suspend Listing</div>
                        <p class="text-xs text-amber-800 dark:text-amber-300 mt-1">Remove from search while investigating fraud or disputes.</p>
                        <input type="text" name="feedback_to_seller" required placeholder="Suspension reason..." class="haven-input mt-2 w-full text-xs p-2">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs transition cursor-pointer">
                        ⏸ Suspend Listing
                    </button>
                </form>

                <!-- 4. Reject -->
                <form method="POST" action="{{ route('admin.listings.reject', $listing) }}" class="p-4 rounded-2xl border border-rose-200 dark:border-rose-800/50 bg-rose-50/60 dark:bg-rose-950/20 space-y-3 flex flex-col justify-between">
                    @csrf
                    <div>
                        <div class="font-semibold text-rose-900 dark:text-rose-200 text-sm">Reject Listing</div>
                        <p class="text-xs text-rose-700 dark:text-rose-300 mt-1">Permanently reject non-compliant listing.</p>
                        <input type="text" name="feedback_to_seller" required placeholder="Rejection reason..." class="haven-input mt-2 w-full text-xs p-2">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition cursor-pointer">
                        ✕ Reject Listing
                    </button>
                </form>
            </div>
        </div>

        <!-- Moderation Audit Trail -->
        @if($listing->moderationActions->count() > 0)
            <div class="haven-card p-6 space-y-3 haven-reveal">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                    Moderation History Audit Trail
                </h2>
                <div class="space-y-2 text-xs">
                    @foreach($listing->moderationActions as $act)
                        <div class="p-3 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold uppercase text-[var(--ink)]">{{ $act->action_type }}</span>
                                <span class="text-[var(--muted)]">({{ $act->from_status }} → {{ $act->to_status }}) by <strong class="text-[var(--ink)]">{{ $act->moderator->name }}</strong></span>
                                @if($act->feedback_to_seller)
                                    <div class="text-[var(--muted)] italic mt-0.5">Note: "{{ $act->feedback_to_seller }}"</div>
                                @endif
                            </div>
                            <span class="text-[var(--muted)]">{{ $act->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    </div>
</x-app-layout>
