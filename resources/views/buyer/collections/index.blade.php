<x-ere.dashboard-shell
    :title="__('Private Property Collections')"
    :subtitle="__('Curate and organize properties into private or shared project folders with personal evaluation notes.')"
    activeWorkspace="personal"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => 'Marketplace', 'url' => url('/search')],
        ['label' => __('Collections')]
    ]"
>
    <x-slot:actions>
        <button
            type="button"
            @click="window.dispatchEvent(new CustomEvent('open-create-collection-modal'))"
            class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs cursor-pointer whitespace-nowrap"
        >
            <x-ere.icon name="plus" />
            <span>{{ __('New Collection') }}</span>
        </button>
    </x-slot:actions>

    <div
        x-data="{ createModalOpen: false }"
        @open-create-collection-modal.window="createModalOpen = true"
        class="space-y-6 text-[var(--ink)]"
    >
            @if (session('success'))
                <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if($collections->isEmpty())
                <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                    <div class="w-16 h-16 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center mx-auto">
                        <x-ere.icon name="folder" />
                    </div>
                    <h2 class="text-lg font-bold text-[var(--ink)] font-display">No Collections Yet</h2>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        Create custom collections like "Bole Family Villas", "Commercial Investments", or "Shortlisted Rentals" to organize your research.
                    </p>
                    <div class="pt-2">
                        <button
                            type="button"
                            @click="createModalOpen = true"
                            class="btn btn-primary haven-btn-press cursor-pointer"
                        >
                            Create Your First Collection
                        </button>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                    @foreach($collections as $col)
                        <div class="haven-card haven-card-hover p-6 flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="px-2.5 py-0.5 rounded-full inline-flex items-center gap-1 {{ $col->is_private ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : 'bg-[var(--accent-soft)] text-[var(--accent)]' }} font-medium">
                                        <x-ere.icon :name="$col->is_private ? 'lock' : 'globe'" />
                                        <span>{{ $col->is_private ? 'Private' : 'Public' }}</span>
                                    </span>
                                    <span class="text-[var(--muted)] font-medium">
                                        {{ $col->items_count }} {{ Str::plural('item', $col->items_count) }}
                                    </span>
                                </div>

                                <h3 class="text-base font-bold text-[var(--ink)] leading-snug">
                                    <a href="{{ route('collections.show', $col->uuid) }}" class="hover:text-[var(--accent)] transition">
                                        {{ $col->name }}
                                    </a>
                                </h3>

                                @if($col->description)
                                    <p class="text-xs text-[var(--muted)] line-clamp-2">
                                        {{ $col->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs">
                                <span class="text-[var(--muted)] text-[11px]">
                                    {{ $col->created_at->format('M d, Y') }}
                                </span>

                                <div class="flex items-center gap-2.5">
                                    <form method="POST" action="{{ route('collections.destroy', $col->uuid) }}" onsubmit="return confirm('Delete this collection?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[var(--muted)] hover:text-rose-600 transition inline-flex items-center cursor-pointer" title="Delete Collection" aria-label="Delete Collection">
                                            <x-ere.icon name="trash" />
                                        </button>
                                    </form>

                                    <a
                                        href="{{ route('collections.show', $col->uuid) }}"
                                        class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] hover:text-white text-[var(--accent)] font-semibold transition haven-btn-press"
                                    >
                                        Open →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Create Collection Modal -->
        <div
            x-show="createModalOpen"
            x-cloak
            @keydown.escape.window="createModalOpen = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="createModalOpen = false"
                class="haven-card haven-modal-in max-w-md w-full p-6 text-left shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-[var(--ink)] font-display flex items-center gap-1.5">
                        <x-ere.icon name="folder" class="text-[var(--accent)]" />
                        <span>Create New Collection</span>
                    </h3>
                    <button type="button" @click="createModalOpen = false" aria-label="Close modal" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center cursor-pointer"><x-ere.icon name="x" /></button>
                </div>

                <form method="POST" action="{{ route('collections.store') }}" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1.5">Collection Name</label>
                        <input
                            type="text"
                            name="name"
                            required
                            maxlength="120"
                            placeholder="e.g. Bole Medhanialem 4-Bed Shortlist"
                            class="haven-input text-xs"
                        >
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1.5">Description (Optional)</label>
                        <textarea
                            name="description"
                            rows="2"
                            maxlength="255"
                            placeholder="Brief purpose of this collection..."
                            class="haven-textarea text-xs"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            name="is_private"
                            value="1"
                            checked
                            id="is_private"
                            class="rounded border-[var(--line)] accent-[var(--accent)]"
                        >
                        <label for="is_private" class="text-[var(--ink)] cursor-pointer">
                            Keep collection private (only visible to you)
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="createModalOpen = false" class="btn haven-btn-press text-xs">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs">
                            Create Collection
                        </button>
                    </div>
                </form>
        </div>
    </div>
</x-ere.dashboard-shell>
