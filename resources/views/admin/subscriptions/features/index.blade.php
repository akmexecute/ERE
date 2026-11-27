<x-app-layout>
    <div
        x-data="{
            showCreateModal: false,
            editFeature: null,
            openEdit(feat) {
                this.editFeature = Object.assign({}, feat);
            }
        }"
        class="bg-[#f5f5f7] min-h-screen py-8 px-4 sm:px-6 lg:px-8 text-[#1d1d1f]"
    >
        <div class="max-w-7xl mx-auto space-y-6">

            <!-- Breadcrumbs & Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#315c50] transition">Admin</a>
                        <span>/</span>
                        <span>Subscriptions</span>
                        <span>/</span>
                        <span class="text-[#1d1d1f] font-semibold">Features Catalog</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight">Dynamic Subscription Features</h1>
                    <p class="text-xs text-[#6e6e73] mt-1">Define and manage capabilities, quotas, and feature flags available in subscription tiers.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.subscriptions.plans.index') }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] text-xs font-semibold text-[#1d1d1f] bg-white hover:bg-[#f5f5f7] transition">
                        View Plans &rarr;
                    </a>
                    <button
                        type="button"
                        @click="showCreateModal = true"
                        class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
                    >
                        + Create New Feature
                    </button>
                </div>
            </div>

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-xs text-[#315c50] font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Features Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[#e7e7ea] bg-[#f5f5f7] text-[#6e6e73] uppercase text-[11px]">
                                <th class="p-3.5 pl-6 font-semibold">Feature Key &amp; Name</th>
                                <th class="p-3.5 font-semibold">Value Type</th>
                                <th class="p-3.5 font-semibold">Default Value</th>
                                <th class="p-3.5 font-semibold">Sort</th>
                                <th class="p-3.5 font-semibold">Status</th>
                                <th class="p-3.5 pr-6 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @foreach($features as $feature)
                                <tr class="hover:bg-[#f5f5f7]/70 transition">
                                    <td class="p-3.5 pl-6">
                                        <div class="font-semibold text-[#1d1d1f] font-mono text-xs">{{ $feature->key }}</div>
                                        <div class="font-medium text-[#1d1d1f]">{{ $feature->name_en }}</div>
                                        @if($feature->name_am)
                                            <div class="text-[11px] text-[#6e6e73] font-ethiopic">{{ $feature->name_am }}</div>
                                        @endif
                                        <div class="text-[11px] text-[#6e6e73] max-w-md truncate">{{ $feature->description_en }}</div>
                                    </td>
                                    <td class="p-3.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
                                            {{ $feature->value_type->value }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 font-mono text-[#1d1d1f]">
                                        {{ $feature->default_value ?? '—' }}
                                    </td>
                                    <td class="p-3.5 font-mono text-[#6e6e73]">
                                        {{ $feature->sort_order }}
                                    </td>
                                    <td class="p-3.5">
                                        <form method="POST" action="{{ route('admin.subscriptions.features.toggle', $feature) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold transition cursor-pointer {{ $feature->is_active ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-100 text-rose-800' }}"
                                            >
                                                {{ $feature->is_active ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="p-3.5 pr-6 text-right whitespace-nowrap space-x-2">
                                        <button
                                            type="button"
                                            @click="openEdit({{ \Illuminate\Support\Js::from($feature) }})"
                                            class="text-[#315c50] hover:underline font-semibold cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.subscriptions.features.destroy', $feature) }}" class="inline" onsubmit="return confirm('Archive this feature?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 font-semibold cursor-pointer">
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
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            >
                <div class="ere-panel max-w-lg w-full p-6 space-y-4 shadow-xl" @click.outside="showCreateModal = false">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Create Subscription Feature</h3>
                        <button type="button" @click="showCreateModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.subscriptions.features.store') }}" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Unique Key (e.g. property.virtual_tours):</label>
                            <input type="text" name="key" required placeholder="module.feature_name" class="ere-input w-full py-2 text-xs font-mono">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Name (English):</label>
                                <input type="text" name="name_en" required class="ere-input w-full py-2 text-xs">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Name (Amharic):</label>
                                <input type="text" name="name_am" class="ere-input w-full py-2 text-xs font-ethiopic">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Description (English):</label>
                            <textarea name="description_en" rows="2" class="ere-input w-full py-2 text-xs"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Value Type:</label>
                                <select name="value_type" class="ere-input w-full py-2 text-xs">
                                    @foreach($valueTypes as $vt)
                                        <option value="{{ $vt->value }}">{{ ucfirst($vt->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Default Value:</label>
                                <input type="text" name="default_value" placeholder="e.g. false, 10, unlimited" class="ere-input w-full py-2 text-xs font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Sort Order:</label>
                                <input type="number" name="sort_order" value="10" class="ere-input w-full py-2 text-xs">
                            </div>
                            <div class="flex items-center sm:pt-5">
                                <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-[#1d1d1f]">
                                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-[#e7e7ea] text-[#315c50]">
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#e7e7ea] flex justify-end gap-2">
                            <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition cursor-pointer">Save Feature</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Feature Modal -->
            <div
                x-show="editFeature !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            >
                <div class="ere-panel max-w-lg w-full p-6 space-y-4 shadow-xl" @click.outside="editFeature = null">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Edit Feature: <span x-text="editFeature ? editFeature.key : ''" class="font-mono text-[#315c50]"></span></h3>
                        <button type="button" @click="editFeature = null" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                    </div>

                    <template x-if="editFeature">
                        <form :action="'/admin/subscriptions/features/' + editFeature.id" method="POST" class="space-y-3 text-xs">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Name (English):</label>
                                    <input type="text" name="name_en" x-model="editFeature.name_en" required class="ere-input w-full py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Name (Amharic):</label>
                                    <input type="text" name="name_am" x-model="editFeature.name_am" class="ere-input w-full py-2 text-xs font-ethiopic">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Description (English):</label>
                                <textarea name="description_en" x-model="editFeature.description_en" rows="2" class="ere-input w-full py-2 text-xs"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Value Type:</label>
                                    <select name="value_type" x-model="editFeature.value_type" class="ere-input w-full py-2 text-xs">
                                        @foreach($valueTypes as $vt)
                                            <option value="{{ $vt->value }}">{{ ucfirst($vt->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Default Value:</label>
                                    <input type="text" name="default_value" x-model="editFeature.default_value" class="ere-input w-full py-2 text-xs font-mono">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Sort Order:</label>
                                    <input type="number" name="sort_order" x-model="editFeature.sort_order" class="ere-input w-full py-2 text-xs">
                                </div>
                                <div class="flex items-center sm:pt-5">
                                    <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-[#1d1d1f]">
                                        <input type="checkbox" name="is_active" value="1" :checked="editFeature.is_active" class="rounded border-[#e7e7ea] text-[#315c50]">
                                        <span>Active</span>
                                    </label>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-[#e7e7ea] flex justify-end gap-2">
                                <button type="button" @click="editFeature = null" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold">Cancel</button>
                                <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition cursor-pointer">Update Feature</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

