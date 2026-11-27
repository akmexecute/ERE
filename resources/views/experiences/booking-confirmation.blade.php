@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-12">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">

        <div class="ere-panel p-8 sm:p-10 text-center space-y-4">
            <div class="h-14 w-14 bg-[#dce8e2] text-[#315c50] rounded-full flex items-center justify-center text-2xl mx-auto font-bold">
                ✓
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-[-0.04em] text-[#1d1d1f]">
                {{ __('Experience Booking Placed') }}
            </h1>

            <p class="text-sm text-[#6e6e73] max-w-md mx-auto leading-relaxed">
                {{ __('Your experience reservation has been recorded. Reference your booking code below for confirmation and check-in.') }}
            </p>

            <div class="px-5 py-3 bg-[#f5f5f7] rounded-full border border-[#e7e7ea] inline-block font-mono text-sm font-bold text-[#1d1d1f] tracking-wider">
                {{ $booking->booking_code }}
            </div>
        </div>

        <!-- Booking Summary Details Card -->
        <div class="ere-panel p-6 sm:p-8 space-y-5">
            <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider border-b border-[#e7e7ea] pb-2">
                {{ __('Booking Details') }}
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <dt class="text-[#6e6e73] font-semibold">{{ __('Experience') }}</dt>
                    <dd class="text-[#1d1d1f] font-bold mt-0.5">{{ $booking->experience->getLocalizedTitle() }}</dd>
                </div>
                <div>
                    <dt class="text-[#6e6e73] font-semibold">{{ __('Location') }}</dt>
                    <dd class="text-[#1d1d1f] font-medium mt-0.5">{{ $booking->experience->city }}</dd>
                </div>
                <div>
                    <dt class="text-[#6e6e73] font-semibold">{{ __('Date') }}</dt>
                    <dd class="text-[#1d1d1f] font-medium mt-0.5">{{ $booking->experience_date->format('l, d F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-[#6e6e73] font-semibold">{{ __('Time Slot') }}</dt>
                    <dd class="text-[#1d1d1f] font-medium mt-0.5">{{ $booking->time_slot }}</dd>
                </div>
                <div>
                    <dt class="text-[#6e6e73] font-semibold">{{ __('Participants') }}</dt>
                    <dd class="text-[#1d1d1f] font-medium mt-0.5">{{ $booking->participant_count }} {{ __('guest(s)') }}</dd>
                </div>
                <div>
                    <dt class="text-[#6e6e73] font-semibold">{{ __('Booking Status') }}</dt>
                    <dd class="mt-0.5">
                        <span class="px-3 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#dce8e2] text-[#315c50]">
                            {{ $booking->status }}
                        </span>
                    </dd>
                </div>
            </dl>

            <!-- Price Breakdown Snapshot -->
            <div class="pt-4 border-t border-[#e7e7ea] space-y-2 text-xs font-mono">
                <div class="flex justify-between text-[#6e6e73]">
                    <span>{{ __('Unit Price') }}</span>
                    <span>ETB {{ number_format((float) $booking->unit_price_etb, 2) }}</span>
                </div>
                <div class="flex justify-between text-[#6e6e73]">
                    <span>{{ __('Platform Fee') }}</span>
                    <span>ETB {{ number_format((float) $booking->platform_fee_etb, 2) }}</span>
                </div>
                <div class="flex justify-between text-[#6e6e73]">
                    <span>{{ __('Tax / VAT (15%)') }}</span>
                    <span>ETB {{ number_format((float) $booking->tax_amount_etb, 2) }}</span>
                </div>
                <div class="flex justify-between pt-3 border-t border-[#e7e7ea] font-bold text-sm text-[#1d1d1f]">
                    <span>{{ __('Total Amount') }}</span>
                    <span class="text-[#315c50] font-mono">ETB {{ number_format((float) $booking->total_amount_etb, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="text-center pt-2">
            <a href="{{ route('experiences.index') }}" class="text-xs font-bold text-[#315c50] hover:underline">
                ← {{ __('Back to Experiences Marketplace') }}
            </a>
        </div>

    </div>
</div>
@endsection

