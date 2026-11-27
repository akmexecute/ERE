@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-[#f5f5f7]" style="--primary-color: {{ $tenant->primary_brand_color ?? '#315c50' }}; --accent-color: {{ $tenant->accent_brand_color ?? '#dce8e2' }};">

    <!-- Tenant Custom Branded Sub-Header -->
    <header class="bg-white/95 backdrop-blur-md border-b border-[#e7e7ea] sticky top-0 z-30">
        <div class="wrap h-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-[12px] flex items-center justify-center font-bold text-white text-lg shrink-0" style="background-color: var(--primary-color);">
                    {{ substr($tenant->brand_name_en, 0, 1) }}
                </div>
                <div>
                    <span class="text-lg font-bold text-[#1d1d1f] tracking-tight block">
                        {{ $tenant->brand_name_en }}
                    </span>
                    @if($tenant->brand_name_am)
                        <span class="text-xs text-[#6e6e73] font-amharic block -mt-0.5">
                            {{ $tenant->brand_name_am }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Navigation Tabs according to Enabled Modules -->
            <nav data-testid="tenant-nav" class="hidden md:flex items-center gap-1.5 text-xs font-semibold text-[#6e6e73]">
                <a href="#inventory" class="px-3.5 py-1.5 rounded-full text-[#1d1d1f] bg-[#f5f5f7]">{{ __('Overview') }}</a>
                @if(in_array('BUY', $enabledModules, true))
                    <a href="#inventory" class="px-3.5 py-1.5 rounded-full hover:bg-[#f5f5f7] hover:text-[#1d1d1f] transition-colors">{{ __('Buy') }}</a>
                @endif
                @if(in_array('RENT', $enabledModules, true))
                    <a href="#inventory" class="px-3.5 py-1.5 rounded-full hover:bg-[#f5f5f7] hover:text-[#1d1d1f] transition-colors">{{ __('Rent') }}</a>
                @endif
                @if(in_array('LEASE', $enabledModules, true))
                    <a href="#inventory" class="px-3.5 py-1.5 rounded-full hover:bg-[#f5f5f7] hover:text-[#1d1d1f] transition-colors">{{ __('Commercial Lease') }}</a>
                @endif
                @if(in_array('STAY', $enabledModules, true))
                    <a href="#inventory" class="px-3.5 py-1.5 rounded-full hover:bg-[#f5f5f7] hover:text-[#1d1d1f] transition-colors">{{ __('Short Stay') }}</a>
                @endif
                @if(in_array('NEW_PROJECTS', $enabledModules, true))
                    <a href="#inventory" class="px-3.5 py-1.5 rounded-full hover:bg-[#f5f5f7] hover:text-[#1d1d1f] transition-colors">{{ __('Developments') }}</a>
                @endif
            </nav>

            <div class="flex items-center gap-3 shrink-0">
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                    ✓ {{ __('Verified Portal') }}
                </span>
            </div>
        </div>
    </header>

    <!-- Branded Hero Banner -->
    <div class="wrap pt-8">
        <div class="relative rounded-[28px] p-8 sm:p-14 text-white overflow-hidden" style="background: linear-gradient(135deg, var(--primary-color) 0%, #1d1d1f 100%);">
            <div class="max-w-3xl relative z-10 space-y-4">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-white/15 text-white">
                    {{ __('Official Developer Portfolio') }} · {{ is_object($company->city) ? ($company->city->name_en ?? 'Addis Ababa') : ($company->city ?? 'Addis Ababa') }}
                </span>
                <h1 class="text-3xl sm:text-5xl font-bold tracking-[-0.05em] text-white">
                    {{ $tenant->brand_name_en }}
                </h1>
                <p class="text-white/85 max-w-2xl text-sm sm:text-base leading-relaxed">
                    {{ __('Explore verified prime residential, commercial developments, and investment properties directly from') }} {{ $company->legal_name }}.
                </p>
            </div>
            <div class="absolute -right-16 -bottom-16 w-80 h-80 rounded-full blur-3xl opacity-20 pointer-events-none" style="background-color: var(--accent-color);"></div>
        </div>
    </div>

    <!-- Company Information Bar -->
    <div class="wrap pt-6">
        <div class="ere-panel px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-xs text-[#6e6e73]">
            <div class="flex flex-wrap items-center gap-6">
                <div>
                    <span class="block text-[10px] uppercase font-bold">{{ __('Legal Entity') }}</span>
                    <span class="font-bold text-[#1d1d1f]">{{ $company->legal_name }}</span>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold">{{ __('Registered Office') }}</span>
                    <span class="font-bold text-[#1d1d1f]">{{ $company->headquarters_address ?? (is_object($company->city) ? $company->city->name_en : ($company->city ?? 'Addis Ababa')) }}</span>
                </div>
                @if($company->tax_number)
                    <div>
                        <span class="block text-[10px] uppercase font-bold">{{ __('TIN') }}</span>
                        <span class="font-mono text-[#1d1d1f]">{{ $company->tax_number }}</span>
                    </div>
                @endif
            </div>

            <span class="font-medium">{{ __('Powered by ERE Single Property Core') }}</span>
        </div>
    </div>

    <!-- Property Inventory Grid -->
    <main id="inventory" class="wrap py-10 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#1d1d1f] tracking-tight">
                    {{ __('Available Properties & Projects') }}
                </h2>
                <p class="text-xs text-[#6e6e73] mt-0.5">
                    {{ __('Live inventory synced in real-time from the national property core') }}
                </p>
            </div>
            <span class="text-xs font-mono text-[#6e6e73]">{{ $properties->count() }} {{ __('Properties Listed') }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($properties as $property)
                <article class="ere-panel overflow-hidden hover:-translate-y-1 hover:shadow-xl transition flex flex-col justify-between">
                    <div>
                        <div class="h-48 bg-[#f5f5f7] relative overflow-hidden flex items-center justify-center">
                            @if(isset($property->primaryMedia) && !empty($property->primaryMedia->file_path))
                                <img src="{{ asset('storage/' . $property->primaryMedia->file_path) }}" alt="{{ $property->title_en ?? $property->title }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-[#6e6e73] text-center p-4">
                                    <span class="text-3xl block mb-1">🏢</span>
                                    <span class="text-xs font-semibold">{{ __('ERE Verified Property') }}</span>
                                </div>
                            @endif

                            <div class="absolute top-3 left-3 flex gap-1">
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase text-white shadow-xs" style="background-color: var(--primary-color);">
                                    {{ $property->property_type ?? 'Residential' }}
                                </span>
                            </div>
                        </div>

                        <div class="p-5 space-y-2">
                            <h3 class="text-base font-bold text-[#1d1d1f] line-clamp-1">
                                <a href="{{ $property->listings->first() ? route('listings.show', $property->listings->first()->slug) : '#' }}">
                                    {{ $property->title_en ?? $property->title }}
                                </a>
                            </h3>
                            <p class="text-xs text-[#6e6e73] flex items-center gap-1">
                                <span>⌖</span>
                                <span>{{ $property->city?->name_en ?? ($property->city ?? 'Addis Ababa') }}{{ ($property->subcity?->name_en ?? $property->subcity) ? ' · ' . ($property->subcity?->name_en ?? $property->subcity) : '' }}</span>
                            </p>

                            @if($property->bedrooms || $property->bathrooms || $property->area_sqm)
                                <div class="flex items-center gap-3 pt-2 text-xs text-[#6e6e73] font-mono">
                                    @if($property->bedrooms)<span>{{ $property->bedrooms }} {{ __('Beds') }}</span>@endif
                                    @if($property->bathrooms)<span>· {{ $property->bathrooms }} {{ __('Baths') }}</span>@endif
                                    @if($property->area_sqm)<span>· {{ $property->area_sqm }} m²</span>@endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="p-5 pt-4 border-t border-[#e7e7ea] flex items-center justify-between gap-2 bg-[#f5f5f7]">
                        <div>
                            <span class="text-[10px] text-[#6e6e73] block uppercase font-bold">{{ __('Price') }}</span>
                            <span class="text-base font-bold font-mono text-[#1d1d1f]">
                                @if($property->price)
                                    {{ number_format((float) $property->price) }} ETB
                                @else
                                    {{ __('Contact Developer') }}
                                @endif
                            </span>
                        </div>

                        <a href="{{ $property->listings->first() ? route('listings.show', $property->listings->first()->slug) : '#' }}" class="px-4 py-2 rounded-full text-xs font-bold text-white transition-opacity hover:opacity-90" style="background-color: var(--primary-color);">
                            {{ __('View Details') }} ↗
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full ere-panel p-12 text-center text-[#6e6e73] space-y-2 border-dashed">
                    <span class="text-4xl block mb-2">🏷️</span>
                    <h3 class="text-base font-bold text-[#1d1d1f]">{{ __('No active properties currently published') }}</h3>
                    <p class="text-xs text-[#6e6e73] max-w-md mx-auto">{{ __('This tenant developer portal currently has no listings marked active in the ERE Core inventory.') }}</p>
                </div>
            @endforelse
        </div>
    </main>

    <!-- White-Label Footer Strip -->
    <div class="bg-white text-[#6e6e73] text-xs py-8 border-t border-[#e7e7ea]">
        <div class="wrap flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
                <p class="text-[#1d1d1f] font-bold">{{ $tenant->brand_name_en }} &copy; {{ date('Y') }}</p>
                <p class="text-[11px]">{{ __('Operated under authorized Ethiopian Developer Commercial Registration.') }}</p>
            </div>

            <div class="sm:text-right text-[11px]">
                <span>{{ __('Sovereign Multi-Tenant Infrastructure Powered by') }}</span>
                <span class="text-[#315c50] font-bold block">Ethiopian Real Estate Platform (ERE)</span>
            </div>
        </div>
    </div>

</div>
@endsection

