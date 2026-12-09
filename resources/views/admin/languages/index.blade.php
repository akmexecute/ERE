<x-ere.dashboard-shell
    :title="__('Language & Translation Management')"
    :subtitle="__('Add new platform languages (such as Arabic RTL, French, Tigrigna, or Somali), export or bulk-import .xlsx workbooks, and focus-edit phrases side by side.')"
    activeWorkspace="admin"
    activeNav="admin_languages"
    :breadcrumbs="[
        ['label' => __('Admin Operations'), 'url' => url('/admin/dashboard')],
        ['label' => __('Module 00: Localization & Multi-Language')]
    ]"
>
    <x-slot:actions>
        <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap shrink-0">
            <button
                type="button"
                @click="window.dispatchEvent(new CustomEvent('lang-open-add'))"
                class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs cursor-pointer"
            >
                <span>+</span>
                <span>{{ __('Add Language') }}</span>
            </button>

            <a
                href="{{ route('admin.languages.export') }}"
                @click.prevent="window.dispatchEvent(new CustomEvent('lang-export-all'))"
                class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 inline-flex items-center gap-1.5 text-xs"
                title="Download all languages in a single Excel (.xlsx) workbook"
            >
                <span>{{ __('Export All (.xlsx)') }}</span>
            </a>

            <button
                type="button"
                @click="window.dispatchEvent(new CustomEvent('lang-open-import'))"
                class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 inline-flex items-center gap-1.5 text-xs cursor-pointer"
            >
                <span>{{ __('Import Excel') }}</span>
            </button>

            <button
                type="button"
                @click="window.dispatchEvent(new CustomEvent('lang-open-phrase'))"
                class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 inline-flex items-center gap-1.5 text-xs cursor-pointer"
            >
                <span>+ {{ __('Add Phrase') }}</span>
            </button>
        </div>
    </x-slot:actions>

    <div
        x-data="languageWorkspace({
            items: @js(array_values($translations)),
            locales: @js(array_values($locales)),
            presets: @js(array_values($presets)),
            exportBaseUrl: @js(route('admin.languages.export')),
            importPreviewUrl: @js(route('admin.languages.import_preview')),
            importConfirmUrl: @js(route('admin.languages.import_confirm'))
        })"
        @lang-open-add.window="openAddLanguage()"
        @lang-export-all.window="window.location.href = exportUrl('all')"
        @lang-open-import.window="showImportModal = true; importPreviewData = null; importError = null; importFileName = '';"
        @lang-open-phrase.window="showAddPhraseModal = true"
        class="space-y-6 text-[var(--ink)]"
    >

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-[var(--accent)] text-xs font-semibold flex items-center gap-2 haven-fade">
                <x-ere.icon name="check" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-900 dark:text-rose-200 text-xs font-medium space-y-1 haven-fade">
                <p class="font-bold">Validation Error:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Registered Platform Languages Grid -->
        <div class="space-y-3 haven-reveal">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                    Registered Platform Languages ({{ count($stats) }})
                </h2>
                <span class="text-xs text-[var(--muted)]">
                    Click <strong class="text-[var(--ink)]">Focus Edit</strong> on any language card to translate it alongside English, or <strong class="text-[var(--ink)]">Export Pack</strong> for Excel.
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 haven-stagger">
                @foreach($stats as $code => $lang)
                    <div
                        class="haven-card-hover p-5 flex flex-col justify-between gap-4 transition {{ ! ($lang['is_enabled'] ?? true) ? 'opacity-65' : '' }}"
                        :class="focusLocale === @js($code) && editorView === 'focus' ? 'ring-2 ring-[var(--accent)]' : ''"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-xl bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center justify-center text-[11px] font-bold font-mono text-[var(--ink)] shrink-0">{{ $lang['short_code'] ?? strtoupper($code) }}</span>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-semibold font-display text-[var(--ink)] truncate">
                                            {{ $lang['name'] }} ({{ strtoupper($code) }})
                                        </h3>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-xs text-[var(--muted)] truncate">{{ $lang['native'] }} ({{ $lang['short_code'] ?? strtoupper($code) }})</span>
                                            @if(($lang['direction'] ?? 'ltr') === 'rtl')
                                                <span class="haven-pill-neutral px-1.5 py-0.2 rounded text-[10px] font-mono font-bold">RTL</span>
                                            @endif
                                        </div>
                                        @if($code === 'am')
                                            <span class="sr-only">Amharic (አማርኛ)</span>
                                        @endif
                                    </div>
                                </div>

                                @if($lang['is_default'])
                                    <span class="haven-pill text-[10px] shrink-0">
                                        Default
                                    </span>
                                @elseif(! ($lang['is_enabled'] ?? true))
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 shrink-0">
                                        Disabled
                                    </span>
                                @else
                                    <span class="haven-pill-neutral text-[10px] shrink-0">
                                        Active
                                    </span>
                                @endif
                            </div>

                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="text-[var(--muted)]">{{ $lang['translated'] }} / {{ $lang['total'] }} translated</span>
                                    <span class="font-semibold text-[var(--accent)]">{{ $lang['coverage'] }}%</span>
                                </div>
                                <div class="w-full bg-[var(--surface-2)] rounded-full h-1.5 overflow-hidden">
                                    <div
                                        class="h-1.5 rounded-full transition-all duration-500 {{ $lang['coverage'] === 100 ? 'bg-[var(--accent)]' : 'bg-amber-500' }}"
                                        style="width: {{ $lang['coverage'] }}%"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-1.5 text-[11px]">
                            @if(! $lang['is_default'])
                                <button
                                    type="button"
                                    @click="editorView = 'focus'; focusLocale = @js($code); currentPage = 1;"
                                    class="btn btn-primary haven-btn-press px-3 py-1 text-[11px]"
                                >
                                    Focus Edit
                                </button>
                            @else
                                <span class="text-[11px] font-medium text-[var(--muted)]">Source Language</span>
                            @endif

                            <div class="flex items-center gap-1.5 ml-auto">
                                <a
                                    :href="exportUrl(@js($code))"
                                    class="px-2.5 py-1 rounded-full bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] text-[var(--ink)] hover:text-[var(--accent)] font-semibold transition"
                                    title="Export {{ $lang['name'] }} (.xlsx)"
                                >
                                    Export .xlsx
                                </a>

                                @if(! $lang['is_default'])
                                    <form method="POST" action="{{ route('admin.languages.locales.toggle', $code) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="enabled" value="{{ ($lang['is_enabled'] ?? true) ? 0 : 1 }}">
                                        <button
                                            type="submit"
                                            class="btn haven-btn-press px-2.5 py-1 text-[11px]"
                                        >
                                            {{ ($lang['is_enabled'] ?? true) ? 'Pause' : 'Enable' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.languages.locales.destroy', $code) }}" class="inline" onsubmit="return confirm('Remove {{ $lang['name'] }} ({{ $code }}) and its saved translations?');">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            aria-label="Remove language"
                                            class="p-1.5 rounded-full border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-700 dark:text-rose-300 font-semibold transition inline-flex items-center justify-center cursor-pointer"
                                            title="Remove language"
                                        >
                                            <x-ere.icon name="x" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Workspace Controls Toolbar -->
        <div class="haven-card p-4 sm:p-5 space-y-4 haven-reveal">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <!-- Search -->
                    <div class="relative w-full sm:w-80">
                        <input
                            type="text"
                            x-model="searchQuery"
                            @input="currentPage = 1"
                            placeholder="Search key or text..."
                            class="haven-input w-full pl-9 pr-8 py-2 text-xs"
                        >
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)] pointer-events-none inline-flex">
                            <x-ere.icon name="search" />
                        </span>
                        <button
                            x-show="searchQuery"
                            @click="searchQuery = ''; currentPage = 1;"
                            type="button"
                            aria-label="Clear search"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-0.5 cursor-pointer"
                        ><x-ere.icon name="x" /></button>
                    </div>

                    <!-- Category Dropdown -->
                    <select
                        x-model="selectedCategory"
                        @change="currentPage = 1"
                        class="haven-select w-full sm:w-56 px-3 py-2 text-xs bg-[var(--surface-2)]"
                        aria-label="Filter by category"
                    >
                        <option value="all">All Categories ({{ count($translations) }})</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>

                    <!-- Missing Toggle -->
                    <button
                        type="button"
                        @click="showMissingOnly = !showMissingOnly; currentPage = 1;"
                        :class="showMissingOnly ? 'bg-amber-500 text-white font-semibold border-amber-500' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)] border-[var(--line)] font-medium'"
                        class="px-3.5 py-2 rounded-full text-xs transition border cursor-pointer"
                    >
                        <span x-text="editorView === 'focus' ? 'Missing in ' + activeFocusMeta().name : 'Missing Any Translation'"></span>
                    </button>
                </div>

                <!-- View Mode + Target Language Picker -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="inline-flex rounded-full bg-[var(--surface-2)] p-1 border border-[var(--line)] text-xs font-semibold">
                        <button
                            type="button"
                            @click="editorView = 'focus'"
                            :class="editorView === 'focus' ? 'bg-[var(--ink)] text-[var(--surface)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                            class="px-3 py-1 rounded-full transition cursor-pointer"
                        >
                            Side-by-Side
                        </button>
                        <button
                            type="button"
                            @click="editorView = 'matrix'"
                            :class="editorView === 'matrix' ? 'bg-[var(--ink)] text-[var(--surface)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                            class="px-3 py-1 rounded-full transition cursor-pointer"
                        >
                            All Languages
                        </button>
                    </div>

                    <select
                        x-show="editorView === 'focus' && nonDefaultLocales.length > 0"
                        x-model="focusLocale"
                        @change="currentPage = 1"
                        class="haven-select w-48 px-3 py-1.5 text-xs font-semibold"
                        aria-label="Target language"
                    >
                        @foreach($locales as $code => $loc)
                            @if(! ($loc['is_default'] ?? false))
                                <option value="{{ $code }}">{{ $loc['name'] }} ({{ strtoupper($code) }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[var(--line)] text-xs text-[var(--muted)]">
                <div>
                    Showing <strong class="text-[var(--ink)]" x-text="paginatedItems.length"></strong> of
                    <strong class="text-[var(--ink)]" x-text="filteredItems.length"></strong> matching phrases
                    <span x-show="dirtyCount > 0" x-cloak class="ml-2 haven-pill">
                        <span x-text="dirtyCount"></span> unsaved changes ready
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <span>Per page:</span>
                    <select x-model.number="perPage" @change="currentPage = 1" class="haven-select w-20 px-2.5 py-1 text-xs">
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Translation Editor Form -->
        <form method="POST" action="{{ route('admin.languages.update') }}" @submit="prepareSubmit($el)" class="space-y-4">
            @csrf

            <!-- Synchronous container populated right before native form submit so all cross-page edits persist cleanly -->
            <div x-ref="submissionContainer" class="hidden"></div>

            <div class="haven-table-wrap haven-reveal">
                <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h2 class="text-sm font-semibold font-display text-[var(--ink)]">
                            <span x-show="editorView === 'focus'" x-text="'Side-by-Side Editor: English -> ' + activeFocusMeta().name + ' (' + activeFocusMeta().native + ')'"></span>
                            <span x-show="editorView === 'matrix'" x-cloak>All-Languages Translation Matrix</span>
                        </h2>
                        <span class="text-[11px] text-[var(--muted)]">Edits across multiple pages stay queued until you save.</span>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5"
                    >
                        <span>Save Changes</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <!-- Focused Side-by-Side Table -->
                    <table x-show="editorView === 'focus'" class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold text-[11px]">
                                <th class="py-3 px-4 w-1/4">Key &amp; Category</th>
                                <th class="py-3 px-4 w-3/8">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold font-mono text-[var(--ink)]">EN</span>
                                        <span>English Source (EN)</span>
                                    </span>
                                </th>
                                <th class="py-3 px-4 w-3/8">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold font-mono text-[var(--ink)]" x-text="(activeFocusMeta().short_code || activeFocusMeta().code || '').toUpperCase()"></span>
                                        <span x-text="activeFocusMeta().name + ' (' + activeFocusMeta().native + ')'"></span>
                                    </span>
                                    <span x-show="activeFocusMeta().direction === 'rtl'" class="ml-1.5 haven-pill-neutral px-1.5 py-0.2 rounded text-[10px]">RTL</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)]">
                            <template x-for="item in paginatedItems" :key="'focus-' + item.full_key">
                                <tr class="hover:bg-[var(--surface-2)]/70 transition" :class="isMissingForLocale(item, focusLocale) ? 'bg-amber-50/20 dark:bg-amber-950/20' : ''">
                                    <td class="py-3.5 px-4 align-top space-y-1">
                                        <div class="font-mono font-semibold text-[var(--ink)] text-[11px] break-all" x-text="item.full_key"></div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="haven-pill text-[10px]" x-text="item.page"></span>
                                            <template x-if="isMissingForLocale(item, focusLocale)">
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/40 text-amber-900 dark:text-amber-300">Missing</span>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :value="getValue(item, 'en')"
                                            @input="setValue(item, 'en', $event.target.value)"
                                            rows="2"
                                            class="haven-textarea w-full px-3 py-1.5 text-xs bg-[var(--surface-2)]"
                                        ></textarea>
                                    </td>
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :value="getValue(item, focusLocale)"
                                            @input="setValue(item, focusLocale, $event.target.value)"
                                            :dir="activeFocusMeta().direction"
                                            rows="2"
                                            :placeholder="'Enter ' + activeFocusMeta().name + ' translation...'"
                                            class="haven-textarea w-full px-3 py-1.5 text-xs bg-[var(--surface-2)]"
                                            :class="isMissingForLocale(item, focusLocale) ? 'border-amber-300 dark:border-amber-700/60 bg-amber-50/30 dark:bg-amber-950/30' : ''"
                                        ></textarea>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="paginatedItems.length === 0">
                                <td colspan="3" class="py-12 text-center text-[var(--muted)]">
                                    No translation keys match your query or filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Multi-Language Matrix Table -->
                    <table x-show="editorView === 'matrix'" x-cloak class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold text-[11px]">
                                <th class="py-3 px-4 min-w-[210px]">Key &amp; Category</th>
                                <template x-for="loc in locales" :key="'th-' + loc.code">
                                    <th class="py-3 px-4 min-w-[220px]">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold font-mono text-[var(--ink)]" x-text="(loc.short_code || loc.code || '').toUpperCase()"></span>
                                            <span x-text="loc.name + ' (' + loc.code.toUpperCase() + ')'"></span>
                                        </span>
                                    </th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)]">
                            <template x-for="item in paginatedItems" :key="'matrix-' + item.full_key">
                                <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                    <td class="py-3.5 px-4 align-top space-y-1">
                                        <div class="font-mono font-semibold text-[var(--ink)] text-[11px] break-all" x-text="item.full_key"></div>
                                        <span class="haven-pill text-[10px]" x-text="item.page"></span>
                                    </td>
                                    <template x-for="loc in locales" :key="'td-' + item.full_key + '-' + loc.code">
                                        <td class="py-2.5 px-3 align-top">
                                            <textarea
                                                :value="getValue(item, loc.code)"
                                                @input="setValue(item, loc.code, $event.target.value)"
                                                :dir="loc.direction"
                                                rows="2"
                                                :placeholder="loc.name + '...'"
                                                class="haven-textarea w-full px-3 py-1.5 text-xs bg-[var(--surface-2)]"
                                                :class="!getValue(item, loc.code) && !loc.is_default ? 'border-amber-300 dark:border-amber-700/60 bg-amber-50/30 dark:bg-amber-950/30' : ''"
                                            ></textarea>
                                        </td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination & Save Footer -->
                <div class="px-6 py-4 bg-[var(--surface-2)] border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-xs">
                        <button
                            type="button"
                            @click="if (currentPage > 1) currentPage--"
                            :disabled="currentPage <= 1"
                            class="btn haven-btn-press px-3 py-1.5 disabled:opacity-40 inline-flex items-center gap-1"
                        >
                            <x-ere.icon name="arrow-left" />
                            <span>Prev</span>
                        </button>
                        <span class="text-[var(--muted)] font-medium">
                            Page <strong class="text-[var(--ink)]" x-text="currentPage"></strong> of <strong class="text-[var(--ink)]" x-text="totalPages"></strong>
                        </span>
                        <button
                            type="button"
                            @click="if (currentPage < totalPages) currentPage++"
                            :disabled="currentPage >= totalPages"
                            class="btn haven-btn-press px-3 py-1.5 disabled:opacity-40 inline-flex items-center gap-1"
                        >
                            <span>Next</span>
                            <x-ere.icon name="arrow-right" />
                        </button>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press"
                    >
                        Save All Changes
                    </button>
                </div>
            </div>
        </form>

        <!-- Modal: Add New Platform Language (with Quick Presets e.g. Arabic RTL) -->
        <div
            x-show="showAddLanguageModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
        >
            <div @click.away="showAddLanguageModal = false" class="haven-card max-w-lg w-full p-6 space-y-4 shadow-2xl haven-modal-in">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <div>
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Add New Platform Language</h3>
                        <p class="text-[11px] text-[var(--muted)]">Register a language so you can import/export Excel sheets and let users choose it on their profile.</p>
                    </div>
                    <button type="button" @click="showAddLanguageModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer">
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <template x-if="presets.length > 0">
                    <div class="space-y-2">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-[var(--muted)]">Quick-Fill Presets</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="preset in presets" :key="preset.code">
                                <button
                                    type="button"
                                    @click="applyPreset(preset)"
                                    class="px-3 py-1.5 rounded-full bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] text-[var(--ink)] hover:text-[var(--accent)] border border-[var(--line)] text-xs font-medium inline-flex items-center gap-1.5 transition cursor-pointer"
                                >
                                    <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold font-mono text-[var(--ink)]" x-text="(preset.short_code || preset.code || '').toUpperCase()"></span>
                                    <span x-text="preset.name + ' (' + preset.code + ')'"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                <form method="POST" action="{{ route('admin.languages.locales.store') }}" class="space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Language Code</label>
                            <input type="text" name="code" x-model="newLang.code" required placeholder="e.g. ar" class="haven-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Short Label</label>
                            <input type="text" name="short_code" x-model="newLang.short_code" placeholder="e.g. AR" class="haven-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Badge Tag</label>
                            <input type="text" name="flag" x-model="newLang.flag" placeholder="e.g. AR" class="haven-input w-full px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">English Name</label>
                            <input type="text" name="name" x-model="newLang.name" required placeholder="e.g. Arabic" class="haven-input w-full px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Native Display Name</label>
                            <input type="text" name="native_name" x-model="newLang.native_name" placeholder="e.g. العربية" class="haven-input w-full px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">Text Direction</label>
                        <select name="direction" x-model="newLang.direction" class="haven-select w-full px-3 py-2 text-xs">
                            <option value="ltr">Left-to-Right (LTR)</option>
                            <option value="rtl">Right-to-Left (RTL — e.g. Arabic)</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button type="button" @click="showAddLanguageModal = false" class="btn haven-btn-press">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press">
                            Add Language
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Add New Translation Phrase -->
        <div
            x-show="showAddPhraseModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
        >
            <div @click.away="showAddPhraseModal = false" class="haven-card max-w-lg w-full p-6 space-y-4 shadow-2xl haven-modal-in">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-semibold font-display text-[var(--ink)]">Add New Translation Phrase</h3>
                    <button type="button" @click="showAddPhraseModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer">
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.languages.add') }}" class="space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label class="block font-semibold text-[var(--ink)] mb-1">Group</label>
                            <select name="group" class="haven-select w-full px-3 py-2 text-xs">
                                @foreach($groups as $grp)
                                    <option value="{{ $grp }}">{{ $grp }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-[var(--ink)] mb-1">Semantic Key (e.g. "nav.pricing")</label>
                            <input type="text" name="key" required placeholder="e.g. nav.pricing" class="haven-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                    </div>

                    @foreach($locales as $code => $loc)
                        <div>
                            <label class="inline-flex items-center gap-1.5 font-semibold text-[var(--ink)] mb-1">
                                <span class="px-1.5 py-0.5 rounded bg-[var(--surface-2)] border border-[var(--line)] text-[10px] font-bold font-mono text-[var(--ink)]">{{ $loc['short_code'] ?? strtoupper($code) }}</span>
                                <span>{{ $loc['name'] }} ({{ $loc['native'] }})</span>
                                @if($code === 'en') <span class="text-[var(--accent)]">*</span> @endif
                            </label>
                            <input
                                type="text"
                                name="{{ $code }}"
                                dir="{{ $loc['direction'] ?? 'ltr' }}"
                                {{ $code === 'en' ? 'required' : '' }}
                                placeholder="Enter {{ $loc['name'] }} text..."
                                class="haven-input w-full px-3 py-2 text-xs"
                            >
                        </div>
                    @endforeach

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button type="button" @click="showAddPhraseModal = false" class="btn haven-btn-press">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press">
                            Save Phrase
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Excel Bulk Import & Dry-Run Preview -->
        <div
            x-show="showImportModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div @click.outside="if (!importLoading) showImportModal = false" class="haven-card max-w-2xl w-full shadow-2xl p-6 sm:p-8 space-y-6 max-h-[90vh] flex flex-col haven-modal-in">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                    <div>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-[var(--accent)]">Bulk Translation Pipeline</span>
                        <h3 class="text-lg font-semibold font-display text-[var(--ink)] mt-0.5">Import Excel (.xlsx) Translations</h3>
                    </div>
                    <button type="button" @click="showImportModal = false" :disabled="importLoading" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer">
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <div x-show="importError" x-cloak class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-xs text-rose-900 dark:text-rose-200">
                    <p class="font-bold">Import Notice:</p>
                    <p x-text="importError" class="mt-0.5"></p>
                </div>

                <div x-show="!importPreviewData" class="space-y-4">
                    <p class="text-xs text-[var(--muted)]">
                        Upload an <strong class="text-[var(--ink)]">.xlsx</strong> workbook containing <code class="font-mono text-[var(--accent)]">Group</code>, <code class="font-mono text-[var(--accent)]">Key</code>, and language columns (e.g. <code class="font-mono text-[var(--accent)]">Arabic (ar)</code>, <code class="font-mono text-[var(--accent)]">English (en)</code>). New columns formatted as <code class="font-mono">Name (code)</code> can even auto-register a new language on import.
                    </p>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Select Excel Workbook (.xlsx)</label>
                        <input
                            type="file"
                            id="excel_import_file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            @change="importFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                            class="block w-full text-xs text-[var(--muted)] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[var(--accent-soft)] file:text-[var(--accent)] hover:file:bg-[var(--accent)] hover:file:text-white cursor-pointer border border-[var(--line)] rounded-2xl p-2"
                        >
                    </div>

                    <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" x-model="clearEmptyCells" class="mt-0.5 rounded border-[var(--line)] text-[var(--accent)] focus:ring-[var(--accent)]">
                            <span class="text-xs text-[var(--ink)]">
                                <strong>Clear existing translations if spreadsheet cell is empty</strong>
                                <span class="block text-[11px] text-[var(--muted)] mt-0.5">
                                    Leave unchecked to preserve existing translations when importing partial sheets (for example an Arabic-only sheet).
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[var(--line)]">
                        <a :href="exportUrl(editorView === 'focus' ? focusLocale : 'all')" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                            Download Template (.xlsx)
                        </a>

                        <button
                            type="button"
                            @click="previewImport()"
                            :disabled="importLoading || !importFileName"
                            class="btn btn-primary haven-btn-press disabled:opacity-50 inline-flex items-center gap-2"
                        >
                            <span x-text="importLoading ? 'Validating Workbook...' : 'Preview Spreadsheet &amp; Validate'"></span>
                        </button>
                    </div>
                </div>

                <!-- Dry-Run Preview Step -->
                <div x-show="importPreviewData" x-cloak class="space-y-4 flex-1 flex flex-col min-h-0">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                        <div class="p-3 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                            <div class="text-[10px] uppercase font-semibold text-[var(--muted)]">Total Rows</div>
                            <div class="text-lg font-semibold text-[var(--ink)]" x-text="importPreviewData?.total_rows || 0"></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20">
                            <div class="text-[10px] uppercase font-semibold text-[var(--accent)]">New Keys</div>
                            <div class="text-lg font-semibold text-[var(--accent)]" x-text="'+' + (importPreviewData?.new_count || 0)"></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50">
                            <div class="text-[10px] uppercase font-semibold text-amber-700 dark:text-amber-300">Updates</div>
                            <div class="text-lg font-semibold text-amber-900 dark:text-amber-200" x-text="'~' + (importPreviewData?.update_count || 0)"></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                            <div class="text-[10px] uppercase font-semibold text-[var(--muted)]">Locales</div>
                            <div class="text-xs font-mono font-bold text-[var(--ink)] mt-1" x-text="(importPreviewData?.languages_affected || []).join(', ').toUpperCase()"></div>
                        </div>
                    </div>

                    <template x-if="importPreviewData?.pending_new_languages?.length > 0">
                        <div class="p-3 rounded-2xl bg-[var(--accent-soft)]/60 border border-[var(--accent)]/25 text-xs text-[var(--accent)] font-semibold">
                            <span>New languages detected in workbook header (will be registered automatically): </span>
                            <span x-text="importPreviewData.pending_new_languages.map(l => l.name + ' (' + l.code + ')').join(', ')"></span>
                        </div>
                    </template>

                    <template x-if="importPreviewData && importPreviewData.errors && importPreviewData.errors.length > 0">
                        <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-xs text-rose-900 dark:text-rose-200 space-y-1">
                            <div class="font-bold">Errors found in spreadsheet:</div>
                            <ul class="list-disc list-inside max-h-32 overflow-y-auto space-y-0.5">
                                <template x-for="err in importPreviewData.errors" :key="err.row + err.message">
                                    <li x-text="err.message"></li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <div class="flex-1 overflow-y-auto border border-[var(--line)] rounded-2xl text-xs">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-[var(--surface-2)] sticky top-0 border-b border-[var(--line)] text-[10px] uppercase font-semibold text-[var(--muted)]">
                                <tr>
                                    <th class="p-2.5">Row</th>
                                    <th class="p-2.5">Key</th>
                                    <template x-for="colCode in (importPreviewData?.languages_affected || []).slice(0, 3)" :key="'prev-th-' + colCode">
                                        <th class="p-2.5" x-text="colCode.toUpperCase()"></th>
                                    </template>
                                    <th class="p-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--line)]">
                                <template x-for="row in (importPreviewData?.rows || []).slice(0, 15)" :key="row.row_num">
                                    <tr class="hover:bg-[var(--surface-2)]/70">
                                        <td class="p-2.5 font-mono text-[var(--muted)]" x-text="row.row_num"></td>
                                        <td class="p-2.5 font-mono font-medium text-[var(--ink)]" x-text="row.full_key"></td>
                                        <template x-for="colCode in (importPreviewData?.languages_affected || []).slice(0, 3)" :key="'prev-td-' + row.row_num + '-' + colCode">
                                            <td class="p-2.5 text-[var(--ink)] truncate max-w-[130px]" x-text="row.values[colCode] || '-'"></td>
                                        </template>
                                        <td class="p-2.5">
                                            <span x-show="row.is_new" class="haven-pill text-[10px]">New</span>
                                            <span x-show="row.is_updated" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50">Update</span>
                                            <span x-show="!row.is_new && !row.is_updated" class="haven-pill-neutral text-[10px]">Unchanged</span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-[var(--line)]">
                        <button type="button" @click="importPreviewData = null" class="btn haven-btn-press inline-flex items-center gap-1.5">
                            <x-ere.icon name="arrow-left" />
                            <span>Back to Upload</span>
                        </button>

                        <button
                            type="button"
                            @click="confirmImport()"
                            :disabled="importLoading || !importPreviewData?.is_valid"
                            class="btn btn-primary haven-btn-press disabled:opacity-50"
                        >
                            <span x-text="importLoading ? 'Applying Import...' : 'Confirm &amp; Apply Import'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            function registerLanguageWorkspace() {
                if (!window.Alpine) return;

                window.Alpine.data('languageWorkspace', (config) => ({
                    items: config.items || [],
                    locales: config.locales || [],
                    presets: config.presets || [],
                    exportBaseUrl: config.exportBaseUrl,
                    importPreviewUrl: config.importPreviewUrl,
                    importConfirmUrl: config.importConfirmUrl,
                    searchQuery: '',
                    selectedCategory: 'all',
                    showMissingOnly: false,
                    editorView: 'focus',
                    focusLocale: (config.locales || []).find(l => !l.is_default)?.code || 'am',
                    currentPage: 1,
                    perPage: 15,
                    dirtyEdits: {},
                    submissionEntries: [],
                    showAddLanguageModal: false,
                    showAddPhraseModal: false,
                    showImportModal: false,
                    importFileName: '',
                    clearEmptyCells: false,
                    importLoading: false,
                    importPreviewData: null,
                    importError: null,
                    newLang: {
                        code: '',
                        short_code: '',
                        flag: '',
                        name: '',
                        native_name: '',
                        direction: 'ltr',
                    },

                    get nonDefaultLocales() {
                        return this.locales.filter(l => !l.is_default);
                    },

                    get dirtyCount() {
                        return Object.keys(this.dirtyEdits).length;
                    },

                    activeFocusMeta() {
                        return this.locales.find(l => l.code === this.focusLocale) || this.locales[0] || { code: 'en', short_code: 'EN', name: 'English', native: 'English', flag: '', direction: 'ltr' };
                    },

                    getValue(item, code) {
                        if (item.values && Object.prototype.hasOwnProperty.call(item.values, code)) {
                            return item.values[code] ?? '';
                        }
                        return item[code] ?? '';
                    },

                    setValue(item, code, val) {
                        if (!item.values) item.values = {};
                        item.values[code] = val;
                        item[code] = val;
                        if (!this.dirtyEdits[item.full_key]) {
                            this.dirtyEdits[item.full_key] = {};
                        }
                        this.dirtyEdits[item.full_key][code] = val;
                    },

                    isMissingForLocale(item, code) {
                        return String(this.getValue(item, code) || '').trim() === '';
                    },

                    get filteredItems() {
                        const q = this.searchQuery.trim().toLowerCase();
                        return this.items.filter(item => {
                            if (this.selectedCategory !== 'all' && item.page !== this.selectedCategory) {
                                return false;
                            }
                            if (this.showMissingOnly) {
                                if (this.editorView === 'focus') {
                                    if (!this.isMissingForLocale(item, this.focusLocale)) return false;
                                } else if (!item.has_missing) {
                                    return false;
                                }
                            }
                            if (!q) return true;
                            if (String(item.full_key || '').toLowerCase().includes(q)) return true;
                            return this.locales.some(loc => String(this.getValue(item, loc.code) || '').toLowerCase().includes(q));
                        });
                    },

                    get totalPages() {
                        return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage));
                    },

                    get paginatedItems() {
                        const safePage = Math.min(this.currentPage, this.totalPages);
                        const start = (safePage - 1) * this.perPage;
                        return this.filteredItems.slice(start, start + this.perPage);
                    },

                    prepareSubmit() {
                        const container = this.$refs.submissionContainer;
                        if (!container) return;
                        container.innerHTML = '';

                        const entries = [];
                        const sourceMap = this.dirtyCount > 0 ? this.dirtyEdits : {};
                        if (Object.keys(sourceMap).length > 0) {
                            Object.entries(sourceMap).forEach(([key, locMap]) => {
                                Object.entries(locMap).forEach(([locale, value]) => {
                                    entries.push({ key, locale, value });
                                });
                            });
                        } else {
                            this.paginatedItems.forEach((item) => {
                                const targetCodes = this.editorView === 'focus' ? ['en', this.focusLocale] : this.locales.map(l => l.code);
                                targetCodes.forEach((locale) => {
                                    entries.push({ key: item.full_key, locale, value: this.getValue(item, locale) });
                                });
                            });
                        }

                        entries.forEach(({ key, locale, value }) => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = `translations[${key}][${locale}]`;
                            input.value = value ?? '';
                            container.appendChild(input);
                        });
                    },

                    exportUrl(localeCode) {
                        const params = new URLSearchParams({
                            category: this.selectedCategory || 'all',
                            search: this.searchQuery || '',
                            missing: this.showMissingOnly ? '1' : '0',
                        });
                        if (localeCode && localeCode !== 'all') {
                            params.set('locale', localeCode);
                        }
                        return `${this.exportBaseUrl}?${params.toString()}`;
                    },

                    openAddLanguage() {
                        this.newLang = { code: '', short_code: '', flag: '', name: '', native_name: '', direction: 'ltr' };
                        this.showAddLanguageModal = true;
                    },

                    applyPreset(preset) {
                        this.newLang = {
                            code: preset.code,
                            short_code: preset.short_code,
                            flag: preset.flag,
                            name: preset.name,
                            native_name: preset.native_name,
                            direction: preset.direction || 'ltr',
                        };
                    },

                    async previewImport() {
                        const fileInput = document.getElementById('excel_import_file');
                        if (!fileInput || !fileInput.files.length) {
                            this.importError = 'Please select a valid .xlsx workbook file.';
                            return;
                        }
                        this.importLoading = true;
                        this.importError = null;
                        this.importPreviewData = null;

                        const formData = new FormData();
                        formData.append('file', fileInput.files[0]);

                        try {
                            const resp = await fetch(this.importPreviewUrl, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    'Accept': 'application/json'
                                },
                                body: formData
                            });
                            const data = await resp.json();
                            if (!resp.ok) {
                                this.importError = data.message || (data.errors && data.errors[0] ? data.errors[0].message : 'Validation failed.');
                                this.importPreviewData = data;
                            } else {
                                this.importPreviewData = data;
                            }
                        } catch (err) {
                            this.importError = 'Failed to process Excel workbook: ' + err.message;
                        } finally {
                            this.importLoading = false;
                        }
                    },

                    async confirmImport() {
                        if (!this.importPreviewData || !this.importPreviewData.preview_token) return;
                        this.importLoading = true;
                        this.importError = null;

                        try {
                            const resp = await fetch(this.importConfirmUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({
                                    preview_token: this.importPreviewData.preview_token,
                                    clear_empty_cells: this.clearEmptyCells
                                })
                            });
                            const data = await resp.json();
                            if (!resp.ok) {
                                this.importError = data.message || 'Import failed.';
                            } else {
                                this.showImportModal = false;
                                window.location.reload();
                            }
                        } catch (err) {
                            this.importError = 'Failed to apply import: ' + err.message;
                        } finally {
                            this.importLoading = false;
                        }
                    }
                }));
            }

            if (window.Alpine) {
                registerLanguageWorkspace();
            } else {
                document.addEventListener('alpine:init', registerLanguageWorkspace);
            }
        })();
    </script>
</x-ere.dashboard-shell>
