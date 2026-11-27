<x-ere.dashboard-shell
    :title="__('Page Editor: ') . $page->localizedName()"
    :subtitle="__('Configure page sections, reorder layout hierarchy, and adjust section content.')"
    activeNav="admin_cma"
>
    <x-slot name="headerActions">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.cma.pages.index') }}"
                class="px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition whitespace-nowrap"
            >
                ← {{ __('Back to Pages') }}
            </a>
            @if($page->slug === 'home')
                <a
                    href="{{ url('/') }}"
                    target="_blank"
                    class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition inline-flex items-center gap-1.5 whitespace-nowrap"
                >
                    <span>👁️</span>
                    <span>{{ __('Preview Live Page') }}</span>
                    <span>↗</span>
                </a>
            @endif
        </div>
    </x-slot>

    @if(session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#1d1d1f] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Main Section Manager (Col 8) -->
        <div class="lg:col-span-8 space-y-6">
            <div class="ere-panel p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3.5 mb-4">
                    <div>
                        <h3 class="text-sm font-semibold tracking-tight text-[#1d1d1f]">{{ __('Configured Page Sections') }}</h3>
                        <p class="text-xs text-[#6e6e73]">{{ __('Enable, disable, reorder, or edit individual section contents.') }}</p>
                    </div>
                    <span class="text-xs font-mono bg-[#f5f5f7] border border-[#e7e7ea] px-3 py-1 rounded-full text-[#6e6e73]">
                        {{ $page->sections->count() }} sections
                    </span>
                </div>

                <div class="space-y-3">
                    @foreach($page->sections as $index => $section)
                        <div
                            class="p-4 rounded-2xl border transition {{ $section->is_enabled ? 'border-[#e7e7ea] bg-white' : 'border-[#e7e7ea]/70 bg-[#f5f5f7] opacity-80' }}"
                            x-data="{ openSettings: false }"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-7 h-7 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] flex items-center justify-center text-xs font-mono font-semibold shrink-0">
                                        {{ $section->order_index }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-xs font-semibold text-[#1d1d1f]">{{ $section->name }}</h4>
                                            <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">
                                                {{ $section->section_key }}
                                            </span>
                                            @if($section->media)
                                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]">
                                                    🎬 {{ ucfirst($section->media->media_type) }} Media
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <!-- Toggle Enable/Disable Form -->
                                    <form method="POST" action="{{ route('admin.cma.sections.toggle', $section->uuid) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="px-3 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer {{ $section->is_enabled ? 'bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 hover:bg-[#315c50] hover:text-white' : 'bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea] hover:bg-[#ece8df]' }}"
                                        >
                                            {{ $section->is_enabled ? '● Active' : '○ Disabled' }}
                                        </button>
                                    </form>

                                    <!-- Edit Content Settings Toggle Button -->
                                    <button
                                        type="button"
                                        @click="openSettings = !openSettings"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] transition cursor-pointer"
                                    >
                                        <span x-text="openSettings ? '✕ Close' : '⚙️ Configure'">⚙️ Configure</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Expandable Section Settings Form -->
                            <div x-show="openSettings" x-cloak class="mt-4 pt-4 border-t border-[#e7e7ea]">
                                <form method="POST" action="{{ route('admin.cma.sections.update', $section->uuid) }}" class="space-y-4">
                                    @csrf
                                    @method('PUT')

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase text-[#6e6e73] mb-1.5">
                                                {{ __('Section Title / Name') }}
                                            </label>
                                            <input
                                                type="text"
                                                name="name"
                                                value="{{ old('name', $section->name) }}"
                                                class="ere-input w-full text-xs"
                                                required
                                            >
                                        </div>

                                        <div class="min-w-0">
                                            <label class="block text-[11px] font-semibold uppercase text-[#6e6e73] mb-1.5">
                                                {{ __('Assigned Background Media Asset') }}
                                            </label>
                                            <select
                                                name="media_id"
                                                class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                                            >
                                                <option value="">{{ __('None / Canvas Background') }}</option>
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
                                        <div class="space-y-3 bg-[#f5f5f7] border border-[#e7e7ea] p-4 rounded-2xl">
                                            <div class="text-[11px] font-semibold text-[#1d1d1f] uppercase">{{ __('Hero Content Settings') }}</div>
                                            <div>
                                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">{{ __('Headline (English)') }}</label>
                                                <input
                                                    type="text"
                                                    name="settings[headline_en]"
                                                    value="{{ $section->getSetting('headline_en') }}"
                                                    class="ere-input w-full text-xs bg-white"
                                                >
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">{{ __('Headline (Amharic)') }}</label>
                                                <input
                                                    type="text"
                                                    name="settings[headline_am]"
                                                    value="{{ $section->getSetting('headline_am') }}"
                                                    class="ere-input w-full text-xs bg-white"
                                                >
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">{{ __('Subtitle Description') }}</label>
                                                <textarea
                                                    name="settings[subtitle_en]"
                                                    rows="2"
                                                    class="ere-input w-full text-xs bg-white"
                                                >{{ $section->getSetting('subtitle_en') }}</textarea>
                                            </div>
                                        </div>
                                    @elseif($section->section_key === 'cta_footer')
                                        <div class="space-y-3 bg-[#f5f5f7] border border-[#e7e7ea] p-4 rounded-2xl">
                                            <div class="text-[11px] font-semibold text-[#1d1d1f] uppercase">{{ __('CTA Banner Settings') }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">{{ __('Heading (English)') }}</label>
                                                    <input
                                                        type="text"
                                                        name="settings[heading_en]"
                                                        value="{{ $section->getSetting('heading_en') }}"
                                                        class="ere-input w-full text-xs bg-white"
                                                    >
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">{{ __('Button Label') }}</label>
                                                    <input
                                                        type="text"
                                                        name="settings[cta_label_en]"
                                                        value="{{ $section->getSetting('cta_label_en') }}"
                                                        class="ere-input w-full text-xs bg-white"
                                                    >
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] text-[#6e6e73] uppercase mb-1">{{ __('Button Destination URL') }}</label>
                                                <input
                                                    type="text"
                                                    name="settings[cta_url]"
                                                    value="{{ $section->getSetting('cta_url', '/listings/create') }}"
                                                    class="ere-input w-full text-xs bg-white font-mono"
                                                >
                                            </div>
                                        </div>
                                    @endif

                                    <div class="flex items-center justify-end gap-2 pt-2">
                                        <button
                                            type="submit"
                                            class="px-4 py-2 rounded-full bg-[#1d1d1f] text-white text-xs font-semibold hover:bg-[#315c50] transition"
                                        >
                                            💾 {{ __('Save Section Settings') }}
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
            <div class="ere-panel p-6">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f] border-b border-[#e7e7ea] pb-3 mb-4">
                    {{ __('SEO & Page Metadata') }}
                </h3>

                <form method="POST" action="{{ route('admin.cma.pages.update', $page->slug) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Publishing Status') }}</label>
                        <select name="status" class="ere-input w-full max-w-full min-w-0 truncate text-xs">
                            <option value="published" {{ $page->status === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ $page->status === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Meta Title (English)') }}</label>
                        <input
                            type="text"
                            name="title_en"
                            value="{{ old('title_en', $page->title_en) }}"
                            class="ere-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Meta Title (Amharic)') }}</label>
                        <input
                            type="text"
                            name="title_am"
                            value="{{ old('title_am', $page->title_am) }}"
                            class="ere-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Meta Description (English)') }}</label>
                        <textarea
                            name="meta_description_en"
                            rows="3"
                            class="ere-input w-full text-xs"
                        >{{ old('meta_description_en', $page->meta_description_en) }}</textarea>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition"
                    >
                        💾 {{ __('Update Page Meta') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
