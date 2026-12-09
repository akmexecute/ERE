@props([
    'action' => url('/search'),
    'mode' => request('transaction_mode', request('mode', 'BUY')),
    'location' => request('location', request('q', '')),
    'category' => request('category', request('property_type', '')),
    'minPrice' => request('min_price', ''),
    'maxPrice' => request('max_price', ''),
    'compact' => false,
    'variant' => 'default', // default, replica
    'showBuyTab' => true,
    'showRentTab' => true,
    'showStayTab' => true,
    'showLeaseTab' => true,
    'buttonLabel' => null,
    'propertyTypes' => collect(),
])

@php
    $isReplica = $variant === 'replica';
@endphp

<div {{ $attributes->merge(['class' => $isReplica ? 'w-full max-w-4xl' : 'search-shell']) }}
     x-data="{
        activeMode: '{{ strtoupper((string)($mode ?: 'BUY')) }}',
        setMode(val) {
            this.activeMode = val;
            if ($refs.modeInput) $refs.modeInput.value = val;
        }
     }">
    <!-- Attached Top Mode Tabs -->
    <div class="{{ $isReplica ? 'inline-flex flex-wrap items-end gap-1' : 'mode-tabs' }}" role="tablist">
        @if($showBuyTab)
        <button
            type="button"
            @click="setMode('BUY')"
            :class="activeMode === 'BUY' ? '{{ $isReplica ? 'bg-white text-[#0f1e2e] font-bold shadow-sm' : 'active' }}' : '{{ $isReplica ? 'bg-white/20 text-white hover:bg-white/30 backdrop-blur-xs font-medium' : '' }}'"
            class="{{ $isReplica ? 'px-5 py-2.5 rounded-t-xl text-xs sm:text-sm transition cursor-pointer' : '' }}"
        >
            {{ __('app.homepage.search_tab_buy') ?: 'For Sale' }}
        </button>
        @endif
        @if($showRentTab)
        <button
            type="button"
            @click="setMode('RENT')"
            :class="activeMode === 'RENT' ? '{{ $isReplica ? 'bg-white text-[#0f1e2e] font-bold shadow-sm' : 'active' }}' : '{{ $isReplica ? 'bg-white/20 text-white hover:bg-white/30 backdrop-blur-xs font-medium' : '' }}'"
            class="{{ $isReplica ? 'px-5 py-2.5 rounded-t-xl text-xs sm:text-sm transition cursor-pointer' : '' }}"
        >
            {{ __('app.homepage.search_tab_rent') ?: 'For Rent' }}
        </button>
        @endif
        @if($showStayTab)
        <button
            type="button"
            @click="setMode('STAY')"
            :class="activeMode === 'STAY' ? '{{ $isReplica ? 'bg-white text-[#0f1e2e] font-bold shadow-sm' : 'active' }}' : '{{ $isReplica ? 'bg-white/20 text-white hover:bg-white/30 backdrop-blur-xs font-medium' : '' }}'"
            class="{{ $isReplica ? 'px-5 py-2.5 rounded-t-xl text-xs sm:text-sm transition cursor-pointer' : '' }}"
        >
            {{ __('app.homepage.search_tab_stay') ?: 'Short Stays' }}
        </button>
        @endif
        @if($showLeaseTab)
        <button
            type="button"
            @click="setMode('LEASE')"
            :class="activeMode === 'LEASE' ? '{{ $isReplica ? 'bg-white text-[#0f1e2e] font-bold shadow-sm' : 'active' }}' : '{{ $isReplica ? 'bg-white/20 text-white hover:bg-white/30 backdrop-blur-xs font-medium' : '' }}'"
            class="{{ $isReplica ? 'px-5 py-2.5 rounded-t-xl text-xs sm:text-sm transition cursor-pointer' : '' }}"
        >
            {{ __('app.homepage.search_tab_lease') ?: 'Commercial Lease' }}
        </button>
        @endif
    </div>

    <!-- Search Card -->
    <form
        method="GET"
        action="{{ $action }}"
        class="{{ $isReplica ? 'bg-white rounded-b-2xl rounded-tr-2xl rounded-tl-none shadow-2xl p-3.5 sm:p-5 flex flex-col lg:flex-row lg:items-center gap-3 text-left' : 'search-fields' }}"
    >
        <input type="hidden" name="transaction_mode" x-ref="modeInput" :value="activeMode" value="{{ $mode ?: 'BUY' }}">

        <div class="{{ $isReplica ? 'lg:flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus-within:bg-white focus-within:border-[#f15a24] transition' : 'field' }}">
            <label for="homeLocation" class="{{ $isReplica ? 'block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5' : '' }}">{{ __('Location') }}</label>
            <input
                id="homeLocation"
                name="location"
                list="cities"
                placeholder="{{ __('app.homepage.location_placeholder') ?: 'Addis Ababa, Bole, Kazanchis...' }}"
                value="{{ $location }}"
                autocomplete="off"
                class="{{ $isReplica ? 'w-full bg-transparent border-0 outline-none text-xs sm:text-sm font-medium text-[#0f1e2e] placeholder:text-slate-400' : '' }}"
            >
        </div>

        <div class="{{ $isReplica ? 'lg:w-48 shrink-0 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus-within:bg-white focus-within:border-[#f15a24] transition' : 'field' }}">
            <label for="homeType" class="{{ $isReplica ? 'block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5' : '' }}">{{ __('app.homepage.type_label') ?: 'Property Type' }}</label>
            <select id="homeType" name="property_type" class="{{ $isReplica ? 'w-full bg-transparent border-0 outline-none text-xs sm:text-sm font-medium text-[#0f1e2e] cursor-pointer' : '' }}">
                <option value="">{{ __('app.homepage.type_placeholder') ?: 'All Property Types' }}</option>
                @if($propertyTypes->isNotEmpty())
                    @foreach($propertyTypes->take(8) as $pt)
                        <option value="{{ $pt->slug }}" @selected($category === $pt->slug)>{{ $pt->localizedName() }}</option>
                    @endforeach
                @else
                    <option value="house" @selected($category === 'house')>{{ __('House') }}</option>
                    <option value="apartment" @selected($category === 'apartment')>{{ __('Apartment') }}</option>
                    <option value="villa" @selected($category === 'villa')>{{ __('Villa') }}</option>
                    <option value="land" @selected($category === 'land')>{{ __('Land') }}</option>
                    <option value="office" @selected($category === 'office')>{{ __('Office') }}</option>
                    <option value="studio" @selected($category === 'studio')>{{ __('Studio') }}</option>
                @endif
            </select>
        </div>

        <div class="{{ $isReplica ? 'lg:w-44 shrink-0 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus-within:bg-white focus-within:border-[#f15a24] transition' : 'field' }}">
            <label for="homeBudget" class="{{ $isReplica ? 'block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5' : '' }}">{{ __('app.homepage.price_label') ?: 'Price Range (ETB)' }}</label>
            <select id="homeBudget" name="max_price" class="{{ $isReplica ? 'w-full bg-transparent border-0 outline-none text-xs sm:text-sm font-medium text-[#0f1e2e] cursor-pointer' : '' }}">
                <option value="">{{ __('app.homepage.price_any') ?: 'Any Price' }}</option>
                <option value="5000000" @selected($maxPrice == 5000000)>Under 5M ETB</option>
                <option value="10000000" @selected($maxPrice == 10000000)>Under 10M ETB</option>
                <option value="20000000" @selected($maxPrice == 20000000)>Under 20M ETB</option>
                <option value="50000000" @selected($maxPrice == 50000000)>Under 50M ETB</option>
            </select>
        </div>

        <div class="{{ $isReplica ? 'shrink-0' : '' }}">
            <button
                class="{{ $isReplica ? 'viva-btn-orange w-full lg:w-auto px-7 py-3.5 sm:py-4 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-2.5 cursor-pointer whitespace-nowrap' : 'btn btn-primary' }}"
                type="submit"
            >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <span>{{ $buttonLabel ?: (__('app.homepage.search_button') ?: 'Search Properties') }}</span>
            </button>
        </div>
    </form>
</div>
