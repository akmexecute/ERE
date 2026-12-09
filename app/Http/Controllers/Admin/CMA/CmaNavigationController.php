<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaFooterColumn;
use App\Domains\CMA\Models\CmaFooterSetting;
use App\Domains\CMA\Models\CmaNavigation;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CmaNavigationController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $footerSetting = CmaFooterSetting::resolved();
        $footerColumns = CmaFooterColumn::resolvedAll();

        $zones = CmaNavigation::zoneMetadata();
        foreach ($footerColumns as $location => $column) {
            if (isset($zones[$location])) {
                $zones[$location]['label'] = "Footer Row {$column->row_index} · Col {$column->column_index} ({$column->localizedTitle()})";
            }
        }

        $validZones = array_keys($zones);
        $requestedZone = trim($request->string('zone')->toString());
        $activeZone = in_array($requestedZone, $validZones, true)
            ? $requestedZone
            : CmaNavigation::LOCATION_HEADER;

        $search = trim($request->string('q')->toString());

        $allEnabledByLocation = CmaNavigation::query()
            ->where('is_enabled', true)
            ->orderBy('order_index')
            ->orderBy('id')
            ->get()
            ->groupBy('location');

        $groupedRows = CmaNavigation::query()
            ->select(['location', 'is_enabled'])
            ->get()
            ->groupBy('location');

        $zoneCounts = [];
        foreach ($validZones as $zoneKey) {
            $items = $groupedRows->get($zoneKey, collect());
            $zoneCounts[$zoneKey] = [
                'total' => $items->count(),
                'enabled' => $items->where('is_enabled', true)->count(),
                'default_count' => count(CmaNavigation::defaultDefinitionsForLocation($zoneKey)),
            ];
        }

        $zoneAllLinks = CmaNavigation::query()
            ->where('location', $activeZone)
            ->orderBy('order_index')
            ->orderBy('id')
            ->get();

        $linksQuery = CmaNavigation::query()
            ->where('location', $activeZone)
            ->orderBy('order_index')
            ->orderBy('id');

        if ($search !== '') {
            $escaped = addcslashes(mb_strtolower($search), '%_\\');
            $pattern = "%{$escaped}%";
            $linksQuery->where(function ($query) use ($pattern): void {
                $query->whereRaw('LOWER(label_en) LIKE ?', [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(label_am, '')) LIKE ?", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(label_om, '')) LIKE ?", [$pattern])
                    ->orWhereRaw('LOWER(url) LIKE ?', [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(badge_text, '')) LIKE ?", [$pattern]);
            });
        }

        $links = $linksQuery->paginate(4)->withQueryString();
        $enabledPreviewLinks = $zoneAllLinks->where('is_enabled', true)->values();
        $defaultDefinitions = CmaNavigation::defaultDefinitionsForLocation($activeZone);
        $footerMatrix = CmaFooterColumn::activeMatrix($footerSetting->rows_count, $footerSetting->columns_count);
        $activeFooterColumn = $footerColumns->get($activeZone);
        $activeSlotVisibleInGrid = $activeFooterColumn instanceof CmaFooterColumn
            && $activeFooterColumn->row_index <= $footerSetting->rows_count
            && $activeFooterColumn->column_index <= $footerSetting->columns_count;

        return view('admin.cma.navigation.index', [
            'zones' => $zones,
            'activeZone' => $activeZone,
            'activeSection' => $activeZone === CmaNavigation::LOCATION_HEADER ? 'header' : 'footer',
            'zoneCounts' => $zoneCounts,
            'links' => $links,
            'search' => $search,
            'firstUuid' => $zoneAllLinks->first()?->uuid,
            'lastUuid' => $zoneAllLinks->last()?->uuid,
            'enabledPreviewLinks' => $enabledPreviewLinks,
            'defaultDefinitions' => $defaultDefinitions,
            'usingFallbackDefaults' => $enabledPreviewLinks->isEmpty(),
            'badgeVariants' => CmaNavigation::badgeVariants(),
            'quickPresets' => $this->quickPresets(),
            'footerSetting' => $footerSetting,
            'footerColumns' => $footerColumns,
            'footerMatrix' => $footerMatrix,
            'activeFooterColumn' => $activeFooterColumn,
            'activeSlotVisibleInGrid' => $activeSlotVisibleInGrid,
            'allEnabledByLocation' => $allEnabledByLocation,
        ]);
    }

    public function updateFooterLayout(Request $request): RedirectResponse
    {
        $validBrandPositions = array_keys(CmaFooterSetting::brandPositions());

        $validated = $request->validate([
            'rows_count' => ['required', 'integer', 'min:'.CmaFooterSetting::MIN_ROWS, 'max:'.CmaFooterSetting::MAX_ROWS],
            'columns_count' => ['required', 'integer', 'min:'.CmaFooterSetting::MIN_COLUMNS, 'max:'.CmaFooterSetting::MAX_COLUMNS],
            'show_brand_banner' => ['sometimes', 'boolean'],
            'brand_position' => ['sometimes', 'nullable', Rule::in($validBrandPositions)],
            'active_zone' => ['nullable', 'string'],
        ]);

        $rowsCount = (int) $validated['rows_count'];
        $columnsCount = (int) $validated['columns_count'];
        $hasBrandPosition = array_key_exists('brand_position', $validated) && is_string($validated['brand_position']) && $validated['brand_position'] !== '';
        $hasBannerFlag = array_key_exists('show_brand_banner', $validated);

        /** @var CmaFooterSetting $setting */
        $setting = DB::transaction(function () use ($rowsCount, $columnsCount, $hasBrandPosition, $hasBannerFlag, $validated): CmaFooterSetting {
            $existing = CmaFooterSetting::query()->orderBy('id')->first();

            if ($hasBrandPosition) {
                $brandPosition = (string) $validated['brand_position'];
                $showBrandBanner = $brandPosition !== CmaFooterSetting::BRAND_NONE;
            } elseif ($hasBannerFlag) {
                $showBrandBanner = (bool) $validated['show_brand_banner'];
                $brandPosition = $showBrandBanner ? CmaFooterSetting::BRAND_TOP : CmaFooterSetting::BRAND_NONE;
            } elseif ($existing instanceof CmaFooterSetting) {
                $brandPosition = in_array($existing->brand_position, array_keys(CmaFooterSetting::brandPositions()), true)
                    ? $existing->brand_position
                    : CmaFooterSetting::BRAND_NONE;
                $showBrandBanner = $brandPosition !== CmaFooterSetting::BRAND_NONE;
            } else {
                $brandPosition = CmaFooterSetting::BRAND_NONE;
                $showBrandBanner = false;
            }

            if ($existing instanceof CmaFooterSetting) {
                $existing->update([
                    'rows_count' => $rowsCount,
                    'columns_count' => $columnsCount,
                    'show_brand_banner' => $showBrandBanner,
                    'brand_position' => $brandPosition,
                ]);

                return $existing->refresh();
            }

            return CmaFooterSetting::query()->create([
                'rows_count' => $rowsCount,
                'columns_count' => $columnsCount,
                'show_brand_banner' => $showBrandBanner,
                'brand_position' => $brandPosition,
            ]);
        });

        $this->auditService->log(
            action: 'cma_footer_layout_updated',
            auditable: $setting,
            oldValues: null,
            newValues: [
                'rows_count' => $rowsCount,
                'columns_count' => $columnsCount,
                'show_brand_banner' => (bool) $setting->show_brand_banner,
                'brand_position' => $setting->brand_position,
            ],
            reason: "Updated footer grid layout to {$rowsCount} row(s) x {$columnsCount} column(s).",
            userId: $request->user()?->id
        );

        $footerColumns = CmaFooterColumn::resolvedAll();
        $requestedZone = (string) ($validated['active_zone'] ?? '');
        $requestedCol = $footerColumns->get($requestedZone);

        $targetZone = ($requestedCol instanceof CmaFooterColumn
            && $requestedCol->row_index <= $rowsCount
            && $requestedCol->column_index <= $columnsCount)
            ? $requestedZone
            : CmaNavigation::LOCATION_FOOTER_COL1;

        return $this->redirectToZone(
            $targetZone,
            null,
            "Footer layout updated to {$rowsCount} row(s) × {$columnsCount} column(s)."
        );
    }

    public function updateFooterColumn(Request $request, string $location): RedirectResponse
    {
        $defaults = CmaFooterColumn::defaultDefinitions();
        if (! array_key_exists($location, $defaults)) {
            abort(404);
        }

        $validated = $request->validate([
            'title_en' => ['required', 'string', 'max:80'],
            'title_am' => ['nullable', 'string', 'max:80'],
            'title_om' => ['nullable', 'string', 'max:80'],
            'row_index' => ['sometimes', 'integer', 'min:'.CmaFooterSetting::MIN_ROWS, 'max:'.CmaFooterSetting::MAX_ROWS],
            'column_index' => ['sometimes', 'integer', 'min:'.CmaFooterSetting::MIN_COLUMNS, 'max:'.CmaFooterSetting::MAX_COLUMNS],
        ]);

        $slotMeta = $defaults[$location];

        /** @var CmaFooterColumn $column */
        $column = DB::transaction(function () use ($location, $validated): CmaFooterColumn {
            CmaFooterColumn::ensureAllPersisted();

            $existing = CmaFooterColumn::query()->where('location', $location)->firstOrFail();

            $existing->update([
                'title_en' => $validated['title_en'],
                'title_am' => $validated['title_am'] ?? null,
                'title_om' => $validated['title_om'] ?? null,
                'show_brand_intro' => false,
            ]);

            if (array_key_exists('row_index', $validated) || array_key_exists('column_index', $validated)) {
                $targetRow = isset($validated['row_index']) ? (int) $validated['row_index'] : $existing->row_index;
                $targetCol = isset($validated['column_index']) ? (int) $validated['column_index'] : $existing->column_index;
                $result = CmaFooterColumn::moveToCoordinate($location, $targetRow, $targetCol);

                return $result['source'];
            }

            return $existing->refresh();
        });

        $this->auditService->log(
            action: 'cma_footer_column_updated',
            auditable: $column,
            oldValues: null,
            newValues: [
                'location' => $location,
                'title_en' => $column->title_en,
                'title_am' => $column->title_am,
                'title_om' => $column->title_om,
                'row_index' => $column->row_index,
                'column_index' => $column->column_index,
            ],
            reason: "Updated footer slot [{$location}] title to [{$column->title_en}].",
            userId: $request->user()?->id
        );

        return $this->redirectToZone(
            $location,
            null,
            "Footer Row {$column->row_index} Col {$column->column_index} title updated to [{$column->title_en}]."
        );
    }

    public function moveFooterColumn(Request $request, string $location): RedirectResponse
    {
        $defaults = CmaFooterColumn::defaultDefinitions();
        if (! array_key_exists($location, $defaults)) {
            abort(404);
        }

        $validated = $request->validate([
            'direction' => ['required', 'string', Rule::in(['left', 'right', 'up', 'down'])],
        ]);

        /** @var CmaFooterColumn $moved */
        $moved = DB::transaction(function () use ($location, $validated): CmaFooterColumn {
            CmaFooterColumn::ensureAllPersisted();

            $column = CmaFooterColumn::query()->where('location', $location)->firstOrFail();
            $targetRow = $column->row_index;
            $targetCol = $column->column_index;

            match ($validated['direction']) {
                'left' => $targetCol = max(CmaFooterSetting::MIN_COLUMNS, $column->column_index - 1),
                'right' => $targetCol = min(CmaFooterSetting::MAX_COLUMNS, $column->column_index + 1),
                'up' => $targetRow = max(CmaFooterSetting::MIN_ROWS, $column->row_index - 1),
                'down' => $targetRow = min(CmaFooterSetting::MAX_ROWS, $column->row_index + 1),
            };

            $result = CmaFooterColumn::moveToCoordinate($location, $targetRow, $targetCol);

            return $result['source'];
        });

        $this->auditService->log(
            action: 'cma_footer_column_reordered',
            auditable: $moved,
            oldValues: null,
            newValues: [
                'location' => $location,
                'direction' => $validated['direction'],
                'row_index' => $moved->row_index,
                'column_index' => $moved->column_index,
            ],
            reason: "Moved footer column [{$location}] {$validated['direction']} to R{$moved->row_index}·C{$moved->column_index}.",
            userId: $request->user()?->id
        );

        return $this->redirectToZone(
            $location,
            null,
            "Moved [{$moved->title_en}] to Row {$moved->row_index} · Col {$moved->column_index}."
        );
    }

    public function swapFooterRows(Request $request): RedirectResponse
    {
        DB::transaction(function (): void {
            CmaFooterColumn::swapRows();
        });

        $this->auditService->log(
            action: 'cma_footer_rows_swapped',
            auditable: CmaFooterColumn::class,
            oldValues: null,
            newValues: ['swapped_rows' => [1, 2]],
            reason: 'Swapped all footer Row 1 and Row 2 column slots.',
            userId: $request->user()?->id
        );

        $defaults = CmaFooterColumn::defaultDefinitions();
        $requestedZone = (string) $request->input('active_zone', CmaNavigation::LOCATION_FOOTER_COL1);
        $targetZone = array_key_exists($requestedZone, $defaults)
            ? $requestedZone
            : CmaNavigation::LOCATION_FOOTER_COL1;

        return $this->redirectToZone(
            $targetZone,
            null,
            'Swapped Row 1 and Row 2 footer columns.'
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request, isUpdate: false);
        $desiredOrder = isset($validated['order_index']) ? (int) $validated['order_index'] : null;

        /** @var CmaNavigation $nav */
        $nav = DB::transaction(function () use ($validated, $desiredOrder): CmaNavigation {
            $location = $validated['location'];
            $maxOrder = (int) (CmaNavigation::query()->where('location', $location)->max('order_index') ?? 0);

            $created = CmaNavigation::query()->create([
                'location' => $location,
                'label_en' => $validated['label_en'],
                'label_am' => $validated['label_am'] ?? null,
                'label_om' => $validated['label_om'] ?? null,
                'url' => $validated['url'],
                'target' => $validated['target'],
                'badge_text' => $validated['badge_text'] ?? null,
                'badge_variant' => $validated['badge_variant'] ?? null,
                'order_index' => $maxOrder + 1,
                'is_enabled' => $validated['is_enabled'] ?? true,
            ]);

            if ($desiredOrder !== null) {
                $this->reindexLocation($location, $created, $desiredOrder);
            } else {
                $this->reindexLocation($location);
            }

            return $created->refresh();
        });

        $this->auditService->log(
            action: 'cma_navigation_created',
            auditable: $nav,
            oldValues: null,
            newValues: $validated,
            reason: "Created navigation link [{$nav->label_en}] in [{$nav->location}].",
            userId: $request->user()?->id
        );

        return $this->redirectToZone($nav->location, null, "Navigation link [{$nav->label_en}] added.");
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();
        $validated = $this->validatePayload($request, isUpdate: true);

        $oldLocation = $nav->location;
        $oldValues = $nav->only([
            'location',
            'label_en',
            'label_am',
            'label_om',
            'url',
            'target',
            'badge_text',
            'badge_variant',
            'order_index',
            'is_enabled',
        ]);

        DB::transaction(function () use ($nav, $validated, $oldLocation): void {
            $newLocation = $validated['location'] ?? $oldLocation;
            $locationChanged = $newLocation !== $oldLocation;

            $attributes = [
                'location' => $newLocation,
                'label_en' => $validated['label_en'],
                'label_am' => $validated['label_am'] ?? null,
                'label_om' => $validated['label_om'] ?? null,
                'url' => $validated['url'],
                'target' => $validated['target'] ?? $nav->target,
                'badge_text' => $validated['badge_text'] ?? null,
            ];

            if (array_key_exists('badge_variant', $validated)) {
                $attributes['badge_variant'] = $validated['badge_variant'];
            }

            if (array_key_exists('is_enabled', $validated)) {
                $attributes['is_enabled'] = (bool) $validated['is_enabled'];
            }

            if ($locationChanged && ! isset($validated['order_index'])) {
                $maxOrder = (int) (CmaNavigation::query()->where('location', $newLocation)->max('order_index') ?? 0);
                $attributes['order_index'] = $maxOrder + 1;
            }

            $nav->update($attributes);

            if ($locationChanged) {
                $this->reindexLocation($oldLocation);
            }

            $desiredOrder = isset($validated['order_index']) ? (int) $validated['order_index'] : null;
            $this->reindexLocation($newLocation, $desiredOrder !== null ? $nav : null, $desiredOrder);
        });

        $nav->refresh();

        $this->auditService->log(
            action: 'cma_navigation_updated',
            auditable: $nav,
            oldValues: $oldValues,
            newValues: $nav->only(array_keys($oldValues)),
            reason: "Updated navigation link [{$nav->label_en}] in [{$nav->location}].",
            userId: $request->user()?->id
        );

        $returnPage = $request->integer('return_page') ?: null;

        return $this->redirectToZone($nav->location, $returnPage, "Navigation link [{$nav->label_en}] updated.");
    }

    public function toggle(Request $request, string $uuid): RedirectResponse
    {
        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();
        $previous = (bool) $nav->is_enabled;
        $nav->is_enabled = ! $previous;
        $nav->save();

        $this->auditService->log(
            action: 'cma_navigation_toggled',
            auditable: $nav,
            oldValues: ['is_enabled' => $previous],
            newValues: ['is_enabled' => $nav->is_enabled],
            reason: "Toggled navigation link [{$nav->label_en}] in [{$nav->location}].",
            userId: $request->user()?->id
        );

        $stateLabel = $nav->is_enabled ? 'enabled' : 'hidden';
        $returnPage = $request->integer('return_page') ?: null;

        return $this->redirectToZone($nav->location, $returnPage, "Navigation link [{$nav->label_en}] {$stateLabel}.");
    }

    public function move(Request $request, string $uuid): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();

        $newPage = DB::transaction(function () use ($nav, $validated): int {
            $this->reindexLocation($nav->location);

            $siblings = CmaNavigation::query()
                ->where('location', $nav->location)
                ->orderBy('order_index')
                ->orderBy('id')
                ->get()
                ->values();

            $currentIndex = $siblings->search(static fn (CmaNavigation $item): bool => $item->id === $nav->id);
            if ($currentIndex === false) {
                return 1;
            }

            $targetIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if ($targetIndex < 0 || $targetIndex >= $siblings->count()) {
                return (int) (floor($currentIndex / 4) + 1);
            }

            $reordered = $siblings->all();
            $swap = $reordered[$targetIndex];
            $reordered[$targetIndex] = $reordered[$currentIndex];
            $reordered[$currentIndex] = $swap;

            foreach ($reordered as $index => $item) {
                $position = $index + 1;
                if ($item->order_index !== $position) {
                    $item->order_index = $position;
                    $item->save();
                }
            }

            return (int) (floor($targetIndex / 4) + 1);
        });

        $nav->refresh();

        $this->auditService->log(
            action: 'cma_navigation_reordered',
            auditable: $nav,
            oldValues: null,
            newValues: ['location' => $nav->location, 'order_index' => $nav->order_index, 'direction' => $validated['direction']],
            reason: "Moved navigation link [{$nav->label_en}] {$validated['direction']} in [{$nav->location}].",
            userId: $request->user()?->id
        );

        return $this->redirectToZone($nav->location, $newPage > 1 ? $newPage : null, "Reordered [{$nav->label_en}] to position #{$nav->order_index}.");
    }

    public function seedDefaults(Request $request): RedirectResponse
    {
        $validZones = array_keys(CmaNavigation::zoneMetadata());
        $validated = $request->validate([
            'location' => ['required', 'string', Rule::in($validZones)],
        ]);

        $location = $validated['location'];
        $definitions = CmaNavigation::defaultDefinitionsForLocation($location);
        $insertedCount = 0;

        DB::transaction(function () use ($location, $definitions, &$insertedCount): void {
            $nextOrder = (int) (CmaNavigation::query()->where('location', $location)->max('order_index') ?? 0);

            foreach ($definitions as $definition) {
                $exists = CmaNavigation::query()
                    ->where('location', $location)
                    ->where('url', $definition['url'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $nextOrder++;
                CmaNavigation::query()->create(array_merge($definition, [
                    'order_index' => $nextOrder,
                    'is_enabled' => true,
                ]));
                $insertedCount++;
            }

            $this->reindexLocation($location);
        });

        $this->auditService->log(
            action: 'cma_navigation_defaults_imported',
            auditable: CmaNavigation::class,
            oldValues: null,
            newValues: ['location' => $location, 'inserted' => $insertedCount],
            reason: "Imported {$insertedCount} built-in default navigation links into [{$location}].",
            userId: $request->user()?->id
        );

        $message = $insertedCount > 0
            ? "Imported {$insertedCount} built-in link(s) into {$location}. You can now edit or delete each individually."
            : "All built-in default links for {$location} are already loaded.";

        return $this->redirectToZone($location, null, $message);
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();
        $location = $nav->location;
        $label = $nav->label_en;
        $deletedValues = $nav->only(['location', 'label_en', 'url', 'order_index']);

        DB::transaction(function () use ($nav, $location, $label, $deletedValues, $request): void {
            $this->auditService->log(
                action: 'cma_navigation_deleted',
                auditable: $nav,
                oldValues: $deletedValues,
                newValues: null,
                reason: "Deleted navigation link [{$label}] from [{$location}].",
                userId: $request->user()?->id
            );

            $nav->delete();
            $this->reindexLocation($location);
        });

        return $this->redirectToZone($location, null, "Navigation link [{$label}] deleted.");
    }

    /**
     * Validate create or update navigation payloads with shared constraints.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isUpdate): array
    {
        $validZones = array_keys(CmaNavigation::zoneMetadata());

        return $request->validate([
            'location' => [
                $isUpdate ? 'sometimes' : 'required',
                'string',
                Rule::in($validZones),
            ],
            'label_en' => ['required', 'string', 'max:80'],
            'label_am' => ['nullable', 'string', 'max:80'],
            'label_om' => ['nullable', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:255'],
            'target' => [$isUpdate ? 'nullable' : 'required', 'in:_self,_blank'],
            'badge_text' => ['nullable', 'string', 'max:20'],
            'badge_variant' => ['nullable', 'string', 'max:20'],
            'order_index' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:999'],
            'is_enabled' => ['sometimes', 'boolean'],
        ]);
    }

    private function reindexLocation(string $location, ?CmaNavigation $placed = null, ?int $desiredPosition = null): void
    {
        $items = CmaNavigation::query()
            ->where('location', $location)
            ->orderBy('order_index')
            ->orderBy('id')
            ->get()
            ->values();

        if ($placed !== null && $desiredPosition !== null) {
            $others = $items
                ->reject(static fn (CmaNavigation $item): bool => $item->id === $placed->id)
                ->values()
                ->all();

            $insertAt = max(0, min($desiredPosition - 1, count($others)));
            array_splice($others, $insertAt, 0, [$placed]);
            $items = collect($others);
        }

        foreach ($items as $index => $item) {
            $expectedOrder = $index + 1;
            if ($item->order_index !== $expectedOrder) {
                $item->order_index = $expectedOrder;
                $item->save();
            }
        }
    }

    private function redirectToZone(string $zone, ?int $page, string $statusMessage): RedirectResponse
    {
        $params = ['zone' => $zone];
        if ($page !== null && $page > 1) {
            $params['page'] = $page;
        }

        return redirect()
            ->route('admin.cma.navigation.index', $params)
            ->with('status', $statusMessage);
    }

    /**
     * Curated internal route presets so administrators avoid typing URLs manually.
     *
     * @return array<string, array<int, array{label_en: string, label_am: string, label_om: string, url: string}>>
     */
    private function quickPresets(): array
    {
        return [
            'Marketplace Modes' => [
                ['label_en' => 'Buy', 'label_am' => 'ግዛ', 'label_om' => 'Biti', 'url' => '/search?mode=BUY'],
                ['label_en' => 'Rent', 'label_am' => 'ተከራይ', 'label_om' => 'Kireessi', 'url' => '/search?mode=RENT'],
                ['label_en' => 'Lease', 'label_am' => 'ሊዝ', 'label_om' => 'Liizii', 'url' => '/search?mode=LEASE'],
                ['label_en' => 'Land', 'label_am' => 'መሬት', 'label_om' => 'Lafa', 'url' => '/search?category=land'],
                ['label_en' => 'Stays', 'label_am' => 'ቆይታዎች', 'label_om' => 'Turtii', 'url' => '/stays'],
                ['label_en' => 'Projects', 'label_am' => 'ፕሮጀክቶች', 'label_om' => 'Pirojektii', 'url' => '/projects'],
                ['label_en' => 'Agents', 'label_am' => 'ወኪሎች', 'label_om' => 'Bakka Bu’oota', 'url' => '/agents'],
                ['label_en' => 'Companies', 'label_am' => 'ኩባንያዎች', 'label_om' => 'Dhaabbilee', 'url' => '/companies'],
            ],
            'Tools, Portals & Plans' => [
                ['label_en' => 'Mortgage Calculator', 'label_am' => 'የሞርጌጅ ካልኩሌተር', 'label_om' => 'Shallaggii Liqi', 'url' => '/calculators/mortgage'],
                ['label_en' => 'Investment Yield & NOI', 'label_am' => 'የኢንቨስትመንት ትርፍ', 'label_om' => 'Bu’aa Invastimantii', 'url' => '/calculators/investment-yield'],
                ['label_en' => 'Valuation (AVM)', 'label_am' => 'የንብረት ግምት', 'label_om' => 'Tilmaama Qabeenyaa', 'url' => '/valuation/calculate'],
                ['label_en' => 'Investor Portfolio', 'label_am' => 'የባለሀብት ፖርትፎሊዮ', 'label_om' => 'Poortifooliyoo', 'url' => '/portfolio/investor'],
                ['label_en' => 'Subscriptions & Plans', 'label_am' => 'የደንበኝነት ዕቅዶች', 'label_om' => 'Karoora Miseensummaa', 'url' => '/subscriptions'],
                ['label_en' => 'About Us', 'label_am' => 'ስለ እኛ', 'label_om' => 'Waa’ee Keenya', 'url' => '/about'],
                ['label_en' => 'Contact Us', 'label_am' => 'ያግኙን', 'label_om' => 'Nu Quunnamaa', 'url' => '/about#contact-us'],
                ['label_en' => 'FAQ', 'label_am' => 'ተደጋጋሚ ጥያቄዎች', 'label_om' => 'Gaaffilee Yeroo Baay’ee', 'url' => '/about#faq'],
            ],
            'Trust & Governance' => [
                ['label_en' => 'Admin Center', 'label_am' => 'የአስተዳደር ማዕከል', 'label_om' => 'Wiirtuu Bulchiinsaa', 'url' => '/admin/dashboard'],
                ['label_en' => 'Languages', 'label_am' => 'ቋንቋዎች', 'label_om' => 'Afaanota', 'url' => '/admin/languages'],
                ['label_en' => 'Security Watchdog', 'label_am' => 'ደህንነት', 'label_om' => 'Nageenya', 'url' => '/admin/security'],
                ['label_en' => 'Locations & GIS', 'label_am' => 'አካባቢዎች እና ጂአይኤስ', 'label_om' => 'Bakka fi GIS', 'url' => '/admin/locations'],
            ],
        ];
    }
}
