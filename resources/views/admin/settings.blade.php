<x-ere.dashboard-shell
    :title="__('Multi-Language & i18n Translation Management')"
    :subtitle="__('Configure words across the website in English, Amharic (አማርኛ), and Afaan Oromo. Changes apply immediately to all visitor screens.')"
    activeWorkspace="admin"
    activeNav="admin_languages"
    :breadcrumbs="[
        ['label' => __('Admin Center'), 'url' => url('/admin/dashboard')],
        ['label' => __('System Settings & Localization')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a
                href="{{ url('/login') }}"
                target="_blank"
                class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 inline-flex items-center gap-1.5 text-xs"
            >
                <x-ere.icon name="lock-keyhole" />
                <span>{{ __('Preview Login Page') }}</span>
                <x-ere.icon name="external-link" class="text-white/75" />
            </a>
            <button
                type="button"
                @click="window.dispatchEvent(new CustomEvent('open-add-phrase-modal'))"
                class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs cursor-pointer"
            >
                <span>+ {{ __('Add New Word / Phrase') }}</span>
            </button>
        </div>
    </x-slot:actions>

    <div
        x-data="{
            searchQuery: '',
            selectedCategory: 'all',
            showAddModal: false,
            items: @js(array_values($translations)),
            get filteredItems() {
                return this.items.filter(item => {
                    const matchCategory = this.selectedCategory === 'all' || item.page === this.selectedCategory;
                    const q = this.searchQuery.toLowerCase();
                    const matchSearch = !q
                        || item.full_key.toLowerCase().includes(q)
                        || item.en.toLowerCase().includes(q)
                        || item.am.toLowerCase().includes(q)
                        || item.om.toLowerCase().includes(q)
                        || item.page.toLowerCase().includes(q);
                    return matchCategory && matchSearch;
                });
            }
        }"
        @open-add-phrase-modal.window="showAddModal = true"
        class="space-y-6 text-[var(--ink)]"
    >

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-[var(--accent)] text-xs font-semibold flex items-center gap-2 haven-fade">
                <x-ere.icon name="check" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="haven-card p-5 space-y-3 haven-reveal">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <!-- Real-time Live Search Input -->
                <div class="relative w-full sm:w-96">
                    <input
                        type="text"
                        x-model="searchQuery"
                        placeholder="Search words, e.g. 'Send 6-Digit' or 'auth' or 'ባለ 6'..."
                        class="haven-input w-full pl-9 pr-8 py-2 text-xs"
                    >
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)] pointer-events-none inline-flex">
                        <x-ere.icon name="search" />
                    </span>
                    <button
                        x-show="searchQuery"
                        @click="searchQuery = ''"
                        type="button"
                        aria-label="{{ __('Clear search') }}"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-0.5 cursor-pointer"
                    ><x-ere.icon name="x" /></button>
                </div>

                <!-- Match Count Feedback -->
                <div class="text-xs text-[var(--muted)] font-medium">
                    Showing <strong class="text-[var(--ink)]" x-text="filteredItems.length"></strong> of <strong class="text-[var(--ink)]">{{ count($translations) }}</strong> platform phrases
                </div>
            </div>

            <!-- Page / Category Filter Tabs -->
            <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-[var(--line)] text-xs">
                <span class="text-[var(--muted)] font-medium mr-1 text-[11px] uppercase tracking-wider">Pages:</span>
                <button
                    type="button"
                    @click="selectedCategory = 'all'"
                    :class="selectedCategory === 'all' ? 'bg-[var(--ink)] text-[var(--surface)] font-semibold' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)] font-medium'"
                    class="px-3.5 py-1.5 rounded-full text-xs transition cursor-pointer"
                >
                    All Website Pages
                </button>
                @foreach($categories as $cat)
                    <button
                        type="button"
                        @click="selectedCategory = @js($cat)"
                        :class="selectedCategory === @js($cat) ? 'bg-[var(--ink)] text-[var(--surface)] font-semibold' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)] font-medium'"
                        class="px-3.5 py-1.5 rounded-full text-xs transition cursor-pointer"
                    >
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Translation Editor Form -->
        <form method="POST" action="{{ url('/admin/settings/translations') }}" class="space-y-4">
            @csrf

            <div class="haven-table-wrap haven-reveal">
                <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="text-sm font-semibold font-display text-[var(--ink)]">Translation Matrix</h2>
                        <span class="text-[11px] text-[var(--muted)]">Edit translations directly in any column below and click Save Changes</span>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5"
                    >
                        <x-ere.icon name="save" />
                        <span>Save All Translations</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold text-[11px]">
                                <th class="py-3 px-4 w-1/4">Key &amp; Page Context</th>
                                <th class="py-3 px-4 w-1/4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold text-[var(--ink)]">EN</span>
                                        <span>English (EN)</span>
                                    </span>
                                </th>
                                <th class="py-3 px-4 w-1/4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold text-[var(--ink)]">AM</span>
                                        <span>Amharic (አማርኛ)</span>
                                    </span>
                                </th>
                                <th class="py-3 px-4 w-1/4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--line)] text-[10px] font-bold text-[var(--ink)]">OM</span>
                                        <span>Afaan Oromo (OM)</span>
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)]">
                            <template x-for="item in filteredItems" :key="item.full_key">
                                <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                    <!-- Key & Page Info -->
                                    <td class="py-3.5 px-4 align-top space-y-1">
                                        <div class="font-mono font-semibold text-[var(--ink)] text-[11px]" x-text="item.full_key"></div>
                                        <span
                                            class="haven-pill text-[10px]"
                                            x-text="item.page"
                                        ></span>
                                    </td>

                                    <!-- English (EN) -->
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :name="'translations[' + item.full_key + '][en]'"
                                            x-model="item.en"
                                            rows="2"
                                            class="haven-textarea w-full px-3 py-1.5 text-xs bg-[var(--surface-2)]"
                                        ></textarea>
                                    </td>

                                    <!-- Amharic (AM) -->
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :name="'translations[' + item.full_key + '][am]'"
                                            x-model="item.am"
                                            rows="2"
                                            dir="ltr"
                                            class="haven-textarea w-full px-3 py-1.5 text-xs bg-[var(--surface-2)] font-['Noto_Sans_Ethiopic']"
                                        ></textarea>
                                    </td>

                                    <!-- Afaan Oromo (OM) -->
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :name="'translations[' + item.full_key + '][om]'"
                                            x-model="item.om"
                                            rows="2"
                                            class="haven-textarea w-full px-3 py-1.5 text-xs bg-[var(--surface-2)]"
                                        ></textarea>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="filteredItems.length === 0">
                                <td colspan="4" class="py-8 text-center text-[var(--muted)]">
                                    No words match your search criteria. Try another keyword or clear filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 bg-[var(--surface-2)] border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-[var(--muted)]">
                        Translations are synchronized into <code class="text-[var(--accent)] font-mono">lang/en</code>, <code class="text-[var(--accent)] font-mono">lang/am</code>, and <code class="text-[var(--accent)] font-mono">lang/om</code>.
                    </span>

                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press"
                    >
                        Save All Changes
                    </button>
                </div>
            </div>
        </form>

        <!-- Add New Phrase Modal -->
        <div
            x-show="showAddModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showAddModal = false"
                class="haven-card max-w-lg w-full p-6 space-y-4 shadow-xl haven-modal-in"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-semibold font-display text-[var(--ink)]">Add New Translation Phrase</h3>
                    <button type="button" @click="showAddModal = false" aria-label="{{ __('Close') }}" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer">
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <form method="POST" action="{{ url('/admin/settings/translations/add') }}" class="space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label class="block font-semibold text-[var(--ink)] mb-1">Group / Domain</label>
                            <select name="group" class="haven-select w-full px-3 py-2 text-xs">
                                <option value="app" selected>app (General / Navigation / Hero / Dashboard)</option>
                                <option value="auth">auth (Login / OTP / Roles)</option>
                                <option value="marketplace">marketplace (Search & Property Details)</option>
                                <option value="stays">stays (Short-Stays & Host Ops)</option>
                                <option value="crm">crm (Agency CRM & Pipeline)</option>
                                <option value="projects">projects (Developments & Inventory)</option>
                                <option value="listings">listings (Post Property Listing)</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-[var(--ink)] mb-1">Key Name (e.g. submit_btn)</label>
                            <input
                                type="text"
                                name="key"
                                required
                                placeholder="e.g. welcome_banner"
                                class="haven-input w-full px-3 py-2 text-xs"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">English Text (EN)</label>
                        <input
                            type="text"
                            name="en"
                            required
                            placeholder="e.g. Welcome to EthioProperty"
                            class="haven-input w-full px-3 py-2 text-xs"
                        >
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">Amharic Translation (አማርኛ)</label>
                        <input
                            type="text"
                            name="am"
                            required
                            placeholder="e.g. እንኳን ወደ ኢትዮ ፕሮፐርቲ በደህና መጡ"
                            class="haven-input w-full px-3 py-2 text-xs font-['Noto_Sans_Ethiopic']"
                        >
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">Afaan Oromo Translation (OM)</label>
                        <input
                            type="text"
                            name="om"
                            required
                            placeholder="e.g. Baga nagaan dhuftan gara EthioProperty"
                            class="haven-input w-full px-3 py-2 text-xs"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="btn haven-btn-press"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press"
                        >
                            Create Translation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
