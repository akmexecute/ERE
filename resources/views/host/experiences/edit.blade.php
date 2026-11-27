@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 space-y-8 min-w-0">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-[11px] text-[#6e6e73] font-mono">{{ $experience->experience_code }}</span>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">{{ __('Edit Experience & Manage Slots') }}</h1>
            </div>
            <a href="{{ route('host.experiences.index') }}" class="text-xs font-semibold text-[#315c50] hover:underline shrink-0">
                ← {{ __('Back to Manager') }}
            </a>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- 1. Experience Edit Form -->
        <form action="{{ route('host.experiences.update', $experience) }}" method="POST" class="ere-panel p-6 sm:p-8 space-y-6 min-w-0">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e7e7ea] pb-3">
                <h2 class="text-sm font-semibold text-[#1d1d1f] uppercase tracking-wider">{{ __('Experience Configuration') }}</h2>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-[#6e6e73]">{{ __('Status:') }}</span>
                    <select name="status" class="ere-input text-xs px-3 py-1.5">
                        <option value="draft" {{ $experience->status === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending_approval" {{ $experience->status === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="paused" {{ $experience->status === 'paused' ? 'selected' : '' }}>Paused</option>
                        <option value="archived" {{ $experience->status === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Category') }}</label>
                    <select name="category" class="ere-input w-full text-xs px-3 py-2">
                        <option value="cultural_heritage" {{ $experience->category === 'cultural_heritage' ? 'selected' : '' }}>Cultural Heritage</option>
                        <option value="coffee_ceremony" {{ $experience->category === 'coffee_ceremony' ? 'selected' : '' }}>Coffee Ceremony</option>
                        <option value="historical_tour" {{ $experience->category === 'historical_tour' ? 'selected' : '' }}>Historical Tour</option>
                        <option value="culinary_tour" {{ $experience->category === 'culinary_tour' ? 'selected' : '' }}>Culinary Tour</option>
                        <option value="nature_trek" {{ $experience->category === 'nature_trek' ? 'selected' : '' }}>Nature Trek</option>
                        <option value="city_walk" {{ $experience->category === 'city_walk' ? 'selected' : '' }}>City Walk</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('City') }}</label>
                    <input type="text" name="city" value="{{ $experience->city }}" class="ere-input w-full text-xs px-3 py-2" required />
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Price / Person (ETB)') }}</label>
                    <input type="number" step="0.01" name="price_per_person_etb" value="{{ $experience->price_per_person_etb }}" class="ere-input w-full text-xs px-3 py-2 font-mono" required />
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Title (English)') }}</label>
                <input type="text" name="title_en" value="{{ $experience->title_en }}" class="ere-input w-full text-xs px-3 py-2" required />
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Description (English)') }}</label>
                <textarea name="description_en" rows="3" class="ere-input w-full text-xs px-3 py-2" required>{{ $experience->description_en }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition cursor-pointer">
                    {{ __('Save Changes') }}
                </button>
            </div>
        </form>

        <!-- 2. Availability & Time Slot Scheduler -->
        <div class="ere-panel p-6 sm:p-8 space-y-6 min-w-0">
            <h2 class="text-sm font-semibold text-[#1d1d1f] uppercase tracking-wider border-b border-[#e7e7ea] pb-2">
                {{ __('Schedule Time Slots') }}
            </h2>

            <form action="{{ route('host.experiences.slots.store', $experience) }}" method="POST" class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea] space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[#1d1d1f] mb-1">{{ __('Slot Date') }} *</label>
                        <input type="date" name="slot_date" min="{{ date('Y-m-d') }}" class="ere-input w-full min-w-0 text-xs px-2.5 py-2" required />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[#1d1d1f] mb-1">{{ __('Start Time') }} *</label>
                        <input type="time" name="start_time" value="09:00" class="ere-input w-full min-w-0 text-xs px-2.5 py-2" required />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[#1d1d1f] mb-1">{{ __('End Time') }} *</label>
                        <input type="time" name="end_time" value="12:00" class="ere-input w-full min-w-0 text-xs px-2.5 py-2" required />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[#1d1d1f] mb-1">{{ __('Capacity') }}</label>
                        <input type="number" name="max_capacity" value="{{ $experience->max_participants_per_slot }}" min="1" class="ere-input w-full min-w-0 text-xs px-2.5 py-2" />
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" class="px-5 py-2 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition cursor-pointer">
                        + {{ __('Add Time Slot') }}
                    </button>
                </div>
            </form>

            <!-- Existing Slots Table -->
            <div class="space-y-2">
                <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">{{ __('Upcoming Scheduled Slots') }}</h3>
                @if($experience->slots->isEmpty())
                    <p class="text-xs text-[#6e6e73] italic">{{ __('No time slots created yet.') }}</p>
                @else
                    <div class="divide-y divide-[#e7e7ea] border border-[#e7e7ea] rounded-2xl overflow-hidden text-xs">
                        @foreach($experience->slots as $expSlot)
                            <div class="p-3.5 flex flex-wrap items-center justify-between gap-2 hover:bg-[#f5f5f7] transition">
                                <div class="flex flex-wrap items-center gap-3 min-w-0">
                                    <span class="font-mono font-semibold text-[#1d1d1f]">{{ $expSlot->slot_date->format('Y-m-d') }}</span>
                                    <span class="text-[#6e6e73] font-mono">{{ $expSlot->getFormattedTimeSlot() }}</span>
                                    <span class="text-[11px] text-[#6e6e73]">({{ $expSlot->getEthiopianDate()->format('d F Y') }})</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="font-mono text-[11px] text-[#6e6e73]">
                                        {{ $expSlot->reserved_capacity }} / {{ $expSlot->max_capacity }} {{ __('booked') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $expSlot->slot_status === 'available' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#f5f5f7] text-[#6e6e73]' }}">
                                        {{ $expSlot->slot_status }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection

