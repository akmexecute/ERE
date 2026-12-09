<x-app-layout>
    <x-slot name="title">{{ ($company->trade_name ?: $company->legal_name) . ' | ERE Corporate Directory' }}</x-slot>

    @php
        $companyName = $company->trade_name ?: $company->legal_name;
        $initials = strtoupper(substr($companyName, 0, 2));
        $brandAccent = $company->brand_accent_color ?: '#0D0D11';
        $typeLabel = match ($company->company_type) {
            'agency' => 'Real Estate Agency',
            'developer' => 'Property Developer',
            'property_management' => 'Property Management',
            default => ucwords(str_replace('_', ' ', (string) $company->company_type)),
        };
    @endphp

    <!-- Strict Scoped Branding Boundary -->
    <div class="company-profile-scope bg-[var(--bg)] min-h-screen py-8 lg:py-12 haven-fade" style="--company-accent: {{ $brandAccent }};">
        <div class="wrap space-y-8">
            <!-- Breadcrumbs -->
            <x-ere.breadcrumb :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Companies & Agencies'), 'url' => route('companies.index')],
                ['label' => $companyName, 'url' => null],
            ]" />

            <!-- Profile Hero Container -->
            <div class="haven-card overflow-hidden">
                <!-- Cover Banner -->
                <div class="h-44 sm:h-60 lg:h-72 w-full relative bg-[#0e2238] overflow-hidden">
                    @if($company->cover_image_path)
                        <img src="{{ $company->cover_image_path }}" alt="{{ $companyName }}" class="w-full h-full object-cover">
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454]"></div>
                        <div class="absolute -right-12 -bottom-12 w-96 h-96 rounded-full opacity-20" style="background-color: var(--company-accent);"></div>
                        <div class="absolute inset-0 flex items-center justify-end pr-12 opacity-10 text-white font-mono text-8xl font-bold select-none">
                            {{ $initials }}
                        </div>
                    @endif

                    <!-- Company Category Tag -->
                    <div class="absolute top-4 right-4 z-10">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[var(--surface)]/95 backdrop-blur-md text-[var(--ink)] border border-[var(--line)] shadow-2xs">
                            <x-ere.icon name="building-2" class="text-[var(--accent)]" />
                            <span>{{ __($typeLabel) }}</span>
                        </span>
                    </div>
                </div>

                <!-- Profile Meta Header -->
                <div class="p-6 sm:p-8 relative">
                    <div class="flex flex-col md:flex-row gap-6 md:items-end justify-between -mt-16 sm:-mt-20">
                        <!-- Logo & Identity -->
                        <div class="flex flex-col sm:flex-row items-start sm:items-end gap-5">
                            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-[22px] bg-[var(--surface)] p-1.5 shadow-md border border-[var(--line)] shrink-0 relative z-10">
                                @if($company->logo_path)
                                    <img src="{{ $company->logo_path }}" alt="{{ $companyName }}" class="w-full h-full object-cover rounded-[16px]">
                                @else
                                    <div class="w-full h-full rounded-[16px] bg-[var(--accent)] text-[var(--on-accent)] flex items-center justify-center text-2xl sm:text-3xl font-extrabold">
                                        {{ $initials }}
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h1 class="ere-h1 text-2xl sm:text-3xl font-extrabold text-[var(--ink)] tracking-tight">
                                        {{ $companyName }}
                                    </h1>

                                    @if($company->is_verified)
                                        <span class="haven-pill inline-flex items-center gap-1" title="{{ __('Verified Business Entity') }}">
                                            <x-ere.icon name="check" />
                                            {{ __('Verified Entity') }}
                                        </span>
                                    @endif
                                </div>

                                @if($company->legal_name && $company->legal_name !== $company->trade_name)
                                    <p class="text-xs text-[var(--muted)]">
                                        {{ __('Legal Name:') }} <span class="font-medium text-[var(--ink)]">{{ $company->legal_name }}</span>
                                    </p>
                                @endif

                                <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)] pt-1">
                                    @if($company->city)
                                        <span class="flex items-center gap-1">
                                            <x-ere.icon name="map-pin" class="text-[var(--accent)]" />
                                            <span>{{ $company->city }}</span>
                                        </span>
                                    @endif

                                    @if($company->headquarters_address)
                                        <span>•</span>
                                        <span>{{ $company->headquarters_address }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap items-center gap-2.5 shrink-0 pt-2 md:pt-0">
                            @if($company->phone)
                                <a href="tel:{{ $company->phone }}" class="btn btn-primary small">
                                    <x-ere.icon name="phone" />
                                    <span>{{ __('Call Office') }}</span>
                                </a>
                            @endif

                            @if($company->email)
                                <a href="mailto:{{ $company->email }}" class="btn ghost small">
                                    <x-ere.icon name="mail" />
                                    <span>{{ __('Send Email') }}</span>
                                </a>
                            @endif

                            @if($company->website)
                                <a href="{{ $company->website }}" target="_blank" rel="noopener noreferrer" class="btn ghost small" title="{{ __('Visit official website') }}">
                                    <x-ere.icon name="globe" />
                                    <span>{{ __('Website') }} ↗</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Metrics Quick Strip -->
                    <div class="mt-8 pt-6 border-t border-[var(--line)] grid grid-cols-2 sm:grid-cols-4 gap-4 haven-stagger">
                        <div class="p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[11px] font-medium text-[var(--muted)] block">{{ __('Published Listings') }}</span>
                            <span class="text-xl font-extrabold text-[var(--ink)] block mt-1">{{ $listings->total() }}</span>
                        </div>

                        <div class="p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[11px] font-medium text-[var(--muted)] block">{{ __('Licensed Agents') }}</span>
                            <span class="text-xl font-extrabold text-[var(--ink)] block mt-1">{{ $agents->count() }}</span>
                        </div>

                        <div class="p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[11px] font-medium text-[var(--muted)] block">{{ __('Active Branches') }}</span>
                            <span class="text-xl font-extrabold text-[var(--ink)] block mt-1">{{ $branches->count() }}</span>
                        </div>

                        <div class="p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[11px] font-medium text-[var(--muted)] block">{{ __('Accreditation') }}</span>
                            <span class="text-xs font-bold text-[var(--accent)] block mt-2">
                                {{ $company->is_verified ? __('Certified Partner') : __('Registered Entity') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Grid: 2/3 Main, 1/3 Sidebar -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left 2 Cols: Description, Listings & Branches -->
                <div class="lg:col-span-2 space-y-8">
                    <!-- Trilingual Overview Tabs -->
                    <div x-data="{ overviewTab: '{{ app()->getLocale() === 'am' ? 'am' : (app()->getLocale() === 'om' ? 'om' : 'en') }}' }" class="haven-card haven-reveal p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[var(--line)]">
                            <h2 class="ere-h3 text-lg font-bold text-[var(--ink)]">
                                {{ __('Company Profile & Operations') }}
                            </h2>

                            <!-- Language Switcher Tabs -->
                            <div class="inline-flex rounded-full bg-[var(--surface-2)] border border-[var(--line)] p-1 text-xs font-semibold">
                                <button
                                    type="button"
                                    @click="overviewTab = 'en'"
                                    :class="overviewTab === 'en' ? 'bg-[var(--accent)] text-[var(--on-accent)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                    class="px-3.5 py-1 rounded-full transition cursor-pointer"
                                >
                                    English
                                </button>
                                @if($company->description_am)
                                    <button
                                        type="button"
                                        @click="overviewTab = 'am'"
                                        :class="overviewTab === 'am' ? 'bg-[var(--accent)] text-[var(--on-accent)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                        class="px-3.5 py-1 rounded-full transition cursor-pointer"
                                    >
                                        አማርኛ
                                    </button>
                                @endif
                                @if($company->description_om)
                                    <button
                                        type="button"
                                        @click="overviewTab = 'om'"
                                        :class="overviewTab === 'om' ? 'bg-[var(--accent)] text-[var(--on-accent)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                        class="px-3.5 py-1 rounded-full transition cursor-pointer"
                                    >
                                        Afaan Oromoo
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Content Panels -->
                        <div x-show="overviewTab === 'en'" class="haven-tab-panel prose prose-sm text-[var(--ink)] leading-relaxed max-w-none">
                            <p>{{ $company->description_en ?: __('No English company overview provided.') }}</p>
                        </div>

                        @if($company->description_am)
                            <div x-show="overviewTab === 'am'" x-cloak class="haven-tab-panel text-[var(--ink)] text-sm leading-relaxed" lang="am">
                                <p>{{ $company->description_am }}</p>
                            </div>
                        @endif

                        @if($company->description_om)
                            <div x-show="overviewTab === 'om'" x-cloak class="haven-tab-panel text-[var(--ink)] text-sm leading-relaxed" lang="om">
                                <p>{{ $company->description_om }}</p>
                            </div>
                        @endif
                    </div>

                    <!-- Active Listings Portfolio -->
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="ere-h3 text-xl font-bold text-[var(--ink)]">
                                {{ __('Active Portfolio & Listings') }}
                            </h2>
                            <span class="haven-pill-neutral">
                                {{ __(':count properties published', ['count' => $listings->total()]) }}
                            </span>
                        </div>

                        @if($listings->isEmpty())
                            <x-ere.empty-state
                                title="No Properties Listed Yet"
                                description="This organization does not currently have active listings published on the public marketplace."
                            />
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 haven-stagger">
                                @foreach($listings as $item)
                                    <x-ere.property-card :listing="$item" />
                                @endforeach
                            </div>

                            <!-- Pagination -->
                            <div class="pt-4">
                                <x-ere.pagination :paginator="$listings" />
                            </div>
                        @endif
                    </div>

                    <!-- Branch Network -->
                    @if($branches && $branches->isNotEmpty())
                        <div class="haven-card haven-reveal p-6 space-y-4">
                            <h2 class="ere-h3 text-lg font-bold text-[var(--ink)]">
                                {{ __('Branch Network & Regional Offices') }}
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($branches as $branch)
                                    <div class="p-4 rounded-[18px] bg-[var(--surface-2)] border border-[var(--line)] space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <h4 class="text-sm font-bold text-[var(--ink)]">
                                                {{ $branch->name_en }}
                                            </h4>
                                            <span class="haven-pill-neutral font-mono text-[10px] py-0.5 px-2.5">
                                                {{ $branch->branch_code }}
                                            </span>
                                        </div>

                                        @if($branch->address_line)
                                            <p class="text-xs text-[var(--muted)] flex items-center gap-1.5">
                                                <x-ere.icon name="map-pin" class="text-[var(--accent)]" />
                                                <span>{{ $branch->address_line }}</span>
                                            </p>
                                        @endif

                                        @if($branch->phone)
                                            <p class="text-xs text-[var(--muted)] font-mono flex items-center gap-1.5">
                                                <x-ere.icon name="phone" class="text-[var(--muted)]" />
                                                <span>{{ $branch->phone }}</span>
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right 1 Col: Contact, Agents & Legal Info -->
                <div class="space-y-6">
                    <div class="haven-card haven-reveal p-6 space-y-4">
                        <h3 class="text-xs font-bold text-[var(--muted)] uppercase tracking-wider">
                            {{ __('Corporate Inquiries') }}
                        </h3>

                        <div class="space-y-3 text-xs">
                            @if($company->phone)
                                <div class="flex items-start gap-3">
                                    <span class="text-[var(--accent)] mt-0.5"><x-ere.icon name="phone" /></span>
                                    <div>
                                        <span class="text-[var(--muted)] block">{{ __('Direct Phone') }}</span>
                                        <a href="tel:{{ $company->phone }}" class="font-bold text-[var(--ink)] hover:text-[var(--accent)] transition">
                                            {{ $company->phone }}
                                        </a>
                                    </div>
                                </div>
                            @endif

                            @if($company->email)
                                <div class="flex items-start gap-3 pt-2 border-t border-[var(--line)]">
                                    <span class="text-[var(--accent)] mt-0.5"><x-ere.icon name="mail" /></span>
                                    <div>
                                        <span class="text-[var(--muted)] block">{{ __('Corporate Email') }}</span>
                                        <a href="mailto:{{ $company->email }}" class="font-bold text-[var(--ink)] hover:text-[var(--accent)] transition break-all">
                                            {{ $company->email }}
                                        </a>
                                    </div>
                                </div>
                            @endif

                            @if($company->headquarters_address)
                                <div class="flex items-start gap-3 pt-2 border-t border-[var(--line)]">
                                    <span class="text-[var(--accent)] mt-0.5"><x-ere.icon name="map-pin" /></span>
                                    <div>
                                        <span class="text-[var(--muted)] block">{{ __('Headquarters') }}</span>
                                        <span class="font-medium text-[var(--ink)] leading-snug block">
                                            {{ $company->headquarters_address }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($agents && $agents->isNotEmpty())
                        <div class="space-y-3">
                            <h3 class="text-xs font-bold text-[var(--muted)] uppercase tracking-wider">
                                {{ __('Licensed Agents & Brokers (:count)', ['count' => $agents->count()]) }}
                            </h3>

                            <div class="space-y-4 haven-stagger">
                                @foreach($agents as $agent)
                                    <x-ere.agent-card :agent="$agent" />
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Regulatory Notice -->
                    <div class="p-5 rounded-[20px] bg-[var(--accent-soft)] border border-[var(--accent)]/20 space-y-2 text-xs text-[var(--ink)]">
                        <div class="font-bold flex items-center gap-1.5 text-[var(--accent)]">
                            <x-ere.icon name="shield-check" />
                            <span>{{ __('Verification & Escrow') }}</span>
                        </div>
                        <p class="leading-relaxed text-[11px] text-[var(--ink-2)]">
                            {{ __('Properties published under this corporate entity are vetted under Ethiopian commercial real estate regulations. Buyers and tenants benefit from formal contract issuance and protected escrow deposits.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

