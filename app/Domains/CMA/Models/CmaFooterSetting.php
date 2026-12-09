<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

final class CmaFooterSetting extends Model
{
    public const int MIN_ROWS = 1;

    public const int MAX_ROWS = 2;

    public const int MIN_COLUMNS = 1;

    public const int MAX_COLUMNS = 4;

    public const int DEFAULT_ROWS = 1;

    public const int DEFAULT_COLUMNS = 4;

    public const string BRAND_NONE = 'none';

    public const string BRAND_TOP = 'top';

    public const string BRAND_LEFT = 'left';

    public const string BRAND_RIGHT = 'right';

    protected $table = 'cma_footer_settings';

    protected $fillable = [
        'rows_count',
        'columns_count',
        'show_brand_banner',
        'brand_position',
    ];

    protected $casts = [
        'rows_count' => 'integer',
        'columns_count' => 'integer',
        'show_brand_banner' => 'boolean',
    ];

    /**
     * Supported brand block placements outside the 1-4 link columns grid.
     *
     * @return array<string, string>
     */
    public static function brandPositions(): array
    {
        return [
            self::BRAND_NONE => 'Excluded',
            self::BRAND_TOP => 'Top',
            self::BRAND_LEFT => 'Left',
            self::BRAND_RIGHT => 'Right',
        ];
    }

    /**
     * Resolve active footer grid dimensions without mutating database state on read.
     */
    public static function resolved(): self
    {
        $record = Schema::hasTable('cma_footer_settings')
            ? self::query()->orderBy('id')->first()
            : null;

        if ($record instanceof self) {
            $record->rows_count = max(self::MIN_ROWS, min(self::MAX_ROWS, (int) $record->rows_count));
            $record->columns_count = max(self::MIN_COLUMNS, min(self::MAX_COLUMNS, (int) $record->columns_count));

            $position = (string) ($record->brand_position ?? '');
            if (! array_key_exists($position, self::brandPositions())) {
                $position = $record->show_brand_banner ? self::BRAND_TOP : self::BRAND_NONE;
            }

            $record->brand_position = $position;
            $record->show_brand_banner = $position !== self::BRAND_NONE;

            return $record;
        }

        return new self([
            'rows_count' => self::DEFAULT_ROWS,
            'columns_count' => self::DEFAULT_COLUMNS,
            'show_brand_banner' => false,
            'brand_position' => self::BRAND_NONE,
        ]);
    }

    /**
     * Literal Tailwind grid classes so Vite static extraction compiles every column variant.
     */
    public function gridCssClass(): string
    {
        return match ((int) $this->columns_count) {
            1 => 'grid-cols-1',
            2 => 'grid-cols-1 md:grid-cols-2',
            3 => 'grid-cols-1 md:grid-cols-3',
            default => 'grid-cols-1 md:grid-cols-4',
        };
    }
}
