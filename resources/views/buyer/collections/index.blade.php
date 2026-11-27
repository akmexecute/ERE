<x-app-layout>
    <x-slot name="title">Private Collections — Ethiopian Real Estate Marketplace</x-slot>

    <div
        x-data="{ createModalOpen: false }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 text-[#1d1d1f]"
    >
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                    <a href="{{ url('/search') }}" class="text-[#315c50] hover:underline font-medium">Marketplace</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">Collections</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#1d1d1f]">
                    Private Property Collections
                </h1>
                <p class="text-xs text-[#6e6e73] mt-1">
                    Curate and organize properties into private or shared project folders with personal evaluation notes.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="createModalOpen = true"
                    class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                >
                    <span>➕</span>
                    <span>New Collection</span>
                </button>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-[18px] bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($collections->isEmpty())
            <div class="ere-panel p-12 text-center max-w-md mx-auto space-y-4 my-8">
                <div class="w-16 h-16 rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-3xl mx-auto">
                    📁
                </div>
                <h2 class="text-lg font-bold text-[#1d1d1f]">No Collections Yet</h2>
                <p class="text-xs text-[#6e6e73] leading-relaxed">
                    Create custom collections like "Bole Family Villas", "Commercial Investments", or "Shortlisted Rentals" to organize your research.
                </p>
                <div class="pt-2">
                    <button
                        type="button"
                        @click="createModalOpen = true"
                        class="px-6 py-2.5 rounded-full bg-[#1d1d1f] text-white text-xs font-semibold hover:bg-[#315c50] transition cursor-pointer"
                    >
                        Create Your First Collection
                    </button>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($collections as $col)
                    <div class="ere-panel p-6 flex flex-col justify-between hover:shadow-md transition space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="px-2.5 py-0.5 rounded-full {{ $col->is_private ? 'bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]' : 'bg-[#dce8e2] text-[#315c50]' }} font-medium">
                                    {{ $col->is_private ? '🔒 Private' : '🌐 Public' }}
                                </span>
                                <span class="text-[#6e6e73] font-medium">
                                    {{ $col->items_count }} {{ Str::plural('item', $col->items_count) }}
                                </span>
                            </div>

                            <h3 class="text-base font-bold text-[#1d1d1f] leading-snug">
                                <a href="{{ route('collections.show', $col->uuid) }}" class="hover:text-[#315c50] transition">
                                    {{ $col->name }}
                                </a>
                            </h3>

                            @if($col->description)
                                <p class="text-xs text-[#6e6e73] line-clamp-2">
                                    {{ $col->description }}
                                </p>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-[#e7e7ea] flex items-center justify-between text-xs">
                            <span class="text-[#6e6e73] text-[11px]">
                                {{ $col->created_at->format('M d, Y') }}
                            </span>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('collections.destroy', $col->uuid) }}" onsubmit="return confirm('Delete this collection?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#6e6e73] hover:text-rose-600 transition" title="Delete Collection">
                                        🗑️
                                    </button>
                                </form>

                                <a
                                    href="{{ route('collections.show', $col->uuid) }}"
                                    class="px-3.5 py-1.5 rounded-full bg-[#dce8e2] hover:bg-[#315c50] hover:text-white text-[#315c50] font-semibold transition"
                                >
                                    Open →
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Create Collection Modal -->
        <div
            x-show="createModalOpen"
            x-cloak
            @keydown.escape.window="createModalOpen = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/45 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="createModalOpen = false"
                class="ere-panel max-w-md w-full p-6 text-left shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#1d1d1f] flex items-center gap-1.5">
                        <span>📁</span>
                        <span>Create New Collection</span>
                    </h3>
                    <button type="button" @click="createModalOpen = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg">✕</button>
                </div>

                <form method="POST" action="{{ route('collections.store') }}" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-[#1d1d1f] mb-1">Collection Name</label>
                        <input
                            type="text"
                            name="name"
                            required
                            maxlength="120"
                            placeholder="e.g. Bole Medhanialem 4-Bed Shortlist"
                            class="w-full ere-input text-xs py-2 px-3"
                        >
                    </div>

                    <div>
                        <label class="block font-semibold text-[#1d1d1f] mb-1">Description (Optional)</label>
                        <textarea
                            name="description"
                            rows="2"
                            maxlength="255"
                            placeholder="Brief purpose of this collection..."
                            class="w-full ere-input text-xs p-2.5"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            name="is_private"
                            value="1"
                            checked
                            id="is_private"
                            class="rounded border-[#e7e7ea] accent-[#315c50] text-[#315c50] focus:ring-[#315c50]"
                        >
                        <label for="is_private" class="text-[#1d1d1f] cursor-pointer">
                            Keep collection private (only visible to you)
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] hover:bg-[#ece8df] text-[#1d1d1f] font-semibold">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition">
                            Create Collection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
