@props([
    'property' => null,
    'listing' => null,
    'agent' => null,
    'action' => url('/api/v1/viewings'),
])

@php
    $agentName = $agent?->name ?? $property?->owner?->name ?? 'EthioProperty Concierge';
    $agentPhone = $agent?->phone ?? $property?->owner?->phone ?? '+251 91 123 4567';
    $agentAvatar = strtoupper(substr($agentName, 0, 2));
    $verificationLevel = $agent?->verification_level ?? $property?->verification_level ?? 2;
    $resolvedListingId = (int) ($listing?->id ?? $property?->listings?->first()?->id ?? 0);
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)] p-5 space-y-4']) }}
     x-data="{
        listingId: {{ $resolvedListingId }},
        selectedFormat: 'in-person',
        selectedDate: new Date(Date.now() + 86400000).toISOString().split('T')[0],
        selectedTime: 'morning',
        viewerName: @js(auth()->user()?->name ?? ''),
        viewerPhone: @js(auth()->user()?->phone ?? ''),
        viewerNotes: '',
        submitting: false,
        submitted: false,
        requiresLogin: false,
        viewingId: null,
        errorMessage: null,

        // Accurate Ethiopian Calendar Conversion Algorithm (SRS Section 125)
        get ethiopianDateString() {
            if (!this.selectedDate) return '';
            var parts = this.selectedDate.split('-');
            var y = parseInt(parts[0], 10);
            var m = parseInt(parts[1], 10);
            var d = parseInt(parts[2], 10);

            var dateObj = new Date(Date.UTC(y, m - 1, d));
            var unixDays = Math.floor(dateObj.getTime() / 86400000);
            var jdn = unixDays + 2440588;

            var r = (jdn - 1723856) % 1461;
            if (r < 0) r += 1461;

            var n = (r % 365) + 365 * Math.floor(r / 1460);
            var ethYear = 4 * Math.floor((jdn - 1723856) / 1461) + Math.floor(r / 365) - Math.floor(r / 1460);
            var ethMonth = Math.floor(n / 30) + 1;
            var ethDay = (n % 30) + 1;

            var amharicMonths = [
                'መስከረም', 'ጥቅምት', 'ኅዳር', 'ታኅሣሥ',
                'ጥር', 'የካቲት', 'መጋቢት', 'ሚያዝያ',
                'ግንቦት', 'ሰኔ', 'ሐምሌ', 'ነሐሴ', 'ጳጉሜን'
            ];

            var monthName = amharicMonths[ethMonth - 1] || 'መስከረም';
            return ethYear + ' ' + monthName + ' ' + ethDay + ' ቀን (EC)';
        },

        async submitViewing() {
            if (this.submitting || !this.listingId) {
                if (!this.listingId) {
                    this.errorMessage = 'No active listing is attached for viewing requests.';
                }
                return;
            }

            this.submitting = true;
            this.errorMessage = null;
            this.requiresLogin = false;

            const scheduledAt = this.selectedDate + (this.selectedTime === 'morning' ? ' 10:00:00' : ' 15:00:00');
            const slotLabel = this.selectedTime === 'morning' ? 'Morning (09:00-12:00)' : 'Afternoon (14:00-17:00)';
            const composedNotes = [
                'Format: ' + (this.selectedFormat === 'video' ? 'Video Tour' : 'In-Person'),
                'Slot: ' + slotLabel,
                this.viewerName ? ('Visitor: ' + this.viewerName) : null,
                this.viewerPhone ? ('Phone: ' + this.viewerPhone) : null,
                this.viewerNotes ? this.viewerNotes.trim() : null,
            ].filter(Boolean).join(' | ');

            try {
                const token = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content') || '{{ csrf_token() }}';
                const res = await fetch('{{ $action }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        listing_id: this.listingId,
                        scheduled_at: scheduledAt,
                        notes: composedNotes,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    this.submitted = true;
                    this.viewingId = data.id || null;
                } else if (res.status === 401) {
                    this.requiresLogin = true;
                    this.errorMessage = data.message || 'Please sign in to schedule a verified viewing.';
                } else {
                    this.errorMessage = data.message || 'Unable to schedule viewing. Please check date and try again.';
                }
            } catch (e) {
                this.errorMessage = 'Network error while submitting viewing request.';
            } finally {
                this.submitting = false;
            }
        }
     }">

    <!-- Card Title -->
    <div class="border-b border-[var(--line)] pb-3.5">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">In-Person &amp; Virtual Tour</span>
        <h3 class="text-lg font-semibold font-display text-[var(--ink)] tracking-tight mt-0.5">Schedule a Viewing</h3>
    </div>

    <!-- Agent / Host Profile Capsule -->
    <div class="flex items-center gap-3 p-3 rounded-[14px] bg-[var(--surface)] border border-[var(--line)]">
        <div class="w-10 h-10 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/20 flex items-center justify-center font-bold text-xs shrink-0">
            {{ $agentAvatar }}
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <p class="font-semibold text-xs text-[var(--ink)] truncate">{{ $agentName }}</p>
                <x-verified-badge :level="$verificationLevel" size="xs" :showText="false" />
            </div>
            <p class="text-[11px] text-[var(--muted)]">Verified Owner / Representative</p>
        </div>
    </div>

    <!-- Viewing Form -->
    <form method="POST" action="{{ $action }}" @submit.prevent="submitViewing()" class="space-y-4">
        @csrf
        <input type="hidden" name="listing_id" value="{{ $resolvedListingId }}">
        <input type="hidden" name="property_id" value="{{ $property?->id }}">

        <!-- UI1 In-Person / Video Tour Segmented Switch -->
        <div class="grid grid-cols-2 gap-2">
            <button
                type="button"
                @click="selectedFormat = 'in-person'"
                :class="selectedFormat === 'in-person' ? 'bg-[var(--accent)] border-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface)] border-[var(--line)] text-[var(--ink-2)]'"
                class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition cursor-pointer"
            >
                In person
            </button>
            <button
                type="button"
                @click="selectedFormat = 'video'"
                :class="selectedFormat === 'video' ? 'bg-[var(--accent)] border-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface)] border-[var(--line)] text-[var(--ink-2)]'"
                class="py-2.5 px-3 rounded-xl border text-xs font-semibold transition cursor-pointer"
            >
                Video tour
            </button>
        </div>

        <!-- Date Picker with Ethiopian Calendar Output -->
        <div class="space-y-1.5">
            <label for="viewing_preferred_date_{{ $resolvedListingId }}" class="block text-xs font-semibold text-[var(--ink)]">
                Select Viewing Date
            </label>
            <input
                id="viewing_preferred_date_{{ $resolvedListingId }}"
                type="date"
                name="preferred_date"
                x-model="selectedDate"
                min="{{ date('Y-m-d') }}"
                class="haven-input w-full px-3 py-2.5 text-xs sm:text-sm cursor-pointer"
                required
            >
            <!-- Ethiopian Calendar Conversion Banner -->
            <div class="flex items-center gap-1.5 text-[11px] text-[var(--accent)] bg-[var(--accent-soft)]/65 px-3 py-1.5 rounded-[10px] border border-[var(--accent)]/20">
                <x-ere.icon name="calendar" />
                <span class="font-mono font-medium" x-text="ethiopianDateString"></span>
            </div>
        </div>

        <!-- Preferred Time Slot -->
        <div class="space-y-1.5">
            <span class="block text-xs font-semibold text-[var(--ink)]">
                Preferred Time Slot
            </span>
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    @click="selectedTime = 'morning'"
                    :class="selectedTime === 'morning' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold shadow-xs border-[var(--accent)]/30' : 'bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] border-[var(--line)]'"
                    class="py-2 px-3 rounded-[14px] text-xs font-medium transition cursor-pointer inline-flex items-center justify-center gap-1.5 border"
                >
                    <x-ere.icon name="sunrise" />
                    <span>Morning (09:00 - 12:00)</span>
                </button>
                <button
                    type="button"
                    @click="selectedTime = 'afternoon'"
                    :class="selectedTime === 'afternoon' ? 'bg-[var(--accent-soft)] text-[var(--accent)] font-bold shadow-xs border-[var(--accent)]/30' : 'bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] border-[var(--line)]'"
                    class="py-2 px-3 rounded-[14px] text-xs font-medium transition cursor-pointer inline-flex items-center justify-center gap-1.5 border"
                >
                    <x-ere.icon name="sun" />
                    <span>Afternoon (14:00 - 17:00)</span>
                </button>
            </div>
            <input type="hidden" name="time_slot" :value="selectedTime">
        </div>

        <!-- Viewer Contact Details -->
        <div class="space-y-2">
            <input
                type="text"
                name="name"
                x-model="viewerName"
                placeholder="Your Full Name"
                class="haven-input w-full px-3 py-2 text-xs"
                required
            >
            <input
                type="tel"
                name="phone"
                x-model="viewerPhone"
                placeholder="Phone Number (e.g. +251911223344)"
                class="haven-input w-full px-3 py-2 text-xs"
                required
            >
            <textarea
                name="notes"
                x-model="viewerNotes"
                rows="2"
                placeholder="Optional note for viewing appointment..."
                class="haven-textarea w-full px-3 py-2 text-xs"
            ></textarea>
        </div>

        <!-- Error Message -->
        <template x-if="errorMessage">
            <div class="p-3 rounded-[12px] bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs leading-relaxed space-y-1.5">
                <p x-text="errorMessage"></p>
                <template x-if="requiresLogin">
                    <a href="{{ route('login') }}" class="inline-block font-semibold underline text-rose-900 dark:text-rose-100">Sign in to continue &rarr;</a>
                </template>
            </div>
        </template>

        <!-- Success Message on Submission -->
        <template x-if="submitted">
            <div class="p-3 rounded-[12px] bg-[var(--accent-soft)] border border-[var(--accent)]/30 text-[var(--accent)] text-xs leading-relaxed flex items-start gap-1.5">
                <x-ere.icon name="check" class="mt-0.5" />
                <span>Viewing request <span x-show="viewingId" class="font-mono font-bold" x-text="'#' + viewingId"></span> recorded! Track status on your dashboard while awaiting confirmation.</span>
            </div>
        </template>

        <!-- CTA Button -->
        <button
            type="submit"
            :disabled="submitting"
            class="btn btn-primary haven-btn-press w-full text-xs cursor-pointer disabled:opacity-50"
            x-show="!submitted"
        >
            <span x-text="submitting ? 'Submitting Viewing Request...' : 'Request Tour'"></span>
        </button>
    </form>

    <!-- Quick Direct Contact Actions -->
    <div class="grid grid-cols-2 gap-2 pt-3 border-t border-[var(--line)]">
        <a
            href="tel:{{ $agentPhone }}"
            class="rounded-full bg-[var(--surface)] border border-[var(--line)] hover:border-[var(--accent)] hover:text-[var(--accent)] text-[var(--ink)] py-2 px-3 text-xs font-medium text-center flex items-center justify-center gap-1.5 transition"
        >
            <x-ere.icon name="phone" /> Call Representative
        </a>
        <a
            href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $agentPhone) }}?text=Hello%20I%20am%20interested%20in%20viewing%20this%20property"
            target="_blank"
            rel="noopener"
            class="rounded-full bg-[var(--surface)] border border-[var(--line)] hover:border-[var(--accent)] hover:text-[var(--accent)] text-[var(--ink)] py-2 px-3 text-xs font-medium text-center flex items-center justify-center gap-1.5 transition"
        >
            <x-ere.icon name="message-square" /> WhatsApp
        </a>
    </div>
</div>

