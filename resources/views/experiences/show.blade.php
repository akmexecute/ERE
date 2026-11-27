@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10" x-data="experienceBooking({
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
    <div class="wrap space-y-8">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-[#6e6e73]">
            <a href="{{ route('home') }}" class="hover:text-[#315c50]">{{ __('Home') }}</a>
            <span>/</span>
            <a href="{{ route('experiences.index') }}" class="hover:text-[#315c50]">{{ __('Experiences') }}</a>
            <span>/</span>
            <span class="text-[#1d1d1f] font-semibold truncate">{{ $experience->getLocalizedTitle() }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-6">
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#dce8e2] text-[#315c50]">
                            {{ str_replace('_', ' ', $experience->category) }}
                        </span>
                        <span class="text-xs text-[#6e6e73]">⌖ {{ $experience->city }}{{ $experience->subcity ? ', ' . $experience->subcity : '' }}</span>
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-semibold text-[#1d1d1f] tracking-[-0.04em]">
                        {{ $experience->getLocalizedTitle() }}
                    </h1>

                    <div class="flex flex-wrap items-center gap-4 text-xs text-[#6e6e73] pt-3 border-t border-[#e7e7ea]">
                        <span class="inline-flex items-center gap-1 font-semibold text-[#315c50]">
                            <span>★</span>
                            <span>{{ number_format((float) $experience->average_rating, 1) }}</span>
                            <span class="text-[#6e6e73]">({{ $experience->review_count }} {{ __('reviews') }})</span>
                        </span>
                        <span>⏱️ {{ $experience->duration_hours }} {{ __('hours') }}</span>
                        <span>👥 {{ __('Up to') }} {{ $experience->max_participants_per_slot }} {{ __('guests') }}</span>
                        @if(!empty($experience->languages_offered))
                            <span>🗣️ {{ strtoupper(implode(', ', (array) $experience->languages_offered)) }}</span>
                        @endif
                    </div>
                </div>

                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <h2 class="text-base font-bold text-[#1d1d1f]">{{ __('About this Experience') }}</h2>
                    <div class="text-sm text-[#6e6e73] leading-relaxed space-y-3">
                        {!! nl2br(e($experience->getLocalizedDescription())) !!}
                    </div>

                    @if(!empty($experience->included_items))
                        <div class="pt-4 border-t border-[#e7e7ea] space-y-2">
                            <h3 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">{{ __('What is Included') }}</h3>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-[#6e6e73]">
                                @foreach((array) $experience->included_items as $item)
                                    <li class="flex items-center gap-2">
                                        <span class="text-[#315c50] font-bold">✓</span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="ere-panel p-6 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="h-12 w-12 rounded-full bg-[#dce8e2] text-[#315c50] font-bold flex items-center justify-center text-lg shrink-0">
                            {{ substr($experience->host->name ?? 'Host', 0, 1) }}
                        </div>
                        <div>
                            <span class="text-[10px] text-[#6e6e73] uppercase font-bold tracking-wider block">{{ __('Hosted by') }}</span>
                            <h4 class="text-sm font-bold text-[#1d1d1f]">{{ $experience->host->name ?? __('Verified Local Host') }}</h4>
                            <p class="text-xs text-[#6e6e73]">{{ __('Verified Host on EthioProperty') }}</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                        {{ __('Community Host') }}
                    </span>
                </div>
            </div>

            <div class="space-y-6">
                <div class="ere-panel p-6 sticky top-24 space-y-5">
                    <div class="flex items-baseline justify-between border-b border-[#e7e7ea] pb-4">
                        <div>
                            <span class="text-2xl font-bold text-[#1d1d1f] font-mono">
                                {{ number_format((float) $experience->price_per_person_etb, 2) }} ETB
                            </span>
                            <span class="text-xs text-[#6e6e73]">/ {{ __('person') }}</span>
                        </div>
                        <span class="text-xs font-semibold text-[#315c50]">{{ __('Live Booking') }}</span>
                    </div>

                    @if($experience->slots->isEmpty())
                        <div class="p-4 bg-[#ece8df] rounded-[16px] border border-[#e7e7ea] text-[#1d1d1f] text-xs text-center space-y-2">
                            <span>📅</span>
                            <p class="font-semibold">{{ __('No available time slots') }}</p>
                            <p class="text-[11px] text-[#6e6e73]">{{ __('The host has not scheduled upcoming time slots for this experience yet. Please check back later.') }}</p>
                        </div>
                    @else
                        <form action="{{ route('experiences.book', $experience) }}" method="POST" class="space-y-4">
                            @csrf
                            <input type="hidden" name="idempotency_key" x-model="idempotencyKey" />

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-[#1d1d1f]">{{ __('Select Date & Time Slot') }}</label>
                                <select name="slot_id" x-model="selectedSlotId" class="ere-input text-xs" required>
                                    <option value="">-- {{ __('Choose an available slot') }} --</option>
                                    <template x-for="s in slots" :key="s.id">
                                        <option :value="s.id" :disabled="s.available < 1" x-text="s.date + ' (' + s.eth_date + ') • ' + s.time + ' — ' + s.available + ' ' + '{{ __('left') }}'"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-[#1d1d1f]">{{ __('Number of Participants') }}</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="number"
                                        name="participant_count"
                                        x-model.number="participants"
                                        min="1"
                                        :max="maxAllowedParticipants()"
                                        class="ere-input text-xs"
                                        required
                                    />
                                    <span class="text-xs text-[#6e6e73] whitespace-nowrap" x-text="'Max: ' + maxAllowedParticipants()"></span>
                                </div>
                            </div>

                            <div class="space-y-1.5 pt-2 border-t border-[#e7e7ea]">
                                <label class="block text-xs font-medium text-[#6e6e73]">{{ __('Link to Existing Stay Booking (Optional)') }}</label>
                                <input type="number" name="linked_short_stay_booking_id" placeholder="{{ __('Enter Stay Booking ID') }}" class="ere-input text-xs" />
                                <span class="text-[10px] text-[#6e6e73] block">{{ __('Coordinate this tour with your active vacation rental booking.') }}</span>
                            </div>

                            <div class="pt-3 border-t border-[#e7e7ea] space-y-1.5 text-xs text-[#6e6e73] font-mono">
                                <div class="flex justify-between">
                                    <span x-text="'ETB ' + pricePerPerson.toFixed(2) + ' × ' + participants + ' guests'"></span>
                                    <span class="font-bold text-[#1d1d1f]" x-text="'ETB ' + subtotal().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between text-[11px]">
                                    <span>{{ __('Platform Fee (5%)') }}</span>
                                    <span x-text="'ETB ' + platformFee().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between text-[11px]">
                                    <span>{{ __('VAT (15%)') }}</span>
                                    <span x-text="'ETB ' + taxAmount().toFixed(2)"></span>
                                </div>
                                <div class="flex justify-between pt-2 border-t border-[#e7e7ea] text-sm font-bold text-[#1d1d1f]">
                                    <span>{{ __('Total Due') }}</span>
                                    <span class="text-[#315c50]" x-text="'ETB ' + totalAmount().toFixed(2)"></span>
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="!selectedSlotId || participants < 1 || participants > maxAllowedParticipants()"
                                class="btn w-full justify-center disabled:opacity-50"
                            >
                                {{ __('Confirm & Reserve Spaces') }} ↗
                            </button>

                            <p class="text-[10px] text-center text-[#6e6e73]">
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

