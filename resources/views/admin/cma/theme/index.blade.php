<x-ere.dashboard-shell
    :title="__('Visual Theme Manager & Design Tokens')"
    :subtitle="__('Configure page canvas backgrounds, independent card appearances, buttons, typography, and live responsive preview.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="bar-chart-2" />
            <span>{{ __('CMA Overview') }}</span>
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="file-text" />
            <span>{{ __('Pages & Sections') }}</span>
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] text-[var(--surface)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="palette" />
            <span>{{ __('Visual Theme & Tokens') }}</span>
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="image" />
            <span>{{ __('Media Library') }}</span>
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="compass" />
            <span>{{ __('Navigation & Footers') }}</span>
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="send" />
            <span>{{ __('Publishing & Approvals') }}</span>
        </a>
    </div>

    @if(session('status'))
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
            <div class="font-semibold">{{ __('Could not save theme changes:') }}</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
        x-data="{
            // Global Brand & App Identity
            brandSiteTitle: @js($brand['site_title']),
            brandWordmark: @js($brand['brand_wordmark']),
            brandTagline: @js($brand['site_tagline']),
            brandLogoType: @js($brand['logo_type']),
            brandMonogram: @js($brand['monogram_text']),
            brandLogoUrl: @js($brand['logo_url']),
            brandLogoPreviewUrl: @js($brand['logo_url']),
            brandLogoBg: @js($brand['logo_bg_color']),
            brandLogoText: @js($brand['logo_text_color']),
            brandClearLogo: false,

            onLogoFileSelected(event) {
                const file = event.target.files[0];
                if (!file) {
                    return;
                }
                this.brandLogoType = 'image';
                this.brandClearLogo = false;
                this.brandLogoPreviewUrl = URL.createObjectURL(file);
            },
            pickMediaLogo(event) {
                const url = event.target.value;
                if (!url) {
                    return;
                }
                this.brandLogoUrl = url;
                this.brandLogoPreviewUrl = url;
                this.brandLogoType = 'image';
                this.brandClearLogo = false;
                event.target.value = '';
            },
            clearBrandLogo() {
                this.brandClearLogo = true;
                this.brandLogoType = 'monogram';
                this.brandLogoUrl = '';
                this.brandLogoPreviewUrl = '';
                if (this.$refs.brandLogoFileInput) {
                    this.$refs.brandLogoFileInput.value = '';
                }
            },

            // Live Preview State Bound to Inputs
            canvasTarget: @js($tokens['canvas']['target'] ?? 'whole_app'),
            canvasBgType: @js($tokens['canvas']['bg_type'] ?? 'color'),
            canvasBgColor: @js($tokens['canvas']['bg_color'] ?? '#f5f5f7'),
            canvasGradientFrom: @js($tokens['canvas']['gradient_from'] ?? '#ffffff'),
            canvasGradientTo: @js($tokens['canvas']['gradient_to'] ?? '#f5f5f7'),
            canvasOverlayOpacity: @js($tokens['canvas']['overlay_opacity'] ?? 0.0),
            canvasMediaUrl: @js($tokens['canvas']['media_url'] ?? ''),
            canvasMediaType: @js($tokens['canvas']['media_type'] ?? 'image'),
            videoDuration: @js($tokens['canvas']['video_duration_seconds'] ?? 5),

            cardPropBg: @js($tokens['cards']['property']['bg_color'] ?? '#ffffff'),
            cardPropTitle: @js($tokens['cards']['property']['title_color'] ?? '#1d1d1f'),
            cardPropText: @js($tokens['cards']['property']['text_color'] ?? '#6e6e73'),
            cardPropPrice: @js($tokens['cards']['property']['price_color'] ?? '#1d1d1f'),
            cardPropBorder: @js($tokens['cards']['property']['border_color'] ?? '#e7e7ea'),
            cardPropRadius: @js($tokens['cards']['property']['border_radius'] ?? '24px'),

            btnPrimaryBg: @js($tokens['buttons']['primary']['bg_color'] ?? '#1d1d1f'),
            btnPrimaryText: @js($tokens['buttons']['primary']['text_color'] ?? '#ffffff'),
            btnPrimaryHoverBg: @js($tokens['buttons']['primary']['hover_bg'] ?? '#315c50'),
            btnPrimaryRadius: @js($tokens['buttons']['primary']['border_radius'] ?? '999px'),

            typoHeadingColor: @js($tokens['typography']['heading_color'] ?? '#1d1d1f'),
            typoBodyColor: @js($tokens['typography']['body_color'] ?? '#6e6e73'),

            previewDevice: 'desktop',
            previewTab: 'canvas',

            applyPreset(preset) {
                if (preset === 'canonical') {
                    this.canvasBgColor = '#f5f5f7';
                    this.canvasBgType = 'color';
                    this.cardPropBg = '#ffffff';
                    this.cardPropTitle = '#1d1d1f';
                    this.cardPropPrice = '#1d1d1f';
                    this.btnPrimaryBg = '#1d1d1f';
                    this.btnPrimaryText = '#ffffff';
                } else if (preset === 'dark_luxury') {
                    this.canvasBgColor = '#1d1d1f';
                    this.canvasBgType = 'color';
                    this.cardPropBg = '#28282c';
                    this.cardPropTitle = '#ffffff';
                    this.cardPropPrice = '#dce8e2';
                    this.btnPrimaryBg = '#dce8e2';
                    this.btnPrimaryText = '#1d1d1f';
                } else if (preset === 'addis_amber') {
                    this.canvasBgColor = '#ece8df';
                    this.canvasBgType = 'color';
                    this.cardPropBg = '#ffffff';
                    this.cardPropTitle = '#1d1d1f';
                    this.cardPropPrice = '#315c50';
                    this.btnPrimaryBg = '#315c50';
                    this.btnPrimaryText = '#ffffff';
                } else if (preset === 'viva_twilight') {
                    this.canvasBgColor = '#F4F7FB';
                    this.canvasBgType = 'color';
                    this.cardPropBg = '#FFFFFF';
                    this.cardPropTitle = '#0E2238';
                    this.cardPropPrice = '#F15A24';
                    this.btnPrimaryBg = '#F15A24';
                    this.btnPrimaryText = '#FFFFFF';
                }
            }
        }"
    >
        <!-- Editor Controls (Col 5) -->
        <div class="lg:col-span-5 space-y-6">
            <form method="POST" action="{{ route('admin.cma.theme.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- Presets Quick Bar -->
                <div class="haven-card p-5 space-y-3 haven-reveal">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--ink)]">{{ __('Approved Style Presets') }}</span>
                        <span class="text-[10px] text-[var(--muted)]">Click to apply to editor</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                        <button
                            type="button"
                            @click="applyPreset('canonical')"
                            class="px-3 py-2 rounded-full border border-[var(--line)] hover:border-[var(--accent)] text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition bg-[var(--surface-2)] text-[var(--ink)] cursor-pointer"
                        >
                            <span class="w-2.5 h-2.5 rounded-full bg-white border border-black/20 shrink-0"></span>
                            <span>{{ __('Canonical ERE') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="applyPreset('dark_luxury')"
                            class="px-3 py-2 rounded-full border border-[#0f1512] text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition bg-[#0f1512] hover:bg-[var(--accent)] text-white cursor-pointer"
                        >
                            <span class="w-2.5 h-2.5 rounded-full bg-[#1a221d] border border-white/30 shrink-0"></span>
                            <span>{{ __('Dark Luxury') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="applyPreset('addis_amber')"
                            class="px-3 py-2 rounded-full border border-[var(--line)] hover:border-[var(--accent)] text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition bg-[#ece8df] text-[#1d1d1f] cursor-pointer"
                        >
                            <span class="w-2.5 h-2.5 rounded-full bg-[#315c50] shrink-0"></span>
                            <span>{{ __('Addis Amber') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="applyPreset('viva_twilight')"
                            class="px-3 py-2 rounded-full border border-[#f15a24] text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition bg-[#0e2238] hover:bg-[#f15a24] text-white cursor-pointer"
                        >
                            <span class="w-2.5 h-2.5 rounded-full bg-[#f15a24] shrink-0"></span>
                            <span>{{ __('Twilight Orange') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Theme Settings Accordion Container -->
                <div class="haven-card divide-y divide-[var(--line)] overflow-hidden haven-reveal">
                    <!-- Section 1: Global Brand Logo & App Title -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--ink)] flex items-center gap-2">
                                <x-ere.icon name="tag" class="text-[var(--accent)]" />
                                <span>{{ __('1. Global Brand Logo & App Title') }}</span>
                            </h3>
                            <span class="haven-pill text-[10px] font-mono">All Pages</span>
                        </div>

                        <p class="text-[11px] text-[var(--muted)]">
                            {{ __('Updates the logo, wordmark, and browser tab title consistently across public pages, dashboards, auth screens, and printable documents.') }}
                        </p>

                        <input type="hidden" name="brand[clear_logo]" :value="brandClearLogo ? 1 : 0">
                        <input type="hidden" name="brand[logo_type]" :value="brandLogoType">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1.5">{{ __('System / App Title') }}</label>
                                <input
                                    type="text"
                                    name="brand[site_title]"
                                    x-model="brandSiteTitle"
                                    placeholder="EthioProperty"
                                    class="haven-input w-full text-xs"
                                    required
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1.5">{{ __('Brand Wordmark (Navbar)') }}</label>
                                <input
                                    type="text"
                                    name="brand[brand_wordmark]"
                                    x-model="brandWordmark"
                                    placeholder="ere"
                                    class="haven-input w-full text-xs"
                                    required
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1.5">{{ __('Default Homepage Tagline') }}</label>
                            <input
                                type="text"
                                name="brand[site_tagline]"
                                x-model="brandTagline"
                                placeholder="National Real Estate Marketplace & Stays"
                                class="haven-input w-full text-xs"
                            >
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1.5">{{ __('Logo Style') }}</label>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <button
                                    type="button"
                                    @click="brandLogoType = 'monogram'"
                                    :class="brandLogoType === 'monogram' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-2 px-3 rounded-full text-center font-semibold transition cursor-pointer"
                                >
                                    {{ __('Monogram Badge') }}
                                </button>
                                <button
                                    type="button"
                                    @click="brandLogoType = 'image'"
                                    :class="brandLogoType === 'image' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-2 px-3 rounded-full text-center font-semibold transition cursor-pointer"
                                >
                                    {{ __('Custom Logo Image') }}
                                </button>
                            </div>
                        </div>

                        <!-- Monogram Options -->
                        <div x-show="brandLogoType === 'monogram'" class="haven-card-muted p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Letters (1–4)') }}</label>
                                <input
                                    type="text"
                                    name="brand[monogram_text]"
                                    x-model="brandMonogram"
                                    maxlength="4"
                                    placeholder="E"
                                    class="haven-input w-full text-xs font-bold"
                                >
                            </div>
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Badge Background') }}</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="brand[logo_bg_color]" x-model="brandLogoBg" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                    <input type="text" x-model="brandLogoBg" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Text Color') }}</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="brand[logo_text_color]" x-model="brandLogoText" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                    <input type="text" x-model="brandLogoText" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                </div>
                            </div>
                        </div>

                        <!-- Custom Logo Upload / Media Picker / URL Options -->
                        <div x-show="brandLogoType === 'image'" x-cloak class="haven-card-muted p-4 space-y-3 text-xs">
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Upload New Logo (PNG, SVG, JPG, WEBP — max 5MB)') }}</label>
                                <input
                                    type="file"
                                    name="brand_logo_file"
                                    x-ref="brandLogoFileInput"
                                    accept="image/png,image/jpeg,image/webp,image/svg+xml,image/gif"
                                    @change="onLogoFileSelected($event)"
                                    class="haven-input w-full text-xs file:mr-3 file:py-1 file:px-3 file:rounded-full file:border-0 file:bg-[var(--ink)] file:text-[var(--surface)] file:text-[11px] file:font-semibold cursor-pointer"
                                >
                            </div>

                            @if($mediaImages->isNotEmpty())
                                <div class="min-w-0">
                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Or Select From CMA Media Library') }}</label>
                                    <select @change="pickMediaLogo($event)" class="haven-select w-full max-w-full min-w-0 text-xs">
                                        <option value="">{{ __('Choose an uploaded image asset...') }}</option>
                                        @foreach($mediaImages as $img)
                                            <option value="{{ $img->url() }}">{{ $img->original_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Logo Image URL') }}</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="text"
                                        name="brand[logo_url]"
                                        x-model="brandLogoUrl"
                                        @input="brandLogoPreviewUrl = brandLogoUrl; brandClearLogo = false"
                                        placeholder="https://... or /storage/cma_media/..."
                                        class="haven-input flex-1 text-xs font-mono min-w-0"
                                    >
                                    <button
                                        type="button"
                                        @click="clearBrandLogo()"
                                        class="px-3 py-2 rounded-full bg-[var(--surface)] hover:bg-rose-50 dark:hover:bg-rose-950/30 text-rose-700 dark:text-rose-300 border border-[var(--line)] text-[11px] font-semibold transition cursor-pointer shrink-0"
                                    >
                                        {{ __('Clear') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Page Canvas & Background -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--ink)] flex items-center gap-2">
                                <x-ere.icon name="globe" class="text-[var(--accent)]" />
                                <span>{{ __('2. Page Canvas Background') }}</span>
                            </h3>
                            <span class="haven-pill-neutral text-[10px] font-mono">DOM Scope</span>
                        </div>

                        <!-- Target Element Selection -->
                        <div class="min-w-0">
                            <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1.5">
                                {{ __('Background DOM Target (Module 4.A)') }}
                            </label>
                            <select
                                name="canvas[target]"
                                x-model="canvasTarget"
                                class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="whole_app">{{ __('Whole Web Application (All Pages, Dashboards & Workspaces)') }}</option>
                                <option value="main_wrapper">{{ __('Main Content Wrapper (#ere-main-canvas) — Public Content') }}</option>
                                <option value="body">{{ __('Global Body Element (body)') }}</option>
                                <option value="homepage_only">{{ __('Homepage Only (.is-homepage canvas)') }}</option>
                            </select>
                            <p class="text-[10px] text-[var(--muted)] mt-1">
                                {{ __('Select "Whole Web Application" to apply this background canvas across every page, dashboard, and workspace. Select "Main Content Wrapper" or "Homepage Only" for scoped targeting.') }}
                            </p>
                        </div>

                        <!-- Background Mode -->
                        <div>
                            <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1.5">{{ __('Background Type') }}</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs">
                                <button
                                    type="button"
                                    @click="canvasBgType = 'color'"
                                    :class="canvasBgType === 'color' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Solid Color
                                </button>
                                <button
                                    type="button"
                                    @click="canvasBgType = 'gradient'"
                                    :class="canvasBgType === 'gradient' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Gradient
                                </button>
                                <button
                                    type="button"
                                    @click="canvasBgType = 'image'"
                                    :class="canvasBgType === 'image' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Image / GIF
                                </button>
                                <button
                                    type="button"
                                    @click="canvasBgType = 'video'"
                                    :class="canvasBgType === 'video' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Short Video
                                </button>
                            </div>
                            <input type="hidden" name="canvas[bg_type]" :value="canvasBgType">
                        </div>

                        <!-- Color Inputs -->
                        <div x-show="canvasBgType === 'color'" class="flex items-center gap-3">
                            <input
                                type="color"
                                x-model="canvasBgColor"
                                name="canvas[bg_color]"
                                class="w-10 h-10 p-0 rounded-xl border border-[var(--line)] cursor-pointer shrink-0 bg-transparent"
                            >
                            <input
                                type="text"
                                x-model="canvasBgColor"
                                class="haven-input flex-1 text-xs font-mono"
                            >
                        </div>

                        <!-- Gradient Inputs -->
                        <div x-show="canvasBgType === 'gradient'" class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">From</label>
                                <input type="color" x-model="canvasGradientFrom" name="canvas[gradient_from]" class="w-full h-9 rounded-xl border border-[var(--line)] bg-transparent">
                            </div>
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">To</label>
                                <input type="color" x-model="canvasGradientTo" name="canvas[gradient_to]" class="w-full h-9 rounded-xl border border-[var(--line)] bg-transparent">
                            </div>
                        </div>

                        <!-- Image / Video URL Input -->
                        <div x-show="canvasBgType === 'image' || canvasBgType === 'video'" class="space-y-3">
                            <div>
                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">Select Media Asset or Enter URL</label>
                                <input
                                    type="text"
                                    name="canvas[media_url]"
                                    x-model="canvasMediaUrl"
                                    placeholder="https://... or choose from media library"
                                    class="haven-input w-full text-xs font-mono"
                                >
                            </div>

                            <div x-show="canvasBgType === 'video'" class="haven-card-muted p-3.5 space-y-2">
                                <div class="text-[11px] font-semibold text-[var(--ink)] uppercase inline-flex items-center gap-1.5">
                                    <x-ere.icon name="film" class="text-[var(--accent)]" />
                                    <span>Video Background Timing (Module 5.C)</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <label class="text-xs text-[var(--ink)]">Duration (seconds):</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="60"
                                        name="canvas[video_duration_seconds]"
                                        x-model="videoDuration"
                                        class="haven-input w-20 text-xs font-semibold"
                                    >
                                </div>
                                <p class="text-[10px] text-[var(--muted)]">
                                    Configured duration limits background playback to the specified seconds before smoothly transitioning to fallback. Autoplay is muted by default.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Individual Card Customization (Module 4.B) -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--ink)] flex items-center gap-2">
                                <x-ere.icon name="layout-grid" class="text-[var(--accent)]" />
                                <span>{{ __('3. Individual Card Customization') }}</span>
                            </h3>
                            <span class="haven-pill-neutral text-[10px] font-mono">Independent</span>
                        </div>

                        <!-- Property Card Style -->
                        <div class="haven-card-muted space-y-3 p-4">
                            <div class="text-xs font-semibold text-[var(--ink)] inline-flex items-center gap-1.5">
                                <x-ere.icon name="home" class="text-[var(--accent)]" />
                                <span>{{ __('Property Listing Card') }}</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="block text-[10px] text-[var(--muted)] uppercase">Card Background</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="cardPropBg" name="cards[property][bg_color]" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                        <input type="text" x-model="cardPropBg" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] text-[var(--muted)] uppercase">Title Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="cardPropTitle" name="cards[property][title_color]" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                        <input type="text" x-model="cardPropTitle" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] text-[var(--muted)] uppercase">Price Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="cardPropPrice" name="cards[property][price_color]" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                        <input type="text" x-model="cardPropPrice" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label class="block text-[10px] text-[var(--muted)] uppercase">Border Radius</label>
                                    <select name="cards[property][border_radius]" x-model="cardPropRadius" class="haven-select w-full max-w-full min-w-0 truncate text-[11px] mt-1">
                                        <option value="8px">8px (Standard)</option>
                                        <option value="16px">16px (Editorial)</option>
                                        <option value="24px">24px (Gallery Soft)</option>
                                        <option value="0px">0px (Sharp)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Button Appearance (Module 4.C) -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--ink)] flex items-center gap-2">
                                <x-ere.icon name="mouse-pointer-click" class="text-[var(--accent)]" />
                                <span>{{ __('4. Button Appearance & Variants') }}</span>
                            </h3>
                            <span class="haven-pill-neutral text-[10px] font-mono">Pill CTA</span>
                        </div>

                        <div class="haven-card-muted space-y-3 p-4">
                            <div class="text-xs font-semibold text-[var(--ink)]">{{ __('Primary Action Button') }}</div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="block text-[10px] text-[var(--muted)] uppercase">Background Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="btnPrimaryBg" name="buttons[primary][bg_color]" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                        <input type="text" x-model="btnPrimaryBg" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] text-[var(--muted)] uppercase">Text Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="btnPrimaryText" name="buttons[primary][text_color]" class="w-8 h-8 rounded-lg border border-[var(--line)] shrink-0 bg-transparent">
                                        <input type="text" x-model="btnPrimaryText" class="haven-input flex-1 text-[11px] font-mono min-w-0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submission Controls -->
                    <div class="p-5 bg-[var(--surface-2)] space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Theme Version Name') }}</label>
                            <input
                                type="text"
                                name="theme_name"
                                value="Custom Marketplace Theme v{{ $theme->version + 1 }}"
                                class="haven-input w-full text-xs"
                                required
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Change Summary (for 4-Eyes Approval)') }}</label>
                            <textarea
                                name="change_summary"
                                rows="2"
                                placeholder="Describe the visual changes made..."
                                class="haven-textarea w-full text-xs"
                            ></textarea>
                        </div>

                        <div class="flex flex-col gap-2 pt-2">
                            <button
                                type="submit"
                                name="action_type"
                                value="publish_now"
                                class="w-full py-2.5 px-4 rounded-full bg-[var(--accent)] hover:bg-[var(--ink)] text-white hover:text-[var(--surface)] text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5"
                            >
                                <x-ere.icon name="zap" />
                                <span>{{ __('Apply & Publish Live Now (Instant)') }}</span>
                            </button>

                            <button
                                type="submit"
                                name="action_type"
                                value="submit_publish"
                                class="w-full py-2.5 px-4 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white border border-[var(--accent)]/25 text-xs font-semibold transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <x-ere.icon name="clipboard-list" />
                                <span>{{ __('Submit Theme for 4-Eyes Approval') }}</span>
                            </button>

                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="submit"
                                    name="action_type"
                                    value="save_draft"
                                    class="btn btn-primary haven-btn-press text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <x-ere.icon name="save" />
                                    <span>{{ __('Save Draft Version') }}</span>
                                </button>
                                <button
                                    type="submit"
                                    name="action_type"
                                    value="reset_default"
                                    onclick="return confirm('Reset all visual tokens to canonical ERE defaults?')"
                                    class="py-2.5 px-3 rounded-full bg-[var(--surface)] hover:bg-rose-50 dark:hover:bg-rose-950/30 text-rose-700 dark:text-rose-300 border border-[var(--line)] text-xs font-semibold transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <x-ere.icon name="rotate-ccw" />
                                    <span>{{ __('Reset to Defaults') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Live Responsive Simulator Preview (Col 7) -->
        <div class="lg:col-span-7 space-y-4 sticky top-24">
            <!-- Simulator Device Switcher -->
            <div class="haven-card flex flex-wrap items-center justify-between gap-3 p-3.5 haven-reveal">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-[var(--ink)]">
                    <x-ere.icon name="eye" class="text-[var(--accent)]" />
                    <span>{{ __('Live Visual Simulator') }}</span>
                    <span class="haven-pill-neutral text-[10px] font-mono inline-flex items-center gap-1">
                        <span x-show="canvasTarget === 'whole_app'" class="inline-flex items-center gap-1"><x-ere.icon name="globe" /><span>Scope: Whole Web App</span></span>
                        <span x-show="canvasTarget === 'homepage_only'" x-cloak class="inline-flex items-center gap-1"><x-ere.icon name="home" /><span>Scope: Homepage Only</span></span>
                        <span x-show="canvasTarget === 'body'" x-cloak class="inline-flex items-center gap-1"><x-ere.icon name="file-text" /><span>Scope: Body</span></span>
                        <span x-show="canvasTarget !== 'whole_app' && canvasTarget !== 'homepage_only' && canvasTarget !== 'body'" x-cloak class="inline-flex items-center gap-1"><x-ere.icon name="package" /><span>Scope: Main Wrapper</span></span>
                    </span>
                </div>

                <div class="inline-flex flex-wrap rounded-full bg-[var(--surface-2)] border border-[var(--line)] p-1 text-xs font-semibold">
                    <button
                        type="button"
                        @click="previewDevice = 'desktop'"
                        :class="previewDevice === 'desktop' ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                        class="px-3 py-1 rounded-full transition inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <x-ere.icon name="monitor" />
                        <span>Desktop (1440)</span>
                    </button>
                    <button
                        type="button"
                        @click="previewDevice = 'tablet'"
                        :class="previewDevice === 'tablet' ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                        class="px-3 py-1 rounded-full transition inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <x-ere.icon name="smartphone" />
                        <span>Tablet (768)</span>
                    </button>
                    <button
                        type="button"
                        @click="previewDevice = 'mobile'"
                        :class="previewDevice === 'mobile' ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                        class="px-3 py-1 rounded-full transition inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <x-ere.icon name="smartphone" />
                        <span>Mobile (390)</span>
                    </button>
                </div>
            </div>

            <!-- Simulator Viewport Frame -->
            <div class="haven-card-muted p-4 rounded-3xl flex justify-center overflow-x-auto min-h-[540px]">
                <div
                    class="transition-all duration-300 rounded-3xl overflow-hidden shadow-xl border border-[#e7e7ea] flex flex-col"
                    :class="{
                        'w-full max-w-[720px]': previewDevice === 'desktop',
                        'w-full max-w-[520px]': previewDevice === 'tablet',
                        'w-full max-w-[340px]': previewDevice === 'mobile'
                    }"
                    :style="`background: ${canvasBgType === 'gradient' ? `linear-gradient(to bottom, ${canvasGradientFrom}, ${canvasGradientTo})` : canvasBgColor}`"
                >
                    <!-- Browser Tab Title Preview -->
                    <div class="bg-[#f5f5f7] border-b border-[#e7e7ea] px-3.5 py-2 flex items-center gap-2 text-[10px] text-[#6e6e73]">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] font-medium max-w-full truncate">
                            <template x-if="brandLogoType === 'image' && brandLogoPreviewUrl">
                                <img :src="brandLogoPreviewUrl" alt="" class="w-3.5 h-3.5 rounded object-contain shrink-0">
                            </template>
                            <template x-if="!(brandLogoType === 'image' && brandLogoPreviewUrl)">
                                <span
                                    class="w-3.5 h-3.5 rounded text-[8px] font-bold flex items-center justify-center shrink-0"
                                    :style="`background-color: ${brandLogoBg}; color: ${brandLogoText};`"
                                    x-text="brandMonogram || 'E'"
                                ></span>
                            </template>
                            <span class="truncate" x-text="(brandSiteTitle || 'EthioProperty') + ' — ' + (brandTagline || 'National Real Estate Marketplace & Stays')"></span>
                        </div>
                    </div>

                    <!-- Simulated Mock Navigation Bar -->
                    <div class="bg-white border-b border-[#e7e7ea] p-3.5 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2 font-semibold text-[#1d1d1f]">
                            <template x-if="brandLogoType === 'image' && brandLogoPreviewUrl">
                                <img :src="brandLogoPreviewUrl" :alt="brandSiteTitle" class="h-7 max-w-[110px] w-auto object-contain rounded-lg shrink-0">
                            </template>
                            <template x-if="!(brandLogoType === 'image' && brandLogoPreviewUrl)">
                                <span
                                    class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-bold shrink-0"
                                    :style="`background-color: ${brandLogoBg}; color: ${brandLogoText};`"
                                    x-text="brandMonogram || 'E'"
                                ></span>
                            </template>
                            <span x-text="brandWordmark || 'ere'"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-[#6e6e73]" x-text="brandSiteTitle || 'EthioProperty'"></span>
                            <div class="w-2 h-2 rounded-full bg-[#315c50]"></div>
                        </div>
                    </div>

                    <!-- Simulated Dynamic Content Canvas -->
                    <div class="p-6 space-y-6 flex-1">
                        <!-- Headline Preview -->
                        <div class="space-y-1 text-center">
                            <h2
                                class="text-xl font-semibold tracking-tight"
                                :style="`color: ${typoHeadingColor}`"
                            >
                                Find Your Prime Property in Ethiopia
                            </h2>
                            <p
                                class="text-xs max-w-sm mx-auto"
                                :style="`color: ${typoBodyColor}`"
                            >
                                The National Ethiopian Real Estate Marketplace and Property Management Platform.
                            </p>
                        </div>

                        <!-- Live Card Preview -->
                        <div class="space-y-2">
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-[#6e6e73]">
                                {{ __('Component Preview: Property Listing Card') }}
                            </div>

                            <div
                                class="border transition-all p-4 space-y-3"
                                :style="`background-color: ${cardPropBg}; border-color: ${cardPropBorder}; border-radius: ${cardPropRadius};`"
                            >
                                <div class="w-full h-32 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] relative overflow-hidden flex items-center justify-center">
                                    <span class="text-xs text-[#6e6e73]">Featured Property Imagery</span>
                                    <span
                                        class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold"
                                        :style="`background-color: ${btnPrimaryBg}; color: ${btnPrimaryText};`"
                                    >
                                        FOR SALE
                                    </span>
                                </div>

                                <div class="space-y-1">
                                    <div
                                        class="text-sm font-semibold truncate"
                                        :style="`color: ${cardPropTitle};`"
                                    >
                                        Luxury Bole Atlas Residence Villa
                                    </div>
                                    <div
                                        class="text-xs"
                                        :style="`color: ${cardPropText};`"
                                    >
                                        Bole Sub-City, Addis Ababa • 4 Beds • 300 m²
                                    </div>
                                    <div
                                        class="text-base font-semibold pt-1 font-mono"
                                        :style="`color: ${cardPropPrice};`"
                                    >
                                        45,000,000 ETB
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Live Button Preview -->
                        <div class="space-y-2">
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-[#6e6e73]">
                                {{ __('Component Preview: Primary Pill CTA') }}
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    class="px-5 py-2.5 font-semibold text-xs transition"
                                    :style="`background-color: ${btnPrimaryBg}; color: ${btnPrimaryText}; border-radius: ${btnPrimaryRadius};`"
                                >
                                    Browse All Properties
                                </button>
                                <button
                                    type="button"
                                    class="px-5 py-2.5 font-semibold text-xs bg-[#1d1d1f] text-white rounded-full"
                                >
                                    Contact Agent
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Simulated Footer Bar -->
                    <div class="bg-[#1d1d1f] text-white/70 p-3.5 text-[10px] flex items-center justify-between border-t border-white/10">
                        <span>&copy; {{ date('Y') }} <span x-text="brandSiteTitle || 'EthioProperty'"></span></span>
                        <span>ETB Currency Verified</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
