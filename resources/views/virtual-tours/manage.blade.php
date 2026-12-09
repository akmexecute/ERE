<x-app-layout>
    <div
        x-data="{
            showAddSceneModal: false,
            showAddHotspotModal: false,
            selectedSourceSceneId: {{ $tour?->scenes?->first()?->id ?? 'null' }}
        }"
        class="ere-dashboard-theme bg-[var(--bg)] min-h-screen pb-12 text-[var(--ink)]"
    >
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-1.5">
                    <nav class="haven-breadcrumb mb-0">
                        <a href="{{ route('dashboard') }}">Dashboard</a>
                        <span>/</span>
                        <a href="{{ route('listings.show', $property->listing?->slug ?? $property->id) }}">Property #{{ $property->id }}</a>
                        <span>/</span>
                        <span class="font-semibold">360° Virtual Tour Studio</span>
                    </nav>
                    <h1 class="font-display text-2xl sm:text-4xl font-extrabold text-white tracking-tight">Virtual Tour Workspace</h1>
                    <p class="text-xs sm:text-sm text-white/80">Property: <strong class="text-white">{{ $property->title_en }}</strong> &middot; Sub-city: {{ $property->neighborhood?->name_en ?? 'Addis Ababa' }}</p>
                </div>

                @if($tour)
                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ route('virtual-tours.show', $tour->uuid) }}"
                            target="_blank"
                            class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5"
                        >
                            <span>🌐</span> View Public 360° Tour &rarr;
                        </a>
                    </div>
                @endif
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

            @if(session('success'))
                <div class="p-3.5 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-xs text-[var(--accent)] font-semibold haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if(! $tour)
                <!-- Step 1: Create Virtual Tour Header -->
                <div class="haven-card haven-reveal p-8 max-w-xl mx-auto space-y-5">
                    <div class="text-center space-y-2">
                        <div class="text-4xl">📸</div>
                        <h2 class="font-display text-xl font-semibold text-[var(--ink)]">Enable 360° Virtual Tour for this Property</h2>
                        <p class="text-xs text-[var(--muted)]">Create an interactive room-to-room walkthrough with equirectangular panoramas.</p>
                    </div>

                    <form method="POST" action="{{ route('virtual-tours.store', $property) }}" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1.5">Tour Title:</label>
                            <input type="text" name="title" value="{{ $property->title_en }} - 360° Virtual Tour" required class="haven-input text-xs">
                        </div>

                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1.5">Brief Description (Optional):</label>
                            <textarea name="description" rows="2" placeholder="Experience the spacious living room, master suite, and balcony views..." class="haven-textarea text-xs"></textarea>
                        </div>

                        <div class="pt-3 border-t border-[var(--line)]">
                            <button type="submit" class="w-full btn btn-primary haven-btn-press text-xs cursor-pointer">
                                Create Tour Workspace &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <!-- Step 2: Manage Tour Scenes & Hotspots -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                    <!-- Left: Scenes List (8 cols) -->
                    <div class="lg:col-span-8 space-y-6">
                        <div class="haven-card haven-reveal p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[var(--line)]">
                                <div>
                                    <h2 class="font-display text-lg font-semibold text-[var(--ink)]">Room Scenes ({{ $tour->scenes->count() }})</h2>
                                    <p class="text-xs text-[var(--muted)]">Add equirectangular 360° panorama images for each room.</p>
                                </div>
                                <button
                                    type="button"
                                    @click="showAddSceneModal = true"
                                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                                >
                                    + Upload Room Scene
                                </button>
                            </div>

                            <div class="haven-stagger grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @forelse($tour->scenes as $scene)
                                    <div class="haven-card-hover overflow-hidden bg-[var(--surface-2)] flex flex-col justify-between">
                                        <div class="relative h-36 bg-[#0e2238]">
                                            <img src="{{ asset('storage/' . $scene->panorama_image_path) }}" alt="{{ $scene->room_name }}" class="w-full h-full object-cover">
                                            <div class="absolute top-2 left-2 px-2.5 py-0.5 rounded-full bg-black/75 backdrop-blur-xs text-white text-[10px] font-mono">
                                                {{ $scene->room_name }}
                                            </div>
                                            @if($scene->is_default_entry)
                                                <div class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-[var(--accent)] text-white text-[10px] font-bold">
                                                    Entry Scene
                                                </div>
                                            @endif
                                        </div>

                                        <div class="p-3.5 space-y-2 text-xs">
                                            <div class="flex items-center justify-between text-[11px] text-[var(--muted)]">
                                                <span>Hotspots linked: <strong class="text-[var(--ink)]">{{ $scene->hotspots->count() }}</strong></span>
                                                <span>Order: {{ $scene->sort_order }}</span>
                                            </div>

                                            <div class="pt-2 border-t border-[var(--line)] flex items-center justify-between">
                                                <button
                                                    type="button"
                                                    @click="selectedSourceSceneId = {{ $scene->id }}; showAddHotspotModal = true"
                                                    class="text-xs text-[var(--accent)] font-semibold hover:underline cursor-pointer"
                                                >
                                                    + Link Hotspot
                                                </button>

                                                <form method="POST" action="{{ route('virtual-tours.scenes.destroy', $scene) }}" onsubmit="return confirm('Delete this room scene?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-medium cursor-pointer">
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-2 p-8 text-center haven-card-muted border-dashed text-[var(--muted)] text-xs">
                                        No room scenes uploaded yet. Click "+ Upload Room Scene" to add your first 360° panorama image.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Hotspots Network Overview -->
                        @if($tour->scenes->count() > 1)
                            <div class="haven-card haven-reveal p-6 space-y-3">
                                <h3 class="font-display text-base font-semibold text-[var(--ink)]">Room-to-Room Navigation Hotspots</h3>
                                <div class="divide-y divide-[var(--line)] text-xs">
                                    @foreach($tour->scenes as $scene)
                                        @foreach($scene->hotspots as $hotspot)
                                            <div class="py-2 flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-semibold text-[var(--ink)]">{{ $scene->room_name }}</span>
                                                    <span class="text-[var(--muted)]">&rarr;</span>
                                                    <span class="font-semibold text-[var(--accent)]">{{ $hotspot->targetScene?->room_name ?? 'Target Room' }}</span>
                                                    <span class="text-[var(--muted)] text-[11px]">({{ $hotspot->title }})</span>
                                                </div>
                                                <span class="font-mono text-[var(--muted)] text-[10px]">
                                                    Pitch: {{ $hotspot->pitch }}°, Yaw: {{ $hotspot->yaw }}°
                                                </span>
                                            </div>
                                        @endforeach
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Right: Tour Details & Public Preview (4 cols) -->
                    <div class="lg:col-span-4 space-y-4">
                        <div class="haven-card haven-reveal p-5 space-y-3">
                            <h3 class="font-display text-base font-semibold text-[var(--ink)]">Public Access Status</h3>
                            <div class="p-3.5 rounded-[16px] bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-xs text-[var(--accent)] space-y-1">
                                <div class="font-bold">Public Viewing Granted</div>
                                <div>Anyone visiting the platform can view this tour without requiring authentication or a subscription.</div>
                            </div>

                            <div class="text-xs space-y-1 pt-2 border-t border-[var(--line)] text-[var(--muted)]">
                                <div>Tour UUID: <span class="font-mono text-[11px] text-[var(--ink)] break-all">{{ $tour->uuid }}</span></div>
                                <div>Created: {{ $tour->created_at->format('d M Y') }}</div>
                            </div>

                            <a
                                href="{{ route('virtual-tours.show', $tour->uuid) }}"
                                target="_blank"
                                class="w-full btn btn-primary haven-btn-press text-center justify-center text-xs"
                            >
                                Open Interactive Viewer &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Upload Room Scene Modal -->
                <div
                    x-show="showAddSceneModal"
                    x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
                >
                    <div class="haven-card haven-modal-in max-w-md w-full p-6 space-y-4 shadow-xl" @click.outside="showAddSceneModal = false">
                        <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                            <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Upload Room Panorama</h3>
                            <button type="button" @click="showAddSceneModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                        </div>

                        <form method="POST" action="{{ route('virtual-tours.scenes.store', $tour) }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">Room Name:</label>
                                <input type="text" name="room_name" required placeholder="e.g. Master Bedroom, Balcony, Living Room" class="haven-input text-xs">
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">Equirectangular 360° Photo (JPG, PNG, WebP):</label>
                                <input type="file" name="panorama_file" accept="image/*" required class="w-full text-xs text-[var(--muted)] file:mr-4 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[var(--accent-soft)] file:text-[var(--accent)] hover:file:opacity-90">
                                <div class="text-[10px] text-[var(--muted)] mt-1">Recommended 2:1 aspect ratio (e.g. 4096x2048, 6000x3000). Max 25MB.</div>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1.5">Initial Pitch (-90° to 90°):</label>
                                    <input type="number" step="0.1" name="initial_pitch" value="0.0" class="haven-input text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1.5">Initial Yaw (-180° to 180°):</label>
                                    <input type="number" step="0.1" name="initial_yaw" value="0.0" class="haven-input text-xs font-mono">
                                </div>
                            </div>

                            <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                                <button type="button" @click="showAddSceneModal = false" class="btn haven-btn-press text-xs cursor-pointer">Cancel</button>
                                <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">Upload Scene</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Add Hotspot Modal -->
                <div
                    x-show="showAddHotspotModal"
                    x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
                >
                    <div class="haven-card haven-modal-in max-w-md w-full p-6 space-y-4 shadow-xl" @click.outside="showAddHotspotModal = false">
                        <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                            <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Link Navigation Hotspot</h3>
                            <button type="button" @click="showAddHotspotModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                        </div>

                        <template x-if="selectedSourceSceneId">
                            <form :action="'/virtual-tour-scenes/' + selectedSourceSceneId + '/hotspots'" method="POST" class="space-y-3 text-xs">
                                @csrf
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1.5">Target Room Scene:</label>
                                    <select name="target_scene_id" required class="haven-select text-xs">
                                        <option value="">-- Select Destination Room --</option>
                                        @foreach($tour->scenes as $s)
                                            <option value="{{ $s->id }}">{{ $s->room_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1.5">Hotspot Label (Tooltip):</label>
                                    <input type="text" name="title" placeholder="e.g. Walk to Kitchen" class="haven-input text-xs">
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block font-semibold text-[var(--ink)] mb-1.5">Pitch (-90° to 90°):</label>
                                        <input type="number" step="0.5" name="pitch" value="-5.0" required class="haven-input text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-[var(--ink)] mb-1.5">Yaw (-180° to 180°):</label>
                                        <input type="number" step="0.5" name="yaw" value="30.0" required class="haven-input text-xs font-mono">
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-[var(--line)] flex justify-end gap-2">
                                    <button type="button" @click="showAddHotspotModal = false" class="btn haven-btn-press text-xs cursor-pointer">Cancel</button>
                                    <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">Add Hotspot</button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>

            @endif

        </div>
    </div>
</x-app-layout>

