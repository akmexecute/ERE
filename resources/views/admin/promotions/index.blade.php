<x-app-layout>
    <div
        x-data="{
            showCreateModal: false,
            editPackage: null,
            openEdit(pkg) {
                this.editPackage = Object.assign({}, pkg);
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
                        <span>Monetization</span>
                        <span>/</span>
                        <span class="text-[#1d1d1f] font-semibold">Listing Promotions</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight">Promoted Listing Packages (Module 33.5)</h1>
                    <p class="text-xs text-[#6e6e73] mt-1">Configure promotion tiers, ranking boost weights, search badges, and eligible subscription plans.</p>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="showCreateModal = true"
                        class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
                    >
                        + Create Package
                    </button>
                </div>
            </div>

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-xs text-[#315c50] font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Packages Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($packages as $pkg)
                    <div class="ere-panel p-6 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#ece8df] text-[#1d1d1f] font-mono">
                                        {{ $pkg->tier->value }}
                                    </span>
                                    <h3 class="text-lg font-semibold text-[#1d1d1f] mt-1.5">{{ $pkg->name_en }}</h3>
                                    @if($pkg->name_am)
                                        <div class="text-xs text-[#6e6e73] font-ethiopic">{{ $pkg->name_am }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $pkg->is_active ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $pkg->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] flex flex-wrap items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-2xl font-semibold text-[#1d1d1f]">{{ number_format((float) $pkg->price_etb, 0) }}</span>
                                    <span class="text-xs font-semibold text-[#6e6e73]">ETB</span>
                                    <span class="text-xs text-[#6e6e73]">/ {{ $pkg->duration_days }}d</span>
                                </div>
                                <div class="text-right text-[11px] font-semibold text-[#315c50] bg-[#dce8e2] px-2.5 py-1 rounded-full">
                                    +{{ $pkg->ranking_weight }} Search Weight
                                </div>
                            </div>

                            <p class="text-xs text-[#6e6e73] line-clamp-2">
                                {{ $pkg->description_en }}
                            </p>

                            <div class="pt-2 border-t border-[#e7e7ea] space-y-1.5 text-xs text-[#6e6e73]">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span>Badge Label:</span>
                                    <span class="font-semibold text-[#1d1d1f] font-mono">{{ $pkg->badge_label ?? 'None' }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[11px]">
                                    <span>Active Listings Promoted:</span>
                                    <span class="font-semibold text-[#1d1d1f] font-mono">{{ $pkg->active_promotions_count }}</span>
                                </div>
                                <div class="flex items-start justify-between text-[11px]">
                                    <span>Eligible Plans:</span>
                                    <span class="text-right text-[#1d1d1f] font-mono text-[10px]">
                                        @if($pkg->eligible_plan_codes)
                                            {{ implode(', ', $pkg->eligible_plan_codes) }}
                                        @else
                                            All Paid Plans
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 pt-3 border-t border-[#e7e7ea] flex items-center justify-between">
                            <form method="POST" action="{{ route('admin.promotions.toggle', $pkg) }}">
                                @csrf
                                <button type="submit" class="text-xs text-[#6e6e73] hover:text-[#1d1d1f] font-semibold transition cursor-pointer">
                                    {{ $pkg->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="openEdit({{ \Illuminate\Support\Js::from($pkg) }})"
                                class="px-3.5 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white text-xs font-semibold transition cursor-pointer"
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
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            >
                <div class="ere-panel max-w-lg w-full p-6 space-y-4 shadow-xl" @click.outside="editPackage = null">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Edit Package: <span x-text="editPackage ? editPackage.name_en : ''" class="text-[#315c50]"></span></h3>
                        <button type="button" @click="editPackage = null" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                    </div>

                    <template x-if="editPackage">
                        <form :action="'/admin/promotions/' + editPackage.id" method="POST" class="space-y-3 text-xs">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Name (English):</label>
                                    <input type="text" name="name_en" x-model="editPackage.name_en" required class="ere-input w-full py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Name (Amharic):</label>
                                    <input type="text" name="name_am" x-model="editPackage.name_am" class="ere-input w-full py-2 text-xs font-ethiopic">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Description (English):</label>
                                <textarea name="description_en" x-model="editPackage.description_en" rows="2" class="ere-input w-full py-2 text-xs"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Price (ETB):</label>
                                    <input type="number" step="0.01" name="price_etb" x-model="editPackage.price_etb" required class="ere-input w-full py-2 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Duration (Days):</label>
                                    <input type="number" name="duration_days" x-model="editPackage.duration_days" required class="ere-input w-full py-2 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[#1d1d1f] mb-1">Search Weight:</label>
                                    <input type="number" name="ranking_weight" x-model="editPackage.ranking_weight" required class="ere-input w-full py-2 text-xs font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Badge Label (e.g. Featured, Urgent):</label>
                                <input type="text" name="badge_label" x-model="editPackage.badge_label" class="ere-input w-full py-2 text-xs font-mono">
                            </div>

                            <div class="pt-3 border-t border-[#e7e7ea] flex justify-end gap-2">
                                <button type="button" @click="editPackage = null" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold">Cancel</button>
                                <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition cursor-pointer">Update Package</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

