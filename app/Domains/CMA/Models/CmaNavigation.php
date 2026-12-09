<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class CmaNavigation extends Model
{
    use HasFactory, HasUuids;

    public const LOCATION_HEADER = 'header';

    public const LOCATION_FOOTER_COL1 = 'footer_col1';

    public const LOCATION_FOOTER_COL2 = 'footer_col2';

    public const LOCATION_FOOTER_COL3 = 'footer_col3';

    public const LOCATION_FOOTER_COL4 = 'footer_col4';

    public const LOCATION_FOOTER_R2_COL1 = 'footer_r2_col1';

    public const LOCATION_FOOTER_R2_COL2 = 'footer_r2_col2';

    public const LOCATION_FOOTER_R2_COL3 = 'footer_r2_col3';

    public const LOCATION_FOOTER_R2_COL4 = 'footer_r2_col4';

    protected $table = 'cma_navigations';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'location',
        'label_en',
        'label_am',
        'label_om',
        'url',
        'target',
        'order_index',
        'is_enabled',
        'badge_text',
        'badge_variant',
    ];

    protected $casts = [
        'order_index' => 'integer',
        'is_enabled' => 'boolean',
    ];

    /**
     * Canonical navigation zone metadata shared across controller, preview, and Blade UI.
     *
     * @return array<string, array{label: string, short_label: string, description: string, group: string, row_index: int, column_index: int}>
     */
    public static function zoneMetadata(): array
    {
        $zones = [
            self::LOCATION_HEADER => [
                'label' => 'Header Main Menu',
                'short_label' => 'Header Menu',
                'description' => 'Primary top bar links visible across desktop navigation.',
                'group' => 'header',
                'row_index' => 0,
                'column_index' => 0,
            ],
        ];

        foreach (CmaFooterColumn::defaultDefinitions() as $location => $slot) {
            $zones[$location] = [
                'label' => "Footer Row {$slot['row_index']} · Col {$slot['column_index']} ({$slot['title_en']})",
                'short_label' => "R{$slot['row_index']} · C{$slot['column_index']}",
                'description' => "Footer grid Row {$slot['row_index']}, Column {$slot['column_index']} ({$slot['title_en']}).",
                'group' => 'footer',
                'row_index' => $slot['row_index'],
                'column_index' => $slot['column_index'],
            ];
        }

        return $zones;
    }

    /**
     * Supported badge variant options mapped to human labels and CSS utility classes.
     *
     * @return array<string, array{label: string, classes: string}>
     */
    public static function badgeVariants(): array
    {
        return [
            'slate' => [
                'label' => 'Neutral Slate',
                'classes' => 'bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]',
            ],
            'primary' => [
                'label' => 'Forest Sage (Primary)',
                'classes' => 'bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20',
            ],
            'amber' => [
                'label' => 'Warm Stone / Amber',
                'classes' => 'bg-[#ece8df] text-[#1d1d1f] border border-[#d9d2c5]',
            ],
            'gold' => [
                'label' => 'Gold Highlight',
                'classes' => 'bg-amber-50 text-amber-800 border border-amber-200',
            ],
        ];
    }

    /**
     * Built-in default links rendered when a navigation zone has zero customized database records.
     *
     * @return array<int, array{location: string, label_en: string, label_am: ?string, label_om: ?string, url: string, target: string, badge_text: ?string, badge_variant: ?string}>
     */
    public static function defaultDefinitionsForLocation(string $location): array
    {
        $catalog = [
            self::LOCATION_HEADER => [
                ['label_en' => 'Buy', 'label_am' => 'ግዛ', 'label_om' => 'Biti', 'url' => '/search?mode=BUY', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Rent', 'label_am' => 'ተከራይ', 'label_om' => 'Kireessi', 'url' => '/search?mode=RENT', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Lease', 'label_am' => 'ሊዝ', 'label_om' => 'Liizii', 'url' => '/search?mode=LEASE', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Land', 'label_am' => 'መሬት', 'label_om' => 'Lafa', 'url' => '/search?category=land', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Stays', 'label_am' => 'ቆይታዎች', 'label_om' => 'Turtii', 'url' => '/stays', 'target' => '_self', 'badge_text' => 'Stays', 'badge_variant' => 'slate'],
                ['label_en' => 'Projects', 'label_am' => 'ፕሮጀክቶች', 'label_om' => 'Pirojektii', 'url' => '/projects', 'target' => '_self', 'badge_text' => 'Projects', 'badge_variant' => 'amber'],
                ['label_en' => 'Plans', 'label_am' => 'ዕቅዶች', 'label_om' => 'Karoora', 'url' => '/subscriptions', 'target' => '_self', 'badge_text' => 'Pro', 'badge_variant' => 'gold'],
                ['label_en' => 'About Us', 'label_am' => 'ስለ እኛ', 'label_om' => 'Waa\'ee Keenya', 'url' => '/about', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
            ],
            self::LOCATION_FOOTER_COL1 => [
                ['label_en' => 'Residential & Commercial Sale', 'label_am' => null, 'label_om' => null, 'url' => '/search?mode=BUY', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Long-Term Rentals', 'label_am' => null, 'label_om' => null, 'url' => '/search?mode=RENT', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Commercial & Industrial Leases', 'label_am' => null, 'label_om' => null, 'url' => '/search?mode=LEASE', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Agricultural & Urban Land', 'label_am' => null, 'label_om' => null, 'url' => '/search?category=land', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Luxury Short-Term Stays', 'label_am' => null, 'label_om' => null, 'url' => '/stays', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Licensed Agents (Procl. 1357/2024)', 'label_am' => null, 'label_om' => null, 'url' => '/agents', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Real Estate Companies & Developers', 'label_am' => null, 'label_om' => null, 'url' => '/companies', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
            ],
            self::LOCATION_FOOTER_COL2 => [
                ['label_en' => 'Investor Portfolio Dashboard', 'label_am' => null, 'label_om' => null, 'url' => '/portfolio/investor', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Mortgage Amortization Calculator', 'label_am' => null, 'label_om' => null, 'url' => '/calculators/mortgage', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Investment Yield & NOI Calculator', 'label_am' => null, 'label_om' => null, 'url' => '/calculators/investment-yield', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Automated Valuation Model (AVM)', 'label_am' => null, 'label_om' => null, 'url' => '/valuation/calculate', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Enterprise Portfolio Dashboard', 'label_am' => null, 'label_om' => null, 'url' => '/portfolio/dashboard', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Unit Inventory Matrix', 'label_am' => null, 'label_om' => null, 'url' => '/portfolio/matrix', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Tax Invoicing & VAT/TOT Compliance', 'label_am' => null, 'label_om' => null, 'url' => '/invoices', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
            ],
            self::LOCATION_FOOTER_COL3 => [
                ['label_en' => 'National Admin Center', 'label_am' => null, 'label_om' => null, 'url' => '/admin/dashboard', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Language Management (Module 00)', 'label_am' => null, 'label_om' => null, 'url' => '/admin/languages', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Security & OTP Watchdog (Module 01)', 'label_am' => null, 'label_om' => null, 'url' => '/admin/security', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => '8-Level Location Hierarchy (Module 02)', 'label_am' => null, 'label_om' => null, 'url' => '/admin/locations', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
            ],
            self::LOCATION_FOOTER_COL4 => [
                ['label_en' => 'Developer Projects & Pre-Sales', 'label_am' => null, 'label_om' => null, 'url' => '/projects', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'AI Property Recommendations', 'label_am' => null, 'label_om' => null, 'url' => '/recommendations', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Plans & Subscriptions', 'label_am' => null, 'label_om' => null, 'url' => '/subscriptions', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
                ['label_en' => 'Saved Favorites & Collections', 'label_am' => null, 'label_om' => null, 'url' => '/favorites', 'target' => '_self', 'badge_text' => null, 'badge_variant' => null],
            ],
        ];

        $items = $catalog[$location] ?? [];

        return array_map(
            static fn (array $item): array => array_merge(['location' => $location], $item),
            $items
        );
    }

    public function badgeClasses(): string
    {
        $variants = self::badgeVariants();

        return $variants[$this->badge_variant ?? 'slate']['classes']
            ?? $variants['slate']['classes'];
    }

    public function localizedLabel(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return match ($loc) {
            'am' => $this->label_am ?: $this->label_en,
            'om' => $this->label_om ?: $this->label_en,
            default => $this->label_en,
        };
    }
}
