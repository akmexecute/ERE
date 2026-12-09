@php
    $updateUrlTemplate = route('admin.cma.navigation.update', '__UUID__');
    $reopenEditUuid = old('_edit_uuid');
    $initialEditForm = [
        'uuid' => (string) ($reopenEditUuid ?? ''),
        'location' => (string) old('location', $activeZone),
        'label_en' => (string) old('label_en', ''),
        'label_am' => (string) old('label_am', ''),
        'label_om' => (string) old('label_om', ''),
        'url' => (string) old('url', ''),
        'target' => (string) old('target', '_self'),
        'badge_text' => (string) old('badge_text', ''),
        'badge_variant' => (string) old('badge_variant', ''),
        'order_index' => old('order_index', ''),
        'is_enabled' => filter_var(old('is_enabled', true), FILTER_VALIDATE_BOOLEAN),
    ];
    $addOld = ! $reopenEditUuid && old('label_en') !== null;
    $footerDefaultZone = \App\Domains\CMA\Models\CmaNavigation::LOCATION_FOOTER_COL1;
@endphp

<x-ere.dashboard-shell
    :title="__('Navigation & Footer Manager')"
    :subtitle="__('Configure top header links and customize footer rows (1–2), columns (1–4), titles, and links.')"
    activeNav="admin_cma"
