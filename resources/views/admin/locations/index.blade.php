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
        class="bg-[var(--bg)] min-h-screen"
    >
        <!-- Full-Width Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <div class="flex flex-wrap items-end justify-between gap-6 haven-reveal">
                    <div class="min-w-0">
                        <nav class="haven-breadcrumb mb-3 text-white/75">
                            <a href="{{ url('/admin/dashboard') }}" class="hover:text-white transition-colors">Admin Operations</a>
                            <span class="text-white/40">/</span>
                            <span class="text-white font-semibold">Module 02: Locations &amp; GIS</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display tracking-tight text-white">
                            Ethiopian Administrative Location Hierarchy
                        </h1>
                        <p class="text-sm text-white/75 mt-1.5 max-w-3xl">
                            Manage 8-level national hierarchy: Country → Region → Zone → City → Sub-city → Woreda → Kebele → Neighborhood. Referenced locations are protected from permanent deletion.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <button
                            type="button"
                            @click="showAddModal = true"
                            class="btn btn-primary haven-btn-press inline-flex items-center gap-2 text-xs cursor-pointer"
                        >
                            <span>+</span>
                            <span>Add Location</span>
                        </button>
                        <a
                            href="{{ url('/search') }}"
                            target="_blank"
                            class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 text-xs"
                        >
                            Marketplace Map ↗
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-6">

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-[var(--accent)] text-xs font-semibold flex items-center gap-2 haven-fade">
                <span class="text-sm">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-900 dark:text-rose-200 text-xs font-medium space-y-1 haven-fade">
                <p class="font-bold">Error:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="haven-card p-4 space-y-3.5 haven-reveal">
            <form method="GET" action="{{ route('admin.locations') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <!-- Search Input -->
                <div class="relative w-full sm:w-80">
                    <input
                        type="text"
                        name="search"
                        value="{{ $currentSearch }}"
                        placeholder="Search name, code, or slug..."
                        class="haven-input w-full pl-9 pr-4 py-2 text-xs"
                    >
                    <span class="absolute left-3 top-2.5 text-[var(--muted)]">🔍</span>
                </div>

                <!-- Level & Status Filter Selectors -->
                <div class="flex items-center gap-2 w-full sm:w-auto flex-wrap">
                    <select name="level" class="haven-select px-3 py-2 text-xs">
                        <option value="all" {{ $currentLevel === 'all' ? 'selected' : '' }}>All Levels</option>
                        @foreach($levels as $lvl)
                            <option value="{{ $lvl }}" {{ $currentLevel === $lvl ? 'selected' : '' }}>
                                Level: {{ ucfirst($lvl) }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="haven-select px-3 py-2 text-xs">
                        <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Status</option>
                        <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active Only</option>
                        <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Deactivated Only</option>
                    </select>

                    <button type="submit" class="btn btn-primary haven-btn-press">
                        Filter
                    </button>
                    @if($currentSearch || $currentLevel !== 'all' || $currentStatus !== 'all')
                        <a href="{{ route('admin.locations') }}" class="btn haven-btn-press">
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Locations Hierarchy Table -->
        <div class="haven-table-wrap haven-reveal">
            <div class="px-6 py-4 border-b border-[var(--line)] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold font-display text-[var(--ink)]">National Geographic Hierarchy Catalogue</h2>
                    <span class="text-xs text-[var(--muted)]">Showing page {{ $locations->currentPage() }} of {{ $locations->lastPage() }} ({{ $locations->total() }} total entries)</span>
                </div>
                <span class="text-xs text-[var(--muted)] font-mono">PostGIS WGS-84 SRID 4326</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold text-[11px]">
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
                    <tbody class="divide-y divide-[var(--line)]">
                        @forelse($locations as $loc)
                            @php
                                $refCount = $loc->referencedPropertiesCount();
                            @endphp
                            <tr class="hover:bg-[var(--surface-2)]/70 transition" :class="!{{ $loc->is_active ? 'true' : 'false' }} ? 'bg-[var(--surface-2)]/50 text-[var(--muted)]' : ''">
                                <!-- Names -->
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-[var(--ink)]">{{ $loc->name_en }}</div>
                                    <div class="text-[11px] text-[var(--muted)] font-['Noto_Sans_Ethiopic']">{{ $loc->name_am ?? '—' }} &bull; {{ $loc->name_om ?? '—' }}</div>
                                </td>

                                <!-- Level -->
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                        {{ $loc->level === 'country' ? 'bg-purple-100 dark:bg-purple-950/40 text-purple-900 dark:text-purple-300' : '' }}
                                        {{ $loc->level === 'region' ? 'bg-blue-100 dark:bg-blue-950/40 text-blue-900 dark:text-blue-300' : '' }}
                                        {{ $loc->level === 'city' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : '' }}
                                        {{ $loc->level === 'subcity' ? 'bg-[var(--accent-soft)]/65 text-[var(--accent)]' : '' }}
                                        {{ $loc->level === 'neighborhood' ? 'bg-amber-100 dark:bg-amber-950/40 text-amber-900 dark:text-amber-300' : '' }}
                                        {{ in_array($loc->level, ['zone', 'woreda', 'kebele']) ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : '' }}
                                    ">
                                        {{ $loc->level }}
                                    </span>
                                </td>

                                <!-- Code & Slug -->
                                <td class="py-3 px-3 font-mono">
                                    <div class="font-semibold text-[var(--ink)]">{{ $loc->code }}</div>
                                    <div class="text-[10px] text-[var(--muted)]">{{ $loc->slug }}</div>
                                </td>

                                <!-- Parent -->
                                <td class="py-3 px-3">
                                    @if($loc->parent)
                                        <div class="font-medium text-[var(--ink)]">{{ $loc->parent->name_en }}</div>
                                        <span class="text-[10px] text-[var(--muted)] uppercase font-mono">{{ $loc->parent->level }}</span>
                                    @else
                                        <span class="text-[var(--muted)] italic">Root Entity</span>
                                    @endif
                                </td>

                                <!-- Coordinates -->
                                <td class="py-3 px-3 font-mono text-[11px] text-[var(--muted)]">
                                    @if($loc->latitude && $loc->longitude)
                                        <span>{{ number_format((float) $loc->latitude, 4) }}, {{ number_format((float) $loc->longitude, 4) }}</span>
                                    @else
                                        <span class="text-[var(--muted)]">—</span>
                                    @endif
                                </td>

                                <!-- References -->
                                <td class="py-3 px-3">
                                    @if($refCount > 0)
                                        <span class="haven-pill text-[10px] inline-flex items-center gap-1">
                                            <span>🏠</span>
                                            <span>{{ $refCount }} properties</span>
                                        </span>
                                    @else
                                        <span class="text-[11px] text-[var(--muted)]">0 references</span>
                                    @endif
                                </td>

                                <!-- Active Status -->
                                <td class="py-3 px-3">
                                    @if($loc->is_active)
                                        <span class="haven-pill text-[10px]">
                                            Active
                                        </span>
                                    @else
                                        <span class="haven-pill-neutral text-[10px]">
                                            Deactivated
                                        </span>
                                    @endif
                                </td>

                                <!-- Actions -->
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openDeactivateModal({{ $loc->id }}, '{{ addslashes($loc->name_en) }}', {{ $loc->is_active ? 'true' : 'false' }}, {{ $refCount }})"
                                        class="px-3 py-1 rounded-full text-xs font-semibold transition border cursor-pointer haven-btn-press
                                            {{ $loc->is_active ? 'bg-[var(--surface)] hover:bg-[var(--surface-2)] text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800/50' : 'bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white border-[var(--accent)]/20' }}
                                        "
                                    >
                                        {{ $loc->is_active ? 'Deactivate' : 'Reactivate' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-[var(--muted)]">
                                    No administrative locations match the specified filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($locations->hasPages())
                <div class="px-6 py-3 border-t border-[var(--line)] bg-[var(--surface-2)]/60">
                    {{ $locations->links() }}
                </div>
            @endif
        </div>

        <!-- Add Location Modal -->
        <div
            x-show="showAddModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showAddModal = false"
                class="haven-card max-w-lg w-full p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto haven-modal-in"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-semibold font-display text-[var(--ink)]">Add Administrative Location</h3>
                    <button type="button" @click="showAddModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.locations.store') }}" class="space-y-3.5 text-xs">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="block font-semibold text-[var(--ink)] mb-1">Administrative Level</label>
                            <select name="level" required class="haven-select w-full max-w-full min-w-0 truncate px-3 py-2 text-xs">
                                @foreach($levels as $lvl)
                                    @if($lvl !== 'country')
                                        <option value="{{ $lvl }}">{{ ucfirst($lvl) }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0">
                            <label class="block font-semibold text-[var(--ink)] mb-1">Parent Location</label>
                            <select name="parent_id" class="haven-select w-full max-w-full min-w-0 truncate px-3 py-2 text-xs">
                                <option value="">Select Parent...</option>
                                @foreach($candidateParents as $cp)
                                    <option value="{{ $cp->id }}">{{ \Illuminate\Support\Str::limit($cp->name_en, 40) }} ({{ strtoupper($cp->level) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Identifier Code (e.g. BOLE)</label>
                            <input type="text" name="code" required placeholder="e.g. GERJI" class="haven-input w-full px-3 py-2 text-xs font-mono uppercase">
                        </div>
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">English Name</label>
                            <input type="text" name="name_en" required placeholder="e.g. Gerji" class="haven-input w-full px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Amharic Name (አማርኛ)</label>
                            <input type="text" name="name_am" placeholder="e.g. ገርጂ" class="haven-input w-full px-3 py-2 text-xs font-['Noto_Sans_Ethiopic']">
                        </div>
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Afaan Oromo Name</label>
                            <input type="text" name="name_om" placeholder="e.g. Garjii" class="haven-input w-full px-3 py-2 text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Latitude</label>
                            <input type="number" step="any" name="latitude" placeholder="e.g. 8.9965" class="haven-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Longitude</label>
                            <input type="number" step="any" name="longitude" placeholder="e.g. 38.8095" class="haven-input w-full px-3 py-2 text-xs font-mono">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button type="button" @click="showAddModal = false" class="btn haven-btn-press">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press">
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
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showDeactivateModal = false"
                class="haven-card max-w-md w-full p-6 space-y-4 shadow-2xl haven-modal-in"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-semibold font-display text-[var(--ink)]" x-text="deactivateIsActive ? 'Safe Deactivation' : 'Reactivate Location'"></h3>
                    <button type="button" @click="showDeactivateModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <form
                    method="POST"
                    :action="'/admin/locations/' + deactivateTargetId + '/deactivate'"
                    class="space-y-3.5 text-xs"
                >
                    @csrf

                    <div>
                        <span class="text-[var(--muted)]">Location:</span>
                        <div class="text-sm font-semibold text-[var(--ink)]" x-text="deactivateTargetName"></div>
                    </div>

                    <template x-if="deactivateReferencedCount > 0">
                        <div class="haven-card-muted p-3 text-[var(--ink)] text-xs space-y-1">
                            <div class="font-semibold">⚠️ Protected From Permanent Deletion</div>
                            <div class="text-[var(--muted)]">
                                This location is referenced by <strong class="text-[var(--ink)]" x-text="deactivateReferencedCount"></strong> property records. It will be hidden from public selection while preserving all historical property links and audit trails.
                            </div>
                        </div>
                    </template>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">Administrative Justification / Reason</label>
                        <textarea
                            name="reason"
                            x-model="deactivateReason"
                            required
                            rows="2"
                            placeholder="State reason for deactivation or status change..."
                            class="haven-textarea w-full px-3 py-2 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button type="button" @click="showDeactivateModal = false" class="btn haven-btn-press">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="!deactivateReason"
                            class="px-5 py-2 rounded-full font-semibold text-xs transition cursor-pointer haven-btn-press disabled:opacity-50"
                            :class="deactivateIsActive ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-[var(--ink)] hover:bg-[var(--accent)] text-[var(--surface)]'"
                            x-text="deactivateIsActive ? 'Confirm Deactivation' : 'Confirm Reactivation'"
                        >
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
