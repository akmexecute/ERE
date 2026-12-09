<x-app-layout>
    <div
        x-data="{
            showCreateModal: false,
            editPackage: null,
            openEdit(pkg) {
                this.editPackage = Object.assign({}, pkg);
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
                            <span>Monetization</span>
                            <span class="text-white/40">/</span>
                            <span class="text-white font-semibold">Listing Promotions</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display text-white tracking-tight">Promoted Listing Packages (Module 33.5)</h1>
                        <p class="text-sm text-white/75 mt-1.5">Configure promotion tiers, ranking boost weights, search badges, and eligible subscription plans.</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="showCreateModal = true"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            + Create Package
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

            <!-- Packages Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                @foreach($packages as $pkg)
                    <div class="haven-card-hover p-6 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="haven-pill-neutral text-[10px] uppercase tracking-wider font-mono">
                                        {{ $pkg->tier->value }}
                                    </span>
                                    <h3 class="text-lg font-semibold font-display text-[var(--ink)] mt-1.5">{{ $pkg->name_en }}</h3>
                                    @if($pkg->name_am)
                                        <div class="text-xs text-[var(--muted)] font-ethiopic">{{ $pkg->name_am }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0 {{ $pkg->is_active ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300' }}">
                                    {{ $pkg->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] flex flex-wrap items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-2xl font-semibold text-[var(--ink)]">{{ number_format((float) $pkg->price_etb, 0) }}</span>
                                    <span class="text-xs font-semibold text-[var(--muted)]">ETB</span>
                                    <span class="text-xs text-[var(--muted)]">/ {{ $pkg->duration_days }}d</span>
                                </div>
                                <div class="haven-pill text-[11px]">
                                    +{{ $pkg->ranking_weight }} Search Weight
                                </div>
                            </div>

                            <p class="text-xs text-[var(--muted)] line-clamp-2">
                                {{ $pkg->description_en }}
                            </p>

                            <div class="pt-2 border-t border-[var(--line)] space-y-1.5 text-xs text-[var(--muted)]">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span>Badge Label:</span>
                                    <span class="font-semibold text-[var(--ink)] font-mono">{{ $pkg->badge_label ?? 'None' }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[11px]">
                                    <span>Active Listings Promoted:</span>
                                    <span class="font-semibold text-[var(--ink)] font-mono">{{ $pkg->active_promotions_count }}</span>
                                </div>
                                <div class="flex items-start justify-between text-[11px]">
                                    <span>Eligible Plans:</span>
                                    <span class="text-right text-[var(--ink)] font-mono text-[10px]">
                                        @if($pkg->eligible_plan_codes)
                                            {{ implode(', ', $pkg->eligible_plan_codes) }}
                                        @else
                                            All Paid Plans
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 pt-3 border-t border-[var(--line)] flex items-center justify-between">
                            <form method="POST" action="{{ route('admin.promotions.toggle', $pkg) }}">
                                @csrf
                                <button type="submit" class="text-xs text-[var(--muted)] hover:text-[var(--ink)] font-semibold transition cursor-pointer">
                                    {{ $pkg->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="openEdit({{ \Illuminate\Support\Js::from($pkg) }})"
                                class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-semibold transition cursor-pointer haven-btn-press"
                            >
                                Edit Package
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Edit Package Modal -->
            <div
                x-show="editPackage !== null"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            >
                <div class="haven-card max-w-lg w-full p-6 space-y-4 shadow-xl haven-modal-in" @click.outside="editPackage = null">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-base font-semibold font-display text-[var(--ink)]">Edit Package: <span x-text="editPackage ? editPackage.name_en : ''" class="text-[var(--accent)]"></span></h3>
                        <button type="button" @click="editPackage = null" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                    </div>

                    <template x-if="editPackage">
                        <form :action="'/admin/promotions/' + editPackage.id" method="POST" class="space-y-3 text-xs">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Name (English):</label>
                                    <input type="text" name="name_en" x-model="editPackage.name_en" required class="haven-input w-full py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Name (Amharic):</label>
                                    <input type="text" name="name_am" x-model="editPackage.name_am" class="haven-input w-full py-2 text-xs font-ethiopic">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Description (English):</label>
                                <textarea name="description_en" x-model="editPackage.description_en" rows="2" class="haven-textarea w-full py-2 text-xs"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Price (ETB):</label>
                                    <input type="number" step="0.01" name="price_etb" x-model="editPackage.price_etb" required class="haven-input w-full py-2 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Duration (Days):</label>
                                    <input type="number" name="duration_days" x-model="editPackage.duration_days" required class="haven-input w-full py-2 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1">Search Weight:</label>
                                    <input type="number" name="ranking_weight" x-model="editPackage.ranking_weight" required class="haven-input w-full py-2 text-xs font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1">Badge Label (e.g. Featured, Urgent):</label>
                                <input type="text" name="badge_label" x-model="editPackage.badge_label" class="haven-input w-full py-2 text-xs font-mono">
                            </div>

                            <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                                <button type="button" @click="editPackage = null" class="btn haven-btn-press">Cancel</button>
                                <button type="submit" class="btn btn-primary haven-btn-press">Update Package</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

