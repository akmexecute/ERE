@extends('layouts.app')

@section('content')
<div class="ere-dashboard-theme bg-[var(--bg)] min-h-screen pb-12 text-[var(--ink)]">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0 space-y-1">
                <span class="text-[11px] text-[#ff8e66] font-mono">{{ $experience->experience_code }}</span>
                <h1 class="font-display text-3xl font-extrabold tracking-tight text-white">{{ __('Edit Experience & Manage Slots') }}</h1>
            </div>
            <a href="{{ route('host.experiences.index') }}" class="btn haven-btn-press text-xs shrink-0">
                ← {{ __('Back to Manager') }}
            </a>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8 min-w-0">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-xs font-semibold haven-fade">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- 1. Experience Edit Form -->
        <form action="{{ route('host.experiences.update', $experience) }}" method="POST" class="haven-card haven-reveal p-6 sm:p-8 space-y-6 min-w-0">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-3">
                <h2 class="text-sm font-semibold text-[var(--ink)] uppercase tracking-wider">{{ __('Experience Configuration') }}</h2>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-[var(--muted)]">{{ __('Status:') }}</span>
                    <select name="status" class="haven-select text-xs px-3 py-1.5">
                        <option value="draft" {{ $experience->status === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending_approval" {{ $experience->status === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="paused" {{ $experience->status === 'paused' ? 'selected' : '' }}>Paused</option>
                        <option value="archived" {{ $experience->status === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Category') }}</label>
                    <select name="category" class="haven-select text-xs">
                        <option value="cultural_heritage" {{ $experience->category === 'cultural_heritage' ? 'selected' : '' }}>Cultural Heritage</option>
                        <option value="coffee_ceremony" {{ $experience->category === 'coffee_ceremony' ? 'selected' : '' }}>Coffee Ceremony</option>
                        <option value="historical_tour" {{ $experience->category === 'historical_tour' ? 'selected' : '' }}>Historical Tour</option>
                        <option value="culinary_tour" {{ $experience->category === 'culinary_tour' ? 'selected' : '' }}>Culinary Tour</option>
                        <option value="nature_trek" {{ $experience->category === 'nature_trek' ? 'selected' : '' }}>Nature Trek</option>
                        <option value="city_walk" {{ $experience->category === 'city_walk' ? 'selected' : '' }}>City Walk</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('City') }}</label>
                    <input type="text" name="city" value="{{ $experience->city }}" class="haven-input text-xs" required />
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Price / Person (ETB)') }}</label>
                    <input type="number" step="0.01" name="price_per_person_etb" value="{{ $experience->price_per_person_etb }}" class="haven-input text-xs font-mono" required />
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (English)') }}</label>
                <input type="text" name="title_en" value="{{ $experience->title_en }}" class="haven-input text-xs" required />
            </div>

            <div>
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Description (English)') }}</label>
                <textarea name="description_en" rows="3" class="haven-textarea text-xs" required>{{ $experience->description_en }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                    {{ __('Save Changes') }}
                </button>
            </div>
        </form>

        <!-- 2. Availability & Time Slot Scheduler -->
        <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6 min-w-0">
            <h2 class="text-sm font-semibold text-[var(--ink)] uppercase tracking-wider border-b border-[var(--line)] pb-2">
                {{ __('Schedule Time Slots') }}
            </h2>

            <form action="{{ route('host.experiences.slots.store', $experience) }}" method="POST" class="haven-card-muted p-4 space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">{{ __('Slot Date') }} *</label>
                        <input type="date" name="slot_date" min="{{ date('Y-m-d') }}" class="haven-input min-w-0 text-xs px-2.5 py-2" required />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">{{ __('Start Time') }} *</label>
                        <input type="time" name="start_time" value="09:00" class="haven-input min-w-0 text-xs px-2.5 py-2" required />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">{{ __('End Time') }} *</label>
                        <input type="time" name="end_time" value="12:00" class="haven-input min-w-0 text-xs px-2.5 py-2" required />
                    </div>
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">{{ __('Capacity') }}</label>
                        <input type="number" name="max_capacity" value="{{ $experience->max_participants_per_slot }}" min="1" class="haven-input min-w-0 text-xs px-2.5 py-2" />
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                        + {{ __('Add Time Slot') }}
                    </button>
                </div>
            </form>

            <!-- Existing Slots Table -->
            <div class="space-y-2">
                <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">{{ __('Upcoming Scheduled Slots') }}</h3>
                @if($experience->slots->isEmpty())
                    <p class="text-xs text-[var(--muted)] italic">{{ __('No time slots created yet.') }}</p>
                @else
                    <div class="haven-stagger divide-y divide-[var(--line)] border border-[var(--line)] rounded-2xl overflow-hidden text-xs">
                        @foreach($experience->slots as $expSlot)
                            <div class="p-3.5 flex flex-wrap items-center justify-between gap-2 hover:bg-[var(--surface-2)] transition">
                                <div class="flex flex-wrap items-center gap-3 min-w-0">
                                    <span class="font-mono font-semibold text-[var(--ink)]">{{ $expSlot->slot_date->format('Y-m-d') }}</span>
                                    <span class="text-[var(--muted)] font-mono">{{ $expSlot->getFormattedTimeSlot() }}</span>
                                    <span class="text-[11px] text-[var(--muted)]">({{ $expSlot->getEthiopianDate()->format('d F Y') }})</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="font-mono text-[11px] text-[var(--muted)]">
                                        {{ $expSlot->reserved_capacity }} / {{ $expSlot->max_capacity }} {{ __('booked') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $expSlot->slot_status === 'available' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] text-[var(--muted)]' }}">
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

