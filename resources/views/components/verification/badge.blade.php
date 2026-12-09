@props(['level' => 0, 'badgeCode' => null, 'align' => 'left', 'dynamicLevel' => null])

@php
    $locale = app()->getLocale();
    $enumLevel = \App\Domains\Verification\Enums\VerificationLevel::tryFrom((int) $level)
        ?? \App\Domains\Verification\Enums\VerificationLevel::Unverified;

    $paletteForValue = static fn (int $val): string => match ($val) {
        5, 4 => 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200 border-emerald-300 dark:border-emerald-800/50',
        3 => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25',
        2, 1 => 'bg-sky-50 dark:bg-sky-950/30 text-sky-900 dark:text-sky-200 border-sky-300 dark:border-sky-800/50',
        default => 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]',
    };

    $palette = $paletteForValue($enumLevel->value);
    $dynamicExpr = $dynamicLevel ?: $attributes->get(':level');
    $isDynamic = is_string($dynamicExpr) && trim($dynamicExpr) !== '';

    $levelCatalog = [];
    if ($isDynamic) {
        foreach (\App\Domains\Verification\Enums\VerificationLevel::cases() as $case) {
            $levelCatalog[$case->value] = [
                'value' => $case->value,
                'label' => $case->label($locale),
                'explanation' => $case->visibleExplanation($locale),
                'palette' => $paletteForValue($case->value),
            ];
        }
    }

    $alignClass = $align === 'right' ? 'right-0 origin-top-right' : 'left-0 origin-top-left';
@endphp

<div
    x-data="{
        open: false,
        pinned: false,
        closeTimer: null,
        @if($isDynamic)
        catalog: @js($levelCatalog),
        currentMeta() {
            const raw = Number({{ $dynamicExpr }} ?? 0);
            const lvl = Number.isFinite(raw) ? raw : 0;
            return this.catalog[lvl] || this.catalog[0];
        },
        @endif
        cancelClose() {
            if (this.closeTimer) {
                clearTimeout(this.closeTimer);
                this.closeTimer = null;
            }
        },
        onEnter() {
            this.cancelClose();
            this.open = true;
        },
        onLeave() {
            this.cancelClose();
            if (!this.pinned) {
                this.open = false;
            }
        },
        togglePin() {
            this.cancelClose();
            this.pinned = !this.pinned;
            this.open = this.pinned;
        },
        closeAll() {
            this.cancelClose();
            this.pinned = false;
            this.open = false;
        }
    }"
    @mouseenter="onEnter()"
    @mouseleave="onLeave()"
    @click.away="closeAll()"
    @keydown.escape.window="closeAll()"
    class="relative inline-block text-left"
>
    <button
        type="button"
        @click.stop="togglePin()"
        @focus="onEnter()"
        @blur="onLeave()"
        :aria-expanded="open"
        aria-haspopup="dialog"
        @if($isDynamic)
        :aria-label="currentMeta().label + ' details'"
        :class="currentMeta().palette"
        @else
        aria-label="{{ $enumLevel->label($locale) }} details"
        @endif
        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border transition cursor-pointer shadow-xs whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-[var(--accent)] {{ $isDynamic ? '' : $palette }}"
    >
        @if($isDynamic)
            <span x-show="currentMeta().value >= 1" class="inline-flex text-emerald-600 dark:text-emerald-400">
                <x-ere.icon name="check" />
            </span>
            <span x-show="currentMeta().value < 1" class="inline-flex text-[var(--muted)]">
                <x-ere.icon name="circle-dot" />
            </span>
            <span x-text="currentMeta().label"></span>
        @else
            @if($enumLevel->value >= 1)
                <x-ere.icon name="check" class="text-emerald-600 dark:text-emerald-400" />
            @else
                <x-ere.icon name="circle-dot" class="text-[var(--muted)]" />
            @endif
            <span>{{ $enumLevel->label($locale) }}</span>
        @endif
        <x-ere.icon name="info" class="opacity-70" />
    </button>

    <!-- SRS Sections 22, 23 & 177: Mandatory Visible Explanation & Non-Government Registry Disclaimer -->
    <!-- Seamless pt-2 hover bridge prevents flicker or stuck state when cursor crosses to/from dialog -->
    <div
        x-show="open"
        x-cloak
        role="dialog"
        aria-label="Verification Level Explanation"
        class="absolute {{ $alignClass }} top-full pt-2 w-72 sm:w-80 max-w-[calc(100vw-2rem)] z-50"
    >
        <div class="rounded-[20px] bg-[var(--surface)] text-[var(--ink)] p-4 shadow-2xl border border-[var(--line)] text-xs leading-relaxed haven-modal-in">
            <div class="font-bold text-[var(--accent)] mb-1 flex items-center justify-between gap-2">
                @if($isDynamic)
                    <span x-text="currentMeta().label"></span>
                @else
                    <span>{{ $enumLevel->label($locale) }}</span>
                @endif
                <button type="button" @click.stop="closeAll()" class="text-[var(--muted)] hover:text-[var(--ink)] p-1 cursor-pointer inline-flex items-center" aria-label="Close">
                    <x-ere.icon name="x" />
                </button>
            </div>
            <p class="text-[var(--muted)]">
                @if($isDynamic)
                    <span x-text="currentMeta().explanation"></span>
                @else
                    {{ $enumLevel->visibleExplanation($locale) }}
                @endif
            </p>
        </div>
    </div>
</div>
