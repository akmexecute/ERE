<x-app-layout>
    <div
        x-data="{
            showCreateModal: false,
            editPlan: null,
            openEdit(p) {
                const values = {};
                if (p.feature_values) {
                    p.feature_values.forEach(fv => {
                        values[fv.feature_id] = fv.value;
                    });
                }
                this.editPlan = Object.assign({}, p, { feature_values_map: values });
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
                        <span class="text-[#1d1d1f] font-semibold">Plans &amp; Pricing</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight">Subscription Plans Management</h1>
                    <p class="text-xs text-[#6e6e73] mt-1">Configure subscriber target tiers, duration, pricing (ETB), and feature quotas.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.subscriptions.features.index') }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] text-xs font-semibold text-[#1d1d1f] bg-white hover:bg-[#f5f5f7] transition">
                        &larr; Manage Features
                    </a>
                    <button
                        type="button"
                        @click="showCreateModal = true"
                        class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
                    >
                        + Create New Plan
                    </button>
                </div>
            </div>

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-xs text-[#315c50] font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Plans Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($plans as $plan)
                    <div class="ere-panel p-6 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] font-mono">
                                        {{ $plan->code }}
                                    </span>
                                    <h3 class="text-lg font-semibold text-[#1d1d1f] mt-1.5">{{ $plan->name_en }}</h3>
                                    @if($plan->name_am)
                                        <div class="text-xs text-[#6e6e73] font-ethiopic">{{ $plan->name_am }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $plan->is_active ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $plan->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] flex flex-wrap items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-2xl font-semibold text-[#1d1d1f]">{{ number_format((float) $plan->price_etb, 0) }}</span>
                                    <span class="text-xs font-semibold text-[#6e6e73]">ETB</span>
                                    <span class="text-xs text-[#6e6e73]">/ {{ $plan->duration_days }}d</span>
                                </div>
                                <div class="text-right text-[11px] text-[#6e6e73]">
                                    Target: <strong class="text-[#1d1d1f]">{{ ucfirst($plan->subscriber_type->value) }}</strong>
                                </div>
                            </div>

                            <p class="text-xs text-[#6e6e73] line-clamp-2">
                                {{ $plan->description_en }}
                            </p>

                            <!-- Key Entitlements Preview -->
                            <div class="pt-2 border-t border-[#e7e7ea] space-y-1.5 text-xs text-[#6e6e73]">
                                @php
                                    $valuesByFeature = $plan->featureValues->keyBy('feature_id');
                                @endphp
                                @foreach($features->take(5) as $f)
                                    @php
                                        $val = $valuesByFeature->get($f->id)?->value ?? $f->default_value;
                                    @endphp
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-[#6e6e73] truncate mr-2">{{ $f->name_en }}</span>
                                        <span class="font-semibold text-[#1d1d1f] font-mono">
                                            @if($val === 'true')
                                                <span class="text-[#315c50]">✓ Yes</span>
                                            @elseif($val === 'false' || empty($val))
                                                <span class="text-[#6e6e73]">&times; No</span>
                                            @else
                                                {{ $val }}
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="text-[11px] text-[#6e6e73] pt-2 border-t border-[#e7e7ea] flex items-center justify-between">
                                <span>Active subscribers:</span>
                                <span class="font-semibold text-[#1d1d1f] font-mono">{{ $plan->active_subscribers_count }}</span>
                            </div>
                        </div>

                        <div class="mt-5 pt-3 border-t border-[#e7e7ea] flex items-center justify-between">
                            <form method="POST" action="{{ route('admin.subscriptions.plans.toggle', $plan) }}">
                                @csrf
                                <button type="submit" class="text-xs text-[#6e6e73] hover:text-[#1d1d1f] font-semibold transition cursor-pointer">
                                    {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>

                            <div class="space-x-2">
                                <button
                                    type="button"
                                    @click="openEdit({{ \Illuminate\Support\Js::from($plan) }})"
                                    class="px-3.5 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white text-xs font-semibold transition cursor-pointer"
                                >
                                    Edit Features
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Create Plan Modal -->
            <div
                x-show="showCreateModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs overflow-y-auto"
            >
                <div class="ere-panel max-w-2xl w-full p-6 space-y-4 shadow-xl my-8" @click.outside="showCreateModal = false">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Create Subscription Plan</h3>
                        <button type="button" @click="showCreateModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.subscriptions.plans.store') }}" class="space-y-4 text-xs">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Code (slug):</label>
                                <input type="text" name="code" required placeholder="e.g. broker_plus" class="ere-input w-full py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Subscriber Target Role:</label>
                                <select name="subscriber_type" class="ere-input w-full py-2 text-xs">
                                    @foreach($subscriberTypes as $st)
                                        <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Plan Name (English):</label>
                                <input type="text" name="name_en" required class="ere-input w-full py-2 text-xs">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Plan Name (Amharic):</label>
                                <input type="text" name="name_am" class="ere-input w-full py-2 text-xs font-ethiopic">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Description (English):</label>
                            <textarea name="description_en" rows="2" class="ere-input w-full py-2 text-xs"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Price (ETB):</label>
                                <input type="number" step="0.01" name="price_etb" required value="0.00" class="ere-input w-full py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Duration (Days):</label>
                                <input type="number" name="duration_days" required value="30" class="ere-input w-full py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Sort Order:</label>
                                <input type="number" name="sort_order" value="10" class="ere-input w-full py-2 text-xs">
                            </div>
                        </div>

                        <!-- Feature Values Assignment -->
                        <div class="border border-[#e7e7ea] rounded-2xl p-3.5 bg-[#f5f5f7] space-y-2">
                            <h4 class="font-semibold text-[#1d1d1f] text-xs">Assign Feature Values / Quotas</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto p-1">
                                @foreach($features as $f)
                                    <div class="flex items-center justify-between gap-2 p-2 bg-white rounded-xl border border-[#e7e7ea]">
                                        <span class="text-[11px] font-medium text-[#1d1d1f] truncate">{{ $f->name_en }}</span>
                                        <input
                                            type="text"
                                            name="feature_values[{{ $f->id }}]"
                                            placeholder="{{ $f->default_value ?? 'val' }}"
                                            class="ere-input w-24 py-1 px-2 text-[11px] font-mono"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#e7e7ea] flex justify-end gap-2">
                            <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition cursor-pointer">Save Plan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Plan Modal -->
            <div
                x-show="editPlan !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs overflow-y-auto"
            >
                <div class="ere-panel max-w-2xl w-full p-6 space-y-4 shadow-xl my-8" @click.outside="editPlan = null">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Edit Plan: <span x-text="editPlan ? editPlan.name_en : ''" class="text-[#315c50]"></span></h3>
                        <button type="button" @click="editPlan = null" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                    </div>

                    <template x-if="editPlan">
                        <form :action="'/admin/subscriptions/plans/' + editPlan.id" method="POST" class="space-y-4 text-xs">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Plan Name (English):</label>
                                    <input type="text" name="name_en" x-model="editPlan.name_en" required class="ere-input w-full py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Plan Name (Amharic):</label>
                                    <input type="text" name="name_am" x-model="editPlan.name_am" class="ere-input w-full py-2 text-xs font-ethiopic">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Description (English):</label>
                                <textarea name="description_en" x-model="editPlan.description_en" rows="2" class="ere-input w-full py-2 text-xs"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Subscriber Target:</label>
                                    <select name="subscriber_type" x-model="editPlan.subscriber_type" class="ere-input w-full py-2 text-xs">
                                        @foreach($subscriberTypes as $st)
                                            <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Price (ETB):</label>
                                    <input type="number" step="0.01" name="price_etb" x-model="editPlan.price_etb" required class="ere-input w-full py-2 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Duration (Days):</label>
                                    <input type="number" name="duration_days" x-model="editPlan.duration_days" required class="ere-input w-full py-2 text-xs font-mono">
                                </div>
                            </div>

                            <!-- Feature Values Assignment -->
                            <div class="border border-[#e7e7ea] rounded-2xl p-3.5 bg-[#f5f5f7] space-y-2">
                                <h4 class="font-semibold text-[#1d1d1f] text-xs">Edit Feature Values / Quotas</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-1">
                                    @foreach($features as $f)
                                        <div class="flex items-center justify-between gap-2 p-2 bg-white rounded-xl border border-[#e7e7ea]">
                                            <span class="text-[11px] font-medium text-[#1d1d1f] truncate">{{ $f->name_en }}</span>
                                            <input
                                                type="text"
                                                name="feature_values[{{ $f->id }}]"
                                                :value="editPlan.feature_values_map ? editPlan.feature_values_map[{{ $f->id }}] : ''"
                                                class="ere-input w-24 py-1 px-2 text-[11px] font-mono"
                                            >
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="pt-3 border-t border-[#e7e7ea] flex justify-end gap-2">
                                <button type="button" @click="editPlan = null" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold">Cancel</button>
                                <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition cursor-pointer">Update Plan</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

