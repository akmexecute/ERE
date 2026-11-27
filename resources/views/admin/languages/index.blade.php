<x-app-layout>
    <div
        x-data="{
            searchQuery: '',
            selectedCategory: 'all',
            showMissingOnly: false,
            showAddModal: false,
            showImportModal: false,
            importFile: null,
            importFileName: '',
            clearEmptyCells: false,
            importLoading: false,
            importPreviewData: null,
            importError: null,
            activeTabLocale: 'all',
            items: @js(array_values($translations)),
            get filteredItems() {
                return this.items.filter(item => {
                    const matchCategory = this.selectedCategory === 'all' || item.page === this.selectedCategory;
                    const matchMissing = !this.showMissingOnly || item.has_missing;
                    const q = this.searchQuery.toLowerCase();
                    const matchSearch = !q
                        || item.full_key.toLowerCase().includes(q)
                        || item.en.toLowerCase().includes(q)
                        || item.am.toLowerCase().includes(q)
                        || item.om.toLowerCase().includes(q);
                    return matchCategory && matchMissing && matchSearch;
                });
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
                    const resp = await fetch('{{ route('admin.languages.import_preview') }}', {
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
                    const resp = await fetch('{{ route('admin.languages.import_confirm') }}', {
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
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6"
    >
        <!-- Editorial Header -->
        <div class="ere-panel p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wider text-[#315c50]">
                        <a href="{{ url('/admin/dashboard') }}" class="hover:underline">Admin Operations</a>
                        <span class="text-[#6e6e73]">/</span>
                        <span>Module 00: Foundation &amp; i18n</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight mt-1 text-[#1d1d1f]">
                        Language &amp; Translation Management
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6e6e73] mt-1 max-w-2xl">
                        Database-driven translation catalog with runtime caching, bulk Excel import/export, and instant fallback propagation across all public and agent interfaces.
                    </p>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 flex-wrap min-w-0">
                    <a
                        :href="`{{ route('admin.languages.export') }}?category=${selectedCategory}&search=${encodeURIComponent(searchQuery)}&missing=${showMissingOnly ? 1 : 0}`"
                        class="px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition flex items-center gap-2"
                        title="Download translation catalog as an Excel (.xlsx) workbook"
                    >
                        <span>📊</span>
                        <span>Export Excel</span>
                    </a>
                    <button
                        type="button"
                        @click="showImportModal = true; importPreviewData = null; importError = null; importFileName = '';"
                        class="px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition flex items-center gap-2 cursor-pointer"
                        title="Upload an Excel workbook to update translations in bulk"
                    >
                        <span>📥</span>
                        <span>Import Excel</span>
                    </button>
                    <button
                        type="button"
                        @click="showAddModal = true"
                        class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-2 cursor-pointer"
                    >
                        <span>+</span>
                        <span>Add New Phrase</span>
                    </button>
                    <a
                        href="{{ url('/admin/settings') }}"
                        class="px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
                    >
                        Settings
                    </a>
                </div>
            </div>
        </div>

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-[#315c50] text-xs font-semibold flex items-center gap-2">
                <span class="text-sm">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium space-y-1">
                <p class="font-bold">Validation Error:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Language Overview & Coverage Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach($stats as $code => $lang)
                <div class="ere-panel p-5 relative">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="text-2xl">{{ $lang['flag'] }}</span>
                            <div>
                                <h2 class="text-sm font-semibold text-[#1d1d1f]">{{ $lang['name'] }}</h2>
                                <span class="text-xs text-[#6e6e73] font-mono">{{ $lang['native'] }} ({{ strtoupper($code) }})</span>
                            </div>
                        </div>

                        @if($lang['is_default'])
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                Default Fallback
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                Active Locale
                            </span>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t border-[#e7e7ea] flex items-center justify-between text-xs">
                        <div class="space-y-0.5">
                            <span class="text-[#6e6e73] text-[11px]">Translated</span>
                            <div class="font-semibold text-[#1d1d1f]">{{ $lang['translated'] }} / {{ $lang['total'] }}</div>
                        </div>

                        <div class="text-right space-y-0.5">
                            <span class="text-[#6e6e73] text-[11px]">Coverage</span>
                            <div class="font-semibold text-[#315c50]">{{ $lang['coverage'] }}%</div>
                        </div>
                    </div>

                    <!-- Progress bar -->
                    <div class="w-full bg-[#f5f5f7] rounded-full h-1.5 mt-3 overflow-hidden">
                        <div
                            class="h-1.5 rounded-full {{ $lang['coverage'] === 100 ? 'bg-[#315c50]' : 'bg-amber-500' }}"
                            style="width: {{ $lang['coverage'] }}%"
                        ></div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Toolbar: Search, Filters & Missing Toggle -->
        <div class="ere-panel p-4 space-y-3.5">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <!-- Search Input -->
                <div class="relative w-full sm:w-96">
                    <input
                        type="text"
                        x-model="searchQuery"
                        placeholder="Search key or text, e.g. 'nav.buy' or 'መኪና'..."
                        class="ere-input w-full pl-9 pr-4 py-2 text-xs"
                    >
                    <span class="absolute left-3 top-2.5 text-[#6e6e73] text-xs">🔍</span>
                    <button
                        x-show="searchQuery"
                        @click="searchQuery = ''"
                        type="button"
                        class="absolute right-3 top-2 text-[#6e6e73] hover:text-[#1d1d1f] text-xs"
                    >&times;</button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <!-- Missing Only Filter Toggle -->
                    <button
                        type="button"
                        @click="showMissingOnly = !showMissingOnly"
                        :class="showMissingOnly ? 'bg-amber-500 text-white font-semibold' : 'bg-[#f5f5f7] text-[#1d1d1f] hover:bg-[#e7e7ea] font-medium'"
                        class="px-3.5 py-1.5 rounded-full text-xs transition flex items-center gap-1.5 border border-[#e7e7ea] cursor-pointer"
                    >
                        <span>⚠️</span>
                        <span>Show Missing Only</span>
                    </button>

                    <span class="text-xs text-[#6e6e73] font-medium">
                        Showing <strong class="text-[#1d1d1f]" x-text="filteredItems.length"></strong> of <strong class="text-[#1d1d1f]">{{ count($translations) }}</strong> phrases
                    </span>
                </div>
            </div>

            <!-- Page / Category Filter Pills -->
            <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-[#e7e7ea] text-xs">
                <span class="text-[#6e6e73] font-medium mr-1 text-[11px] uppercase tracking-wider">Category:</span>
                <button
                    type="button"
                    @click="selectedCategory = 'all'"
                    :class="selectedCategory === 'all' ? 'bg-[#1d1d1f] text-white font-semibold' : 'bg-[#f5f5f7] text-[#1d1d1f] hover:bg-[#e7e7ea] font-medium'"
                    class="px-3 py-1 rounded-full text-xs transition cursor-pointer"
                >
                    All Categories
                </button>
                @foreach($categories as $cat)
                    <button
                        type="button"
                        @click="selectedCategory = @js($cat)"
                        :class="selectedCategory === @js($cat) ? 'bg-[#1d1d1f] text-white font-semibold' : 'bg-[#f5f5f7] text-[#1d1d1f] hover:bg-[#e7e7ea] font-medium'"
                        class="px-3 py-1 rounded-full text-xs transition cursor-pointer"
                    >
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Translation Matrix Form -->
        <form method="POST" action="{{ route('admin.languages.update') }}" class="space-y-4">
            @csrf

            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-[#1d1d1f]">Translation Matrix</h2>
                        <span class="text-[11px] text-[#6e6e73]">Edit translations directly in any column and click Save Changes to persist to database</span>
                    </div>

                    <button
                        type="submit"
                        class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                    >
                        <span>💾 Save Translations</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-[#f5f5f7] border-b border-[#e7e7ea] text-[#6e6e73] uppercase font-semibold text-[11px]">
                                <th class="py-3 px-4 w-1/4">Key &amp; Category</th>
                                <th class="py-3 px-4 w-1/4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span>🇬🇧</span>
                                        <span>English (EN)</span>
                                    </span>
                                </th>
                                <th class="py-3 px-4 w-1/4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span>🇪🇹</span>
                                        <span>Amharic (አማርኛ)</span>
                                    </span>
                                </th>
                                <th class="py-3 px-4 w-1/4">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span>🌳</span>
                                        <span>Afaan Oromo (OM)</span>
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea]">
                            <template x-for="item in filteredItems" :key="item.full_key">
                                <tr class="hover:bg-[#f5f5f7]/70 transition" :class="item.has_missing ? 'bg-amber-50/20' : ''">
                                    <!-- Key & Category Context -->
                                    <td class="py-3.5 px-4 align-top space-y-1">
                                        <div class="font-mono font-semibold text-[#1d1d1f] text-[11px]" x-text="item.full_key"></div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span
                                                class="inline-block text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50]"
                                                x-text="item.page"
                                            ></span>
                                            <template x-if="item.has_missing">
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-900">
                                                    Incomplete
                                                </span>
                                            </template>
                                        </div>
                                    </td>

                                    <!-- English -->
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :name="'translations[' + item.full_key + '][en]'"
                                            x-model="item.en"
                                            rows="2"
                                            class="ere-input w-full px-3 py-1.5 text-xs bg-[#f5f5f7]"
                                        ></textarea>
                                    </td>

                                    <!-- Amharic -->
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :name="'translations[' + item.full_key + '][am]'"
                                            x-model="item.am"
                                            rows="2"
                                            dir="ltr"
                                            placeholder="[ትርጉም ያስገቡ]"
                                            class="ere-input w-full px-3 py-1.5 text-xs bg-[#f5f5f7] font-['Noto_Sans_Ethiopic']"
                                            :class="!item.am ? 'border-amber-300 bg-amber-50/30' : ''"
                                        ></textarea>
                                    </td>

                                    <!-- Afaan Oromo -->
                                    <td class="py-2.5 px-3 align-top">
                                        <textarea
                                            :name="'translations[' + item.full_key + '][om]'"
                                            x-model="item.om"
                                            rows="2"
                                            placeholder="[Hiika galchaa]"
                                            class="ere-input w-full px-3 py-1.5 text-xs bg-[#f5f5f7]"
                                            :class="!item.om ? 'border-amber-300 bg-amber-50/30' : ''"
                                        ></textarea>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="filteredItems.length === 0">
                                <td colspan="4" class="py-12 text-center text-[#6e6e73]">
                                    No translation keys match your query or filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 bg-[#f5f5f7] border-t border-[#e7e7ea] flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-[#6e6e73]">
                        Platform catalog synchronizes to <code class="text-[#315c50] font-mono">system_translations</code> table with fallback to file dictionaries.
                    </span>

                    <button
                        type="submit"
                        class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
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
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1d1d1f]/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showAddModal = false"
                class="ere-panel max-w-lg w-full p-6 space-y-4 shadow-2xl"
            >
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">Add New Translation Phrase</h3>
                    <button type="button" @click="showAddModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.languages.add') }}" class="space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Group</label>
                            <select name="group" class="ere-input w-full px-3 py-2 text-xs">
                                <option value="app" selected>app</option>
                                <option value="auth">auth</option>
                                <option value="marketplace">marketplace</option>
                                <option value="stays">stays</option>
                                <option value="crm">crm</option>
                                <option value="projects">projects</option>
                                <option value="listings">listings</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Semantic Key (e.g. "nav.buy")</label>
                            <input
                                type="text"
                                name="key"
                                required
                                placeholder="e.g. nav.pricing"
                                class="ere-input w-full px-3 py-2 text-xs font-mono"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-[#1d1d1f] mb-1">English Source Text (Default Fallback)</label>
                        <input
                            type="text"
                            name="en"
                            required
                            placeholder="e.g. Pricing"
                            class="ere-input w-full px-3 py-2 text-xs"
                        >
                    </div>

                    <div>
                        <label class="block font-semibold text-[#1d1d1f] mb-1">Amharic (አማርኛ)</label>
                        <input
                            type="text"
                            name="am"
                            placeholder="e.g. የዋጋ ዝርዝር"
                            class="ere-input w-full px-3 py-2 text-xs font-['Noto_Sans_Ethiopic']"
                        >
                    </div>

                    <div>
                        <label class="block font-semibold text-[#1d1d1f] mb-1">Afaan Oromo</label>
                        <input
                            type="text"
                            name="om"
                            placeholder="e.g. Tarree gatii"
                            class="ere-input w-full px-3 py-2 text-xs"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#e7e7ea]">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
                        >
                            Save Phrase
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Excel Bulk Import & Dry-Run Preview Modal -->
        <div
            x-show="showImportModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.outside="if (!importLoading) showImportModal = false"
                class="ere-panel max-w-2xl w-full shadow-2xl p-6 sm:p-8 space-y-6 max-h-[90vh] flex flex-col"
            >
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                    <div>
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-[#315c50]">Bulk Translation Pipeline</span>
                        <h3 class="text-lg font-semibold text-[#1d1d1f] mt-0.5">Import Excel (.xlsx) Translations</h3>
                    </div>
                    <button
                        type="button"
                        @click="showImportModal = false"
                        :disabled="importLoading"
                        class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg"
                    >&times;</button>
                </div>

                <!-- Error Alert -->
                <div x-show="importError" x-cloak class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-900">
                    <p class="font-bold">Import Notice:</p>
                    <p x-text="importError" class="mt-0.5"></p>
                </div>

                <!-- Step 1: Upload & Configure -->
                <div x-show="!importPreviewData" class="space-y-4">
                    <p class="text-xs text-[#6e6e73]">
                        Upload an official <strong class="text-[#1d1d1f]">.xlsx</strong> translation workbook. Keys are matched by group and key identifiers. Unicode strings (including Ethiopic Amharic and Afaan Oromo) are fully preserved.
                    </p>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Select Excel Workbook (.xlsx)</label>
                        <input
                            type="file"
                            id="excel_import_file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            @change="importFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                            class="block w-full text-xs text-[#6e6e73] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#dce8e2] file:text-[#315c50] hover:file:bg-[#315c50] hover:file:text-white cursor-pointer border border-[#e7e7ea] rounded-2xl p-2"
                        >
                    </div>

                    <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-2">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input
                                type="checkbox"
                                x-model="clearEmptyCells"
                                class="mt-0.5 rounded border-[#e7e7ea] text-[#315c50] focus:ring-[#315c50]"
                            >
                            <span class="text-xs text-[#1d1d1f]">
                                <strong>Clear existing translations if spreadsheet cell is empty</strong>
                                <span class="block text-[11px] text-[#6e6e73] mt-0.5">
                                    Recommended: leave unchecked (Safe Mode). When unchecked, empty Excel cells preserve their current translations without erasure.
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[#e7e7ea]">
                        <a
                            href="{{ route('admin.languages.export') }}"
                            class="text-xs font-semibold text-[#315c50] hover:underline flex items-center gap-1.5"
                        >
                            <span>📥</span>
                            <span>Download Current Template (.xlsx)</span>
                        </a>

                        <button
                            type="button"
                            @click="previewImport()"
                            :disabled="importLoading || !importFileName"
                            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] disabled:opacity-50 text-white text-xs font-semibold flex items-center gap-2 transition cursor-pointer"
                        >
                            <span x-show="importLoading" class="animate-spin text-sm">⏳</span>
                            <span x-text="importLoading ? 'Validating Workbook...' : 'Preview Spreadsheet &amp; Validate'"></span>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Dry-Run Preview Table & Confirmation -->
                <div x-show="importPreviewData" x-cloak class="space-y-4 flex-1 flex flex-col min-h-0">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                        <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <div class="text-[10px] uppercase font-semibold text-[#6e6e73]">Total Rows</div>
                            <div class="text-lg font-semibold text-[#1d1d1f]" x-text="importPreviewData?.total_rows || 0"></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20">
                            <div class="text-[10px] uppercase font-semibold text-[#315c50]">New Keys</div>
                            <div class="text-lg font-semibold text-[#315c50]" x-text="'+' + (importPreviewData?.new_count || 0)"></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200">
                            <div class="text-[10px] uppercase font-semibold text-amber-700">Updates</div>
                            <div class="text-lg font-semibold text-amber-900" x-text="'~' + (importPreviewData?.update_count || 0)"></div>
                        </div>
                        <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <div class="text-[10px] uppercase font-semibold text-[#6e6e73]">Unchanged</div>
                            <div class="text-lg font-semibold text-[#1d1d1f]" x-text="importPreviewData?.unchanged_count || 0"></div>
                        </div>
                    </div>

                    <!-- Validation Errors List if any -->
                    <template x-if="importPreviewData && importPreviewData.errors && importPreviewData.errors.length > 0">
                        <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1">
                            <div class="font-bold">Errors found in spreadsheet:</div>
                            <ul class="list-disc list-inside max-h-32 overflow-y-auto space-y-0.5">
                                <template x-for="err in importPreviewData.errors" :key="err.row + err.message">
                                    <li x-text="err.message"></li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <!-- Preview Sample Rows -->
                    <div class="flex-1 overflow-y-auto border border-[#e7e7ea] rounded-2xl text-xs">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-[#f5f5f7] sticky top-0 border-b border-[#e7e7ea] text-[10px] uppercase font-semibold text-[#6e6e73]">
                                <tr>
                                    <th class="p-2.5">Row</th>
                                    <th class="p-2.5">Translation Key</th>
                                    <th class="p-2.5">English</th>
                                    <th class="p-2.5">Amharic (አማ)</th>
                                    <th class="p-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e7e7ea]">
                                <template x-for="row in (importPreviewData?.rows || []).slice(0, 15)" :key="row.row_num">
                                    <tr class="hover:bg-[#f5f5f7]/70">
                                        <td class="p-2.5 font-mono text-[#6e6e73]" x-text="row.row_num"></td>
                                        <td class="p-2.5 font-mono font-medium text-[#1d1d1f]" x-text="row.full_key"></td>
                                        <td class="p-2.5 text-[#1d1d1f] truncate max-w-[140px]" x-text="row.values.en || '-'"></td>
                                        <td class="p-2.5 text-[#1d1d1f] truncate max-w-[140px] font-['Noto_Sans_Ethiopic']" x-text="row.values.am || '-'"></td>
                                        <td class="p-2.5">
                                            <span x-show="row.is_new" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">New</span>
                                            <span x-show="row.is_updated" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Update</span>
                                            <span x-show="!row.is_new && !row.is_updated" class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">Unchanged</span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-[#e7e7ea]">
                        <button
                            type="button"
                            @click="importPreviewData = null"
                            class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold"
                        >
                            &larr; Back to Upload
                        </button>

                        <button
                            type="button"
                            @click="confirmImport()"
                            :disabled="importLoading || !importPreviewData?.is_valid"
                            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] disabled:opacity-50 text-white text-xs font-semibold flex items-center gap-2 transition cursor-pointer"
                        >
                            <span x-show="importLoading" class="animate-spin text-sm">⏳</span>
                            <span x-text="importLoading ? 'Applying Import...' : 'Confirm &amp; Apply Import to Catalog'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
