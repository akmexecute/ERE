<x-app-layout>
    <div
        x-data="{
            showCreateModal: false,
            editFeature: null,
            openEdit(feat) {
                this.editFeature = Object.assign({}, feat);
            }
        }"
        class="bg-[var(--bg)] min-h-screen text-[var(--ink)]"
    >
        <!-- Full-Width Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <div class="flex flex-wrap items-end justify-between gap-4 haven-reveal">
                    <div>
                        <nav class="haven-breadcrumb mb-3 text-white/75">
                            <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">Admin</a>
                            <span class="text-white/40">/</span>
                            <span>Subscriptions</span>
                            <span class="text-white/40">/</span>
                            <span class="text-white font-semibold">Features Catalog</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display text-white tracking-tight">Dynamic Subscription Features</h1>
                        <p class="text-sm text-white/75 mt-1.5">Define and manage capabilities, quotas, and feature flags available in subscription tiers.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('admin.subscriptions.plans.index') }}" class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 text-xs">
                            View Plans &rarr;
                        </a>
                        <button
                            type="button"
                            @click="showCreateModal = true"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            + Create New Feature
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-xs text-[var(--accent)] font-semibold haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Features Table -->
            <div class="haven-table-wrap haven-reveal">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[var(--line)] bg-[var(--surface-2)] text-[var(--muted)] uppercase text-[11px]">
                                <th class="p-3.5 pl-6 font-semibold">Feature Key &amp; Name</th>
                                <th class="p-3.5 font-semibold">Value Type</th>
                                <th class="p-3.5 font-semibold">Default Value</th>
                                <th class="p-3.5 font-semibold">Sort</th>
                                <th class="p-3.5 font-semibold">Status</th>
                                <th class="p-3.5 pr-6 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)]">
                            @foreach($features as $feature)
                                <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                    <td class="p-3.5 pl-6">
                                        <div class="font-semibold text-[var(--ink)] font-mono text-xs">{{ $feature->key }}</div>
                                        <div class="font-medium text-[var(--ink)]">{{ $feature->name_en }}</div>
                                        @if($feature->name_am)
                                            <div class="text-[11px] text-[var(--muted)] font-ethiopic">{{ $feature->name_am }}</div>
                                        @endif
                                        <div class="text-[11px] text-[var(--muted)] max-w-md truncate">{{ $feature->description_en }}</div>
                                    </td>
                                    <td class="p-3.5">
                                        <span class="haven-pill-neutral text-[10px] uppercase tracking-wider">
                                            {{ $feature->value_type->value }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 font-mono text-[var(--ink)]">
                                        {{ $feature->default_value ?? '—' }}
                                    </td>
                                    <td class="p-3.5 font-mono text-[var(--muted)]">
                                        {{ $feature->sort_order }}
                                    </td>
                                    <td class="p-3.5">
                                        <form method="POST" action="{{ route('admin.subscriptions.features.toggle', $feature) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold transition cursor-pointer {{ $feature->is_active ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300' }}"
                                            >
                                                {{ $feature->is_active ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="p-3.5 pr-6 text-right whitespace-nowrap space-x-2">
                                        <button
                                            type="button"
                                            @click="openEdit({{ \Illuminate\Support\Js::from($feature) }})"
                                            class="text-[var(--accent)] hover:underline font-semibold cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.subscriptions.features.destroy', $feature) }}" class="inline" onsubmit="return confirm('Archive this feature?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-300 font-semibold cursor-pointer">
                                                Archive
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Create Feature Modal -->
            <div
                x-show="showCreateModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            >
                <div class="haven-card max-w-lg w-full p-6 space-y-4 shadow-xl haven-modal-in" @click.outside="showCreateModal = false">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Create Subscription Feature</h3>
                        <button type="button" @click="showCreateModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.subscriptions.features.store') }}" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Unique Key (e.g. property.virtual_tours):</label>
                            <input type="text" name="key" required placeholder="module.feature_name" class="haven-input w-full py-2 text-xs font-mono">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Name (English):</label>
                                <input type="text" name="name_en" required class="haven-input w-full py-2 text-xs">
                            </div>
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Name (Amharic):</label>
                                <input type="text" name="name_am" class="haven-input w-full py-2 text-xs font-ethiopic">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Description (English):</label>
                            <textarea name="description_en" rows="2" class="haven-textarea w-full py-2 text-xs"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Value Type:</label>
                                <select name="value_type" class="haven-select w-full py-2 text-xs">
                                    @foreach($valueTypes as $vt)
                                        <option value="{{ $vt->value }}">{{ ucfirst($vt->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Default Value:</label>
                                <input type="text" name="default_value" placeholder="e.g. false, 10, unlimited" class="haven-input w-full py-2 text-xs font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Sort Order:</label>
                                <input type="number" name="sort_order" value="10" class="haven-input w-full py-2 text-xs">
                            </div>
                            <div class="flex items-center sm:pt-5">
                                <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-[var(--ink)]">
                                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-[var(--line)] text-[var(--accent)]">
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                            <button type="button" @click="showCreateModal = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="btn btn-primary haven-btn-press">Save Feature</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Feature Modal -->
            <div
                x-show="editFeature !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            >
                <div class="haven-card max-w-lg w-full p-6 space-y-4 shadow-xl haven-modal-in" @click.outside="editFeature = null">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Edit Feature: <span x-text="editFeature ? editFeature.key : ''" class="font-mono text-[var(--accent)]"></span></h3>
                        <button type="button" @click="editFeature = null" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                    </div>

                    <template x-if="editFeature">
                        <form :action="'/admin/subscriptions/features/' + editFeature.id" method="POST" class="space-y-3 text-xs">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Name (English):</label>
                                    <input type="text" name="name_en" x-model="editFeature.name_en" required class="haven-input w-full py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Name (Amharic):</label>
                                    <input type="text" name="name_am" x-model="editFeature.name_am" class="haven-input w-full py-2 text-xs font-ethiopic">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Description (English):</label>
                                <textarea name="description_en" x-model="editFeature.description_en" rows="2" class="haven-textarea w-full py-2 text-xs"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Value Type:</label>
                                    <select name="value_type" x-model="editFeature.value_type" class="haven-select w-full py-2 text-xs">
                                        @foreach($valueTypes as $vt)
                                            <option value="{{ $vt->value }}">{{ ucfirst($vt->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Default Value:</label>
                                    <input type="text" name="default_value" x-model="editFeature.default_value" class="haven-input w-full py-2 text-xs font-mono">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Sort Order:</label>
                                    <input type="number" name="sort_order" x-model="editFeature.sort_order" class="haven-input w-full py-2 text-xs">
                                </div>
                                <div class="flex items-center sm:pt-5">
                                    <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-[var(--ink)]">
                                        <input type="checkbox" name="is_active" value="1" :checked="editFeature.is_active" class="rounded border-[var(--line)] text-[var(--accent)]">
                                        <span>Active</span>
                                    </label>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                                <button type="button" @click="editFeature = null" class="btn haven-btn-press">Cancel</button>
                                <button type="submit" class="btn btn-primary haven-btn-press">Update Feature</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

