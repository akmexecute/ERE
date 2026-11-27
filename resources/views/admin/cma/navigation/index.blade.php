<x-ere.dashboard-shell
    :title="__('Navigation & Footer Manager')"
    :subtitle="__('Configure header menus, footer columns, ordering, multilingual labels, and promotional badges.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#e7e7ea] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📊 {{ __('CMA Overview') }}
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📄 {{ __('Pages & Sections') }}
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🎨 {{ __('Visual Theme & Tokens') }}
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🖼️ {{ __('Media Library') }}
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-[#1d1d1f] text-white transition whitespace-nowrap">
            🧭 {{ __('Navigation & Footers') }}
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🚀 {{ __('Publishing & Approvals') }}
        </a>
    </div>

    @if(session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#1d1d1f] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Links Directory (Col 8) -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Header Links -->
            <div class="ere-panel overflow-hidden">
                <div class="p-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f]">🧭 {{ __('Header Main Navigation') }}</h3>
                    <span class="text-xs font-mono text-[#6e6e73]">{{ $headerLinks->count() }} links</span>
                </div>

                <div class="divide-y divide-[#e7e7ea]">
                    @forelse($headerLinks as $link)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] flex items-center justify-center font-mono font-semibold text-[11px] shrink-0">
                                    {{ $link->order_index }}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-semibold text-[#1d1d1f] flex flex-wrap items-center gap-2">
                                        <span>{{ $link->label_en }}</span>
                                        @if($link->label_am) <span class="text-[#6e6e73]">({{ $link->label_am }})</span> @endif
                                        @if($link->badge_text)
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-semibold bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]">
                                                {{ $link->badge_text }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#6e6e73] font-mono break-all">{{ $link->url }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('admin.cma.navigation.toggle', $link->uuid) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold transition {{ $link->is_enabled ? 'bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20' : 'bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]' }}"
                                    >
                                        {{ $link->is_enabled ? 'Enabled' : 'Disabled' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.cma.navigation.destroy', $link->uuid) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        onclick="return confirm('Delete this navigation link?')"
                                        class="px-2.5 py-1 rounded-full text-rose-600 hover:bg-rose-50 text-[11px] font-semibold transition"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-[#6e6e73]">No header navigation links configured.</div>
                    @endforelse
                </div>
            </div>

            <!-- Footer Links -->
            <div class="ere-panel overflow-hidden">
                <div class="p-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f]">📑 {{ __('Footer Columns Navigation') }}</h3>
                    <span class="text-xs font-mono text-[#6e6e73]">{{ $footerLinks->count() }} links</span>
                </div>

                <div class="divide-y divide-[#e7e7ea]">
                    @forelse($footerLinks as $link)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73] font-mono text-[10px] shrink-0">
                                    {{ $link->location }}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $link->label_en }}</div>
                                    <div class="text-[11px] text-[#6e6e73] font-mono break-all">{{ $link->url }}</div>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('admin.cma.navigation.destroy', $link->uuid) }}" class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    onclick="return confirm('Delete this link?')"
                                    class="px-2.5 py-1 rounded-full text-rose-600 hover:bg-rose-50 text-[11px] font-semibold transition"
                                >
                                    Delete
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-[#6e6e73]">No footer links configured.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Add Link Form (Col 4) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="ere-panel p-6">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f] border-b border-[#e7e7ea] pb-3 mb-4">
                    {{ __('Add Navigation Link') }}
                </h3>

                <form method="POST" action="{{ route('admin.cma.navigation.store') }}" class="space-y-4">
                    @csrf

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Location') }}</label>
                        <select name="location" class="ere-input w-full max-w-full min-w-0 truncate text-xs" required>
                            <option value="header">Header Main Menu</option>
                            <option value="footer_col2">Footer Col 2 (Marketplace Discovery)</option>
                            <option value="footer_col3">Footer Col 3 (Enterprise Operations)</option>
                            <option value="footer_col4">Footer Col 4 (Administration & Trust)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Label (English)') }}</label>
                        <input type="text" name="label_en" class="ere-input w-full text-xs" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Label (Amharic)') }}</label>
                        <input type="text" name="label_am" class="ere-input w-full text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Label (Afaan Oromoo)') }}</label>
                        <input type="text" name="label_om" class="ere-input w-full text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Destination URL') }}</label>
                        <input type="text" name="url" placeholder="/search or https://..." class="ere-input w-full text-xs font-mono" required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Target') }}</label>
                            <select name="target" class="ere-input w-full max-w-full min-w-0 truncate text-xs">
                                <option value="_self">Same Tab (_self)</option>
                                <option value="_blank">New Tab (_blank)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Badge') }}</label>
                            <input type="text" name="badge_text" placeholder="e.g. Pro, Stays" class="ere-input w-full text-xs">
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer"
                    >
                        ➕ {{ __('Add Link') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
