<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand['site_title'] }} — {{ __('Visual Theme Live Simulator') }} ({{ $theme->name }})</title>
    <x-cma.brand-favicon :brand="$brand" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Ethiopic:wght@400..700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        {!! $previewCss !!}
    </style>
</head>
<body class="bg-[#f5f5f7] text-[#1d1d1f] min-h-screen flex flex-col font-sans antialiased">
    <!-- Simulator Control Bar -->
    <header class="bg-[#0e2238] border-b border-white/10 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-4 sticky top-0 z-50 text-white">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.cma.theme.index') }}" class="text-xs text-white/75 hover:text-white flex items-center gap-1 transition">
                <x-ere.icon name="arrow-left" />
                <span>{{ __('Back to Theme Editor') }}</span>
            </a>
            <span class="text-white/25">|</span>
            <div class="flex flex-wrap items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#ff8e66] animate-pulse"></span>
                <span class="text-xs font-semibold text-white tracking-wide uppercase">
                    {{ __('ERE Visual Theme Live Simulator') }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono bg-white/10 text-[#ff9c73]">
                    v{{ $theme->version }} [{{ $theme->status }}]
                </span>
            </div>
        </div>

        <!-- Viewport Switcher Pills -->
        <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-full bg-white/10 border border-white/15 text-xs font-medium">
            <a
                href="{{ request()->fullUrlWithQuery(['viewport' => 'desktop']) }}"
                class="px-3.5 py-1 rounded-full inline-flex items-center gap-1.5 transition {{ $viewport === 'desktop' ? 'bg-[#f15a24] text-white font-semibold' : 'text-white/80 hover:text-white' }}"
            >
                <x-ere.icon name="monitor" />
                <span>{{ __('Desktop (1440px)') }}</span>
            </a>
            <a
                href="{{ request()->fullUrlWithQuery(['viewport' => 'tablet']) }}"
                class="px-3.5 py-1 rounded-full inline-flex items-center gap-1.5 transition {{ $viewport === 'tablet' ? 'bg-[#f15a24] text-white font-semibold' : 'text-white/80 hover:text-white' }}"
            >
                <x-ere.icon name="smartphone" />
                <span>{{ __('Tablet (768px)') }}</span>
            </a>
            <a
                href="{{ request()->fullUrlWithQuery(['viewport' => 'mobile']) }}"
                class="px-3.5 py-1 rounded-full inline-flex items-center gap-1.5 transition {{ $viewport === 'mobile' ? 'bg-[#f15a24] text-white font-semibold' : 'text-white/80 hover:text-white' }}"
            >
                <x-ere.icon name="smartphone" />
                <span>{{ __('Mobile (390px)') }}</span>
            </a>
        </div>
    </header>

    <!-- Simulated Viewport Canvas Wrapper -->
    <main class="flex-1 overflow-auto p-4 sm:p-8 flex justify-center items-start bg-[#f1f5f9]">
        @php
            $viewportWidth = match($viewport) {
                'mobile' => 'max-w-[390px]',
                'tablet' => 'max-w-[768px]',
                default => 'max-w-[1440px]',
            };
        @endphp

        <div class="w-full {{ $viewportWidth }} bg-white text-[#1d1d1f] rounded-3xl shadow-2xl overflow-hidden border border-[#e7e7ea] transition-all duration-300">
            <!-- Simulated Page Canvas -->
            <div id="ere-main-canvas" class="min-h-screen p-6 sm:p-10 space-y-12">
                <!-- Section 1: Hero Banner Sample -->
                <section class="text-center space-y-4 py-8">
                    <div class="inline-flex items-center gap-2">
                        <x-ere.badge variant="sage" size="sm" dot>
                            {{ __('National Ethiopian Real Estate') }}
                        </x-ere.badge>
                    </div>
                    <h1 class="ere-display-1 text-3xl sm:text-5xl font-semibold text-[#1d1d1f] tracking-tight" style="color: var(--ere-heading-color, #1d1d1f);">
                        Simulated Theme Canvas
                    </h1>
                    <p class="text-sm sm:text-base max-w-xl mx-auto leading-relaxed" style="color: var(--ere-body-color, #6e6e73);">
                        Testing dynamic CSS custom properties for page canvas background, card borders, radii, shadows, and button tokens.
                    </p>
                    <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                        <button class="px-6 py-2.5 rounded-full text-xs font-semibold transition" style="background-color: var(--ere-btn-primary-bg, #1d1d1f); color: var(--ere-btn-primary-text, #ffffff);">
                            Primary CTA Button
                        </button>
                        <button class="px-6 py-2.5 rounded-full text-xs font-semibold transition" style="background-color: var(--ere-btn-dark-bg, #315c50); color: var(--ere-btn-dark-text, #ffffff);">
                            Secondary Action Button
                        </button>
                    </div>
                </section>

                <!-- Section 2: Property Cards Showcase -->
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                        <h2 class="text-base font-semibold tracking-tight" style="color: var(--ere-heading-color, #1d1d1f);">
                            Property Cards Visual Appearance
                        </h2>
                        <span class="text-xs text-[#6e6e73] font-mono">Tokens: --ere-card-bg, --ere-card-title-color</span>
                    </div>

                    <div class="grid grid-cols-1 {{ $viewport === 'mobile' ? 'grid-cols-1' : ($viewport === 'tablet' ? 'grid-cols-2' : 'grid-cols-3') }} gap-6">
                        <div class="ere-card-themed p-5 border border-[#e7e7ea] rounded-3xl transition flex flex-col justify-between">
                            <div class="space-y-3">
                                <div class="h-44 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] flex items-center justify-center text-[#6e6e73] text-xs font-mono">
                                    Property Media Frame
                                </div>
                                <h3 class="ere-card-title text-base font-semibold">
                                    Bole Luxury Penthouse 2026
                                </h3>
                                <p class="ere-card-text text-xs inline-flex items-center gap-1">
                                    <x-ere.icon name="map-pin" class="text-[#f15a24]" />
                                    <span>Bole Medhanialem, Addis Ababa &bull; 4 Beds, 3 Baths</span>
                                </p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-[#e7e7ea] flex items-center justify-between">
                                <span class="ere-card-price text-sm font-semibold">ETB 14,500,000</span>
                                <span class="text-xs font-semibold text-[#315c50] inline-flex items-center gap-1"><span>Details</span> <x-ere.icon name="arrow-right" /></span>
                            </div>
                        </div>

                        <div class="ere-card-themed p-5 border border-[#e7e7ea] rounded-3xl transition flex flex-col justify-between">
                            <div class="space-y-3">
                                <div class="h-44 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] flex items-center justify-center text-[#6e6e73] text-xs font-mono">
                                    Property Media Frame
                                </div>
                                <h3 class="ere-card-title text-base font-semibold">
                                    Kazanchis Diplomatic Flat
                                </h3>
                                <p class="ere-card-text text-xs inline-flex items-center gap-1">
                                    <x-ere.icon name="map-pin" class="text-[#f15a24]" />
                                    <span>Kazanchis UNECA Corridor &bull; 2 Beds, 2 Baths</span>
                                </p>
                            </div>
                            <div class="mt-4 pt-3 border-t border-[#e7e7ea] flex items-center justify-between">
                                <span class="ere-card-price text-sm font-semibold">ETB 85,000 /mo</span>
                                <span class="text-xs font-semibold text-[#315c50] inline-flex items-center gap-1"><span>Details</span> <x-ere.icon name="arrow-right" /></span>
                            </div>
                        </div>

                        @if($viewport === 'desktop')
                            <div class="ere-card-themed p-5 border border-[#e7e7ea] rounded-3xl transition flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="h-44 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] flex items-center justify-center text-[#6e6e73] text-xs font-mono">
                                        Property Media Frame
                                    </div>
                                    <h3 class="ere-card-title text-base font-semibold">
                                        Sarbet Contemporary Villa
                                    </h3>
                                    <p class="ere-card-text text-xs inline-flex items-center gap-1">
                                        <x-ere.icon name="map-pin" class="text-[#f15a24]" />
                                        <span>Sarbet Old Airport, Addis Ababa &bull; 5 Beds, 4 Baths</span>
                                    </p>
                                </div>
                                <div class="mt-4 pt-3 border-t border-[#e7e7ea] flex items-center justify-between">
                                    <span class="ere-card-price text-sm font-semibold">ETB 32,000,000</span>
                                    <span class="text-xs font-semibold text-[#315c50] inline-flex items-center gap-1"><span>Details</span> <x-ere.icon name="arrow-right" /></span>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
