@extends('layouts.app')

@section('content')
<div class="bg-[var(--bg)] min-h-screen">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
            <span class="haven-hero-eyebrow text-[#ff9c73] mb-2">{{ __('Reservation Confirmed') }}</span>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-bold font-display text-white tracking-tight">
                {{ __('Experience Booking Placed') }}
            </h1>
            <p class="text-sm text-white/75 mt-1.5">
                {{ __('Your experience reservation has been recorded. Reference your booking code below for confirmation and check-in.') }}
            </p>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10 space-y-6 haven-fade">

        <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10 text-white p-8 sm:p-10 text-center space-y-4">
            <div class="h-14 w-14 bg-[#f15a24]/20 text-[#ff8e66] border border-[#f15a24]/30 rounded-full flex items-center justify-center mx-auto shadow-xs">
                <x-ere.icon name="check" />
            </div>

            <h2 class="text-xl sm:text-2xl font-bold font-display tracking-tight text-white">
                {{ __('Booking Reference Ready') }}
            </h2>

            <div class="px-5 py-3 bg-white/10 rounded-full border border-white/15 inline-block font-mono text-sm font-bold text-[#ff8e66] tracking-wider">
                {{ $booking->booking_code }}
            </div>
        </div>

        <!-- Booking Summary Details Card -->
        <div class="haven-card p-6 sm:p-8 space-y-5">
            <h2 class="text-xs font-bold text-[var(--accent)] uppercase tracking-wider border-b border-[var(--line)] pb-2">
                {{ __('Booking Details') }}
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <dt class="text-[var(--muted)] font-semibold">{{ __('Experience') }}</dt>
                    <dd class="text-[var(--ink)] font-bold mt-0.5">{{ $booking->experience->getLocalizedTitle() }}</dd>
                </div>
                <div>
                    <dt class="text-[var(--muted)] font-semibold">{{ __('Location') }}</dt>
                    <dd class="text-[var(--ink)] font-medium mt-0.5">{{ $booking->experience->city }}</dd>
                </div>
                <div>
                    <dt class="text-[var(--muted)] font-semibold">{{ __('Date') }}</dt>
                    <dd class="text-[var(--ink)] font-medium mt-0.5">{{ $booking->experience_date->format('l, d F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-[var(--muted)] font-semibold">{{ __('Time Slot') }}</dt>
                    <dd class="text-[var(--ink)] font-medium mt-0.5">{{ $booking->time_slot }}</dd>
                </div>
                <div>
                    <dt class="text-[var(--muted)] font-semibold">{{ __('Participants') }}</dt>
                    <dd class="text-[var(--ink)] font-medium mt-0.5">{{ $booking->participant_count }} {{ __('guest(s)') }}</dd>
                </div>
                <div>
                    <dt class="text-[var(--muted)] font-semibold">{{ __('Booking Status') }}</dt>
                    <dd class="mt-0.5">
                        <span class="haven-pill uppercase text-[10px] py-0.5 px-3">
                            {{ $booking->status }}
                        </span>
                    </dd>
                </div>
            </dl>

            <!-- Price Breakdown Snapshot -->
            <div class="pt-4 border-t border-[var(--line)] space-y-2 text-xs font-mono">
                <div class="flex justify-between text-[var(--muted)]">
                    <span>{{ __('Unit Price') }}</span>
                    <span>ETB {{ number_format((float) $booking->unit_price_etb, 2) }}</span>
                </div>
                <div class="flex justify-between text-[var(--muted)]">
                    <span>{{ __('Platform Fee') }}</span>
                    <span>ETB {{ number_format((float) $booking->platform_fee_etb, 2) }}</span>
                </div>
                <div class="flex justify-between text-[var(--muted)]">
                    <span>{{ __('Tax / VAT (15%)') }}</span>
                    <span>ETB {{ number_format((float) $booking->tax_amount_etb, 2) }}</span>
                </div>
                <div class="flex justify-between pt-3 border-t border-[var(--line)] font-bold text-sm text-[var(--ink)]">
                    <span>{{ __('Total Amount') }}</span>
                    <span class="text-[var(--accent)] font-mono">ETB {{ number_format((float) $booking->total_amount_etb, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="text-center pt-2">
            <a href="{{ route('experiences.index') }}" class="btn ghost small">
                ← {{ __('Back to Experiences Marketplace') }}
            </a>
        </div>

    </div>
</div>
@endsection