>
    <x-slot name="actions">
        <a
            href="{{ url('/') }}"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[var(--surface)] hover:bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)] text-xs font-semibold transition whitespace-nowrap"
        >
            <span>{{ __('Preview Live Site') }}</span>
            <span aria-hidden="true">↗</span>
        </a>
    </x-slot>

    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="bar-chart-2" />
            <span>{{ __('CMA Overview') }}</span>
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="file-text" />
            <span>{{ __('Pages & Sections') }}</span>
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="palette" />
            <span>{{ __('Visual Theme & Tokens') }}</span>
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="image" />
            <span>{{ __('Media Library') }}</span>
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] text-[var(--surface)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="compass" />
            <span>{{ __('Navigation & Footers') }}</span>
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="send" />
            <span>{{ __('Publishing & Approvals') }}</span>
        </a>
    </div>

    @if(session('status'))
        <div class="mb-5 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--ink)] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="haven-fade mb-5 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
            <div class="font-semibold">{{ __('Please fix the following validation error(s):') }}</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div
        x-data="{
            editOpen: @js((bool) $reopenEditUuid),
            editActionBase: @js($updateUrlTemplate),
            editForm: @js($initialEditForm),
            openEdit(item) {
                this.editForm = {
                    uuid: item.uuid,
                    location: item.location,
                    label_en: item.label_en || '',
                    label_am: item.label_am || '',
                    label_om: item.label_om || '',
                    url: item.url || '',
                    target: item.target || '_self',
                    badge_text: item.badge_text || '',
                    badge_variant: item.badge_variant || '',
                    order_index: item.order_index || 1,
                    is_enabled: Boolean(item.is_enabled),
                };
                this.editOpen = true;
            },
            closeEdit() {
                this.editOpen = false;
            },
            applyPresetToEdit(event) {
                const option = event.target.selectedOptions[0];
                if (!option || !option.dataset.url) {
                    return;
                }
                this.editForm.url = option.dataset.url;
                if (!this.editForm.label_en) {
                    this.editForm.label_en = option.dataset.en || '';
                }
                if (!this.editForm.label_am && option.dataset.am) {
                    this.editForm.label_am = option.dataset.am;
                }
                if (!this.editForm.label_om && option.dataset.om) {
                    this.editForm.label_om = option.dataset.om;
                }
                event.target.value = '';
            }
        }"
        @keydown.escape.window="closeEdit()"
        class="space-y-6"
    >
        <!-- Top Mode Switch: Header vs Footer Grid Builder -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 haven-stagger">
            <a
                href="{{ route('admin.cma.navigation.index', ['zone' => \App\Domains\CMA\Models\CmaNavigation::LOCATION_HEADER]) }}"
                class="haven-card-hover p-4 transition flex items-center justify-between gap-3 {{ $activeSection === 'header' ? 'ring-2 ring-[var(--accent)] bg-[var(--surface)]' : 'bg-[var(--surface)]/80 hover:bg-[var(--surface)]' }}"
            >
                <div>
                    <div class="text-xs font-semibold text-[var(--ink)]">{{ __('Header Navigation') }}</div>
                    <div class="text-[11px] text-[var(--muted)]">{{ __('Manage top bar menu links, badges, and display order.') }}</div>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-semibold shrink-0 {{ $activeSection === 'header' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' }}">
                    {{ $zoneCounts[\App\Domains\CMA\Models\CmaNavigation::LOCATION_HEADER]['enabled'] }}/{{ $zoneCounts[\App\Domains\CMA\Models\CmaNavigation::LOCATION_HEADER]['total'] }} {{ __('live') }}
                </span>
            </a>

            <a
                href="{{ route('admin.cma.navigation.index', ['zone' => $activeSection === 'footer' ? $activeZone : $footerDefaultZone]) }}"
                class="haven-card-hover p-4 transition flex items-center justify-between gap-3 {{ $activeSection === 'footer' ? 'ring-2 ring-[var(--accent)] bg-[var(--surface)]' : 'bg-[var(--surface)]/80 hover:bg-[var(--surface)]' }}"
            >
                <div>
                    <div class="text-xs font-semibold text-[var(--ink)]">{{ __('Footer Grid & Columns') }}</div>
                    <div class="text-[11px] text-[var(--muted)]">{{ __('Set 1–2 rows, 1–4 columns, update column titles, and manage links.') }}</div>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-semibold shrink-0 {{ $activeSection === 'footer' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' }}">
                    {{ $footerSetting->rows_count }} {{ \Illuminate\Support\Str::plural('Row', $footerSetting->rows_count) }} × {{ $footerSetting->columns_count }} {{ \Illuminate\Support\Str::plural('Col', $footerSetting->columns_count) }}
                </span>
            </a>
        </div>

        @if($activeSection === 'footer')
            <!-- Footer Grid Layout (Rows 1-2 x Cols 1-4) & Slot Selector -->
            <div class="haven-card p-5 space-y-5 haven-reveal">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-[var(--line)] pb-4">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">{{ __('Footer Grid Layout (1–2 Rows × 1–4 Columns)') }}</h2>
                        <p class="text-xs text-[var(--muted)]">
                            {{ __('Choose how many rows and columns appear in your public footer, then click any column card below to update its title and links.') }}
                        </p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.cma.navigation.footer_layout') }}"
                        class="flex flex-wrap items-center gap-3 shrink-0"
                        x-data="{
                            rowsCount: {{ $footerSetting->rows_count }},
                            columnsCount: {{ $footerSetting->columns_count }},
                            brandPosition: @js($footerSetting->brand_position)
                        }"
                    >
                        @csrf
                        <input type="hidden" name="active_zone" value="{{ $activeZone }}">
                        <input type="hidden" name="rows_count" :value="rowsCount">
                        <input type="hidden" name="columns_count" :value="columnsCount">
                        <input type="hidden" name="brand_position" :value="brandPosition">

                        <div class="flex items-center gap-1.5 bg-[var(--surface-2)] border border-[var(--line)] rounded-full p-1 text-[11px] font-semibold">
                            <span class="px-2 text-[var(--muted)]">{{ __('Rows:') }}</span>
                            @foreach([1, 2] as $rowOpt)
                                <button
                                    type="button"
                                    @click="rowsCount = {{ $rowOpt }}"
                                    :class="rowsCount === {{ $rowOpt }} ? 'bg-[var(--ink)] text-[var(--surface)]' : 'text-[var(--ink)] hover:bg-[var(--surface)]'"
                                    class="px-3 py-1 rounded-full transition cursor-pointer"
                                >
                                    {{ $rowOpt }}
                                </button>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-1.5 bg-[var(--surface-2)] border border-[var(--line)] rounded-full p-1 text-[11px] font-semibold">
                            <span class="px-2 text-[var(--muted)]">{{ __('Columns:') }}</span>
                            @foreach([1, 2, 3, 4] as $colOpt)
                                <button
                                    type="button"
                                    @click="columnsCount = {{ $colOpt }}"
                                    :class="columnsCount === {{ $colOpt }} ? 'bg-[var(--ink)] text-[var(--surface)]' : 'text-[var(--ink)] hover:bg-[var(--surface)]'"
                                    class="px-3 py-1 rounded-full transition cursor-pointer"
                                >
                                    {{ $colOpt }}
                                </button>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-1 bg-[var(--surface-2)] border border-[var(--line)] rounded-full p-1 text-[11px] font-semibold">
                            <span class="px-2 text-[var(--muted)]">{{ __('Brand:') }}</span>
                            @foreach(\App\Domains\CMA\Models\CmaFooterSetting::brandPositions() as $posKey => $posLabel)
                                <button
                                    type="button"
                                    @click="brandPosition = @js($posKey)"
                                    :class="brandPosition === @js($posKey) ? 'bg-[var(--ink)] text-[var(--surface)]' : 'text-[var(--ink)] hover:bg-[var(--surface)]'"
                                    class="px-2.5 py-1 rounded-full transition cursor-pointer"
                                >
                                    {{ $posLabel }}
                                </button>
                            @endforeach
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press px-4 py-2 text-xs cursor-pointer"
                        >
                            {{ __('Apply Footer Grid') }}
                        </button>
                    </form>
                </div>

                @if(! $activeSlotVisibleInGrid && $activeFooterColumn)
                    <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-amber-900 dark:text-amber-200 text-xs">
                        {{ __('Slot Row :row · Col :col is currently hidden because the active grid is set to :rows row(s) × :cols column(s). Increase Rows/Columns above to display it publicly.', [
                            'row' => $activeFooterColumn->row_index,
                            'col' => $activeFooterColumn->column_index,
                            'rows' => $footerSetting->rows_count,
                            'cols' => $footerSetting->columns_count,
                        ]) }}
                    </div>
                @endif

                <!-- Clickable & Reorderable Footer Slot Matrix -->
                <div class="space-y-4">
                    @foreach($footerMatrix as $rowNumber => $rowSlots)
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-[11px] font-semibold text-[var(--muted)]">
                                    {{ __('Row :row', ['row' => $rowNumber]) }}
                                </div>

                                @if($rowNumber === 1 && $footerSetting->rows_count === 2)
                                    <form method="POST" action="{{ route('admin.cma.navigation.footer_rows_swap') }}">
                                        @csrf
                                        <input type="hidden" name="active_zone" value="{{ $activeZone }}">
                                        <button
                                            type="submit"
                                            class="px-3 py-1 rounded-full bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] text-[var(--ink)] hover:text-[var(--accent)] border border-[var(--line)] text-[11px] font-semibold transition cursor-pointer"
                                        >
                                            {{ __('Swap Row 1 ↔ Row 2') }}
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="grid {{ $footerSetting->gridCssClass() }} gap-3">
                                @foreach($rowSlots as $colNumber => $slotCol)
                                    @php
                                        $slotCounts = $zoneCounts[$slotCol->location];
                                        $isSelectedSlot = $activeZone === $slotCol->location;
                                        $canLeft = $colNumber > 1;
                                        $canRight = $colNumber < $footerSetting->columns_count;
                                        $canUp = $rowNumber > 1;
                                        $canDown = $rowNumber < $footerSetting->rows_count;
                                    @endphp
                                    <div
                                        class="rounded-2xl border p-3.5 transition flex flex-col justify-between gap-3 {{ $isSelectedSlot ? 'border-[var(--accent)] ring-2 ring-[var(--accent)]/30 bg-[var(--accent-soft)]/25' : 'border-[var(--line)] bg-[var(--surface-2)]/60 hover:bg-[var(--surface)]' }}"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-2 py-0.5 rounded-full bg-[var(--surface)] border border-[var(--line)] text-[10px] font-mono font-semibold text-[var(--ink)]">
                                                R{{ $rowNumber }} · C{{ $colNumber }}
                                            </span>
                                            @if($slotCounts['total'] > 0)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $isSelectedSlot ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]' }}">
                                                    {{ $slotCounts['enabled'] }}/{{ $slotCounts['total'] }} {{ __('links') }}
                                                </span>
                                            @elseif($slotCounts['default_count'] > 0)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[var(--surface-2)] text-[var(--ink)]">
                                                    {{ __('Built-in') }} ({{ $slotCounts['default_count'] }})
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[var(--surface)] text-[var(--muted)] border border-[var(--line)]">
                                                    0 {{ __('links') }}
                                                </span>
                                            @endif
                                        </div>

                                        <a
                                            href="{{ route('admin.cma.navigation.index', ['zone' => $slotCol->location]) }}"
                                            class="block space-y-0.5 min-w-0 group"
                                        >
                                            <div class="text-xs font-semibold text-[var(--ink)] group-hover:text-[var(--accent)] truncate" title="{{ $slotCol->title_en }}">
                                                {{ $slotCol->title_en }}
                                            </div>
                                            @if($slotCol->title_am || $slotCol->title_om)
                                                <div class="text-[10px] text-[var(--muted)] truncate">
                                                    {{ collect([$slotCol->title_am, $slotCol->title_om])->filter()->implode(' / ') }}
                                                </div>
                                            @endif
                                        </a>

                                        <div class="pt-2 border-t border-[var(--line)]/80 flex items-center justify-between gap-1">
                                            <div class="flex items-center gap-1">
                                                @foreach([
                                                    'left' => ['symbol' => '←', 'enabled' => $canLeft, 'title' => __('Move column left')],
                                                    'right' => ['symbol' => '→', 'enabled' => $canRight, 'title' => __('Move column right')],
                                                    'up' => ['symbol' => '↑', 'enabled' => $canUp, 'title' => __('Move to Row 1')],
                                                    'down' => ['symbol' => '↓', 'enabled' => $canDown, 'title' => __('Move to Row 2')],
                                                ] as $dir => $btn)
                                                    @if(in_array($dir, ['left', 'right'], true) || $footerSetting->rows_count === 2)
                                                        <form method="POST" action="{{ route('admin.cma.navigation.footer_column_move', $slotCol->location) }}">
                                                            @csrf
                                                            <input type="hidden" name="direction" value="{{ $dir }}">
                                                            <button
                                                                type="submit"
                                                                @disabled(! $btn['enabled'])
                                                                title="{{ $btn['title'] }}"
                                                                class="w-6 h-6 rounded-full border border-[var(--line)] text-[11px] font-semibold flex items-center justify-center transition {{ $btn['enabled'] ? 'bg-[var(--surface)] hover:bg-[var(--accent-soft)] text-[var(--ink)] cursor-pointer' : 'bg-[var(--surface-2)] text-[var(--muted)]/35 cursor-not-allowed' }}"
                                                            >
                                                                {{ $btn['symbol'] }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endforeach
                                            </div>

                                            <a
                                                href="{{ route('admin.cma.navigation.index', ['zone' => $slotCol->location]) }}"
                                                class="text-[10px] font-semibold {{ $isSelectedSlot ? 'text-[var(--accent)]' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}"
                                            >
                                                {{ $isSelectedSlot ? __('Editing') : __('Edit') }}
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Active Zone Workspace (Col 8) -->
            <div class="lg:col-span-8 space-y-5">
                @if($activeSection === 'footer' && $activeFooterColumn)
                    <!-- Selected Column Title & Order Editor -->
                    <div class="haven-card p-5 space-y-4 haven-reveal">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-3">
                            <div>
                                <h3 class="font-display text-base font-normal text-[var(--ink)]">
                                    {{ __('Update Column Title & Order — Row :row · Column :col', ['row' => $activeFooterColumn->row_index, 'col' => $activeFooterColumn->column_index]) }}
                                </h3>
                                <p class="text-[11px] text-[var(--muted)]">
                                    {{ __('Rename this column heading or move it to another row/column slot.') }}
                                </p>
                            </div>
                            <span class="haven-pill-neutral text-[10px] font-mono">
                                {{ $activeFooterColumn->location }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('admin.cma.navigation.footer_column', $activeFooterColumn->location) }}" class="space-y-3.5">
                            @csrf
                            @method('PUT')

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (English)') }}</label>
                                    <input
                                        type="text"
                                        name="title_en"
                                        value="{{ old('title_en', $activeFooterColumn->title_en) }}"
                                        class="haven-input w-full text-xs"
                                        required
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (Amharic)') }}</label>
                                    <input
                                        type="text"
                                        name="title_am"
                                        value="{{ old('title_am', $activeFooterColumn->title_am) }}"
                                        class="haven-input w-full text-xs"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (Afaan Oromoo)') }}</label>
                                    <input
                                        type="text"
                                        name="title_om"
                                        value="{{ old('title_om', $activeFooterColumn->title_om) }}"
                                        class="haven-input w-full text-xs"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="min-w-0">
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Row Position') }}</label>
                                    <select name="row_index" class="haven-select w-full max-w-full min-w-0 text-xs">
                                        @foreach([1, 2] as $rowOpt)
                                            <option value="{{ $rowOpt }}" @selected((int) old('row_index', $activeFooterColumn->row_index) === $rowOpt)>
                                                {{ __('Row :row', ['row' => $rowOpt]) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="min-w-0">
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Column Order (1–4)') }}</label>
                                    <select name="column_index" class="haven-select w-full max-w-full min-w-0 text-xs">
                                        @foreach([1, 2, 3, 4] as $colOpt)
                                            <option value="{{ $colOpt }}" @selected((int) old('column_index', $activeFooterColumn->column_index) === $colOpt)>
                                                {{ __('Column :col', ['col' => $colOpt]) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <span class="text-[11px] text-[var(--muted)]">{{ __('Changing Row/Column swaps positions cleanly with that slot.') }}</span>

                                <button
                                    type="submit"
                                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                                >
                                    {{ __('Save Column Title & Order') }}
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                <!-- Live Public Preview Card -->
                <div class="haven-card p-5 space-y-3 haven-reveal">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-[var(--ink)]">
                                {{ $activeSection === 'header' ? $zones[$activeZone]['label'] : __('Live Public Footer Preview') }}
                            </h2>
                            <p class="text-xs text-[var(--muted)]">
                                {{ $activeSection === 'header' ? $zones[$activeZone]['description'] : __('Displays your active :rows×:cols footer grid and brand placement (:brand).', ['rows' => $footerSetting->rows_count, 'cols' => $footerSetting->columns_count, 'brand' => \App\Domains\CMA\Models\CmaFooterSetting::brandPositions()[$footerSetting->brand_position] ?? '']) }}
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[11px] font-semibold {{ $usingFallbackDefaults && count($defaultDefinitions) > 0 ? 'bg-[var(--surface-2)] text-[var(--ink)]' : 'bg-[var(--accent-soft)] text-[var(--accent)]' }}">
                            @if($activeSection === 'footer')
                                {{ $footerSetting->rows_count }} {{ \Illuminate\Support\Str::plural('Row', $footerSetting->rows_count) }} × {{ $footerSetting->columns_count }} {{ \Illuminate\Support\Str::plural('Column', $footerSetting->columns_count) }}
                            @else
                                {{ $usingFallbackDefaults ? __('Public view: built-in defaults') : __('Public view: custom CMA links') }}
                            @endif
                        </span>
                    </div>

                    @if($activeSection === 'header')
                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] px-4 py-3 flex flex-wrap items-center gap-4 text-xs">
                            <x-cma.brand-logo size="sm" labelMode="wordmark" />
                            <div class="flex flex-wrap items-center gap-4">
                                @if($enabledPreviewLinks->isNotEmpty())
                                    @foreach($enabledPreviewLinks as $item)
                                        <span class="inline-flex items-center gap-1.5 text-[var(--ink)] font-medium">
                                            <span>{{ $item->localizedLabel() }}</span>
                                            @if($item->badge_text)
                                                <span class="text-[9px] uppercase px-1.5 py-0.5 rounded-full font-semibold {{ $item->badgeClasses() }}">
                                                    {{ $item->badge_text }}
                                                </span>
                                            @endif
                                        </span>
                                    @endforeach
                                @else
                                    @foreach($defaultDefinitions as $def)
                                        <span class="inline-flex items-center gap-1.5 text-[var(--muted)] font-medium">
                                            <span>{{ $def['label_en'] }}</span>
                                        </span>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @else
                        @php
                            $previewBrandPos = $footerSetting->brand_position;
                            $previewHasSideBrand = in_array($previewBrandPos, ['left', 'right'], true);
                        @endphp
                        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-4 space-y-4">
                            @if($previewBrandPos === \App\Domains\CMA\Models\CmaFooterSetting::BRAND_TOP)
                                <x-cma.footer-brand-block variant="top" :compact="true" />
                            @endif

                            <div class="{{ $previewHasSideBrand ? 'grid grid-cols-1 lg:grid-cols-12 gap-4 items-start' : '' }}">
                                @if($previewHasSideBrand)
                                    <div class="lg:col-span-3 rounded-xl bg-[var(--surface)]/80 p-3 border border-[var(--line)] {{ $previewBrandPos === 'left' ? 'lg:order-1' : 'lg:order-2' }}">
                                        <x-cma.footer-brand-block variant="side" :compact="true" />
                                    </div>
                                @endif

                                <div class="{{ $previewHasSideBrand ? 'lg:col-span-9 ' . ($previewBrandPos === 'left' ? 'lg:order-2' : 'lg:order-1') : '' }} space-y-4">
                                    @foreach($footerMatrix as $rowNumber => $rowSlots)
                                        <div class="grid {{ $footerSetting->gridCssClass() }} gap-4 {{ $rowNumber > 1 ? 'pt-4 border-t border-[var(--line)]' : '' }}">
                                            @foreach($rowSlots as $slotCol)
                                                @php
                                                    $previewItems = $allEnabledByLocation->get($slotCol->location, collect());
                                                    $previewDefaults = \App\Domains\CMA\Models\CmaNavigation::defaultDefinitionsForLocation($slotCol->location);
                                                    $isHighlighted = $slotCol->location === $activeZone;
                                                @endphp
                                                <div class="space-y-1.5 rounded-xl p-2.5 {{ $isHighlighted ? 'bg-[var(--surface)] ring-1 ring-[var(--accent)]/40' : '' }}">
                                                    <div class="text-[11px] font-semibold text-[var(--ink)]">{{ $slotCol->localizedTitle() }}</div>

                                                    @if($previewItems->isNotEmpty())
                                                        <ul class="space-y-1 text-[11px] text-[var(--muted)]">
                                                            @foreach($previewItems as $item)
                                                                <li class="flex items-center gap-1.5">
                                                                    <span class="truncate">{{ $item->localizedLabel() }}</span>
                                                                    @if($item->badge_text)
                                                                        <span class="text-[9px] uppercase px-1.5 py-0.5 rounded-full font-semibold {{ $item->badgeClasses() }}">
                                                                            {{ $item->badge_text }}
                                                                        </span>
                                                                    @endif
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @elseif(count($previewDefaults) > 0)
                                                        <ul class="space-y-1 text-[11px] text-[var(--muted)]">
                                                            @foreach($previewDefaults as $def)
                                                                <li class="truncate">{{ $def['label_en'] }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @else
                                                        <div class="text-[11px] text-[var(--muted)]/75 italic">{{ __('No links added yet') }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Built-in Fallback Import Notice -->
                @if($zoneCounts[$activeZone]['total'] === 0 && count($defaultDefinitions) > 0)
                    <div class="haven-card p-5 bg-[var(--accent-soft)]/35 border-[var(--accent)]/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4 haven-fade">
                        <div class="space-y-1 max-w-xl">
                            <div class="text-xs font-semibold text-[var(--ink)]">
                                {{ __('Customize existing built-in links without losing them') }}
                            </div>
                            <p class="text-xs text-[var(--muted)] leading-relaxed">
                                {{ __('Right now the public site displays :count built-in links in this section. Adding a single custom link replaces that fallback list, so import the built-in links first if you want to rename, reorder, or remove only specific ones.', ['count' => count($defaultDefinitions)]) }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('admin.cma.navigation.seed_defaults') }}" class="shrink-0">
                            @csrf
                            <input type="hidden" name="location" value="{{ $activeZone }}">
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press text-xs cursor-pointer whitespace-nowrap"
                            >
                                {{ __('Import Built-in Links') }}
                            </button>
                        </form>
                    </div>
                @endif

                <!-- Links Grid Container (Max 2 Rows x 2 Columns per Page) -->
                <div class="haven-card p-5 space-y-4 haven-reveal">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                        <div>
                            <h3 class="text-xs font-semibold text-[var(--ink)]">
                                {{ __('Links in :zone', ['zone' => $zones[$activeZone]['short_label']]) }}
                                <span class="text-[var(--muted)] font-normal">({{ $links->total() }})</span>
                            </h3>
                            <p class="text-[11px] text-[var(--muted)]">
                                {{ __('4 items per page (2×2 grid) — click Edit on any card to modify its label, URL, order, or column.') }}
                            </p>
                        </div>

                        <form method="GET" action="{{ route('admin.cma.navigation.index') }}" class="flex items-center gap-2">
                            <input type="hidden" name="zone" value="{{ $activeZone }}">
                            <input
                                type="text"
                                name="q"
                                value="{{ $search }}"
                                placeholder="{{ __('Search label or URL...') }}"
                                class="haven-input text-xs w-44 sm:w-52"
                            >
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press px-3.5 py-2 text-xs cursor-pointer"
                            >
                                {{ __('Filter') }}
                            </button>
                            @if($search !== '')
                                <a
                                    href="{{ route('admin.cma.navigation.index', ['zone' => $activeZone]) }}"
                                    class="px-3 py-2 rounded-full bg-[var(--surface-2)] hover:bg-[var(--surface-2)] text-[var(--muted)] text-xs font-semibold transition"
                                >
                                    {{ __('Reset') }}
                                </a>
                            @endif
                        </form>
                    </div>

                    @if($links->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($links as $link)
                                @php
                                    $editPayload = [
                                        'uuid' => $link->uuid,
                                        'location' => $link->location,
                                        'label_en' => $link->label_en,
                                        'label_am' => $link->label_am,
                                        'label_om' => $link->label_om,
                                        'url' => $link->url,
                                        'target' => $link->target,
                                        'badge_text' => $link->badge_text,
                                        'badge_variant' => $link->badge_variant,
                                        'order_index' => $link->order_index,
                                        'is_enabled' => (bool) $link->is_enabled,
                                    ];
                                    $isFirst = $link->uuid === $firstUuid;
                                    $isLast = $link->uuid === $lastUuid;
                                @endphp

                                <article
                                    x-data="{ confirmingDelete: false }"
                                    class="rounded-2xl border p-4 flex flex-col justify-between gap-4 transition {{ $link->is_enabled ? 'border-[var(--line)] bg-[var(--surface)]' : 'border-[var(--line)] bg-[var(--surface-2)]/75 opacity-80' }}"
                                >
                                    <div class="space-y-2.5 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-6 h-6 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)] flex items-center justify-center font-mono text-[11px] font-semibold shrink-0">
                                                    {{ $link->order_index }}
                                                </span>
                                                @if($link->badge_text)
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 {{ $link->badgeClasses() }}">
                                                        {{ $link->badge_text }}
                                                    </span>
                                                @endif
                                                @if($link->target === '_blank')
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)] shrink-0">
                                                        {{ __('New tab') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <form method="POST" action="{{ route('admin.cma.navigation.toggle', $link->uuid) }}" class="shrink-0">
                                                @csrf
                                                <input type="hidden" name="return_page" value="{{ $links->currentPage() }}">
                                                <button
                                                    type="submit"
                                                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer {{ $link->is_enabled ? 'bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/20 hover:bg-[var(--accent)] hover:text-[var(--on-accent)]' : 'bg-[var(--surface)] text-[var(--muted)] border border-[var(--line)] hover:text-[var(--ink)]' }}"
                                                >
                                                    {{ $link->is_enabled ? __('Live') : __('Hidden') }}
                                                </button>
                                            </form>
                                        </div>

                                        <div class="space-y-1 min-w-0">
                                            <h4 class="text-sm font-semibold text-[var(--ink)] truncate" title="{{ $link->label_en }}">
                                                {{ $link->label_en }}
                                            </h4>
                                            @if($link->label_am || $link->label_om)
                                                <div class="text-[11px] text-[var(--muted)] truncate">
                                                    {{ collect([$link->label_am, $link->label_om])->filter()->implode(' / ') }}
                                                </div>
                                            @endif
                                            <div class="text-[11px] text-[var(--accent)] font-mono truncate" title="{{ $link->url }}">
                                                {{ $link->url }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pt-3 border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-1" x-show="!confirmingDelete">
                                            <form method="POST" action="{{ route('admin.cma.navigation.move', $link->uuid) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="up">
                                                <button
                                                    type="submit"
                                                    @disabled($isFirst || $search !== '')
                                                    title="{{ __('Move earlier') }}"
                                                    class="w-7 h-7 rounded-full border border-[var(--line)] text-xs font-semibold flex items-center justify-center transition {{ ($isFirst || $search !== '') ? 'bg-[var(--surface-2)] text-[var(--muted)]/40 cursor-not-allowed' : 'bg-[var(--surface)] hover:bg-[var(--surface-2)] text-[var(--ink)] cursor-pointer' }}"
                                                >
                                                    ↑
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.cma.navigation.move', $link->uuid) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="down">
                                                <button
                                                    type="submit"
                                                    @disabled($isLast || $search !== '')
                                                    title="{{ __('Move later') }}"
                                                    class="w-7 h-7 rounded-full border border-[var(--line)] text-xs font-semibold flex items-center justify-center transition {{ ($isLast || $search !== '') ? 'bg-[var(--surface-2)] text-[var(--muted)]/40 cursor-not-allowed' : 'bg-[var(--surface)] hover:bg-[var(--surface-2)] text-[var(--ink)] cursor-pointer' }}"
                                                >
                                                    ↓
                                                </button>
                                            </form>
                                        </div>

                                        <div class="flex items-center gap-2 ml-auto" x-show="!confirmingDelete">
                                            <button
                                                type="button"
                                                @click="openEdit(@js($editPayload))"
                                                class="px-3 py-1.5 rounded-full bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] text-[var(--ink)] hover:text-[var(--accent)] border border-[var(--line)] text-[11px] font-semibold transition cursor-pointer"
                                            >
                                                {{ __('Edit') }}
                                            </button>

                                            <button
                                                type="button"
                                                @click="confirmingDelete = true"
                                                class="px-3 py-1.5 rounded-full text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 border border-transparent hover:border-rose-200 dark:hover:border-rose-800/50 text-[11px] font-semibold transition cursor-pointer"
                                            >
                                                {{ __('Delete') }}
                                            </button>
                                        </div>

                                        <div x-show="confirmingDelete" x-cloak class="w-full flex items-center justify-between gap-2">
                                            <span class="text-[11px] font-medium text-rose-700 dark:text-rose-300">{{ __('Remove link?') }}</span>
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="confirmingDelete = false"
                                                    class="px-2.5 py-1 rounded-full bg-[var(--surface-2)] hover:bg-[var(--surface-2)] text-[var(--ink)] text-[11px] font-semibold transition cursor-pointer"
                                                >
                                                    {{ __('Cancel') }}
                                                </button>
                                                <form method="POST" action="{{ route('admin.cma.navigation.destroy', $link->uuid) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="px-3 py-1 rounded-full bg-rose-600 hover:bg-rose-700 text-[var(--on-accent)] text-[11px] font-semibold transition cursor-pointer"
                                                    >
                                                        {{ __('Confirm') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        @if($links->hasPages())
                            <div class="pt-3 border-t border-[var(--line)] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[var(--muted)]">
                                <div>
                                    {{ __('Showing :from–:to of :total links', ['from' => $links->firstItem(), 'to' => $links->lastItem(), 'total' => $links->total()]) }}
                                </div>
                                <div>
                                    {{ $links->links() }}
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="p-8 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-center space-y-2">
                            <div class="text-xs font-semibold text-[var(--ink)]">
                                {{ $search !== '' ? __('No navigation links match your filter.') : __('No custom links saved for this slot yet.') }}
                            </div>
                            <p class="text-xs text-[var(--muted)]">
                                {{ $search !== '' ? __('Reset the search filter or add a new link using the composer panel.') : __('Add a link on the right or import built-in defaults if available.') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Add Link Composer (Col 4) -->
            <div class="lg:col-span-4 lg:sticky lg:top-6">
                <div
                    class="haven-card haven-reveal p-6 space-y-4"
                    x-data="{
                        addLocation: @js($addOld ? old('location', $activeZone) : $activeZone),
                        addLabelEn: @js($addOld ? old('label_en', '') : ''),
                        addLabelAm: @js($addOld ? old('label_am', '') : ''),
                        addLabelOm: @js($addOld ? old('label_om', '') : ''),
                        addUrl: @js($addOld ? old('url', '') : ''),
                        applyPreset(event) {
                            const option = event.target.selectedOptions[0];
                            if (!option || !option.dataset.url) {
                                return;
                            }
                            this.addUrl = option.dataset.url;
                            this.addLabelEn = option.dataset.en || '';
                            this.addLabelAm = option.dataset.am || '';
                            this.addLabelOm = option.dataset.om || '';
                            event.target.value = '';
                        }
                    }"
                >
                    <div class="border-b border-[var(--line)] pb-3">
                        <h3 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Add Navigation Link') }}</h3>
                        <p class="text-[11px] text-[var(--muted)] mt-0.5">{{ __('Pick a preset page or enter a custom destination.') }}</p>
                    </div>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Quick Page Preset') }}</label>
                        <x-cma.nav-preset-select
                            :presets="$quickPresets"
                            @change="applyPreset($event)"
                        />
                    </div>

                    <form method="POST" action="{{ route('admin.cma.navigation.store') }}" class="space-y-3.5">
                        @csrf

                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Placement Zone') }}</label>
                            <select name="location" x-model="addLocation" class="haven-select w-full max-w-full min-w-0 text-xs" required>
                                @foreach($zones as $zoneKey => $meta)
                                    <option value="{{ $zoneKey }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Label (English)') }}</label>
                            <input type="text" name="label_en" x-model="addLabelEn" placeholder="e.g. Stays" class="haven-input w-full text-xs" required>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Label (Amharic)') }}</label>
                                <input type="text" name="label_am" x-model="addLabelAm" placeholder="ቆይታዎች" class="haven-input w-full text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Label (Afaan Oromoo)') }}</label>
                                <input type="text" name="label_om" x-model="addLabelOm" placeholder="Turtii" class="haven-input w-full text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Destination URL') }}</label>
                            <input type="text" name="url" x-model="addUrl" placeholder="/search?mode=BUY or https://..." class="haven-input w-full text-xs font-mono" required>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Open In') }}</label>
                                <select name="target" class="haven-select w-full max-w-full min-w-0 text-xs">
                                    <option value="_self" @selected($addOld && old('target', '_self') === '_self')>{{ __('Same Tab (_self)') }}</option>
                                    <option value="_blank" @selected($addOld && old('target') === '_blank')>{{ __('New Tab (_blank)') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Order (optional)') }}</label>
                                <input
                                    type="number"
                                    name="order_index"
                                    min="1"
                                    max="999"
                                    value="{{ $addOld ? old('order_index') : '' }}"
                                    placeholder="{{ __('Append at end') }}"
                                    class="haven-input w-full text-xs font-mono"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Badge Text') }}</label>
                                <input
                                    type="text"
                                    name="badge_text"
                                    value="{{ $addOld ? old('badge_text') : '' }}"
                                    placeholder="e.g. New, Pro"
                                    class="haven-input w-full text-xs"
                                >
                            </div>
                            <div class="min-w-0">
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Badge Style') }}</label>
                                <select name="badge_variant" class="haven-select w-full max-w-full min-w-0 text-xs">
                                    <option value="">{{ __('Default') }}</option>
                                    @foreach($badgeVariants as $variantKey => $variantMeta)
                                        <option value="{{ $variantKey }}" @selected($addOld && old('badge_variant') === $variantKey)>
                                            {{ $variantMeta['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press w-full text-xs cursor-pointer"
                        >
                            {{ __('Add Link to Menu') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit Navigation Link Modal -->
        <div
            x-show="editOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-sm"
            @click.self="closeEdit()"
            aria-modal="true"
            role="dialog"
        >
            <div class="haven-modal-in haven-card w-full max-w-xl bg-[var(--surface)] p-6 space-y-4 max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="flex items-center justify-between gap-3 border-b border-[var(--line)] pb-3">
                    <div>
                        <h3 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Edit Navigation Link') }}</h3>
                        <p class="text-[11px] text-[var(--muted)]">{{ __('Update labels, destination, badge, position, visibility, or move to another zone.') }}</p>
                    </div>
                    <button
                        type="button"
                        @click="closeEdit()"
                        class="w-8 h-8 rounded-full bg-[var(--surface-2)] hover:bg-[var(--surface-2)] text-[var(--ink)] text-xs font-semibold transition inline-flex items-center justify-center cursor-pointer"
                        aria-label="Close modal"
                    >
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Replace URL from Preset') }}</label>
                    <x-cma.nav-preset-select
                        :presets="$quickPresets"
                        :placeholder="__('Select a preset route (optional)...')"
                        @change="applyPresetToEdit($event)"
                    />
                </div>

                <form method="POST" :action="editActionBase.replace('__UUID__', editForm.uuid)" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_edit_uuid" :value="editForm.uuid">
                    <input type="hidden" name="return_page" value="{{ $links->currentPage() }}">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2 min-w-0">
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Placement Zone') }}</label>
                            <select name="location" x-model="editForm.location" class="haven-select w-full max-w-full min-w-0 text-xs" required>
                                @foreach($zones as $zoneKey => $meta)
                                    <option value="{{ $zoneKey }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Position #') }}</label>
                            <input type="number" name="order_index" x-model="editForm.order_index" min="1" max="999" class="haven-input w-full text-xs font-mono" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Label (English)') }}</label>
                        <input type="text" name="label_en" x-model="editForm.label_en" class="haven-input w-full text-xs" required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Label (Amharic)') }}</label>
                            <input type="text" name="label_am" x-model="editForm.label_am" class="haven-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Label (Afaan Oromoo)') }}</label>
                            <input type="text" name="label_om" x-model="editForm.label_om" class="haven-input w-full text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Destination URL') }}</label>
                        <input type="text" name="url" x-model="editForm.url" class="haven-input w-full text-xs font-mono" required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Open In') }}</label>
                            <select name="target" x-model="editForm.target" class="haven-select w-full max-w-full min-w-0 text-xs">
                                <option value="_self">{{ __('Same Tab (_self)') }}</option>
                                <option value="_blank">{{ __('New Tab (_blank)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Badge Text') }}</label>
                            <input type="text" name="badge_text" x-model="editForm.badge_text" placeholder="Optional" class="haven-input w-full text-xs">
                        </div>
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Badge Style') }}</label>
                            <select name="badge_variant" x-model="editForm.badge_variant" class="haven-select w-full max-w-full min-w-0 text-xs">
                                <option value="">{{ __('Default') }}</option>
                                @foreach($badgeVariants as $variantKey => $variantMeta)
                                    <option value="{{ $variantKey }}">{{ $variantMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs text-[var(--ink)] cursor-pointer pt-1">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" x-model="editForm.is_enabled" class="rounded border-[var(--line)] text-[var(--accent)] focus:ring-[var(--accent)]">
                        <span class="font-medium">{{ __('Visible on public site (Live)') }}</span>
                    </label>

                    <div class="pt-3 border-t border-[var(--line)] flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="closeEdit()"
                            class="px-4 py-2 rounded-full bg-[var(--surface-2)] hover:bg-[var(--surface-2)] text-[var(--ink)] text-xs font-semibold transition cursor-pointer"
                        >
                            {{ __('Cancel') }}
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press px-5 py-2 text-xs cursor-pointer"
                        >
                            {{ __('Save Changes') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
