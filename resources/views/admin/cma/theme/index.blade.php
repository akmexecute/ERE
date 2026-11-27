<x-ere.dashboard-shell
    :title="__('Visual Theme Manager & Design Tokens')"
    :subtitle="__('Configure page canvas backgrounds, independent card appearances, buttons, typography, and live responsive preview.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#e7e7ea] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📊 {{ __('CMA Overview') }}
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📄 {{ __('Pages & Sections') }}
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-[#1d1d1f] text-white transition whitespace-nowrap">
            🎨 {{ __('Visual Theme & Tokens') }}
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🖼️ {{ __('Media Library') }}
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🧭 {{ __('Navigation & Footers') }}
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🚀 {{ __('Publishing & Approvals') }}
        </a>
    </div>

    @if(session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#1d1d1f] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
        x-data="{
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
                }
            }
        }"
    >
        <!-- Editor Controls (Col 5) -->
        <div class="lg:col-span-5 space-y-6">
            <form method="POST" action="{{ route('admin.cma.theme.update') }}" class="space-y-6">
                @csrf

                <!-- Presets Quick Bar -->
                <div class="ere-panel p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f]">{{ __('Approved Style Presets') }}</span>
                        <span class="text-[10px] text-[#6e6e73]">Click to apply to editor</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="applyPreset('canonical')"
                            class="px-3 py-2 rounded-full border border-[#e7e7ea] hover:border-[#315c50] text-[11px] font-semibold text-center transition bg-[#f5f5f7] text-[#1d1d1f]"
                        >
                            🤍 {{ __('Canonical ERE') }}
                        </button>
                        <button
                            type="button"
                            @click="applyPreset('dark_luxury')"
                            class="px-3 py-2 rounded-full border border-[#1d1d1f] text-[11px] font-semibold text-center transition bg-[#1d1d1f] hover:bg-[#315c50] text-white"
                        >
                            🌑 {{ __('Dark Luxury') }}
                        </button>
                        <button
                            type="button"
                            @click="applyPreset('addis_amber')"
                            class="px-3 py-2 rounded-full border border-[#e7e7ea] hover:border-[#315c50] text-[11px] font-semibold text-center transition bg-[#ece8df] text-[#1d1d1f]"
                        >
                            🌿 {{ __('Addis Amber') }}
                        </button>
                    </div>
                </div>

                <!-- Theme Settings Accordion Container -->
                <div class="ere-panel divide-y divide-[#e7e7ea] overflow-hidden">
                    <!-- Section 1: Page Canvas & Background -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f] flex items-center gap-2">
                                <span>🌐</span>
                                <span>{{ __('1. Page Canvas Background') }}</span>
                            </h3>
                            <span class="text-[10px] font-mono px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">DOM Scope</span>
                        </div>

                        <!-- Target Element Selection -->
                        <div class="min-w-0">
                            <label class="block text-[11px] font-semibold text-[#1d1d1f] mb-1.5">
                                {{ __('Background DOM Target (Module 4.A)') }}
                            </label>
                            <select
                                name="canvas[target]"
                                x-model="canvasTarget"
                                class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="whole_app">{{ __('Whole Web Application (All Pages, Dashboards & Workspaces)') }}</option>
                                <option value="main_wrapper">{{ __('Main Content Wrapper (#ere-main-canvas) — Public Content') }}</option>
                                <option value="body">{{ __('Global Body Element (body)') }}</option>
                                <option value="homepage_only">{{ __('Homepage Only (.is-homepage canvas)') }}</option>
                            </select>
                            <p class="text-[10px] text-[#6e6e73] mt-1">
                                {{ __('Select "Whole Web Application" to apply this background canvas across every page, dashboard, and workspace. Select "Main Content Wrapper" or "Homepage Only" for scoped targeting.') }}
                            </p>
                        </div>

                        <!-- Background Mode -->
                        <div>
                            <label class="block text-[11px] font-semibold text-[#1d1d1f] mb-1.5">{{ __('Background Type') }}</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs">
                                <button
                                    type="button"
                                    @click="canvasBgType = 'color'"
                                    :class="canvasBgType === 'color' ? 'bg-[#1d1d1f] text-white' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Solid Color
                                </button>
                                <button
                                    type="button"
                                    @click="canvasBgType = 'gradient'"
                                    :class="canvasBgType === 'gradient' ? 'bg-[#1d1d1f] text-white' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Gradient
                                </button>
                                <button
                                    type="button"
                                    @click="canvasBgType = 'image'"
                                    :class="canvasBgType === 'image' ? 'bg-[#1d1d1f] text-white' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
                                    class="py-1.5 px-2 rounded-full text-center font-medium transition cursor-pointer"
                                >
                                    Image / GIF
                                </button>
                                <button
                                    type="button"
                                    @click="canvasBgType = 'video'"
                                    :class="canvasBgType === 'video' ? 'bg-[#1d1d1f] text-white' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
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
                                class="w-10 h-10 p-0 rounded-xl border border-[#e7e7ea] cursor-pointer shrink-0"
                            >
                            <input
                                type="text"
                                x-model="canvasBgColor"
                                class="ere-input flex-1 text-xs font-mono"
                            >
                        </div>

                        <!-- Gradient Inputs -->
                        <div x-show="canvasBgType === 'gradient'" class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">From</label>
                                <input type="color" x-model="canvasGradientFrom" name="canvas[gradient_from]" class="w-full h-9 rounded-xl border border-[#e7e7ea]">
                            </div>
                            <div>
                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">To</label>
                                <input type="color" x-model="canvasGradientTo" name="canvas[gradient_to]" class="w-full h-9 rounded-xl border border-[#e7e7ea]">
                            </div>
                        </div>

                        <!-- Image / Video URL Input -->
                        <div x-show="canvasBgType === 'image' || canvasBgType === 'video'" class="space-y-3">
                            <div>
                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">Select Media Asset or Enter URL</label>
                                <input
                                    type="text"
                                    name="canvas[media_url]"
                                    x-model="canvasMediaUrl"
                                    placeholder="https://... or choose from media library"
                                    class="ere-input w-full text-xs font-mono"
                                >
                            </div>

                            <div x-show="canvasBgType === 'video'" class="bg-[#ece8df] p-3.5 rounded-2xl border border-[#e7e7ea] space-y-2">
                                <div class="text-[11px] font-semibold text-[#1d1d1f] uppercase">🎬 Video Background Timing (Module 5.C)</div>
                                <div class="flex items-center gap-3">
                                    <label class="text-xs text-[#1d1d1f]">Duration (seconds):</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="60"
                                        name="canvas[video_duration_seconds]"
                                        x-model="videoDuration"
                                        class="ere-input w-20 text-xs bg-white font-semibold"
                                    >
                                </div>
                                <p class="text-[10px] text-[#6e6e73]">
                                    Configured duration limits background playback to the specified seconds before smoothly transitioning to fallback. Autoplay is muted by default.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Individual Card Customization (Module 4.B) -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f] flex items-center gap-2">
                                <span>🃏</span>
                                <span>{{ __('2. Individual Card Customization') }}</span>
                            </h3>
                            <span class="text-[10px] font-mono px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">Independent</span>
                        </div>

                        <!-- Property Card Style -->
                        <div class="space-y-3 bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                            <div class="text-xs font-semibold text-[#1d1d1f]">🏠 {{ __('Property Listing Card') }}</div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="block text-[10px] text-[#6e6e73] uppercase">Card Background</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="cardPropBg" name="cards[property][bg_color]" class="w-8 h-8 rounded-lg border border-[#e7e7ea] shrink-0">
                                        <input type="text" x-model="cardPropBg" class="ere-input flex-1 text-[11px] font-mono bg-white min-w-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] text-[#6e6e73] uppercase">Title Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="cardPropTitle" name="cards[property][title_color]" class="w-8 h-8 rounded-lg border border-[#e7e7ea] shrink-0">
                                        <input type="text" x-model="cardPropTitle" class="ere-input flex-1 text-[11px] font-mono bg-white min-w-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] text-[#6e6e73] uppercase">Price Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="cardPropPrice" name="cards[property][price_color]" class="w-8 h-8 rounded-lg border border-[#e7e7ea] shrink-0">
                                        <input type="text" x-model="cardPropPrice" class="ere-input flex-1 text-[11px] font-mono bg-white min-w-0">
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <label class="block text-[10px] text-[#6e6e73] uppercase">Border Radius</label>
                                    <select name="cards[property][border_radius]" x-model="cardPropRadius" class="ere-input w-full max-w-full min-w-0 truncate text-[11px] mt-1 bg-white">
                                        <option value="8px">8px (Standard)</option>
                                        <option value="16px">16px (Editorial)</option>
                                        <option value="24px">24px (Gallery Soft)</option>
                                        <option value="0px">0px (Sharp)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Button Appearance (Module 4.C) -->
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f] flex items-center gap-2">
                                <span>🔘</span>
                                <span>{{ __('3. Button Appearance & Variants') }}</span>
                            </h3>
                            <span class="text-[10px] font-mono px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">Pill CTA</span>
                        </div>

                        <div class="space-y-3 bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                            <div class="text-xs font-semibold text-[#1d1d1f]">{{ __('Primary Action Button') }}</div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="block text-[10px] text-[#6e6e73] uppercase">Background Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="btnPrimaryBg" name="buttons[primary][bg_color]" class="w-8 h-8 rounded-lg border border-[#e7e7ea] shrink-0">
                                        <input type="text" x-model="btnPrimaryBg" class="ere-input flex-1 text-[11px] font-mono bg-white min-w-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] text-[#6e6e73] uppercase">Text Color</label>
                                    <div class="flex items-center gap-2 mt-1">
                                        <input type="color" x-model="btnPrimaryText" name="buttons[primary][text_color]" class="w-8 h-8 rounded-lg border border-[#e7e7ea] shrink-0">
                                        <input type="text" x-model="btnPrimaryText" class="ere-input flex-1 text-[11px] font-mono bg-white min-w-0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submission Controls -->
                    <div class="p-5 bg-[#f5f5f7] space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Theme Version Name') }}</label>
                            <input
                                type="text"
                                name="theme_name"
                                value="Custom Marketplace Theme v{{ $theme->version + 1 }}"
                                class="ere-input w-full text-xs bg-white"
                                required
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Change Summary (for 4-Eyes Approval)') }}</label>
                            <textarea
                                name="change_summary"
                                rows="2"
                                placeholder="Describe the visual changes made..."
                                class="ere-input w-full text-xs bg-white"
                            ></textarea>
                        </div>

                        <div class="flex flex-col gap-2 pt-2">
                            <button
                                type="submit"
                                name="action_type"
                                value="publish_now"
                                class="w-full py-2.5 px-4 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5"
                            >
                                <span>⚡</span>
                                <span>{{ __('Apply & Publish Live Now (Instant)') }}</span>
                            </button>

                            <button
                                type="submit"
                                name="action_type"
                                value="submit_publish"
                                class="w-full py-2.5 px-4 rounded-full bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white border border-[#315c50]/20 text-xs font-semibold transition cursor-pointer"
                            >
                                📋 {{ __('Submit Theme for 4-Eyes Approval') }}
                            </button>

                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="submit"
                                    name="action_type"
                                    value="save_draft"
                                    class="py-2.5 px-3 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
                                >
                                    💾 {{ __('Save Draft Version') }}
                                </button>
                                <button
                                    type="submit"
                                    name="action_type"
                                    value="reset_default"
                                    onclick="return confirm('Reset all visual tokens to canonical ERE defaults?')"
                                    class="py-2.5 px-3 rounded-full bg-white hover:bg-rose-50 text-rose-700 border border-[#e7e7ea] text-xs font-semibold transition cursor-pointer"
                                >
                                    🔄 {{ __('Reset to Defaults') }}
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
            <div class="ere-panel flex flex-wrap items-center justify-between gap-3 p-3.5">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-[#1d1d1f]">
                    <span>👁️</span>
                    <span>{{ __('Live Visual Simulator') }}</span>
                    <span class="text-[10px] font-mono px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]" x-text="canvasTarget === 'whole_app' ? '🌐 Scope: Whole Web App' : (canvasTarget === 'homepage_only' ? '🏠 Scope: Homepage Only' : (canvasTarget === 'body' ? '📄 Scope: Body' : '📦 Scope: Main Wrapper'))"></span>
                </div>

                <div class="inline-flex flex-wrap rounded-full bg-[#f5f5f7] border border-[#e7e7ea] p-1 text-xs font-semibold">
                    <button
                        type="button"
                        @click="previewDevice = 'desktop'"
                        :class="previewDevice === 'desktop' ? 'bg-white shadow-xs text-[#1d1d1f]' : 'text-[#6e6e73] hover:text-[#1d1d1f]'"
                        class="px-3 py-1 rounded-full transition cursor-pointer"
                    >
                        🖥️ Desktop (1440)
                    </button>
                    <button
                        type="button"
                        @click="previewDevice = 'tablet'"
                        :class="previewDevice === 'tablet' ? 'bg-white shadow-xs text-[#1d1d1f]' : 'text-[#6e6e73] hover:text-[#1d1d1f]'"
                        class="px-3 py-1 rounded-full transition cursor-pointer"
                    >
                        📱 Tablet (768)
                    </button>
                    <button
                        type="button"
                        @click="previewDevice = 'mobile'"
                        :class="previewDevice === 'mobile' ? 'bg-white shadow-xs text-[#1d1d1f]' : 'text-[#6e6e73] hover:text-[#1d1d1f]'"
                        class="px-3 py-1 rounded-full transition cursor-pointer"
                    >
                        📱 Mobile (390)
                    </button>
                </div>
            </div>

            <!-- Simulator Viewport Frame -->
            <div class="bg-[#ece8df] p-4 rounded-3xl border border-[#e7e7ea] flex justify-center overflow-x-auto min-h-[540px]">
                <div
                    class="transition-all duration-300 rounded-3xl overflow-hidden shadow-xl border border-[#e7e7ea] flex flex-col"
                    :class="{
                        'w-full max-w-[720px]': previewDevice === 'desktop',
                        'w-full max-w-[520px]': previewDevice === 'tablet',
                        'w-full max-w-[340px]': previewDevice === 'mobile'
                    }"
                    :style="`background: ${canvasBgType === 'gradient' ? `linear-gradient(to bottom, ${canvasGradientFrom}, ${canvasGradientTo})` : canvasBgColor}`"
                >
                    <!-- Simulated Mock Navigation Bar -->
                    <div class="bg-white border-b border-[#e7e7ea] p-3.5 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2 font-semibold text-[#1d1d1f]">
                            <span class="w-6 h-6 rounded-lg bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center text-[10px]">EP</span>
                            <span>EthioProperty</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-[#6e6e73]">Addis Ababa</span>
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
                        <span>&copy; {{ date('Y') }} EthioProperty</span>
                        <span>ETB Currency Verified</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
