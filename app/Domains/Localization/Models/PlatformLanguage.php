<?php

declare(strict_types=1);

namespace App\Domains\Localization\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class PlatformLanguage extends Model
{
    protected $table = 'platform_languages';

    /**
     * Core baseline languages seeded on installation.
     *
     * @var array<string, array{
     *     code: string,
     *     name: string,
     *     native_name: string,
     *     short_code: string,
     *     flag: string,
     *     direction: string,
     *     is_default: bool,
     *     is_enabled: bool,
     *     is_system: bool,
     *     sort_order: int
     * }>
     */
    public const array CORE_DEFAULTS = [
        'en' => [
            'code' => 'en',
            'name' => 'English',
            'native_name' => 'English',
            'short_code' => 'EN',
            'flag' => '🇬🇧',
            'direction' => 'ltr',
            'is_default' => true,
            'is_enabled' => true,
            'is_system' => true,
            'sort_order' => 1,
        ],
        'am' => [
            'code' => 'am',
            'name' => 'Amharic',
            'native_name' => 'አማርኛ',
            'short_code' => 'አማ',
            'flag' => '🇪🇹',
            'direction' => 'ltr',
            'is_default' => false,
            'is_enabled' => true,
            'is_system' => true,
            'sort_order' => 2,
        ],
        'om' => [
            'code' => 'om',
            'name' => 'Afaan Oromo',
            'native_name' => 'Afaan Oromoo',
            'short_code' => 'OM',
            'flag' => '🌳',
            'direction' => 'ltr',
            'is_default' => false,
            'is_enabled' => true,
            'is_system' => true,
            'sort_order' => 3,
        ],
    ];

    /**
     * Curated presets for quick onboarding (including RTL languages like Arabic).
     *
     * @var array<string, array{
     *     code: string,
     *     name: string,
     *     native_name: string,
     *     short_code: string,
     *     flag: string,
     *     direction: string
     * }>
     */
    public const array PRESET_CATALOG = [
        'ar' => ['code' => 'ar', 'name' => 'Arabic', 'native_name' => 'العربية', 'short_code' => 'AR', 'flag' => '🇸🇦', 'direction' => 'rtl'],
        'ti' => ['code' => 'ti', 'name' => 'Tigrigna', 'native_name' => 'ትግርኛ', 'short_code' => 'ትግ', 'flag' => '🇪🇹', 'direction' => 'ltr'],
        'so' => ['code' => 'so', 'name' => 'Somali', 'native_name' => 'Soomaali', 'short_code' => 'SO', 'flag' => '🇸🇴', 'direction' => 'ltr'],
        'fr' => ['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'short_code' => 'FR', 'flag' => '🇫🇷', 'direction' => 'ltr'],
        'sw' => ['code' => 'sw', 'name' => 'Swahili', 'native_name' => 'Kiswahili', 'short_code' => 'SW', 'flag' => '🇰🇪', 'direction' => 'ltr'],
        'es' => ['code' => 'es', 'name' => 'Spanish', 'native_name' => 'Español', 'short_code' => 'ES', 'flag' => '🇪🇸', 'direction' => 'ltr'],
        'tr' => ['code' => 'tr', 'name' => 'Turkish', 'native_name' => 'Türkçe', 'short_code' => 'TR', 'flag' => '🇹🇷', 'direction' => 'ltr'],
        'zh' => ['code' => 'zh', 'name' => 'Chinese', 'native_name' => '中文', 'short_code' => 'ZH', 'flag' => '🇨🇳', 'direction' => 'ltr'],
    ];

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'short_code',
        'flag',
        'direction',
        'is_default',
        'is_enabled',
        'is_system',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_enabled' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_default')->orderBy('sort_order')->orderBy('id');
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function toDescriptor(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'native' => $this->native_name,
            'short_code' => $this->short_code,
            'flag' => $this->flag,
            'direction' => $this->direction,
            'is_default' => (bool) $this->is_default,
            'is_enabled' => (bool) $this->is_enabled,
            'is_system' => (bool) $this->is_system,
            'sort_order' => (int) $this->sort_order,
        ];
    }

    public static function ensureCoreSeeded(): void
    {
        if (self::query()->count() > 0) {
            return;
        }

        foreach (self::CORE_DEFAULTS as $attrs) {
            self::query()->firstOrCreate(['code' => $attrs['code']], $attrs);
        }
    }
}
