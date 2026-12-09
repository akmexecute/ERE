@props([
    'title' => 'Property Listings',
    'breadcrumbLabel' => null,
    'subtitle' => null,
    'bgImage' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80',
])

<section class="relative overflow-hidden bg-[#0e2238] text-white pt-10 pb-16 sm:pt-12 sm:pb-20">
    <!-- Atmospheric Dark Architectural Backdrop matching Reference Browse Header -->
    <img
        src="{{ $bgImage }}"
        alt=""
        aria-hidden="true"
        class="pointer-events-none select-none absolute inset-0 w-full h-full object-cover object-center opacity-35"
        loading="eager"
    >
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#091829]/95 via-[#0e2238]/84 to-[#0e2238]/70"></div>

    <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="space-y-2 max-w-3xl haven-fade">
            <h1 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-white leading-tight">
                {{ $title }}
            </h1>
            <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-2 text-xs text-white/75 font-medium">
                <a href="{{ url('/') }}" class="hover:text-[#f15a24] transition">{{ __('Home') }}</a>
                <span aria-hidden="true" class="text-white/40">&rsaquo;</span>
                <span class="text-white font-semibold">{{ $breadcrumbLabel ?? $title }}</span>
            </nav>
            @if($subtitle)
                <p class="text-xs sm:text-sm text-white/75 leading-relaxed pt-0.5 max-w-2xl">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @if(isset($actions))
            <div class="shrink-0 flex flex-wrap items-center gap-2.5">
                {{ $actions }}
            </div>
        @endif
    </div>
</section>
