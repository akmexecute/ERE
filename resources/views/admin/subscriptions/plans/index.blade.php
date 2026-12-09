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
                            <span class="text-white font-semibold">Plans &amp; Pricing</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display text-white tracking-tight">Subscription Plans Management</h1>
                        <p class="text-sm text-white/75 mt-1.5">Configure subscriber target tiers, duration, pricing (ETB), and feature quotas.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('admin.subscriptions.features.index') }}" class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 text-xs">
                            &larr; Manage Features
                        </a>
                        <button
                            type="button"
                            @click="showCreateModal = true"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            + Create New Plan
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

            <!-- Plans Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                @foreach($plans as $plan)
                    <div class="haven-card-hover p-6 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="haven-pill-neutral text-[10px] uppercase tracking-wider font-mono">
                                        {{ $plan->code }}
                                    </span>
                                    <h3 class="text-lg font-semibold font-display text-[var(--ink)] mt-1.5">{{ $plan->name_en }}</h3>
                                    @if($plan->name_am)
                                        <div class="text-xs text-[var(--muted)] font-ethiopic">{{ $plan->name_am }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ $plan->is_active ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300' }}">
                                    {{ $plan->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] flex flex-wrap items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-2xl font-semibold text-[var(--ink)]">{{ number_format((float) $plan->price_etb, 0) }}</span>
                                    <span class="text-xs font-semibold text-[var(--muted)]">ETB</span>
                                    <span class="text-xs text-[var(--muted)]">/ {{ $plan->duration_days }}d</span>
                                </div>
                                <div class="text-right text-[11px] text-[var(--muted)]">
                                    Target: <strong class="text-[var(--ink)]">{{ ucfirst($plan->subscriber_type->value) }}</strong>
                                </div>
                            </div>

                            <p class="text-xs text-[var(--muted)] line-clamp-2">
                                {{ $plan->description_en }}
                            </p>

                            <!-- Key Entitlements Preview -->
                            <div class="pt-2 border-t border-[var(--line)] space-y-1.5 text-xs text-[var(--muted)]">
                                @php
                                    $valuesByFeature = $plan->featureValues->keyBy('feature_id');
                                @endphp
                                @foreach($features->take(5) as $f)
                                    @php
                                        $val = $valuesByFeature->get($f->id)?->value ?? $f->default_value;
                                    @endphp
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-[var(--muted)] truncate mr-2">{{ $f->name_en }}</span>
                                        <span class="font-semibold text-[var(--ink)] font-mono">
                                            @if($val === 'true')
                                                <span class="text-[var(--accent)]">✓ Yes</span>
                                            @elseif($val === 'false' || empty($val))
                                                <span class="text-[var(--muted)]">&times; No</span>
                                            @else
                                                {{ $val }}
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="text-[11px] text-[var(--muted)] pt-2 border-t border-[var(--line)] flex items-center justify-between">
                                <span>Active subscribers:</span>
                                <span class="font-semibold text-[var(--ink)] font-mono">{{ $plan->active_subscribers_count }}</span>
                            </div>
                        </div>

                        <div class="mt-5 pt-3 border-t border-[var(--line)] flex items-center justify-between">
                            <form method="POST" action="{{ route('admin.subscriptions.plans.toggle', $plan) }}">
                                @csrf
                                <button type="submit" class="text-xs text-[var(--muted)] hover:text-[var(--ink)] font-semibold transition cursor-pointer">
                                    {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>

                            <div class="space-x-2">
                                <button
                                    type="button"
                                    @click="openEdit({{ \Illuminate\Support\Js::from($plan) }})"
                                    class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-semibold transition cursor-pointer haven-btn-press"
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
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs overflow-y-auto"
            >
                <div class="haven-card max-w-2xl w-full p-6 space-y-4 shadow-xl my-8 haven-modal-in" @click.outside="showCreateModal = false">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Create Subscription Plan</h3>
                        <button type="button" @click="showCreateModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('admin.subscriptions.plans.store') }}" class="space-y-4 text-xs">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Code (slug):</label>
                                <input type="text" name="code" required placeholder="e.g. broker_plus" class="haven-input w-full py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Subscriber Target Role:</label>
                                <select name="subscriber_type" class="haven-select w-full py-2 text-xs">
                                    @foreach($subscriberTypes as $st)
                                        <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Plan Name (English):</label>
                                <input type="text" name="name_en" required class="haven-input w-full py-2 text-xs">
                            </div>
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Plan Name (Amharic):</label>
                                <input type="text" name="name_am" class="haven-input w-full py-2 text-xs font-ethiopic">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Description (English):</label>
                            <textarea name="description_en" rows="2" class="haven-textarea w-full py-2 text-xs"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Price (ETB):</label>
                                <input type="number" step="0.01" name="price_etb" required value="0.00" class="haven-input w-full py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Duration (Days):</label>
                                <input type="number" name="duration_days" required value="30" class="haven-input w-full py-2 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Sort Order:</label>
                                <input type="number" name="sort_order" value="10" class="haven-input w-full py-2 text-xs">
                            </div>
                        </div>

                        <!-- Feature Values Assignment -->
                        <div class="border border-[var(--line)] rounded-2xl p-3.5 bg-[var(--surface-2)] space-y-2">
                            <h4 class="font-semibold text-[var(--ink)] text-xs">Assign Feature Values / Quotas</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto p-1">
                                @foreach($features as $f)
                                    <div class="flex items-center justify-between gap-2 p-2 bg-[var(--surface)] rounded-xl border border-[var(--line)]">
                                        <span class="text-[11px] font-medium text-[var(--ink)] truncate">{{ $f->name_en }}</span>
                                        <input
                                            type="text"
                                            name="feature_values[{{ $f->id }}]"
                                            placeholder="{{ $f->default_value ?? 'val' }}"
                                            class="haven-input w-24 py-1 px-2 text-[11px] font-mono"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                            <button type="button" @click="showCreateModal = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="btn btn-primary haven-btn-press">Save Plan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit Plan Modal -->
            <div
                x-show="editPlan !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs overflow-y-auto"
            >
                <div class="haven-card max-w-2xl w-full p-6 space-y-4 shadow-xl my-8 haven-modal-in" @click.outside="editPlan = null">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Edit Plan: <span x-text="editPlan ? editPlan.name_en : ''" class="text-[var(--accent)]"></span></h3>
                        <button type="button" @click="editPlan = null" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                    </div>

                    <template x-if="editPlan">
                        <form :action="'/admin/subscriptions/plans/' + editPlan.id" method="POST" class="space-y-4 text-xs">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Plan Name (English):</label>
                                    <input type="text" name="name_en" x-model="editPlan.name_en" required class="haven-input w-full py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Plan Name (Amharic):</label>
                                    <input type="text" name="name_am" x-model="editPlan.name_am" class="haven-input w-full py-2 text-xs font-ethiopic">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Description (English):</label>
                                <textarea name="description_en" x-model="editPlan.description_en" rows="2" class="haven-textarea w-full py-2 text-xs"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Subscriber Target:</label>
                                    <select name="subscriber_type" x-model="editPlan.subscriber_type" class="haven-select w-full py-2 text-xs">
                                        @foreach($subscriberTypes as $st)
                                            <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Price (ETB):</label>
                                    <input type="number" step="0.01" name="price_etb" x-model="editPlan.price_etb" required class="haven-input w-full py-2 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Duration (Days):</label>
                                    <input type="number" name="duration_days" x-model="editPlan.duration_days" required class="haven-input w-full py-2 text-xs font-mono">
                                </div>
                            </div>

                            <!-- Feature Values Assignment -->
                            <div class="border border-[var(--line)] rounded-2xl p-3.5 bg-[var(--surface-2)] space-y-2">
                                <h4 class="font-semibold text-[var(--ink)] text-xs">Edit Feature Values / Quotas</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-1">
                                    @foreach($features as $f)
                                        <div class="flex items-center justify-between gap-2 p-2 bg-[var(--surface)] rounded-xl border border-[var(--line)]">
                                            <span class="text-[11px] font-medium text-[var(--ink)] truncate">{{ $f->name_en }}</span>
                                            <input
                                                type="text"
                                                name="feature_values[{{ $f->id }}]"
                                                :value="editPlan.feature_values_map ? editPlan.feature_values_map[{{ $f->id }}] : ''"
                                                class="haven-input w-24 py-1 px-2 text-[11px] font-mono"
                                            >
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                                <button type="button" @click="editPlan = null" class="btn haven-btn-press">Cancel</button>
                                <button type="submit" class="btn btn-primary haven-btn-press">Update Plan</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

