<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class CmaFooterColumn extends Model
{
    use HasUuids;

    protected $table = 'cma_footer_columns';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'location',
        'row_index',
        'column_index',
        'title_en',
        'title_am',
        'title_om',
        'show_brand_intro',
    ];

    protected $casts = [
        'row_index' => 'integer',
        'column_index' => 'integer',
        'show_brand_intro' => 'boolean',
    ];

    /**
     * Canonical defaults for all 8 footer grid slots (Rows 1–2 x Columns 1–4).
     *
     * @return array<string, array{location: string, row_index: int, column_index: int, title_en: string, title_am: ?string, title_om: ?string, show_brand_intro: bool}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            CmaNavigation::LOCATION_FOOTER_COL1 => [
                'location' => CmaNavigation::LOCATION_FOOTER_COL1,
                'row_index' => 1,
                'column_index' => 1,
                'title_en' => 'Marketplace Discovery',
                'title_am' => 'የገበያ ፍለጋ',
                'title_om' => 'Sakatta’insa Gabaa',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_COL2 => [
                'location' => CmaNavigation::LOCATION_FOOTER_COL2,
                'row_index' => 1,
                'column_index' => 2,
                'title_en' => 'Financial Tools & Portfolios',
                'title_am' => 'የፋይናንስ መሳሪያዎች እና ፖርትፎሊዮ',
                'title_om' => 'Meeshaalee Faayinaansii',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_COL3 => [
                'location' => CmaNavigation::LOCATION_FOOTER_COL3,
                'row_index' => 1,
                'column_index' => 3,
                'title_en' => 'Administration & Trust',
                'title_am' => 'አስተዳደር እና እምነት',
                'title_om' => 'Bulchiinsa fi Amanamummaa',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_COL4 => [
                'location' => CmaNavigation::LOCATION_FOOTER_COL4,
                'row_index' => 1,
                'column_index' => 4,
                'title_en' => 'Platform & Resources',
                'title_am' => 'መድረክ እና መርጃዎች',
                'title_om' => 'Waltajjii fi Qabeenya',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_R2_COL1 => [
                'location' => CmaNavigation::LOCATION_FOOTER_R2_COL1,
                'row_index' => 2,
                'column_index' => 1,
                'title_en' => 'Quick Resources',
                'title_am' => 'ፈጣን መርጃዎች',
                'title_om' => 'Qabeenya Ariifataa',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_R2_COL2 => [
                'location' => CmaNavigation::LOCATION_FOOTER_R2_COL2,
                'row_index' => 2,
                'column_index' => 2,
                'title_en' => 'Buyer & Tenant Guides',
                'title_am' => 'የገዢ እና የተከራይ መመሪያዎች',
                'title_om' => 'Qajeelfama Bitaa fi Kireeffataa',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_R2_COL3 => [
                'location' => CmaNavigation::LOCATION_FOOTER_R2_COL3,
                'row_index' => 2,
                'column_index' => 3,
                'title_en' => 'Compliance & Legal',
                'title_am' => 'ህጋዊ እና ተገዢነት',
                'title_om' => 'Seeraa fi Hordoffii',
                'show_brand_intro' => false,
            ],
            CmaNavigation::LOCATION_FOOTER_R2_COL4 => [
                'location' => CmaNavigation::LOCATION_FOOTER_R2_COL4,
                'row_index' => 2,
                'column_index' => 4,
                'title_en' => 'Support & Connect',
                'title_am' => 'ድጋፍ እና ግንኙነት',
                'title_om' => 'Deeggarsa fi Quunnamtii',
                'show_brand_intro' => false,
            ],
        ];
    }

    /**
     * Ensure all 8 canonical footer column slots exist in storage before swapping order positions.
     */
    public static function ensureAllPersisted(): void
    {
        foreach (self::defaultDefinitions() as $location => $defaults) {
            self::query()->firstOrCreate(['location' => $location], $defaults);
        }
    }

    /**
     * Resolve all 8 footer columns keyed by location, merging persisted overrides over canonical defaults.
     *
     * @return Collection<string, self>
     */
    public static function resolvedAll(): Collection
    {
        $persisted = Schema::hasTable('cma_footer_columns')
            ? self::query()->get()->keyBy('location')
            : collect();

        $resolved = collect();
        foreach (self::defaultDefinitions() as $location => $defaults) {
            $existing = $persisted->get($location);
            $resolved->put($location, $existing instanceof self ? $existing : new self($defaults));
        }

        return $resolved->sortBy(static fn (self $col): int => ($col->row_index * 10) + $col->column_index);
    }

    /**
     * Build the active matrix of rows (1..rowsCount) and columns (1..columnsCount) ordered by row_index & column_index.
     *
     * @return array<int, array<int, self>>
     */
    public static function activeMatrix(int $rowsCount, int $columnsCount): array
    {
        $clampedRows = max(CmaFooterSetting::MIN_ROWS, min(CmaFooterSetting::MAX_ROWS, $rowsCount));
        $clampedCols = max(CmaFooterSetting::MIN_COLUMNS, min(CmaFooterSetting::MAX_COLUMNS, $columnsCount));

        $rows = [];
        for ($row = 1; $row <= $clampedRows; $row++) {
            $rows[$row] = [];
        }

        foreach (self::resolvedAll() as $slot) {
            $r = (int) $slot->row_index;
            $c = (int) $slot->column_index;
            if ($r >= 1 && $r <= $clampedRows && $c >= 1 && $c <= $clampedCols) {
                $rows[$r][$c] = $slot;
            }
        }

        foreach ($rows as $rowIdx => $cols) {
            ksort($rows[$rowIdx]);
        }

        return $rows;
    }

    /**
     * Move a column slot to (targetRow, targetColumn), swapping cleanly with the existing occupant.
     *
     * @return array{source: self, swapped: ?self}
     */
    public static function moveToCoordinate(string $sourceLocation, int $targetRow, int $targetColumn): array
    {
        self::ensureAllPersisted();

        /** @var self $source */
        $source = self::query()->where('location', $sourceLocation)->firstOrFail();

        if ($source->row_index === $targetRow && $source->column_index === $targetColumn) {
            return ['source' => $source, 'swapped' => null];
        }

        $occupant = self::query()
            ->where('row_index', $targetRow)
            ->where('column_index', $targetColumn)
            ->where('location', '!=', $sourceLocation)
            ->first();

        $oldRow = $source->row_index;
        $oldCol = $source->column_index;

        if ($occupant instanceof self) {
            $occupant->update([
                'row_index' => $oldRow,
                'column_index' => $oldCol,
            ]);
        }

        $source->update([
            'row_index' => $targetRow,
            'column_index' => $targetColumn,
        ]);

        return [
            'source' => $source->refresh(),
            'swapped' => $occupant?->refresh(),
        ];
    }

    /**
     * Swap all columns between Row 1 and Row 2.
     */
    public static function swapRows(): void
    {
        self::ensureAllPersisted();

        $columns = self::query()->get();
        foreach ($columns as $column) {
            $column->update([
                'row_index' => $column->row_index === 1 ? 2 : 1,
            ]);
        }
    }

    public static function locationFor(int $row, int $column): string
    {
        if ($row === 1) {
            return match ($column) {
                1 => CmaNavigation::LOCATION_FOOTER_COL1,
                2 => CmaNavigation::LOCATION_FOOTER_COL2,
                3 => CmaNavigation::LOCATION_FOOTER_COL3,
                default => CmaNavigation::LOCATION_FOOTER_COL4,
            };
        }

        return match ($column) {
            1 => CmaNavigation::LOCATION_FOOTER_R2_COL1,
            2 => CmaNavigation::LOCATION_FOOTER_R2_COL2,
            3 => CmaNavigation::LOCATION_FOOTER_R2_COL3,
            default => CmaNavigation::LOCATION_FOOTER_R2_COL4,
        };
    }

    public function localizedTitle(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return match ($loc) {
            'am' => $this->title_am ?: $this->title_en,
            'om' => $this->title_om ?: $this->title_en,
            default => $this->title_en,
        };
    }
}
