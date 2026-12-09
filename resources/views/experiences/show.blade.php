@extends('layouts.app')

@section('content')
<div class="ere-detail-theme bg-[var(--bg)] min-h-screen pb-12 haven-fade" x-data="experienceBooking({
    pricePerPerson: {{ (float) $experience->price_per_person_etb }},
    slots: {{ Js::from($experience->slots->map(fn($s) => [
        'id' => $s->id,
        'date' => $s->slot_date->toDateString(),
        'eth_date' => $s->getEthiopianDate()->format('d F Y'),
        'time' => $s->getFormattedTimeSlot(),
        'available' => $s->getAvailableCapacity(),
        'max' => $s->max_capacity,
    ])) }},
    idempotencyKey: '{{ (string) \Illuminate\Support\Str::uuid() }}'
})">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-3">
            <nav class="haven-breadcrumb mb-0">
                <a href="{{ route('home') }}">{{ __('Home') }}</a>
                <span>/</span>
                <a href="{{ route('experiences.index') }}">{{ __('Experiences') }}</a>
                <span>/</span>
                <span class="font-semibold truncate min-w-0 max-w-[200px] sm:max-w-md">{{ $experience->getLocalizedTitle() }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <span class="haven-pill uppercase text-[11px]">
                    {{ __('app.experiences.categories.' . $experience->category) }}
                </span>
                <span class="haven-pill-neutral inline-flex items-center gap-1 text-xs">
                    <x-ere.icon name="map-pin" />
                    <span>{{ $experience->city }}{{ $experience->subcity ? ', ' . $experience->subcity : '' }}</span>
                </span>
            </div>

            <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight font-display">
                {{ $experience->getLocalizedTitle() }}
            </h1>

            <div class="flex flex-wrap items-center gap-4 text-xs text-white/80 pt-1">
                @if((int) $experience->review_count > 0)
                    <span class="inline-flex items-center gap-1 font-semibold text-[#ff8e66]">
                        <x-ere.icon name="star" :filled="true" />
                        <span>{{ number_format((float) $experience->average_rating, 1) }}</span>
                        <span class="text-white/70">({{ $experience->review_count }} {{ __('reviews') }})</span>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1"><x-ere.icon name="clock" /> {{ $experience->duration_hours }} {{ __('hours') }}</span>
                <span class="inline-flex items-center gap-1"><x-ere.icon name="users" /> {{ __('Up to') }} {{ $experience->max_participants_per_slot }} {{ __('guests') }}</span>
                @if(!empty($experience->languages_offered))
                    <span class="inline-flex items-center gap-1"><x-ere.icon name="languages" /> {{ strtoupper(implode(', ', (array) $experience->languages_offered)) }}</span>
                @endif
            </div>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-6">

                <div class="haven-card haven-reveal p-6 sm:p-8 space-y-4">
                    <h2 class="text-base font-bold text-[var(--ink)]">{{ __('About this Experience') }}</h2>
                    <div class="text-sm text-[var(--ink-2)] leading-relaxed space-y-3">
                        {!! nl2br(e($experience->getLocalizedDescription())) !!}
                    </div>

                    @if(!empty($experience->included_items))
                        <div class="pt-4 border-t border-[var(--line)] space-y-3">
                            <h3 class="text-xs font-bold text-[var(--accent)] uppercase tracking-wider">{{ __('What is Included') }}</h3>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-[var(--ink-2)]">
                                @foreach((array) $experience->included_items as $item)
                                    <li class="flex items-center gap-2">
                                        <x-ere.icon name="check" class="text-[var(--accent)]" />
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="haven-card haven-reveal p-6 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="h-12 w-12 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] font-bold flex items-center justify-center text-lg shrink-0">
                            {{ substr($experience->host->name ?? 'Host', 0, 1) }}
                        </div>
                        <div>
                            <span class="text-[10px] text-[var(--muted)] uppercase font-bold tracking-wider block">{{ __('Hosted by') }}</span>
                            <h4 class="text-sm font-bold text-[var(--ink)]">{{ $experience->host->name ?? __('Verified Local Host') }}</h4>
                            <p class="text-xs text-[var(--muted)]">{{ __('Verified Host on') }} {{ $cmaBrand['site_title'] }}</p>
                        </div>
                    </div>
                    <span class="haven-pill-neutral text-xs">
                        {{ __('Community Host') }}
                    </span>
                </div>
            </div>

            <div class="space-y-6">
                <div class="haven-side-card sticky top-24 space-y-5">
                    <div class="flex items-baseline justify-between border-b border-[var(--line)] pb-4">
                        <div>
                            <span class="text-2xl font-extrabold text-[var(--ink)] font-mono">
                                {{ number_format((float) $experience->price_per_person_etb, 2) }} ETB
                            </span>
                            <span class="text-xs text-[var(--muted)]">/ {{ __('person') }}</span>
                        </div>
                        <span class="haven-pill text-[11px]">{{ __('Live Booking') }}</span>
                    </div>

                    @if($experience->slots->isEmpty())
                        <div class="p-4 bg-[var(--surface-2)] rounded-[16px] border border-[var(--line)] text-[var(--ink)] text-xs text-center space-y-2">
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[var(--accent-soft)] text-[var(--accent)]">
                                <x-ere.icon name="calendar" />
                            </span>
                            <p class="font-semibold">{{ __('No available time slots') }}</p>
                            <p class="text-[11px] text-[var(--muted)]">{{ __('The host has not scheduled upcoming time slots for this experience yet. Please check back later.') }}</p>
                        </div>
                    @else
                        <form action="{{ route('experiences.book', $experience) }}" method="POST" class="space-y-4">
                            @csrf
                            <input type="hidden" name="idempotency_key" x-model="idempotencyKey" />

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-[var(--ink)]">{{ __('Select Date & Time Slot') }}</label>
                                <select name="slot_id" x-model="selectedSlotId" class="haven-select text-xs" required>
                                    <option value="">-- {{ __('Choose an available slot') }} --</option>
                                    <template x-for="s in slots" :key="s.id">
                                        <option :value="s.id" :disabled="s.available < 1" x-text="s.date + ' (' + s.eth_date + ') • ' + s.time + ' — ' + s.available + ' ' + '{{ __('left') }}'"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-[var(--ink)]">{{ __('Number of Participants') }}</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="number"
                                        name="participant_count"
                                        x-model.number="participants"
                                        min="1"
                                        :max="maxAllowedParticipants()"
                                        class="haven-input text-xs"
                                        required
                                    />
                                    <span class="text-xs text-[var(--muted)] whitespace-nowrap" x-text="'Max: ' + maxAllowedParticipants()"></span>
                                </div>
                            </div>

                            <div class="space-y-1.5 pt-2 border-t border-[var(--line)]">
                                <label class="block text-xs font-medium text-[var(--muted)]">{{ __('Link to Existing Stay Booking (Optional)') }}</label>
                                <input type="number" name="linked_short_stay_booking_id" placeholder="{{ __('Enter Stay Booking ID') }}" class="haven-input text-xs" />
                                <span class="text-[10px] text-[var(--muted)] block">{{ __('Coordinate this tour with your active vacation rental booking.') }}</span>
                            </div>

                            <div class="haven-calc-total space-y-2 text-xs text-[var(--muted)] font-mono">
                                <div class="flex justify-between">
                                    <span x-text="'ETB ' + pricePerPerson.toFixed(2) + ' × ' + participants + ' guests'"></span>
                                    <span class="font-bold text-[var(--ink)]" x-text="'ETB ' + subtotal().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between text-[11px]">
                                    <span>{{ __('Platform Fee (5%)') }}</span>
                                    <span x-text="'ETB ' + platformFee().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between text-[11px]">
                                    <span>{{ __('VAT (15%)') }}</span>
                                    <span x-text="'ETB ' + taxAmount().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between pt-2 border-t border-[var(--line)] text-sm font-extrabold text-[var(--ink)]">
                                    <span>{{ __('Total Due') }}</span>
                                    <span class="text-[var(--accent)]" x-text="'ETB ' + totalAmount().toFixed(2)"></span>
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="!selectedSlotId || participants < 1 || participants > maxAllowedParticipants()"
                                class="btn btn-primary w-full justify-center disabled:opacity-50"
                            >
                                {{ __('Confirm & Reserve Spaces') }} ↗
                            </button>

                            <p class="text-[10px] text-center text-[var(--muted)]">
                                {{ __('15-minute temporary hold applied upon reservation. Concurrency safe.') }}
                            </p>
                        </form>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    function experienceBooking(config) {
        return {
            pricePerPerson: config.pricePerPerson,
            slots: config.slots,
            selectedSlotId: '',
            participants: 1,
            idempotencyKey: config.idempotencyKey,

            selectedSlotObj() {
                return this.slots.find(s => s.id == this.selectedSlotId);
            },

            maxAllowedParticipants() {
                const s = this.selectedSlotObj();
                return s ? s.available : 10;
            },

            subtotal() {
                return this.pricePerPerson * (this.participants || 1);
            },

            platformFee() {
                return this.subtotal() * 0.05;
            },

            taxAmount() {
                return (this.subtotal() + this.platformFee()) * 0.15;
            },

            totalAmount() {
                return this.subtotal() + this.platformFee() + this.taxAmount();
            }
        };
    }
</script>
@endsection

