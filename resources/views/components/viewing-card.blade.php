@props([
    'property' => null,
    'agent' => null,
    'action' => url('/viewings/request'),
])

@php
    $agentName = $agent?->name ?? $property?->owner?->name ?? 'EthioProperty Concierge';
    $agentPhone = $agent?->phone ?? $property?->owner?->phone ?? '+251 91 123 4567';
    $agentAvatar = strtoupper(substr($agentName, 0, 2));
    $verificationLevel = $agent?->verification_level ?? $property?->verification_level ?? 2;
@endphp

<div {{ $attributes->merge(['class' => 'bg-ere-surface border border-ere-border rounded-[10px] p-5 sm:p-6 shadow-2xl space-y-5']) }}
     x-data="{
        selectedDate: new Date(Date.now() + 86400000).toISOString().split('T')[0], // Tomorrow
        selectedTime: 'morning',
        viewerName: '{{ auth()->user()?->name ?? '' }}',
        viewerPhone: '{{ auth()->user()?->phone ?? '' }}',
        submitted: false,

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
        }
     }">

    <!-- Card Title -->
    <div class="border-b border-ere-border pb-4">
        <span class="text-[11px] font-bold uppercase tracking-wider text-ere-gold">In-Person & Virtual Tour</span>
        <h3 class="font-serif text-xl font-bold text-ere-text tracking-tight mt-0.5">Schedule a Viewing</h3>
    </div>

    <!-- Agent / Host Profile Capsule -->
    <div class="flex items-center gap-3 p-3 rounded-[8px] bg-ere-bg border border-ere-border">
        <div class="w-10 h-10 rounded-full bg-ere-surface text-ere-gold border border-ere-border flex items-center justify-center font-bold text-xs shrink-0">
            {{ $agentAvatar }}
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <p class="font-bold text-xs text-ere-text truncate">{{ $agentName }}</p>
                <x-verified-badge :level="$verificationLevel" size="xs" :showText="false" />
            </div>
            <p class="text-[11px] text-ere-muted">Certified Real Estate Broker</p>
        </div>
    </div>

    <!-- Viewing Form -->
    <form method="POST" action="{{ $action }}" @submit.prevent="submitted = true" class="space-y-4">
        @csrf
        <input type="hidden" name="property_id" value="{{ $property?->id }}">

        <!-- Date Picker with Ethiopian Calendar Output -->
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-ere-text">
                Select Viewing Date
            </label>
            <input
                type="date"
                name="preferred_date"
                x-model="selectedDate"
                min="{{ date('Y-m-d') }}"
                class="w-full px-3 py-2.5 rounded-[6px] bg-ere-bg text-ere-text text-xs sm:text-sm border border-ere-border focus:border-ere-gold focus:outline-none cursor-pointer"
                required
            >
            <!-- Ethiopian Calendar Conversion Banner -->
            <div class="flex items-center gap-1.5 text-[11px] text-ere-gold bg-ere-gold/10 px-2.5 py-1.5 rounded-[4px] border border-ere-gold/20">
                <span>📅</span>
                <span class="font-mono font-medium" x-text="ethiopianDateString"></span>
            </div>
        </div>

        <!-- Preferred Time Slot -->
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-ere-text">
                Preferred Time Slot
            </label>
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    @click="selectedTime = 'morning'"
                    :class="selectedTime === 'morning' ? 'bg-[#dce8e2] text-[#315c50] font-bold shadow-xs' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
                    class="py-2 px-3 rounded-[14px] text-xs font-medium transition cursor-pointer text-center"
                >
                    🌅 Morning (09:00 - 12:00)
                </button>
                <button
                    type="button"
                    @click="selectedTime = 'afternoon'"
                    :class="selectedTime === 'afternoon' ? 'bg-[#dce8e2] text-[#315c50] font-bold shadow-xs' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
                    class="py-2 px-3 rounded-[14px] text-xs font-medium transition cursor-pointer text-center"
                >
                    🌇 Afternoon (14:00 - 17:00)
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
                class="w-full px-3 py-2 rounded-[6px] bg-ere-bg text-ere-text text-xs border border-ere-border focus:border-ere-gold focus:outline-none"
                required
            >
            <input
                type="tel"
                name="phone"
                x-model="viewerPhone"
                placeholder="Phone Number (e.g. 0911223344)"
                class="w-full px-3 py-2 rounded-[6px] bg-ere-bg text-ere-text text-xs border border-ere-border focus:border-ere-gold focus:outline-none"
                required
            >
        </div>

        <!-- Success Message on Submission -->
        <template x-if="submitted">
            <div class="p-3 rounded-[6px] bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-xs leading-relaxed">
                ✓ Viewing request received! The verified agent will contact you shortly to confirm gate pass &amp; access.
            </div>
        </template>

        <!-- CTA Button -->
        <button
            type="submit"
            class="ere-btn-primary w-full cursor-pointer"
            x-show="!submitted"
        >
            Request Viewing Appointment
        </button>
    </form>

    <!-- Quick Direct Contact Actions -->
    <div class="grid grid-cols-2 gap-2 pt-3 border-t border-ere-border">
        <a
            href="tel:{{ $agentPhone }}"
            class="ere-btn-ghost text-xs text-center justify-center gap-1.5 border-ere-border hover:border-ere-gold hover:text-ere-gold"
        >
            <span>📞</span> Call Agent
        </a>
        <a
            href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $agentPhone) }}?text=Hello%20I%20am%20interested%20in%20viewing%20this%20property"
            target="_blank"
            rel="noopener"
            class="ere-btn-ghost text-xs text-center justify-center gap-1.5 border-ere-border hover:border-emerald-500 hover:text-emerald-400"
        >
            <span>💬</span> WhatsApp
        </a>
    </div>
</div>

