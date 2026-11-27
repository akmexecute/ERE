@props([
    'action' => url('/search'),
    'mode' => request('transaction_mode', request('mode', 'BUY')),
    'location' => request('location', request('q', '')),
    'category' => request('category', request('property_type', '')),
    'minPrice' => request('min_price', ''),
    'maxPrice' => request('max_price', ''),
    'compact' => false,
])

@props([
    'action' => url('/search'),
    'mode' => request('transaction_mode', request('mode', 'BUY')),
    'location' => request('location', request('q', '')),
    'category' => request('category', request('property_type', '')),
    'minPrice' => request('min_price', ''),
    'maxPrice' => request('max_price', ''),
    'compact' => false,
])

<div {{ $attributes->merge(['class' => 'search-shell']) }}
     x-data="{
        activeMode: '{{ strtoupper((string)($mode ?: 'BUY')) }}',
        setMode(val) {
            this.activeMode = val;
            if ($refs.modeInput) $refs.modeInput.value = val;
        }
     }">
    <!-- Mode Tabs Pill Navigation -->
    <div class="mode-tabs">
        <button
            type="button"
            @click="setMode('BUY')"
            :class="activeMode === 'BUY' ? 'active' : ''"
        >
            {{ __('app.homepage.search_tab_buy') ?: 'Buy' }}
        </button>
        <button
            type="button"
            @click="setMode('RENT')"
            :class="activeMode === 'RENT' ? 'active' : ''"
        >
            {{ __('app.homepage.search_tab_rent') ?: 'Rent' }}
        </button>
        <button
            type="button"
            @click="setMode('STAY')"
            :class="activeMode === 'STAY' ? 'active' : ''"
        >
            {{ __('app.homepage.search_tab_stay') ?: 'Short stays' }}
        </button>
        <button
            type="button"
            @click="setMode('PROJECT')"
            :class="activeMode === 'PROJECT' ? 'active' : ''"
        >
            {{ __('app.homepage.search_tab_lease') ?: 'New projects' }}
        </button>
    </div>

    <!-- Search Fields Form -->
    <form method="GET" action="{{ $action }}" class="search-fields">
        <!-- Hidden Mode Input -->
        <input type="hidden" name="transaction_mode" x-ref="modeInput" :value="activeMode" value="{{ $mode ?: 'BUY' }}">

        <!-- Location Field -->
        <div class="field">
            <label for="homeLocation">{{ __('Where') }}</label>
            <input
                id="homeLocation"
                name="location"
                list="cities"
                placeholder="{{ __('City or neighbourhood') }}"
                value="{{ $location }}"
            >
        </div>

        <!-- Property Type Field -->
        <div class="field">
            <label for="homeType">{{ __('Property type') }}</label>
            <select id="homeType" name="property_type">
                <option value="">{{ __('Any type') }}</option>
                <option value="apartment" @selected($category === 'apartment')>{{ __('Apartment') }}</option>
                <option value="house" @selected($category === 'house')>{{ __('House') }}</option>
                <option value="villa" @selected($category === 'villa')>{{ __('Villa') }}</option>
                <option value="land" @selected($category === 'land')>{{ __('Land') }}</option>
                <option value="office" @selected($category === 'office')>{{ __('Office') }}</option>
                <option value="studio" @selected($category === 'studio')>{{ __('Studio') }}</option>
            </select>
        </div>

        <!-- Budget Field -->
        <div class="field">
            <label for="homeBudget">{{ __('Maximum budget · ETB') }}</label>
            <select id="homeBudget" name="max_price">
                <option value="">{{ __('No limit') }}</option>
                <option value="5000000" @selected($maxPrice == 5000000)>5 million</option>
                <option value="10000000" @selected($maxPrice == 10000000)>10 million</option>
                <option value="20000000" @selected($maxPrice == 20000000)>20 million</option>
                <option value="50000000" @selected($maxPrice == 50000000)>50 million</option>
            </select>
        </div>

        <!-- Submit Button -->
        <button class="btn" type="submit">
            <span>{{ __('app.homepage.search_button') ?: 'Search Properties' }}</span>
            <span>↗</span>
        </button>
    </form>
</div>
