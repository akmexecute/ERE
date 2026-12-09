<x-app-layout>
    <div
        x-data="{
            // Stay Baseline Data
            stayId: {{ $stay['id'] ?? 1 }},
            slug: '{{ $stay['slug'] ?? 'modern-garden-villa-bole' }}',
            nightlyRateEtb: {{ $stay['base_nightly_rate_etb'] ?? 8500 }},
            cleaningFeeEtb: {{ $stay['cleaning_fee_etb'] ?? 2000 }},
            serviceFeePct: {{ $stay['guest_service_fee_pct'] ?? 5.618 }},
            taxPct: {{ $stay['tourism_tax_pct'] ?? 15 }},
            maxGuests: {{ $stay['max_guests'] ?? 6 }},

            // Booking Widget State
            checkIn: '2026-10-25',
            checkOut: '2026-10-30',
            adults: 2,
            children: 1,
            infants: 0,
            pets: 0,

            // Quote & Dynamic Pricing State (Live Backend Action)
            loadingQuote: false,
            quoteError: null,
            quoteData: null,

            // 15-Minute Booking Hold State (SRS Section 49 & 193)
            holdLoading: false,
            holdActive: false,
            holdError: null,
            holdRedirectUrl: null,
            bookingId: null,
            bookingCode: null,
            checkoutUrl: null,
            idempotencyKey: null,
            holdSecondsRemaining: 900,
            holdInterval: null,

            // Cancellation Refund Simulator State (Live Backend Action)
            refundPolicy: 'flexible',
            cancellationTiming: '48h_before',
            loadingRefund: false,
            refundResult: {
                policy: 'flexible',
                hours_until_checkin: 48,
                accommodation_refund_pct: 100,
                cleaning_fee_refund_etb: 2000,
                accommodation_refund_etb: 42500,
                total_guest_refund_etb: 44500,
                host_retained_etb: 0
            },

            // Unit and Calendar State (SRS Module 14)
            unitId: {{ $stay['unit_id'] ?? 'null' }},
            calendarLoading: false,
            calendarMonth: {{ (int) date('n') }},
            calendarYear: {{ (int) date('Y') }},
            calendarDays: [],
            calendarHeading: '',
            calendarMonthName: '',
            get firstDayOffset() {
                return new Date(this.calendarYear, this.calendarMonth - 1, 1).getDay();
            },

            // Digital House Manual Unlock State (SRS Section 61)
            manualUnlocked: {{ ($stay['house_manual']['is_unlocked'] ?? false) ? 'true' : 'false' }},

            // Fallback client calculations
            get nights() {
                if (this.quoteData && this.quoteData.nights_count) {
                    return this.quoteData.nights_count;
                }
                const start = new Date(this.checkIn);
                const end = new Date(this.checkOut);
                const diff = Math.round((end - start) / (1000 * 60 * 60 * 24));
                return diff > 0 ? diff : 1;
            },
            get accommodationSubtotal() {
                if (this.quoteData) {
                    return this.quoteData.accommodation_net_subtotal_etb;
                }
                return this.nights * this.nightlyRateEtb;
            },
            get platformFee() {
                if (this.quoteData) {
                    return this.quoteData.platform_fee_etb;
                }
                return Math.round((this.accommodationSubtotal + this.cleaningFeeEtb) * (this.serviceFeePct / 100));
            },
            get taxAmount() {
                if (this.quoteData) {
                    return this.quoteData.tax_amount_etb;
                }
                return Math.round((this.accommodationSubtotal + this.cleaningFeeEtb + this.platformFee) * (this.taxPct / 100));
            },
            get totalEtb() {
                if (this.quoteData) {
                    return this.quoteData.total_amount_etb;
                }
                return this.accommodationSubtotal + this.cleaningFeeEtb + this.platformFee + this.taxAmount;
            },

            // Live Backend Action: ResolveDynamicStayQuoteAction
            async refreshQuote() {
                if (!this.checkIn || !this.checkOut || this.checkOut <= this.checkIn) {
                    return;
                }
                this.loadingQuote = true;
                this.quoteError = null;
                try {
                    const token = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content');
                    const res = await fetch('/api/stays/quote', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            check_in_date: this.checkIn,
                            check_out_date: this.checkOut,
                            slug: this.slug
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.quoteData = data.quote;
                        this.triggerRefundSimulation();
                    } else {
                        this.quoteError = data.message || 'Unable to calculate quote for selected dates.';
                    }
                } catch (e) {
                    console.warn('Backend quote API unreachable, using local reactive calculation.', e);
                } finally {
                    this.loadingQuote = false;
                }
            },

            // Live Backend Action: CalculateCancellationRefundAction
            async triggerRefundSimulation() {
                this.loadingRefund = true;
                try {
                    const token = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content');
                    let cancelledAt = null;
                    const checkInDate = new Date(this.checkIn + 'T14:00:00');

                    if (this.cancellationTiming === '14d_before') {
                        cancelledAt = new Date(checkInDate.getTime() - 14 * 24 * 3600 * 1000).toISOString();
                    } else if (this.cancellationTiming === '5d_before') {
                        cancelledAt = new Date(checkInDate.getTime() - 5 * 24 * 3600 * 1000).toISOString();
                    } else if (this.cancellationTiming === '48h_before') {
                        cancelledAt = new Date(checkInDate.getTime() - 48 * 3600 * 1000).toISOString();
                    } else if (this.cancellationTiming === '12h_before') {
                        cancelledAt = new Date(checkInDate.getTime() - 12 * 3600 * 1000).toISOString();
                    } else if (this.cancellationTiming === 'after_checkin') {
                        cancelledAt = new Date(checkInDate.getTime() + 2 * 3600 * 1000).toISOString();
                    }

                    const res = await fetch('/api/stays/refund-preview', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            policy: this.refundPolicy,
                            check_in_date: this.checkIn,
                            accommodation_net_subtotal_etb: this.accommodationSubtotal,
                            cleaning_fee_etb: this.cleaningFeeEtb,
                            cancelled_at: cancelledAt
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.refundResult = data.refund;
                    }
                } catch (e) {
                    console.error('Refund calculation error:', e);
                } finally {
                    this.loadingRefund = false;
                }
            },

            // Live Backend Action: Create 15-Minute Booking Hold (SRS Sections 49 & 193)
            async startBookingHold() {
                if (this.holdLoading) return;
                this.holdLoading = true;
                this.holdError = null;
                this.holdRedirectUrl = null;
                try {
                    const token = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content');
                    const res = await fetch('/api/stays/hold', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            listing_id: this.stayId,
                            accommodation_unit_id: this.unitId,
                            slug: this.slug,
                            check_in_date: this.checkIn,
                            check_out_date: this.checkOut,
                            adults: this.adults,
                            children: this.children
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.success) {
                        this.holdActive = true;
                        this.bookingId = data.booking_id || null;
                        this.bookingCode = data.booking_code;
                        this.checkoutUrl = data.checkout_url || null;
                        this.idempotencyKey = data.idempotency_key;
                        this.holdSecondsRemaining = data.hold_seconds_remaining || 900;

                        if (this.holdInterval) clearInterval(this.holdInterval);
                        this.holdInterval = setInterval(() => {
                            if (this.holdSecondsRemaining > 0) {
                                this.holdSecondsRemaining--;
                            } else {
                                clearInterval(this.holdInterval);
                                this.holdActive = false;
                            }
                        }, 1000);
                    } else {
                        this.holdError = data.message || 'Unable to create booking hold for these dates.';
                        this.holdRedirectUrl = data.redirect || null;
                    }
                } catch (e) {
                    console.error('Failed to create booking hold:', e);
                    this.holdError = 'Network error creating booking hold. Please try again.';
                } finally {
                    this.holdLoading = false;
                }
            },

            // Dynamic Availability Calendar API (Module 14)
            async fetchCalendarDays(year, month) {
                this.calendarLoading = true;
                try {
                    const res = await fetch(`/api/stays/${this.slug}/calendar?year=${year}&month=${month}&unit_id=${this.unitId}`);
                    const data = await res.json();
                    if (data.success && data.days) {
                        this.calendarDays = data.days;
                        this.calendarMonth = data.month;
                        this.calendarYear = data.year;
                        this.calendarHeading = data.calendar_heading || data.month_name;
                        this.calendarMonthName = data.calendar_heading || data.month_name;
                    }
                } catch (e) {
                    console.warn('Failed to load dynamic calendar days, generating fallback grid.', e);
                    this.generateFallbackDays(year, month);
                } finally {
                    this.calendarLoading = false;
                }
            },

            generateFallbackDays(year, month) {
                const daysInMonth = new Date(year, month, 0).getDate();
                const days = [];
                const today = new Date().toISOString().split('T')[0];
                for (let d = 1; d <= daysInMonth; d++) {
                    const mm = String(month).padStart(2, '0');
                    const dd = String(d).padStart(2, '0');
                    const dateStr = `${year}-${mm}-${dd}`;
                    days.push({
                        date: dateStr,
                        day: d,
                        status: 'available',
                        price_etb: this.nightlyRateEtb,
                        min_stay: 2,
                        is_past: dateStr < today
                    });
                }
                this.calendarDays = days;
                const d = new Date(year, month - 1, 1);
                this.calendarMonthName = d.toLocaleString('en-US', { month: 'long', year: 'numeric' });
            },

            prevMonth() {
                if (this.calendarMonth === 1) {
                    this.calendarMonth = 12;
                    this.calendarYear--;
                } else {
                    this.calendarMonth--;
                }
                this.fetchCalendarDays(this.calendarYear, this.calendarMonth);
            },

            nextMonth() {
                if (this.calendarMonth === 12) {
                    this.calendarMonth = 1;
                    this.calendarYear++;
                } else {
                    this.calendarMonth++;
                }
                this.fetchCalendarDays(this.calendarYear, this.calendarMonth);
            },

            selectDate(dateStr, status) {
                if (status !== 'available') return;
                if (!this.checkIn || (this.checkIn && this.checkOut)) {
                    this.checkIn = dateStr;
                    this.checkOut = '';
                } else if (this.checkIn && !this.checkOut) {
                    if (dateStr > this.checkIn) {
                        this.checkOut = dateStr;
                        this.refreshQuote();
                    } else {
                        this.checkIn = dateStr;
                        this.checkOut = '';
                    }
                }
            },

            getDateSelectionState(dateStr) {
                if (this.checkIn === dateStr) return 'start';
                if (this.checkOut === dateStr) return 'end';
                if (this.checkIn && this.checkOut && dateStr > this.checkIn && dateStr < this.checkOut) return 'between';
                return '';
            },

            formatFriendlyDate(dateStr) {
                if (!dateStr) return 'Select date';
                const parts = dateStr.split('-');
                if (parts.length !== 3) return dateStr;
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            },

            init() {
                this.fetchCalendarDays(this.calendarYear, this.calendarMonth);
                this.refreshQuote();
            }
        }"
        x-init="init()"
        class="ere-detail-theme min-h-screen bg-[var(--bg)] text-[var(--ink)] haven-fade"
    >
        <!-- Stay Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-4">
                <nav class="haven-breadcrumb mb-0">
                    <a href="{{ url('/') }}">Home</a>
                    <span>/</span>
                    <a href="{{ route('stays.index') }}">Stays</a>
                    <span>/</span>
                    <span class="font-semibold">{{ $stay['neighborhood'] ?? 'Addis Ababa' }}</span>
                </nav>

                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="haven-pill">
                                STAY • {{ $stay['property_type'] ?? 'Serviced Villa' }}
                            </span>
                            <span class="haven-pill-neutral font-mono text-xs">
                                {{ $stay['property_code'] ?? 'ETH-AA-BOLE-RES-00001245' }}
                            </span>
                            <span class="inline-flex rounded-full bg-white/95 p-0.5 shadow-sm">
                                <x-verification.badge :level="$stay['verification_level'] ?? 3" />
                            </span>
                            <span class="haven-pill-neutral inline-flex items-center gap-1 text-[11px]">
                                <x-ere.icon name="zap" />
                                <span>30kVA Diesel Generator &amp; Backup Water</span>
                            </span>
                        </div>
                        <h1 class="font-display text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
                            {{ $stay['title_en'] ?? 'Modern Garden Villa with Backup Generator — Bole Medhanialem' }}
                        </h1>
                        <p class="text-sm text-white/80 flex flex-wrap items-center gap-2">
                            <span class="text-[#ff8e66] font-bold inline-flex items-center gap-1"><x-ere.icon name="star" :filled="true" /> {{ $stay['rating'] ?? '4.92' }}</span>
                            <span>({{ $stay['reviews_count'] ?? 38 }} two-way verified reviews)</span>
                            <span>•</span>
                            <span class="text-[#ff8e66] font-semibold">Hosted by {{ $stay['host']['name'] ?? 'Sara Host' }}</span>
                            <span>•</span>
                            <span>{{ $stay['neighborhood'] ?? 'Bole Medhanialem, Addis Ababa' }}</span>
                        </p>
                    </div>

                    <!-- iCal Feed & Action Utilities -->
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a
                            href="{{ route('stays.ical', $stay['slug']) }}"
                            class="btn small"
                            title="Export RFC 5545 iCal Feed (SRS Section 57)"
                            download
                        >
                            <x-ere.icon name="calendar" />
                            <span>Export iCal (.ics)</span>
                        </a>
                        <span class="haven-pill-neutral">
                            PostgreSQL btree_gist Safe
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8">

        <!-- Haven UI1 Gallery Strip -->
        @php
            $stayGallery = collect($stay['gallery'] ?? $stay['images'] ?? [])->filter()->values();
            if ($stayGallery->isEmpty()) {
                $stayGallery = collect([
                    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1400&q=85',
                    'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=80',
                    'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=900&q=80',
                    'https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?auto=format&fit=crop&w=900&q=80',
                    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
                ]);
            }
        @endphp
        <div class="haven-gallery mb-8" x-data="{ mainImg: @js($stayGallery->first()) }">
            <div class="haven-g-main">
                <img :src="mainImg" alt="{{ $stay['title_en'] ?? 'Stay showcase' }}" class="transition-all duration-300" />
            </div>
            <div class="haven-g-thumbs">
                @foreach($stayGallery->slice(1, 4) as $thumb)
                    <button type="button" @click="mainImg = @js($thumb)" class="haven-g-thumb overflow-hidden cursor-pointer border-0 p-0">
                        <img src="{{ $thumb }}" alt="Stay gallery view" />
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Main Layout: Left 8 Cols (Details & Actions), Right 4 Cols (Live Price & Hold Widget) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            <!-- LEFT COLUMN (8 Cols) -->
            <div class="lg:col-span-8 space-y-8 min-w-0">

                <!-- MODULE 14: NORMAL AVAILABILITY CALENDAR (Expandable in-page) -->
                <section class="haven-card haven-reveal p-4 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[var(--line)]">
                        <div>
                            <div class="flex items-center gap-1.5 text-[var(--accent)] text-xs font-bold uppercase tracking-wider">
                                <x-ere.icon name="calendar" />
                                <span>Availability Calendar &amp; Rates (SRS Module 14)</span>
                            </div>
                            <h2 class="text-base font-bold text-[var(--ink)] mt-0.5">
                                Real-Time Availability &amp; Nightly Schedule
                            </h2>
                            <p class="text-xs text-[var(--muted)]">
                                Check-in inclusive, check-out exclusive. Click available dates to select your stay.
                            </p>
                        </div>

                        <!-- Calendar Header Controls: Navigation -->
                        <div class="flex items-center gap-2">
                            <div class="flex items-center rounded-full border border-[var(--line)] bg-[var(--surface-2)] p-1">
                                <button
                                    type="button"
                                    @click="prevMonth()"
                                    class="p-1.5 rounded-full text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface)] transition cursor-pointer inline-flex items-center justify-center"
                                    aria-label="Previous Month"
                                    title="Previous Month"
                                >
                                    <x-ere.icon name="chevron-left" />
                                </button>
                                <span class="px-3 text-xs sm:text-sm font-bold text-[var(--ink)] min-w-36 sm:min-w-44 text-center tracking-tight" x-text="calendarHeading || calendarMonthName"></span>
                                <button
                                    type="button"
                                    @click="nextMonth()"
                                    class="p-1.5 rounded-full text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface)] transition cursor-pointer inline-flex items-center justify-center"
                                    aria-label="Next Month"
                                    title="Next Month"
                                >
                                    <x-ere.icon name="chevron-right" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Days of Week Header -->
                    <div class="grid grid-cols-7 gap-1 sm:gap-2 text-center text-[10px] sm:text-[11px] font-bold text-[var(--muted)] uppercase py-1">
                        <div>Sun</div>
                        <div>Mon</div>
                        <div>Tue</div>
                        <div>Wed</div>
                        <div>Thu</div>
                        <div>Fri</div>
                        <div>Sat</div>
                    </div>

                    <!-- Dual Gregorian & Ethiopian Monthly Grid -->
                    <div class="grid grid-cols-7 gap-1 sm:gap-2">
                        <!-- Leading Offset Blanks -->
                        <template x-for="n in firstDayOffset" :key="'normal-offset-' + n">
                            <div class="min-h-[64px] sm:min-h-[78px] p-1 sm:p-1.5 rounded-[14px] bg-[var(--surface-2)]/60 border border-transparent"></div>
                        </template>

                        <!-- Calendar Days -->
                        <template x-for="day in calendarDays" :key="'normal-day-' + day.date">
                            <button
                                type="button"
                                @click="selectDate(day.date, day.status)"
                                :disabled="day.status !== 'available' || day.is_past"
                                :class="{
                                    'bg-[var(--accent)] text-[var(--on-accent)] font-bold ring-2 ring-[var(--accent)]/40': getDateSelectionState(day.date) === 'start' || getDateSelectionState(day.date) === 'end',
                                    'bg-[var(--accent-soft)] border-[var(--accent)]/40 text-[var(--accent)] font-medium': getDateSelectionState(day.date) === 'between',
                                    'bg-[var(--surface)] border-[var(--line)] hover:border-[var(--accent)] text-[var(--ink)] cursor-pointer hover:shadow-xs': day.status === 'available' && !getDateSelectionState(day.date) && !day.is_past,
                                    'bg-rose-500/10 border-rose-500/20 text-[var(--muted)]/50 line-through cursor-not-allowed': day.status === 'booked',
                                    'bg-amber-500/10 border-amber-500/25 text-amber-700 dark:text-amber-300 cursor-not-allowed': day.status === 'held_pending_payment',
                                    'bg-[var(--surface-2)] border-[var(--line)] text-[var(--muted)] cursor-not-allowed': day.status === 'blocked_by_host' || day.status === 'external_ical_blocked',
                                    'opacity-40 cursor-not-allowed': day.is_past
                                }"
                                class="min-w-0 min-h-[64px] sm:min-h-[78px] p-1 sm:p-2 rounded-[14px] border text-left flex flex-col justify-between transition relative text-xs group"
                                :title="day.date + ' (Eth: ' + (day.eth_day || '') + ' ' + (day.eth_month_name || '') + ') • ' + day.status + ' • ETB ' + (day.price_etb ? day.price_etb.toLocaleString() : '')"
                            >
                                <div class="flex items-start justify-between w-full gap-0.5 sm:gap-1">
                                    <span class="text-xs sm:text-base font-extrabold leading-none" x-text="day.day"></span>
                                    <span
                                        class="text-[9px] sm:text-[11px] font-semibold leading-tight px-1 py-0.5 rounded"
                                        :class="getDateSelectionState(day.date) === 'start' || getDateSelectionState(day.date) === 'end' 
                                            ? 'bg-white/20 text-white' 
                                            : 'bg-[var(--surface-2)] text-[var(--ink)]'"
                                        x-text="day.eth_day"
                                        :title="'Ethiopian: ' + day.eth_day + ' ' + (day.eth_month_name || '') + ' ' + (day.eth_year || '')"
                                    ></span>
                                </div>

                                <div class="mt-1 space-y-0.5">
                                    <div class="flex items-center justify-between">
                                        <template x-if="day.status === 'available' && !day.is_past">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)]"></span>
                                        </template>
                                        <template x-if="day.status === 'booked'">
                                            <span class="text-[9px] text-rose-500 font-bold truncate">Booked</span>
                                        </template>
                                        <template x-if="day.status === 'held_pending_payment'">
                                            <span class="text-[9px] text-amber-600 font-bold truncate">Held</span>
                                        </template>
                                        <template x-if="day.status === 'blocked_by_host' || day.status === 'external_ical_blocked'">
                                            <span class="text-[9px] text-[var(--muted)] truncate">Blocked</span>
                                        </template>
                                    </div>
                                    <div
                                        class="text-[9px] sm:text-[11px] font-medium truncate"
                                        :class="getDateSelectionState(day.date) === 'start' || getDateSelectionState(day.date) === 'end' ? 'text-white font-bold' : 'text-[var(--muted)]'"
                                    >
                                        <span x-text="'ETB ' + Math.round(day.price_etb / 1000) + 'k'"></span>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>

                    <!-- Legend & Dual Calendar Key -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[var(--line)] text-xs">
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-[var(--muted)]">
                            <span class="flex items-center gap-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-[var(--accent)] inline-block"></span>
                                <span>Available</span>
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
                                <span>Booked</span>
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span>
                                <span>Held (15m)</span>
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-[var(--muted)]/50 inline-block"></span>
                                <span>Blocked</span>
                            </span>
                        </div>

                        <div class="inline-flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)] bg-[var(--surface-2)] px-3 py-1 rounded-full border border-[var(--line)]">
                            <span class="font-bold text-[var(--ink)]">Calendar Key:</span>
                            <span><strong>Large:</strong> Gregorian Day</span>
                            <span>•</span>
                            <span class="text-[var(--accent)] font-semibold"><strong>Top-Right:</strong> Ethiopian Day (ቀን)</span>
                        </div>
                    </div>
                </section>

                <!-- SRS Section 43: Bed Configuration & Sleeping Arrangements -->
                <section class="haven-card haven-reveal p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-[var(--ink)]">Sleeping Arrangements (SRS Section 43)</h2>
                            <p class="text-xs text-[var(--muted)]">Configured unit layout with dedicated linens and wardrobe space</p>
                        </div>
                        <span class="haven-pill-neutral">Up to 6 Guests</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 haven-stagger">
                        @foreach($stay['beds'] ?? [] as $bed)
                            <div class="p-4 rounded-[18px] border border-[var(--line)] bg-[var(--surface-2)] hover:border-[var(--accent)] transition">
                                <div class="w-9 h-9 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center">
                                    <x-ere.icon :name="$bed['icon']" />
                                </div>
                                <div class="text-xs font-bold text-[var(--ink)] mt-2">{{ $bed['room'] }}</div>
                                <div class="text-xs text-[var(--muted)]">{{ $bed['count'] }} {{ $bed['type'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- SRS Section 51 & 52: Ethiopian Holiday & Peak Season Dynamic Pricing Calendar Rules -->
                <section class="haven-card haven-reveal p-6 bg-[var(--surface-2)]">
                    <div class="flex flex-wrap items-start justify-between gap-4 mb-3">
                        <div>
                            <div class="flex items-center gap-1.5 text-[var(--accent)] text-xs font-bold uppercase tracking-wider">
                                <x-ere.icon name="sparkles" />
                                <span>Dynamic Pricing &amp; Holiday Minimum Stay Rules (SRS §§51 &amp; 52)</span>
                            </div>
                            <h3 class="text-base font-bold text-[var(--ink)] mt-1">Ethiopian Holiday Peak Calendar Overrides</h3>
                            <p class="text-xs text-[var(--muted)] mt-0.5">
                                Rates and minimum nights adjust automatically for national and religious festivals via <code class="font-mono text-[var(--accent)]">ResolveDynamicStayQuoteAction</code>.
                            </p>
                        </div>
                        <span class="haven-pill-neutral">
                            Automated Engine
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                        @foreach($stay['seasonal_rules'] ?? [] as $rule)
                            <div class="p-4 rounded-[18px] border border-[var(--line)] bg-[var(--surface)]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-xs text-[var(--ink)]">{{ $rule['name'] }}</span>
                                    @if(isset($rule['rate_multiplier']))
                                        <span class="haven-pill text-xs py-0.5 px-2.5">
                                            +{{ (int)(($rule['rate_multiplier'] - 1) * 100) }}% Rate
                                        </span>
                                    @elseif(isset($rule['nightly_rate_etb']))
                                        <span class="haven-pill text-xs py-0.5 px-2.5">
                                            ETB {{ number_format($rule['nightly_rate_etb']) }}/night
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-[var(--muted)] mt-1.5 flex items-center gap-1">
                                    <x-ere.icon name="calendar" class="text-[var(--accent)]" />
                                    <span><strong>{{ $rule['start_date'] }}</strong> to <strong>{{ $rule['end_date'] }}</strong></span>
                                </div>
                                <div class="text-[11px] text-[var(--ink)] font-semibold mt-1 flex items-center gap-1">
                                    <x-ere.icon name="lock" class="text-[var(--accent)]" />
                                    <span>Requires min. <strong>{{ $rule['min_stay_nights'] }} nights</strong> (overriding standard 2 nights)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Quick Holiday Date Tester Buttons -->
                    <div class="mt-4 pt-3 border-t border-[var(--line)] flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-[var(--ink)]">Test live backend reaction:</span>
                        <button
                            type="button"
                            @click="checkIn = '2027-01-18'; checkOut = '2027-01-21'; refreshQuote()"
                            class="btn ghost small"
                        >
                            Select Timket (3 nights — triggers 5-night rule error)
                        </button>
                        <button
                            type="button"
                            @click="checkIn = '2027-01-17'; checkOut = '2027-01-22'; refreshQuote()"
                            class="btn btn-soft small"
                        >
                            Select Timket (5 nights — valid holiday rate)
                        </button>
                    </div>
                </section>

                <!-- LIVE BACKEND ACTION: Interactive Cancellation & Refund Simulator (SRS Section 53) -->
                <section class="haven-card haven-reveal p-6 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="haven-pill inline-flex items-center gap-1 text-[11px]">
                                <x-ere.icon name="scale" />
                                <span>Live Backend Action: CalculateCancellationRefundAction</span>
                            </div>
                            <h2 class="text-base font-bold text-[var(--ink)] mt-2">
                                Cancellation Policy &amp; Interactive Refund Simulator (SRS Section 53)
                            </h2>
                            <p class="text-xs text-[var(--muted)]">
                                Simulate exactly how much ETB the guest receives and how much the host retains under different policies and cancellation hours.
                            </p>
                        </div>
                    </div>

                    <!-- Simulator Controls -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)]">
                        <div>
                            <label class="block text-xs font-bold text-[var(--ink)] mb-1.5">Select Policy to Test</label>
                            <div class="grid grid-cols-3 gap-2">
                                <button
                                    type="button"
                                    @click="refundPolicy = 'flexible'; triggerRefundSimulation()"
                                    :class="refundPolicy === 'flexible' ? 'bg-[var(--accent)] text-[var(--on-accent)] font-semibold' : 'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-xs transition cursor-pointer"
                                >
                                    Flexible
                                </button>
                                <button
                                    type="button"
                                    @click="refundPolicy = 'moderate'; triggerRefundSimulation()"
                                    :class="refundPolicy === 'moderate' ? 'bg-[var(--accent)] text-[var(--on-accent)] font-semibold' : 'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-xs transition cursor-pointer"
                                >
                                    Moderate
                                </button>
                                <button
                                    type="button"
                                    @click="refundPolicy = 'strict'; triggerRefundSimulation()"
                                    :class="refundPolicy === 'strict' ? 'bg-[var(--accent)] text-[var(--on-accent)] font-semibold' : 'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-xs transition cursor-pointer"
                                >
                                    Strict
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[var(--ink)] mb-1.5">Simulate Cancellation Timing</label>
                            <select
                                x-model="cancellationTiming"
                                @change="triggerRefundSimulation()"
                                class="haven-select text-xs font-semibold"
                            >
                                <option value="14d_before">≥ 14 days before check-in (336+ hours)</option>
                                <option value="5d_before">5 days before check-in (120 hours)</option>
                                <option value="48h_before">48 hours before check-in</option>
                                <option value="12h_before">12 hours before check-in (&lt; 24h)</option>
                                <option value="after_checkin">After check-in time (No-show)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Live Calculated Refund Breakdown from Backend Action -->
                    <div class="p-4 rounded-[18px] border border-[var(--accent)]/25 bg-[var(--accent-soft)]/50 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-[var(--accent)]">Calculated by Backend Action:</span>
                            <span class="text-[var(--muted)] font-mono text-[11px]" x-text="'Hours to 14:00 check-in: ' + refundResult.hours_until_checkin + 'h'"></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                            <div class="p-3 bg-[var(--surface)] rounded-[14px] border border-[var(--line)]">
                                <div class="text-[10px] text-[var(--muted)] uppercase font-bold">Accommodation Refund</div>
                                <div class="text-sm font-extrabold text-[var(--accent)] mt-0.5" x-text="refundResult.accommodation_refund_pct + '%'"></div>
                                <div class="text-[11px] text-[var(--muted)]" x-text="'ETB ' + refundResult.accommodation_refund_etb.toLocaleString()"></div>
                            </div>
                            <div class="p-3 bg-[var(--surface)] rounded-[14px] border border-[var(--line)]">
                                <div class="text-[10px] text-[var(--muted)] uppercase font-bold">Cleaning Fee Refund</div>
                                <div class="text-sm font-extrabold text-[var(--accent)] mt-0.5">100%</div>
                                <div class="text-[11px] text-[var(--muted)]" x-text="'ETB ' + refundResult.cleaning_fee_refund_etb.toLocaleString()"></div>
                            </div>
                            <div class="p-3 bg-[var(--surface)] rounded-[14px] border border-[var(--accent)]/30">
                                <div class="text-[10px] text-[var(--accent)] uppercase font-bold">Total Guest Refund</div>
                                <div class="text-sm font-extrabold text-[var(--accent)] mt-0.5" x-text="'ETB ' + refundResult.total_guest_refund_etb.toLocaleString()"></div>
                                <div class="text-[10px] text-[var(--accent)] font-medium">Credited to Telebirr/Bank</div>
                            </div>
                            <div class="p-3 bg-[var(--surface)] rounded-[14px] border border-[var(--line)]">
                                <div class="text-[10px] text-[var(--muted)] uppercase font-bold">Host Retained</div>
                                <div class="text-sm font-extrabold text-[var(--ink)] mt-0.5" x-text="'ETB ' + refundResult.host_retained_etb.toLocaleString()"></div>
                                <div class="text-[10px] text-[var(--muted)] font-medium">Payout via Schedule</div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SRS Section 58 & 61: Digital House Manual & Access Credentials -->
                <section class="haven-card haven-reveal p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-[var(--ink)]">Digital House Manual &amp; Key Access (SRS Section 61)</h2>
                            <p class="text-xs text-[var(--muted)]">Wi-Fi passwords and smart lock credentials unlock automatically for confirmed reservations</p>
                        </div>
                        <button
                            type="button"
                            @click="manualUnlocked = !manualUnlocked"
                            class="btn small cursor-pointer inline-flex items-center gap-1.5"
                            :class="manualUnlocked ? 'btn-primary' : 'ghost'"
                        >
                            <x-ere.icon x-show="manualUnlocked" x-cloak name="lock" />
                            <x-ere.icon x-show="!manualUnlocked" name="unlock" />
                            <span x-text="manualUnlocked ? 'Re-lock Manual' : 'Demo Confirmed Booking Unlock'"></span>
                        </button>
                    </div>

                    <!-- Locked State -->
                    <div x-show="!manualUnlocked" class="p-5 rounded-[18px] border border-dashed border-[var(--line-strong)] bg-[var(--surface-2)] text-center">
                        <div class="w-10 h-10 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center mb-2">
                            <x-ere.icon name="lock-keyhole" />
                        </div>
                        <h4 class="text-xs font-bold text-[var(--ink)]">Credentials Protected by Host Vault</h4>
                        <p class="text-xs text-[var(--muted)] max-w-md mx-auto mt-1">
                            Exact Wi-Fi passwords, front gate keypad PINs, and emergency generator instructions become visible immediately after your booking hold is confirmed. Click the <strong>Demo Confirmed Booking Unlock</strong> button above to test the view.
                        </p>
                    </div>

                    <!-- Unlocked State -->
                    <div x-show="manualUnlocked" x-cloak class="haven-fade grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-[18px] border border-[var(--accent)]/25 bg-[var(--accent-soft)]/40">
                        <div class="p-3.5 bg-[var(--surface)] rounded-[14px] border border-[var(--line)]">
                            <span class="text-[10px] font-bold uppercase text-[var(--muted)]">High-Speed Wi-Fi</span>
                            <div class="text-xs font-bold text-[var(--ink)] mt-1 inline-flex items-center gap-1.5">
                                @if(!($stay['house_manual']['is_unlocked'] ?? false))
                                    <x-ere.icon name="lock" class="text-[var(--accent)]" />
                                @endif
                                <span>{{ $stay['house_manual']['wifi_ssid'] }}</span>
                            </div>
                            <div class="flex items-center justify-between mt-1 pt-1 border-t border-[var(--line)]">
                                <span class="text-xs text-[var(--muted)] font-mono">{{ $stay['house_manual']['wifi_password'] }}</span>
                                <span class="text-[10px] text-[var(--accent)] font-bold">Copy</span>
                            </div>
                        </div>

                        <div class="p-3.5 bg-[var(--surface)] rounded-[14px] border border-[var(--line)]">
                            <span class="text-[10px] font-bold uppercase text-[var(--muted)]">Access &amp; Check-In</span>
                            <div class="text-xs font-bold text-[var(--ink)] mt-1">{{ ucfirst(str_replace('_', ' ', $stay['house_manual']['check_in_method'] ?? 'Self Check-in')) }}</div>
                            <div class="text-xs text-[var(--accent)] font-mono font-bold mt-1">
                                {{ $stay['house_manual']['access_instructions'] ?? $stay['house_manual']['keypad_code'] ?? 'Access credentials provided on booking' }}
                            </div>
                        </div>

                        <div class="p-3.5 bg-[var(--surface)] rounded-[14px] border border-[var(--line)] sm:col-span-2">
                            <span class="text-[10px] font-bold uppercase text-[var(--muted)]">Backup Generator &amp; Water Supply</span>
                            <p class="text-xs text-[var(--ink)] mt-1 leading-relaxed">
                                {{ $stay['house_manual']['generator_guide'] ?? 'Automatic backup utilities on premises.' }} {{ $stay['house_manual']['parking'] ?? '' }}
                            </p>
                            <div class="text-[11px] text-[var(--muted)] font-medium mt-1">
                                Host Emergency Line: <strong class="text-[var(--ink)]">{{ $stay['house_manual']['emergency_contact'] ?? $stay['house_manual']['emergency_phone'] ?? '+251 91 123 4567' }}</strong>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SRS Section 62: Host Local Guide -->
                <section class="haven-card haven-reveal p-6">
                    <h2 class="text-base font-bold text-[var(--ink)] mb-1">Host Local Guide (SRS Section 62)</h2>
                    <p class="text-xs text-[var(--muted)] mb-4">Alemayehu's curated recommendations around Bole Medhanialem</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 haven-stagger">
                        @foreach($stay['local_guide'] ?? [] as $place)
                            <div class="p-4 rounded-[18px] border border-[var(--line)] bg-[var(--surface-2)] hover:border-[var(--accent)] transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[var(--ink)] flex items-center gap-1.5">
                                        <x-ere.icon :name="$place['icon'] ?? 'map-pin'" class="text-[var(--accent)]" />
                                        <span>{{ $place['name'] }}</span>
                                    </span>
                                    <span class="haven-pill-neutral text-[10px] py-0.5 px-2.5">
                                        {{ $place['distance'] }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-[var(--muted)] mt-1 font-medium">{{ $place['category'] }}</div>
                                <p class="text-xs text-[var(--muted)] mt-1.5 italic">
                                    "{{ $place['tip'] }}"
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- SRS Section 60: House Rules -->
                <section class="haven-card haven-reveal p-6">
                    <h3 class="text-sm font-bold text-[var(--ink)] mb-3">House Rules (SRS Section 60)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-[var(--ink)]">
                        <div class="flex items-center gap-2">
                            <x-ere.icon name="clock" class="text-[var(--accent)]" />
                            <span>Check-in after <strong>{{ $stay['house_rules']['check_in'] }}</strong> • Check-out before <strong>{{ $stay['house_rules']['check_out'] }}</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ere.icon name="volume-x" class="text-[var(--accent)]" />
                            <span>Quiet hours: <strong>{{ $stay['house_rules']['quiet_hours'] }}</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ere.icon name="ban" class="text-[var(--accent)]" />
                            <span>No indoor smoking (patio smoking allowed)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ere.icon name="users" class="text-[var(--accent)]" />
                            <span>Children of all ages welcome</span>
                        </div>
                    </div>
                </section>
            </div>

            <!-- RIGHT COLUMN (4 Cols): Sticky Dynamic Price & Concurrency-Safe Hold Engine -->
            <div class="lg:col-span-4 min-w-0">
                <div class="haven-side-card sticky top-24 space-y-5">

                    <!-- Rate & Instant Book Status -->
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <div>
                            <span class="text-2xl font-extrabold text-[var(--ink)]">
                                <span x-text="'ETB ' + nightlyRateEtb.toLocaleString()">ETB {{ number_format($stay['base_nightly_rate_etb'] ?? 8500) }}</span>
                            </span>
                            <span class="text-xs text-[var(--muted)]"> / night</span>
                        </div>
                        <span class="haven-pill inline-flex items-center gap-1 text-xs">
                            <x-ere.icon name="zap" />
                            <span>Instant Book</span>
                        </span>
                    </div>

                    <!-- Check-in / Check-out Date Inputs (triggers Live Backend Quote) -->
                    <div class="grid grid-cols-2 rounded-[16px] border border-[var(--line)] overflow-hidden">
                        <div class="p-2.5 border-r border-[var(--line)] bg-[var(--surface-2)]">
                            <label class="block text-[10px] font-bold uppercase text-[var(--muted)]">Check-In</label>
                            <input
                                type="date"
                                x-model="checkIn"
                                @change="refreshQuote()"
                                class="w-full border-0 p-0 text-xs font-semibold focus:ring-0 bg-transparent text-[var(--ink)]"
                            >
                        </div>
                        <div class="p-2.5 bg-[var(--surface-2)]">
                            <label class="block text-[10px] font-bold uppercase text-[var(--muted)]">Check-Out</label>
                            <input
                                type="date"
                                x-model="checkOut"
                                @change="refreshQuote()"
                                class="w-full border-0 p-0 text-xs font-semibold focus:ring-0 bg-transparent text-[var(--ink)]"
                            >
                        </div>
                    </div>

                    <!-- Validation Error from Backend (e.g. Holiday Min Stay rule) -->
                    <div x-show="quoteError" x-cloak class="p-3 rounded-[14px] bg-rose-500/10 border border-rose-500/25 text-xs text-rose-700 dark:text-rose-300 leading-snug flex items-start gap-2">
                        <x-ere.icon name="alert-triangle" class="mt-0.5" />
                        <strong x-text="quoteError"></strong>
                    </div>

                    <!-- Guest Capacity Selector (SRS Section 42) -->
                    <div class="p-3 rounded-[16px] border border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between text-xs">
                        <div>
                            <span class="font-bold text-[var(--ink)]">Guests</span>
                            <span class="text-[11px] text-[var(--muted)] block">Max <span x-text="maxGuests"></span> guests</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="if(adults > 1) { adults--; refreshQuote(); }"
                                class="icon-btn !w-7 !h-7 font-bold"
                            >-</button>
                            <strong class="w-16 text-center text-xs text-[var(--ink)]" x-text="(adults + children) + ' Guests'"></strong>
                            <button
                                type="button"
                                @click="if((adults + children) < maxGuests) { adults++; refreshQuote(); }"
                                class="icon-btn !w-7 !h-7 font-bold"
                            >+</button>
                        </div>
                    </div>

                    <!-- Itemized Price Calculation in ETB (SRS Section 50) -->
                    <div class="space-y-2.5 pt-2 border-t border-[var(--line)] text-xs text-[var(--ink)]">
                        <div class="flex items-center justify-between">
                            <span class="text-[var(--muted)]">
                                <span x-text="nights"></span> nights × ETB <span x-text="nightlyRateEtb.toLocaleString()"></span>
                            </span>
                            <span class="font-semibold text-[var(--ink)]">
                                ETB <span x-text="accommodationSubtotal.toLocaleString()"></span>
                            </span>
                        </div>

                        <!-- Long-stay Discount if applicable -->
                        <template x-if="quoteData && quoteData.discount_amount_etb > 0">
                            <div class="flex items-center justify-between text-[var(--accent)] font-semibold">
                                <span x-text="quoteData.discount_type === 'monthly_discount' ? 'Monthly discount (28+ nights)' : 'Weekly discount (7+ nights)'"></span>
                                <span>- ETB <span x-text="quoteData.discount_amount_etb.toLocaleString()"></span></span>
                            </div>
                        </template>

                        <div class="flex items-center justify-between">
                            <span class="text-[var(--muted)]">Cleaning fee</span>
                            <span class="font-semibold text-[var(--ink)]">ETB <span x-text="cleaningFeeEtb.toLocaleString()"></span></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-[var(--muted)]">Platform service fee</span>
                            <span class="font-semibold text-[var(--ink)]">ETB <span x-text="platformFee.toLocaleString()"></span></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-[var(--muted)]">Applicable tax (15%)</span>
                            <span class="font-semibold text-[var(--ink)]">ETB <span x-text="taxAmount.toLocaleString()"></span></span>
                        </div>
                        <div class="haven-calc-total rounded-[16px] px-4 py-3 flex items-center justify-between text-base font-extrabold">
                            <span>Total (ETB)</span>
                            <span class="text-[#ff8e66] tabular-nums">ETB <span x-text="totalEtb.toLocaleString()"></span></span>
                        </div>
                    </div>

                    <!-- SRS Section 49 & 193: 15-Minute Temporary Booking Hold Banner -->
                    <div x-show="holdActive" x-cloak class="p-3.5 rounded-[16px] bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-xs text-[var(--ink)] space-y-1.5 haven-fade">
                        <div class="flex items-center justify-between">
                            <span class="font-bold flex items-center gap-1.5 text-[var(--accent)]">
                                <x-ere.icon name="hourglass" />
                                <span>Inventory Locked</span>
                            </span>
                            <span class="font-mono font-bold text-[var(--accent)]" x-text="bookingCode"></span>
                        </div>
                        <p class="leading-relaxed text-[11px] text-[var(--muted)]">
                            Held for <strong class="text-[var(--ink)]" x-text="Math.floor(holdSecondsRemaining / 60) + ':' + String(holdSecondsRemaining % 60).padStart(2, '0')"></strong>.
                            Pay via <strong class="text-[var(--ink)]">Telebirr (492019)</strong> or <strong class="text-[var(--ink)]">CBE (1000293849102)</strong>.
                        </p>
                        <div class="text-[10px] text-[var(--muted)] font-mono">
                            Idempotency: <span x-text="idempotencyKey ? idempotencyKey.substring(0, 16) + '...' : ''"></span>
                        </div>
                    </div>

                    <div x-show="holdError" x-cloak class="p-3 rounded-[14px] bg-rose-500/10 border border-rose-500/25 text-xs text-rose-700 dark:text-rose-300 space-y-1.5">
                        <p class="flex items-start gap-1.5"><x-ere.icon name="alert-triangle" class="mt-0.5" /> <span x-text="holdError"></span></p>
                        <template x-if="holdRedirectUrl">
                            <a :href="holdRedirectUrl" class="inline-block font-semibold underline">Complete verification / sign in to book &rarr;</a>
                        </template>
                    </div>

                    <!-- Instant Book & Hold / Checkout Action -->
                    <button
                        type="button"
                        x-show="!holdActive"
                        @click="startBookingHold()"
                        :disabled="loadingQuote || holdLoading || !!quoteError"
                        class="viva-btn-orange w-full rounded-full justify-center font-bold text-sm disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <span x-text="holdLoading ? 'Locking Dates...' : (loadingQuote ? 'Calculating...' : 'Instant Book & Hold Dates')"></span>
                    </button>

                    <a
                        x-show="holdActive && checkoutUrl"
                        x-cloak
                        :href="checkoutUrl"
                        class="viva-btn-orange w-full rounded-full inline-flex items-center justify-center gap-1.5 font-bold text-sm"
                    >
                        <x-ere.icon name="check" />
                        <span>Hold Active — Proceed to Payment &rarr;</span>
                    </a>

                    <p class="text-[11px] text-center text-[var(--muted)]">
                        Protected by PostgreSQL <code class="font-mono text-[var(--accent)]">btree_gist</code> anti-double-booking constraint
                    </p>
                </div>
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
