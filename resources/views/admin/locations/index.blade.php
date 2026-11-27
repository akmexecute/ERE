<x-app-layout>
    <div
        x-data="{
            showAddModal: false,
            showDeactivateModal: false,
            deactivateTargetId: null,
            deactivateTargetName: '',
            deactivateIsActive: true,
            deactivateReferencedCount: 0,
            deactivateReason: '',
            openDeactivateModal(id, name, isActive, refCount) {
                this.deactivateTargetId = id;
                this.deactivateTargetName = name;
                this.deactivateIsActive = isActive;
                this.deactivateReferencedCount = refCount;
                this.deactivateReason = '';
                this.showDeactivateModal = true;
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
                        <span>Module 02: Locations &amp; GIS</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight mt-1 text-[#1d1d1f]">
                        Ethiopian Administrative Location Hierarchy
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6e6e73] mt-1 max-w-2xl">
                        Manage 8-level national hierarchy: Country → Region → Zone → City → Sub-city → Woreda → Kebele → Neighborhood. Referenced locations are protected from permanent deletion.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <button
                        type="button"
                        @click="showAddModal = true"
                        class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-2 cursor-pointer"
                    >
                        <span>+</span>
                        <span>Add Location</span>
                    </button>
                    <a
                        href="{{ url('/search') }}"
                        target="_blank"
                        class="px-4 py-2.5 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
                    >
                        Marketplace Map ↗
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
                <p class="font-bold">Error:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="ere-panel p-4 space-y-3.5">
            <form method="GET" action="{{ route('admin.locations') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <!-- Search Input -->
                <div class="relative w-full sm:w-80">
                    <input
                        type="text"
                        name="search"
                        value="{{ $currentSearch }}"
                        placeholder="Search name, code, or slug..."
                        class="ere-input w-full pl-9 pr-4 py-2 text-xs"
                    >
                    <span class="absolute left-3 top-2.5 text-[#6e6e73]">🔍</span>
                </div>

                <!-- Level & Status Filter Selectors -->
                <div class="flex items-center gap-2 w-full sm:w-auto flex-wrap">
                    <select name="level" class="ere-input px-3 py-2 text-xs">
                        <option value="all" {{ $currentLevel === 'all' ? 'selected' : '' }}>All Levels</option>
                        @foreach($levels as $lvl)
                            <option value="{{ $lvl }}" {{ $currentLevel === $lvl ? 'selected' : '' }}>
                                Level: {{ ucfirst($lvl) }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="ere-input px-3 py-2 text-xs">
                        <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Status</option>
                        <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active Only</option>
                        <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Deactivated Only</option>
                    </select>

                    <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] text-white font-semibold hover:bg-[#315c50] transition cursor-pointer">
                        Filter
                    </button>
                    @if($currentSearch || $currentLevel !== 'all' || $currentStatus !== 'all')
                        <a href="{{ route('admin.locations') }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] font-medium transition">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Locations Hierarchy Table -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="px-6 py-4 border-b border-[#e7e7ea] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-[#1d1d1f]">National Geographic Hierarchy Catalogue</h2>
                    <span class="text-xs text-[#6e6e73]">Showing page {{ $locations->currentPage() }} of {{ $locations->lastPage() }} ({{ $locations->total() }} total entries)</span>
                </div>
                <span class="text-xs text-[#6e6e73] font-mono">PostGIS WGS-84 SRID 4326</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-[#f5f5f7] border-b border-[#e7e7ea] text-[#6e6e73] uppercase font-semibold text-[11px]">
                            <th class="py-3 px-4">Name (EN / AM / OM)</th>
                            <th class="py-3 px-3">Level</th>
                            <th class="py-3 px-3">Code / Slug</th>
                            <th class="py-3 px-3">Parent Location</th>
                            <th class="py-3 px-3">Coordinates</th>
                            <th class="py-3 px-3">References</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea]">
                        @forelse($locations as $loc)
                            @php
                                $refCount = $loc->referencedPropertiesCount();
                            @endphp
                            <tr class="hover:bg-[#f5f5f7]/70 transition" :class="!{{ $loc->is_active ? 'true' : 'false' }} ? 'bg-[#f5f5f7]/50 text-[#6e6e73]' : ''">
                                <!-- Names -->
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $loc->name_en }}</div>
                                    <div class="text-[11px] text-[#6e6e73] font-['Noto_Sans_Ethiopic']">{{ $loc->name_am ?? '—' }} &bull; {{ $loc->name_om ?? '—' }}</div>
                                </td>

                                <!-- Level -->
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                        {{ $loc->level === 'country' ? 'bg-purple-100 text-purple-900' : '' }}
                                        {{ $loc->level === 'region' ? 'bg-blue-100 text-blue-900' : '' }}
                                        {{ $loc->level === 'city' ? 'bg-[#dce8e2] text-[#315c50]' : '' }}
                                        {{ $loc->level === 'subcity' ? 'bg-[#dce8e2]/65 text-[#315c50]' : '' }}
                                        {{ $loc->level === 'neighborhood' ? 'bg-amber-100 text-amber-900' : '' }}
                                        {{ in_array($loc->level, ['zone', 'woreda', 'kebele']) ? 'bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]' : '' }}
                                    ">
                                        {{ $loc->level }}
                                    </span>
                                </td>

                                <!-- Code & Slug -->
                                <td class="py-3 px-3 font-mono">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $loc->code }}</div>
                                    <div class="text-[10px] text-[#6e6e73]">{{ $loc->slug }}</div>
                                </td>

                                <!-- Parent -->
                                <td class="py-3 px-3">
                                    @if($loc->parent)
                                        <div class="font-medium text-[#1d1d1f]">{{ $loc->parent->name_en }}</div>
                                        <span class="text-[10px] text-[#6e6e73] uppercase font-mono">{{ $loc->parent->level }}</span>
                                    @else
                                        <span class="text-[#6e6e73] italic">Root Entity</span>
                                    @endif
                                </td>

                                <!-- Coordinates -->
                                <td class="py-3 px-3 font-mono text-[11px] text-[#6e6e73]">
                                    @if($loc->latitude && $loc->longitude)
                                        <span>{{ number_format((float) $loc->latitude, 4) }}, {{ number_format((float) $loc->longitude, 4) }}</span>
                                    @else
                                        <span class="text-[#6e6e73]">—</span>
                                    @endif
                                </td>

                                <!-- References -->
                                <td class="py-3 px-3">
                                    @if($refCount > 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                            <span>🏠</span>
                                            <span>{{ $refCount }} properties</span>
                                        </span>
                                    @else
                                        <span class="text-[11px] text-[#6e6e73]">0 references</span>
                                    @endif
                                </td>

                                <!-- Active Status -->
                                <td class="py-3 px-3">
                                    @if($loc->is_active)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                            Active
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">
                                            Deactivated
                                        </span>
                                    @endif
                                </td>

                                <!-- Actions -->
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openDeactivateModal({{ $loc->id }}, '{{ addslashes($loc->name_en) }}', {{ $loc->is_active ? 'true' : 'false' }}, {{ $refCount }})"
                                        class="px-3 py-1 rounded-full text-xs font-semibold transition border cursor-pointer
                                            {{ $loc->is_active ? 'bg-white hover:bg-[#f5f5f7] text-amber-800 border-amber-200' : 'bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white border-[#315c50]/20' }}
                                        "
                                    >
                                        {{ $loc->is_active ? 'Deactivate' : 'Reactivate' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-[#6e6e73]">
                                    No administrative locations match the specified filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($locations->hasPages())
                <div class="px-6 py-3 border-t border-[#e7e7ea] bg-[#f5f5f7]/60">
                    {{ $locations->links() }}
                </div>
            @endif
        </div>

        <!-- Add Location Modal -->
        <div
            x-show="showAddModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1d1d1f]/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showAddModal = false"
                class="ere-panel max-w-lg w-full p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto"
            >
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">Add Administrative Location</h3>
                    <button type="button" @click="showAddModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.locations.store') }}" class="space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Administrative Level</label>
                            <select name="level" required class="ere-input w-full max-w-full min-w-0 truncate px-3 py-2 text-xs">
                                @foreach($levels as $lvl)
                                    @if($lvl !== 'country')
                                        <option value="{{ $lvl }}">{{ ucfirst($lvl) }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0">
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Parent Location</label>
                            <select name="parent_id" class="ere-input w-full max-w-full min-w-0 truncate px-3 py-2 text-xs">
                                <option value="">Select Parent...</option>
                                @foreach($candidateParents as $cp)
                                    <option value="{{ $cp->id }}">{{ \Illuminate\Support\Str::limit($cp->name_en, 40) }} ({{ strtoupper($cp->level) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Identifier Code (e.g. BOLE)</label>
                            <input type="text" name="code" required placeholder="e.g. GERJI" class="ere-input w-full px-3 py-2 text-xs font-mono uppercase">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">English Name</label>
                            <input type="text" name="name_en" required placeholder="e.g. Gerji" class="ere-input w-full px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Amharic Name (አማርኛ)</label>
                            <input type="text" name="name_am" placeholder="e.g. ገርጂ" class="ere-input w-full px-3 py-2 text-xs font-['Noto_Sans_Ethiopic']">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Afaan Oromo Name</label>
                            <input type="text" name="name_om" placeholder="e.g. Garjii" class="ere-input w-full px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Latitude</label>
                            <input type="number" step="any" name="latitude" placeholder="e.g. 8.9965" class="ere-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#1d1d1f] mb-1">Longitude</label>
                            <input type="number" step="any" name="longitude" placeholder="e.g. 38.8095" class="ere-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#e7e7ea]">
                        <button type="button" @click="showAddModal = false" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer">
                            Save Location
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Safe Deactivation Modal (SRS Section 176 Protection) -->
        <div
            x-show="showDeactivateModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1d1d1f]/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showDeactivateModal = false"
                class="ere-panel max-w-md w-full p-6 space-y-4 shadow-2xl"
            >
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]" x-text="deactivateIsActive ? 'Safe Deactivation' : 'Reactivate Location'"></h3>
                    <button type="button" @click="showDeactivateModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">&times;</button>
                </div>

                <form
                    method="POST"
                    :action="'/admin/locations/' + deactivateTargetId + '/deactivate'"
                    class="space-y-3.5 text-xs"
                >
                    @csrf

                    <div>
                        <span class="text-[#6e6e73]">Location:</span>
                        <div class="text-sm font-semibold text-[#1d1d1f]" x-text="deactivateTargetName"></div>
                    </div>

                    <template x-if="deactivateReferencedCount > 0">
                        <div class="p-3 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs space-y-1">
                            <div class="font-semibold">⚠️ Protected From Permanent Deletion</div>
                            <div class="text-[#6e6e73]">
                                This location is referenced by <strong class="text-[#1d1d1f]" x-text="deactivateReferencedCount"></strong> property records. It will be hidden from public selection while preserving all historical property links and audit trails.
                            </div>
                        </div>
                    </template>

                    <div>
                        <label class="block font-semibold text-[#1d1d1f] mb-1">Administrative Justification / Reason</label>
                        <textarea
                            name="reason"
                            x-model="deactivateReason"
                            required
                            rows="2"
                            placeholder="State reason for deactivation or status change..."
                            class="ere-input w-full px-3 py-2 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#e7e7ea]">
                        <button type="button" @click="showDeactivateModal = false" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="!deactivateReason"
                            class="px-5 py-2 rounded-full font-semibold text-xs transition cursor-pointer"
                            :class="deactivateIsActive ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-[#1d1d1f] hover:bg-[#315c50] text-white'"
                            x-text="deactivateIsActive ? 'Confirm Deactivation' : 'Confirm Reactivation'"
                        >
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
