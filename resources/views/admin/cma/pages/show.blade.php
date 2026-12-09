<x-ere.dashboard-shell
    :title="__('Page Editor: ') . $page->localizedName()"
    :subtitle="__('Configure page sections, reorder layout hierarchy, and adjust section content.')"
    activeNav="admin_cma"
>
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.cma.pages.index') }}"
                class="btn haven-btn-press text-xs inline-flex items-center gap-1.5 whitespace-nowrap"
            >
                <x-ere.icon name="arrow-left" />
                <span>{{ __('Back to Pages') }}</span>
            </a>
            @if($page->slug === 'home')
                <a
                    href="{{ url('/') }}"
                    target="_blank"
                    class="btn btn-primary haven-btn-press text-xs inline-flex items-center gap-1.5 whitespace-nowrap"
                >
                    <x-ere.icon name="eye" />
                    <span>{{ __('Preview Live Page') }}</span>
                    <x-ere.icon name="external-link" />
                </a>
            @endif
        </div>
    </x-slot>

    @if(session('status'))
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Main Section Manager (Col 8) -->
        <div
            class="lg:col-span-8 space-y-6"
            x-data='{
                sectionUuids: @json($page->sections->sortBy("order_index")->pluck("uuid")->values()),
                reordering: false,
                reorderMessage: "",
                async moveSection(uuid, direction) {
                    const idx = this.sectionUuids.indexOf(uuid);
                    if (idx === -1) return;
                    const swapIdx = direction === "up" ? idx - 1 : idx + 1;
                    if (swapIdx < 0 || swapIdx >= this.sectionUuids.length) return;
                    const next = [...this.sectionUuids];
                    [next[idx], next[swapIdx]] = [next[swapIdx], next[idx]];
                    this.reordering = true;
                    try {
                        const res = await fetch("{{ route('admin.cma.sections.reorder') }}", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                                "Accept": "application/json",
                                "X-CSRF-TOKEN": document.querySelector("meta[name=csrf-token]")?.content || "{{ csrf_token() }}"
                            },
                            body: JSON.stringify({ order: next })
                        });
                        if (res.ok) {
                            this.sectionUuids = next;
                            window.location.reload();
                        }
                    } finally {
                        this.reordering = false;
                    }
                }
            }'
        >
            <div class="haven-card p-5 sm:p-6 haven-reveal">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-3.5 mb-4">
                    <div>
                        <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">{{ __('Configured Page Sections') }}</h3>
                        <p class="text-xs text-[var(--muted)]">{{ __('Enable, disable, reorder live priority, or customize headings, imagery, and behavior for each section.') }}</p>
                    </div>
                    <span class="haven-pill-neutral text-xs font-mono">
                        {{ $page->sections->count() }} sections
                    </span>
                </div>

                <div class="space-y-3 haven-stagger">
                    @foreach($page->sections as $index => $section)
                        <div
                            class="p-4 rounded-2xl border transition {{ $section->is_enabled ? 'border-[var(--line)] bg-[var(--surface)]' : 'border-[var(--line)]/70 bg-[var(--surface-2)] opacity-80' }}"
                            x-data="{ openSettings: false }"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-7 h-7 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)] flex items-center justify-center text-xs font-mono font-semibold shrink-0">
                                        {{ $section->order_index }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-xs font-semibold text-[var(--ink)]">{{ $section->name }}</h4>
                                            <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--muted)]">
                                                {{ $section->section_key }}
                                            </span>
                                            @if($section->media)
                                                <span class="haven-pill-neutral text-[10px] inline-flex items-center gap-1">
                                                    <x-ere.icon name="film" />
                                                    <span>{{ ucfirst($section->media->media_type) }} Media</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    @if(! $loop->first)
                                        <button
                                            type="button"
                                            @click="moveSection('{{ $section->uuid }}', 'up')"
                                            :disabled="reordering"
                                            title="{{ __('Move section up') }}"
                                            class="px-2 py-1 rounded-full text-[11px] font-bold bg-[var(--surface-2)] hover:bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)] cursor-pointer disabled:opacity-40"
                                        >↑</button>
                                    @endif
                                    @if(! $loop->last)
                                        <button
                                            type="button"
                                            @click="moveSection('{{ $section->uuid }}', 'down')"
                                            :disabled="reordering"
                                            title="{{ __('Move section down') }}"
                                            class="px-2 py-1 rounded-full text-[11px] font-bold bg-[var(--surface-2)] hover:bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)] cursor-pointer disabled:opacity-40"
                                        >↓</button>
                                    @endif

                                    <!-- Toggle Enable/Disable Form -->
                                    <form method="POST" action="{{ route('admin.cma.sections.toggle', $section->uuid) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="px-3 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer {{ $section->is_enabled ? 'bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/25 hover:bg-[var(--accent)] hover:text-white' : 'bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)] hover:bg-[var(--surface)] hover:text-[var(--ink)]' }}"
                                        >
                                            {{ $section->is_enabled ? '● Active' : '○ Disabled' }}
                                        </button>
                                    </form>

                                    <!-- Edit Content Settings Toggle Button -->
                                    <button
                                        type="button"
                                        @click="openSettings = !openSettings"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[var(--surface-2)] hover:bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)] inline-flex items-center gap-1 transition cursor-pointer"
                                    >
                                        <span x-show="openSettings" x-cloak class="inline-flex items-center gap-1">
                                            <x-ere.icon name="x" />
                                            <span>Close</span>
                                        </span>
                                        <span x-show="!openSettings" class="inline-flex items-center gap-1">
                                            <x-ere.icon name="settings" />
                                            <span>Configure</span>
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <!-- Expandable Section Settings Form -->
                            <div x-show="openSettings" x-cloak class="haven-fade mt-4 pt-4 border-t border-[var(--line)]">
                                <form method="POST" action="{{ route('admin.cma.sections.update', $section->uuid) }}" class="space-y-4">
                                    @csrf
                                    @method('PUT')

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase text-[var(--muted)] mb-1.5">
                                                {{ __('Section Title / Name') }}
                                            </label>
                                            <input
                                                type="text"
                                                name="name"
                                                value="{{ old('name', $section->name) }}"
                                                class="haven-input w-full text-xs"
                                                required
                                            >
                                        </div>

                                        <div class="min-w-0">
                                            <label class="block text-[11px] font-semibold uppercase text-[var(--muted)] mb-1.5">
                                                {{ __('Assigned Background Media Asset') }}
                                            </label>
                                            <select
                                                name="media_id"
                                                class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                                            >
                                                <option value="">{{ __('None / Use Default or Custom URL') }}</option>
                                                @foreach($availableMedia as $media)
                                                    <option value="{{ $media->id }}" {{ $section->media_id == $media->id ? 'selected' : '' }}>
                                                        [{{ strtoupper($media->media_type) }}] {{ $media->original_name }} ({{ round($media->size_bytes / 1024) }} KB)
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Section Specific JSON Fields -->
                                    @if($section->section_key === 'hero')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Hero Content & Backdrop Settings') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Headline (English)') }}</label>
                                                    <input type="text" name="settings[headline_en]" value="{{ $section->getSetting('headline_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Headline (Amharic)') }}</label>
                                                    <input type="text" name="settings[headline_am]" value="{{ $section->getSetting('headline_am') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Headline (Afaan Oromo)') }}</label>
                                                    <input type="text" name="settings[headline_om]" value="{{ $section->getSetting('headline_om') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Hero Image Fallback URL') }}</label>
                                                    <input type="text" name="settings[hero_image_url]" value="{{ $section->getSetting('hero_image_url') }}" placeholder="https://..." class="haven-input w-full text-xs font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Overlay Scrim Opacity (0.0 – 0.9)') }}</label>
                                                    <input type="number" step="0.05" min="0" max="0.9" name="settings[overlay_opacity]" value="{{ $section->getSetting('overlay_opacity', 0.62) }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div class="flex items-end pb-2">
                                                    <input type="hidden" name="settings[show_trust_pills]" value="0">
                                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-[var(--ink)] cursor-pointer">
                                                        <input type="checkbox" name="settings[show_trust_pills]" value="1" @checked($section->getSetting('show_trust_pills', true)) class="rounded accent-[var(--accent)]">
                                                        <span>{{ __('Show ETB / PostGIS / EC Trust Pills Below Search') }}</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Subtitle Description (English)') }}</label>
                                                <textarea name="settings[subtitle_en]" rows="2" class="haven-textarea w-full text-xs">{{ $section->getSetting('subtitle_en') }}</textarea>
                                            </div>
                                        </div>
                                    @elseif($section->section_key === 'search_capsule')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Search Capsule Tabs & CTA') }}</div>
                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                                @foreach([
                                                    'show_buy_tab' => 'Buy Tab',
                                                    'show_rent_tab' => 'Rent Tab',
                                                    'show_stay_tab' => 'Short Stays Tab',
                                                    'show_lease_tab' => 'Commercial Lease',
                                                ] as $tabField => $tabName)
                                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                                        <input type="hidden" name="settings[{{ $tabField }}]" value="0">
                                                        <input type="checkbox" name="settings[{{ $tabField }}]" value="1" @checked($section->getSetting($tabField, true)) class="rounded accent-[var(--accent)]">
                                                        <span>{{ __($tabName) }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Search Button Label (English)') }}</label>
                                                <input type="text" name="settings[search_btn_label_en]" value="{{ $section->getSetting('search_btn_label_en', 'Search Properties') }}" class="haven-input w-full text-xs">
                                            </div>
                                        </div>
                                    @elseif($section->section_key === 'categories')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Property Requirements Grid Settings') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Eyebrow Kicker') }}</label>
                                                    <input type="text" name="settings[eyebrow_en]" value="{{ $section->getSetting('eyebrow_en', 'Property Types') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input type="text" name="settings[title_en]" value="{{ $section->getSetting('title_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (Amharic)') }}</label>
                                                    <input type="text" name="settings[title_am]" value="{{ $section->getSetting('title_am') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Displayed Type Cards (1–6)') }}</label>
                                                    <input type="number" min="2" max="6" name="settings[columns]" value="{{ $section->getSetting('columns', 6) }}" class="haven-input w-full text-xs">
                                                </div>
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                                <input type="hidden" name="settings[show_service_cards]" value="0">
                                                <input type="checkbox" name="settings[show_service_cards]" value="1" @checked($section->getSetting('show_service_cards', true)) class="rounded accent-[var(--accent)]">
                                                <span>{{ __('Show 3 Specialized Marketplace Offering Cards') }}</span>
                                            </label>
                                        </div>
                                    @elseif($section->section_key === 'about_split')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Welcome Showcase & Overlapping Collage') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Eyebrow Label') }}</label>
                                                    <input type="text" name="settings[eyebrow_en]" value="{{ $section->getSetting('eyebrow_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input type="text" name="settings[title_en]" value="{{ $section->getSetting('title_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Top Collage Image URL') }}</label>
                                                    <input type="text" name="settings[image_1_url]" value="{{ $section->getSetting('image_1_url') }}" class="haven-input w-full text-xs font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Primary Collage Image URL') }}</label>
                                                    <input type="text" name="settings[image_2_url]" value="{{ $section->getSetting('image_2_url') }}" class="haven-input w-full text-xs font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Badge Rating Text') }}</label>
                                                    <input type="text" name="settings[badge_rating]" value="{{ $section->getSetting('badge_rating', '4.9') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Badge Caption') }}</label>
                                                    <input type="text" name="settings[badge_label_en]" value="{{ $section->getSetting('badge_label_en', 'Trusted Client Verification') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Primary CTA Label & URL') }}</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <input type="text" name="settings[cta_label_en]" value="{{ $section->getSetting('cta_label_en', 'Explore Properties') }}" class="haven-input text-xs">
                                                        <input type="text" name="settings[cta_url]" value="{{ $section->getSetting('cta_url', '/search') }}" class="haven-input text-xs font-mono">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Secondary Action & URL') }}</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <input type="text" name="settings[secondary_label_en]" value="{{ $section->getSetting('secondary_label_en', 'Virtual Tours') }}" class="haven-input text-xs">
                                                        <input type="text" name="settings[secondary_url]" value="{{ $section->getSetting('secondary_url', '/stays') }}" class="haven-input text-xs font-mono">
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Description Text (English)') }}</label>
                                                <textarea name="settings[subtitle_en]" rows="2" class="haven-textarea w-full text-xs">{{ $section->getSetting('subtitle_en') }}</textarea>
                                            </div>
                                        </div>
                                    @elseif($section->section_key === 'featured_listings')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Featured Carousel Settings') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Eyebrow Kicker') }}</label>
                                                    <input type="text" name="settings[eyebrow_en]" value="{{ $section->getSetting('eyebrow_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input type="text" name="settings[title_en]" value="{{ $section->getSetting('title_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Subtitle') }}</label>
                                                    <input type="text" name="settings[subtitle_en]" value="{{ $section->getSetting('subtitle_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Max Listings in Carousel') }}</label>
                                                    <input type="number" min="4" max="12" name="settings[max_items]" value="{{ $section->getSetting('max_items', 8) }}" class="haven-input w-full text-xs">
                                                </div>
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                                <input type="hidden" name="settings[show_category_tabs]" value="0">
                                                <input type="checkbox" name="settings[show_category_tabs]" value="1" @checked($section->getSetting('show_category_tabs', true)) class="rounded accent-[var(--accent)]">
                                                <span>{{ __('Show Interactive Property Filter Pills Above Carousel') }}</span>
                                            </label>
                                        </div>
                                    @elseif($section->section_key === 'latest_listings')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Workflow Split & Spatial Map Settings') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Eyebrow Kicker') }}</label>
                                                    <input type="text" name="settings[eyebrow_en]" value="{{ $section->getSetting('eyebrow_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input type="text" name="settings[title_en]" value="{{ $section->getSetting('title_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Map Callout Badge Title') }}</label>
                                                    <input type="text" name="settings[map_badge_title]" value="{{ $section->getSetting('map_badge_title', 'PostGIS Verified Location') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Max Stacked Rows (1–6)') }}</label>
                                                    <input type="number" min="1" max="6" name="settings[max_items]" value="{{ $section->getSetting('max_items', 4) }}" class="haven-input w-full text-xs">
                                                </div>
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                                <input type="hidden" name="settings[show_map]" value="0">
                                                <input type="checkbox" name="settings[show_map]" value="1" @checked($section->getSetting('show_map', true)) class="rounded accent-[var(--accent)]">
                                                <span>{{ __('Show Interactive Pin Map Visualization Beside Listings') }}</span>
                                            </label>
                                        </div>
                                    @elseif($section->section_key === 'marquee_banner')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Orange Animated Ticker Marquee') }}</div>
                                            <div>
                                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Marquee Phrases (Separate with |)') }}</label>
                                                <input type="text" name="settings[phrases_csv]" value="{{ $section->getSetting('phrases_csv') }}" class="haven-input w-full text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Cycle Duration in Seconds (12 – 80)') }}</label>
                                                <input type="number" min="12" max="80" name="settings[speed_seconds]" value="{{ $section->getSetting('speed_seconds', 32) }}" class="haven-input w-36 text-xs">
                                            </div>
                                        </div>
                                    @elseif(in_array($section->section_key, ['cities_showcase', 'testimonials', 'agents_directory', 'commercial_stays', 'companies_directory'], true))
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Section Display & Copy Overrides') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                @if($section->section_key !== 'companies_directory')
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Eyebrow Kicker') }}</label>
                                                    <input type="text" name="settings[eyebrow_en]" value="{{ $section->getSetting('eyebrow_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                @endif
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input type="text" name="settings[title_en]" value="{{ $section->getSetting('title_en') }}" class="haven-input w-full text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (Amharic)') }}</label>
                                                    <input type="text" name="settings[title_am]" value="{{ $section->getSetting('title_am') }}" class="haven-input w-full text-xs">
                                                </div>
                                                @if($section->section_key === 'testimonials')
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Default Side House Photo URL') }}</label>
                                                    <input type="text" name="settings[side_image_url]" value="{{ $section->getSetting('side_image_url') }}" class="haven-input w-full text-xs font-mono">
                                                </div>
                                                @else
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Max Displayed Items') }}</label>
                                                    <input type="number" min="2" max="8" name="settings[max_items]" value="{{ $section->getSetting('max_items', 5) }}" class="haven-input w-full text-xs">
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                    @elseif($section->section_key === 'cta_footer')
                                        <div class="haven-card-muted space-y-3 p-4">
                                            <div class="text-[11px] font-semibold text-[var(--ink)] uppercase">{{ __('Navy Footer Glasshouse CTA & Newsletter') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input
                                                        type="text"
                                                        name="settings[heading_en]"
                                                        value="{{ $section->getSetting('heading_en') }}"
                                                        class="haven-input w-full text-xs"
                                                    >
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Button Label') }}</label>
                                                    <input
                                                        type="text"
                                                        name="settings[cta_label_en]"
                                                        value="{{ $section->getSetting('cta_label_en') }}"
                                                        class="haven-input w-full text-xs"
                                                    >
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[var(--muted)] uppercase mb-1">{{ __('Button Destination URL') }}</label>
                                                <input
                                                    type="text"
                                                    name="settings[cta_url]"
                                                    value="{{ $section->getSetting('cta_url', '/search') }}"
                                                    class="haven-input w-full text-xs font-mono"
                                                >
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                                <input type="hidden" name="settings[show_newsletter]" value="0">
                                                <input type="checkbox" name="settings[show_newsletter]" value="1" @checked($section->getSetting('show_newsletter', true)) class="rounded accent-[var(--accent)]">
                                                <span>{{ __('Display Footer Property Alert Newsletter Form') }}</span>
                                            </label>
                                        </div>
                                    @endif

                                    <div class="flex items-center justify-end gap-2 pt-2">
                                        <button
                                            type="submit"
                                            class="btn btn-primary haven-btn-press text-xs inline-flex items-center gap-1.5 cursor-pointer"
                                        >
                                            <x-ere.icon name="save" />
                                            <span>{{ __('Save Section Settings') }}</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- SEO Metadata Form (Col 4) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="haven-card p-6 haven-reveal">
                <h3 class="font-display text-sm font-normal uppercase tracking-wider text-[var(--ink)] border-b border-[var(--line)] pb-3 mb-4">
                    {{ __('SEO & Page Metadata') }}
                </h3>

                <form method="POST" action="{{ route('admin.cma.pages.update', $page->slug) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Publishing Status') }}</label>
                        <select name="status" class="haven-select w-full max-w-full min-w-0 truncate text-xs">
                            <option value="published" {{ $page->status === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ $page->status === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Meta Title (English)') }}</label>
                        <input
                            type="text"
                            name="title_en"
                            value="{{ old('title_en', $page->title_en) }}"
                            class="haven-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Meta Title (Amharic)') }}</label>
                        <input
                            type="text"
                            name="title_am"
                            value="{{ old('title_am', $page->title_am) }}"
                            class="haven-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Meta Description (English)') }}</label>
                        <textarea
                            name="meta_description_en"
                            rows="3"
                            class="haven-textarea w-full text-xs"
                        >{{ old('meta_description_en', $page->meta_description_en) }}</textarea>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press w-full text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer"
                    >
                        <x-ere.icon name="save" />
                        <span>{{ __('Update Page Meta') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
