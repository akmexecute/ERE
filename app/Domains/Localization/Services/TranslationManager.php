<?php

declare(strict_types=1);

namespace App\Domains\Localization\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Localization\Models\PlatformLanguage;
use App\Domains\Localization\Models\SystemTranslation;
use App\Domains\User\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

final class TranslationManager
{
    public const string LANGUAGES_CACHE_KEY = 'platform_languages.catalog.v1';

    public const array BASE_GROUPS = ['app', 'auth', 'marketplace', 'stays', 'crm', 'projects', 'listings'];

    public function __construct(
        private ?AuditService $auditService = null
    ) {
        $this->auditService = $auditService ?? app(AuditService::class);
    }

    /**
     * Get all configured platform languages (ordered: default first, then sort_order).
     *
     * @return array<string, array{
     *     code: string,
     *     name: string,
     *     native: string,
     *     short_code: string,
     *     flag: string,
     *     direction: string,
     *     is_default: bool,
     *     is_enabled: bool,
     *     is_system: bool,
     *     sort_order: int
     * }>
     */
    public function getLocales(bool $enabledOnly = false): array
    {
        $catalog = $this->loadLanguageCatalog();

        if ($enabledOnly) {
            return array_filter($catalog, static fn (array $lang): bool => (bool) ($lang['is_enabled'] ?? false));
        }

        return $catalog;
    }

    /**
     * Return ordered locale codes registered on the platform.
     *
     * @return array<int, string>
     */
    public function getSupportedLocaleCodes(bool $enabledOnly = true): array
    {
        $codes = array_keys($this->getLocales($enabledOnly));

        return $codes !== [] ? $codes : ['en'];
    }

    /**
     * Curated presets not yet added to the platform (for quick 1-click onboarding).
     *
     * @return array<string, array{
     *     code: string,
     *     name: string,
     *     native_name: string,
     *     short_code: string,
     *     flag: string,
     *     direction: string
     * }>
     */
    public function getPresetLanguages(): array
    {
        $existing = $this->getLocales(enabledOnly: false);

        return array_filter(
            PlatformLanguage::PRESET_CATALOG,
            static fn (array $preset, string $code): bool => ! isset($existing[$code]),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function getDirection(?string $locale = null): string
    {
        $code = strtolower(trim((string) ($locale ?: app()->getLocale())));
        $catalog = $this->getLocales(enabledOnly: false);

        return ($catalog[$code]['direction'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr';
    }

    /**
     * Resolve 2 to 4 languages shown in the user's top utility switcher bar.
     *
     * @return array<string, array<string, mixed>>
     */
    public function resolveTopBarLocalesForUser(?User $user): array
    {
        $enabled = $this->getLocales(enabledOnly: true);
        if ($enabled === []) {
            $enabled = PlatformLanguage::CORE_DEFAULTS;
        }

        $selected = [];
        $preferredCodes = is_array($user?->preferred_bar_locales) ? $user->preferred_bar_locales : [];

        foreach ($preferredCodes as $rawCode) {
            $code = strtolower(trim((string) $rawCode));
            if ($code !== '' && isset($enabled[$code]) && ! isset($selected[$code])) {
                $selected[$code] = $enabled[$code];
                if (count($selected) >= 4) {
                    break;
                }
            }
        }

        // Default / repair: ensure at least 2 (up to 3 by default) active languages appear when available
        $targetMin = empty($preferredCodes) ? min(3, count($enabled)) : min(2, count($enabled));
        if (count($selected) < $targetMin) {
            foreach ($enabled as $code => $meta) {
                if (! isset($selected[$code])) {
                    $selected[$code] = $meta;
                }
                if (count($selected) >= $targetMin) {
                    break;
                }
            }
        }

        return $selected;
    }

    /**
     * Register a new platform language (e.g. Arabic, French, Somali, Tigrigna).
     *
     * @param  array{
     *     code: string,
     *     name: string,
     *     native_name?: ?string,
     *     short_code?: ?string,
     *     flag?: ?string,
     *     direction?: ?string,
     *     is_enabled?: bool
     * }  $data
     */
    public function addLanguage(array $data, ?int $adminId = null): PlatformLanguage
    {
        $code = strtolower(trim((string) ($data['code'] ?? '')));
        if ($code === '' || ! preg_match('/^[a-z]{2,8}(?:-[a-z0-9]{2,4})?$/', $code)) {
            throw new InvalidArgumentException("Invalid language code '{$code}'. Use an ISO code such as ar, fr, ti, so, or en-gb.");
        }

        if (PlatformLanguage::query()->where('code', $code)->exists()) {
            throw new InvalidArgumentException("Language '{$code}' is already registered.");
        }

        PlatformLanguage::ensureCoreSeeded();

        $preset = PlatformLanguage::PRESET_CATALOG[$code] ?? null;
        $rawName = trim((string) ($data['name'] ?? ''));
        $rawNative = trim((string) ($data['native_name'] ?? ''));
        $rawShort = trim((string) ($data['short_code'] ?? ''));
        $rawFlag = trim((string) ($data['flag'] ?? ''));

        $name = $rawName !== '' ? $rawName : ($preset['name'] ?? strtoupper($code));
        $nativeName = $rawNative !== '' ? $rawNative : ($preset['native_name'] ?? $name);
        $shortCode = $this->normalizeShortCode($rawShort !== '' ? $rawShort : ($preset['short_code'] ?? ''), $code);
        $flag = $rawFlag !== '' ? $rawFlag : ($preset['flag'] ?? '🌐');
        $direction = ($data['direction'] ?? $preset['direction'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr';
        $isEnabled = array_key_exists('is_enabled', $data) ? (bool) $data['is_enabled'] : true;
        $nextOrder = ((int) (PlatformLanguage::query()->max('sort_order') ?? 0)) + 1;

        $language = PlatformLanguage::query()->create([
            'code' => $code,
            'name' => $name,
            'native_name' => $nativeName,
            'short_code' => $shortCode,
            'flag' => $flag,
            'direction' => $direction,
            'is_default' => false,
            'is_enabled' => $isEnabled,
            'is_system' => false,
            'sort_order' => $nextOrder,
        ]);

        try {
            $langDir = $this->getLangPath($code);
            if (! File::isDirectory($langDir)) {
                File::makeDirectory($langDir, 0755, true);
            }
        } catch (Throwable) {
            // Database catalog remains authoritative in read-only environments
        }

        $this->clearAllCaches([$code]);

        $this->auditService->log(
            action: 'language.added',
            auditable: 'PlatformLanguage',
            oldValues: null,
            newValues: $language->toDescriptor(),
            reason: "Admin added platform language {$name} ({$code})",
            userId: $adminId
        );

        return $language;
    }

    public function updateLanguage(string $code, array $data, ?int $adminId = null): PlatformLanguage
    {
        $normalized = strtolower(trim($code));
        $language = PlatformLanguage::query()->where('code', $normalized)->firstOrFail();
        $old = $language->toDescriptor();

        $rawShort = trim((string) ($data['short_code'] ?? $language->short_code));

        $language->fill([
            'name' => trim((string) ($data['name'] ?? $language->name)),
            'native_name' => trim((string) ($data['native_name'] ?? $language->native_name)),
            'short_code' => $this->normalizeShortCode($rawShort, $normalized),
            'flag' => trim((string) ($data['flag'] ?? $language->flag)) ?: $language->flag,
            'direction' => ($data['direction'] ?? $language->direction) === 'rtl' ? 'rtl' : 'ltr',
        ]);

        if (! $language->is_default && array_key_exists('is_enabled', $data)) {
            $language->is_enabled = (bool) $data['is_enabled'];
        }

        $language->save();
        $this->clearAllCaches([$normalized]);

        $this->auditService->log(
            action: 'language.updated',
            auditable: 'PlatformLanguage',
            oldValues: $old,
            newValues: $language->toDescriptor(),
            reason: "Admin updated platform language {$normalized}",
            userId: $adminId
        );

        return $language;
    }

    public function toggleLanguage(string $code, bool $enabled, ?int $adminId = null): PlatformLanguage
    {
        $normalized = strtolower(trim($code));
        $language = PlatformLanguage::query()->where('code', $normalized)->firstOrFail();

        if ($language->is_default && ! $enabled) {
            throw new InvalidArgumentException('The primary fallback language cannot be disabled.');
        }

        $language->update(['is_enabled' => $enabled]);
        $this->clearAllCaches([$normalized]);

        $this->auditService->log(
            action: 'language.toggled',
            auditable: 'PlatformLanguage',
            oldValues: ['code' => $normalized, 'is_enabled' => ! $enabled],
            newValues: ['code' => $normalized, 'is_enabled' => $enabled],
            reason: $enabled ? "Enabled language {$normalized}" : "Disabled language {$normalized}",
            userId: $adminId
        );

        return $language;
    }

    public function deleteLanguage(string $code, ?int $adminId = null): void
    {
        $normalized = strtolower(trim($code));
        $language = PlatformLanguage::query()->where('code', $normalized)->firstOrFail();

        if ($language->is_default) {
            throw new InvalidArgumentException('The primary fallback language (English) cannot be deleted.');
        }

        $old = $language->toDescriptor();

        if (Schema::hasTable('system_translations')) {
            SystemTranslation::query()->where('locale', $normalized)->delete();
        }

        $language->delete();
        $this->clearAllCaches([$normalized]);

        $this->auditService->log(
            action: 'language.deleted',
            auditable: 'PlatformLanguage',
            oldValues: $old,
            newValues: null,
            reason: "Admin removed platform language {$normalized}",
            userId: $adminId
        );
    }

    private function loadLanguageCatalog(): array
    {
        if (! Schema::hasTable('platform_languages')) {
            return PlatformLanguage::CORE_DEFAULTS;
        }

        try {
            return Cache::remember(self::LANGUAGES_CACHE_KEY, 3600, function (): array {
                PlatformLanguage::ensureCoreSeeded();

                $rows = PlatformLanguage::query()->ordered()->get();
                if ($rows->isEmpty()) {
                    return PlatformLanguage::CORE_DEFAULTS;
                }

                $catalog = [];
                foreach ($rows as $row) {
                    $catalog[$row->code] = $row->toDescriptor();
                }

                return $catalog;
            });
        } catch (Throwable) {
            return PlatformLanguage::CORE_DEFAULTS;
        }
    }

    private function normalizeShortCode(string $shortCode, string $fallbackCode): string
    {
        $candidate = trim($shortCode) !== '' ? trim($shortCode) : mb_substr(trim($fallbackCode), 0, 4);

        return mb_strtoupper($candidate, 'UTF-8');
    }

    private function getLangPath(string $subpath = ''): string
    {
        return base_path('lang'.($subpath ? '/'.ltrim($subpath, '/') : ''));
    }

    /**
     * @return array<int, string>
     */
    public function discoverGroups(): array
    {
        $enPath = $this->getLangPath('en');
        $discovered = File::isDirectory($enPath)
            ? array_map(fn ($f) => $f->getBasename('.php'), File::files($enPath))
            : [];

        $dbGroups = [];
        if (Schema::hasTable('system_translations')) {
            try {
                $dbGroups = SystemTranslation::query()->distinct()->pluck('group')->all();
            } catch (Throwable) {
                $dbGroups = [];
            }
        }

        return array_values(array_unique(array_merge(self::BASE_GROUPS, $discovered, $dbGroups)));
    }

    /**
     * Get all managed translations across all registered locales, grouped by key.
     * Merges file-based defaults with database overrides.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAllTranslations(): array
    {
        $catalog = $this->getLocales(enabledOnly: false);
        $localeCodes = array_keys($catalog);
        if (! in_array('en', $localeCodes, true)) {
            array_unshift($localeCodes, 'en');
        }

        $enabledNonDefaultLocales = array_keys(array_filter(
            $catalog,
            static fn (array $meta): bool => (bool) ($meta['is_enabled'] ?? false) && ! ($meta['is_default'] ?? false)
        ));

        $groups = $this->discoverGroups();

        // Load database translations if table exists
        $dbTranslations = [];
        if (Schema::hasTable('system_translations')) {
            try {
                $rows = SystemTranslation::query()->get();
                foreach ($rows as $row) {
                    $dotKey = "{$row->group}.{$row->key}";
                    $dbTranslations[$dotKey][$row->locale] = (string) $row->value;
                }
            } catch (Throwable) {
                // In early migrations or testing fallback cleanly
            }
        }

        $translations = [];

        foreach ($groups as $group) {
            $data = [];
            foreach ($localeCodes as $locale) {
                $path = $this->getLangPath("{$locale}/{$group}.php");
                $data[$locale] = File::exists($path) ? (array) (require $path) : [];
            }

            $flattened = $this->flattenGroup($data['en'] ?? [], $group);

            foreach ($flattened as $dotKey => $enVal) {
                $parts = explode('.', $dotKey);
                $subKey = implode('.', array_slice($parts, 1));

                $values = [];
                $missingLocales = [];

                foreach ($localeCodes as $locale) {
                    $defaultVal = $locale === 'en'
                        ? (string) $enVal
                        : ($this->getNestedValue($data[$locale] ?? [], $subKey) ?? '');
                    $resolved = (string) ($dbTranslations[$dotKey][$locale] ?? $defaultVal);
                    $values[$locale] = $resolved;

                    if (in_array($locale, $enabledNonDefaultLocales, true) && trim($resolved) === '') {
                        $missingLocales[] = $locale;
                    }
                }

                $translations[$dotKey] = [
                    'full_key' => $dotKey,
                    'group' => $group,
                    'sub_key' => $subKey,
                    'page' => $this->categorizeKey($dotKey),
                    'values' => $values,
                    'missing_locales' => $missingLocales,
                    'has_missing' => $missingLocales !== [],
                    ...$values,
                ];
            }
        }

        // Also append any database-only keys that were not present in file definitions
        foreach ($dbTranslations as $dotKey => $dbLocales) {
            if (! isset($translations[$dotKey])) {
                $parts = explode('.', $dotKey, 2);
                $group = $parts[0];
                $subKey = $parts[1] ?? '';

                $values = [];
                $missingLocales = [];
                foreach ($localeCodes as $locale) {
                    $resolved = (string) ($dbLocales[$locale] ?? '');
                    $values[$locale] = $resolved;
                    if (in_array($locale, $enabledNonDefaultLocales, true) && trim($resolved) === '') {
                        $missingLocales[] = $locale;
                    }
                }

                $translations[$dotKey] = [
                    'full_key' => $dotKey,
                    'group' => $group,
                    'sub_key' => $subKey,
                    'page' => $this->categorizeKey($dotKey),
                    'values' => $values,
                    'missing_locales' => $missingLocales,
                    'has_missing' => $missingLocales !== [],
                    ...$values,
                ];
            }
        }

        return $translations;
    }

    /**
     * Compute statistics and coverage reports for all registered languages.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getLanguageStats(): array
    {
        $all = $this->getAllTranslations();
        $total = count($all);
        $catalog = $this->getLocales(enabledOnly: false);

        $stats = [];
        foreach ($catalog as $code => $meta) {
            $translated = 0;
            foreach ($all as $item) {
                $val = trim((string) ($item['values'][$code] ?? $item[$code] ?? ''));
                if ($val !== '') {
                    $translated++;
                }
            }

            $missing = max(0, $total - $translated);
            $coverage = $total > 0 ? (int) round(($translated / $total) * 100) : 100;

            $stats[$code] = [
                ...$meta,
                'total' => $total,
                'translated' => $translated,
                'missing' => $missing,
                'coverage' => $coverage,
            ];
        }

        return $stats;
    }

    /**
     * Read default translation definitions directly from disk PHP language files.
     * Does NOT merge database overrides.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getFileTranslations(): array
    {
        $groups = $this->discoverGroups();
        $localeCodes = $this->getSupportedLocaleCodes(enabledOnly: false);
        $fileTranslations = [];

        foreach ($groups as $group) {
            $data = [];
            foreach ($localeCodes as $locale) {
                $path = $this->getLangPath("{$locale}/{$group}.php");
                $data[$locale] = File::exists($path) ? (array) (require $path) : [];
            }

            $flattened = $this->flattenGroup($data['en'] ?? [], $group);

            foreach ($flattened as $dotKey => $enVal) {
                $parts = explode('.', $dotKey);
                $subKey = implode('.', array_slice($parts, 1));

                $row = [
                    'full_key' => $dotKey,
                    'group' => $group,
                    'sub_key' => $subKey,
                    'en' => (string) $enVal,
                ];

                foreach ($localeCodes as $locale) {
                    if ($locale !== 'en') {
                        $row[$locale] = (string) ($this->getNestedValue($data[$locale] ?? [], $subKey) ?? '');
                    }
                }

                $fileTranslations[$dotKey] = $row;
            }
        }

        return $fileTranslations;
    }

    /**
     * Synchronize authoritative language files into the database system_translations catalog.
     */
    public function syncFileDefaultsToDatabase(?int $adminId = null): int
    {
        if (! Schema::hasTable('system_translations')) {
            return 0;
        }

        $fileDefaults = $this->getFileTranslations();
        $localeCodes = $this->getSupportedLocaleCodes(enabledOnly: false);
        $count = 0;
        $affectedGroups = [];

        $knownLegacyDefects = [
            'app.nav.post_property' => [
                'en' => '+ Post Property',
                'am' => '+ ንብረት ይለጥፉ',
                'om' => '+ Qabeenya Maxxansaa',
            ],
        ];

        foreach ($fileDefaults as $dotKey => $item) {
            $group = $item['group'];
            $subKey = $item['sub_key'];
            $affectedGroups[$group] = true;

            foreach ($localeCodes as $locale) {
                $val = trim((string) ($item[$locale] ?? ''));
                if ($val === '') {
                    continue;
                }

                $existing = SystemTranslation::query()
                    ->where('group', $group)
                    ->where('key', $subKey)
                    ->where('locale', $locale)
                    ->first();

                if ($existing === null) {
                    SystemTranslation::query()->create([
                        'group' => $group,
                        'key' => $subKey,
                        'locale' => $locale,
                        'value' => $val,
                        'is_reviewed' => true,
                        'updated_by' => $adminId,
                    ]);
                    $count++;
                } else {
                    $isExactLegacyDefect = isset($knownLegacyDefects[$dotKey][$locale])
                        && $existing->value === $knownLegacyDefects[$dotKey][$locale];

                    if ($isExactLegacyDefect) {
                        $existing->update([
                            'value' => $val,
                            'updated_by' => $adminId ?? $existing->updated_by,
                        ]);
                        $count++;
                    }
                }
            }
        }

        $this->clearAllCaches($localeCodes, array_keys($affectedGroups));

        return $count;
    }

    /**
     * Save updated translations into database catalogue, invalidate cache, and synchronize to disk.
     */
    public function saveTranslations(array $submittedTranslations, ?int $adminId = null): void
    {
        $oldTranslations = $this->getAllTranslations();
        $registeredLocales = $this->getSupportedLocaleCodes(enabledOnly: false);
        $affectedLocales = [];
        $affectedGroups = [];

        foreach ($submittedTranslations as $fullKey => $vals) {
            if (! is_array($vals)) {
                continue;
            }

            $parts = explode('.', (string) $fullKey, 2);
            $group = $parts[0] ?: 'app';
            $subKey = $parts[1] ?? $parts[0];
            $affectedGroups[$group] = true;

            foreach ($registeredLocales as $locale) {
                if (! array_key_exists($locale, $vals) || $vals[$locale] === null) {
                    continue;
                }

                $value = trim((string) $vals[$locale]);
                $affectedLocales[$locale] = true;

                if (Schema::hasTable('system_translations')) {
                    SystemTranslation::query()->updateOrCreate(
                        [
                            'group' => $group,
                            'key' => $subKey,
                            'locale' => $locale,
                        ],
                        [
                            'value' => $value,
                            'is_reviewed' => true,
                            'updated_by' => $adminId,
                        ]
                    );
                }
            }
        }

        $this->clearAllCaches(array_keys($affectedLocales), array_keys($affectedGroups));

        try {
            $this->syncToPhpLangFiles($submittedTranslations, array_keys($affectedLocales));
        } catch (Throwable) {
            // In read-only container environments, database persistence is sufficient
        }

        $this->auditService->log(
            action: 'settings.translations.updated',
            auditable: 'Translation',
            oldValues: ['count' => count($oldTranslations)],
            newValues: [
                'updated_keys' => array_keys($submittedTranslations),
                'locales' => array_keys($affectedLocales),
            ],
            reason: 'Admin updated i18n website translations',
            userId: $adminId
        );
    }

    /**
     * Add a brand-new translation phrase into database catalog and dictionary files.
     * Keeps explicit en/am/om parameters for backward-compatibility alongside arbitrary extraLocales.
     *
     * @param  array<string, string>  $extraLocales
     */
    public function addNewPhrase(
        string $fullKey,
        string $en = '',
        string $am = '',
        string $om = '',
        ?int $adminId = null,
        array $extraLocales = []
    ): void {
        $parts = explode('.', $fullKey, 2);
        $group = $parts[0] ?: 'app';
        $subKey = $parts[1] ?? $parts[0];

        $registered = $this->getSupportedLocaleCodes(enabledOnly: false);
        $payload = [];

        foreach ($registered as $code) {
            if (array_key_exists($code, $extraLocales)) {
                $payload[$code] = trim((string) $extraLocales[$code]);
            } elseif ($code === 'en') {
                $payload['en'] = trim($en);
            } elseif ($code === 'am') {
                $payload['am'] = trim($am);
            } elseif ($code === 'om') {
                $payload['om'] = trim($om);
            }
        }

        foreach ($payload as $locale => $val) {
            if (Schema::hasTable('system_translations')) {
                SystemTranslation::query()->updateOrCreate(
                    [
                        'group' => $group,
                        'key' => $subKey,
                        'locale' => $locale,
                    ],
                    [
                        'value' => $val,
                        'is_reviewed' => true,
                        'updated_by' => $adminId,
                    ]
                );
            }
        }

        $this->clearAllCaches(array_keys($payload), [$group]);

        try {
            foreach ($payload as $locale => $val) {
                $path = $this->getLangPath("{$locale}/{$group}.php");
                $currentData = File::exists($path) ? (array) (require $path) : [];
                $this->setNestedValue($currentData, $subKey, $val);
                $this->writePhpLangFile($path, $currentData);
            }
        } catch (Throwable) {
            // Safe fallback in read-only setups
        }

        $this->auditService->log(
            action: 'settings.translations.phrase_added',
            auditable: 'Translation',
            oldValues: null,
            newValues: ['key' => $fullKey, ...$payload],
            reason: 'Admin created a new i18n translation key',
            userId: $adminId
        );
    }

    /**
     * @param  array<int, string>  $locales
     * @param  array<int, string>  $groups
     */
    public function clearAllCaches(array $locales = [], array $groups = []): void
    {
        Cache::forget(self::LANGUAGES_CACHE_KEY);

        $localeList = $locales !== [] ? $locales : $this->getSupportedLocaleCodes(enabledOnly: false);
        $groupList = $groups !== [] ? $groups : $this->discoverGroups();

        foreach ($localeList as $locale) {
            foreach ($groupList as $group) {
                Cache::forget("system_translations:{$locale}:{$group}");
            }
        }

        app()->forgetInstance('translator');
    }

    private function categorizeKey(string $dotKey): string
    {
        return match (true) {
            str_starts_with($dotKey, 'auth.') => '🔐 Login & Authentication',
            str_starts_with($dotKey, 'app.nav.') || str_starts_with($dotKey, 'app.footer.') => '🧭 Navigation, Header & Footer',
            str_starts_with($dotKey, 'app.hero.') || str_starts_with($dotKey, 'app.calendar_widget.') || str_starts_with($dotKey, 'app.gis_section.') || str_starts_with($dotKey, 'app.features.') => '🌟 Home Hero & Landing',
            str_starts_with($dotKey, 'app.dashboard.') => '👤 User Profile & Dashboard',
            str_starts_with($dotKey, 'marketplace.details.') || str_starts_with($dotKey, 'marketplace.negotiation.') => '🏠 Property Details & Legal Vault',
            str_starts_with($dotKey, 'marketplace.') => '🔍 Marketplace Search & Map',
            str_starts_with($dotKey, 'stays.') => '🏨 Short-Stays & Host Ops',
            str_starts_with($dotKey, 'crm.') => '💼 Agency CRM & Pipeline',
            str_starts_with($dotKey, 'projects.') => '🏗️ Developer Projects & Units',
            str_starts_with($dotKey, 'listings.') => '📝 Post Property & Listings',
            str_starts_with($dotKey, 'app.status.') => '🏷️ Property Statuses',
            str_starts_with($dotKey, 'app.roles.') => '👥 Roles & Personas',
            default => '🌐 General Platform Words',
        };
    }

    /**
     * @param  array<int, string>  $locales
     */
    private function syncToPhpLangFiles(array $submittedTranslations, array $locales): void
    {
        $groups = $this->discoverGroups();

        foreach ($groups as $group) {
            foreach ($locales as $locale) {
                $hasGroupUpdates = false;
                foreach ($submittedTranslations as $fullKey => $vals) {
                    if (str_starts_with((string) $fullKey, "{$group}.") && is_array($vals) && array_key_exists($locale, $vals)) {
                        $hasGroupUpdates = true;
                        break;
                    }
                }

                if (! $hasGroupUpdates) {
                    continue;
                }

                $path = $this->getLangPath("{$locale}/{$group}.php");
                $currentData = File::exists($path) ? (array) (require $path) : [];

                foreach ($submittedTranslations as $fullKey => $vals) {
                    if (! str_starts_with((string) $fullKey, "{$group}.")) {
                        continue;
                    }

                    $subKey = substr((string) $fullKey, strlen("{$group}."));
                    $val = $vals[$locale] ?? null;

                    if ($val !== null) {
                        $this->setNestedValue($currentData, $subKey, trim((string) $val));
                    }
                }

                $this->writePhpLangFile($path, $currentData);
            }
        }
    }

    private function flattenGroup(array $array, string $prefix): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $newKey = $prefix.'.'.$key;
            if (is_array($value)) {
                $result = array_merge($result, $this->flattenGroup($value, $newKey));
            } else {
                $result[$newKey] = $value;
            }
        }

        return $result;
    }

    private function getNestedValue(array $array, string $dotKey): ?string
    {
        $keys = explode('.', $dotKey);
        $current = $array;

        foreach ($keys as $k) {
            if (! is_array($current) || ! array_key_exists($k, $current)) {
                return null;
            }
            $current = $current[$k];
        }

        return is_string($current) ? $current : null;
    }

    private function setNestedValue(array &$array, string $dotKey, string $value): void
    {
        $keys = explode('.', $dotKey);
        $current = &$array;

        foreach ($keys as $k) {
            if (! isset($current[$k]) || ! is_array($current[$k])) {
                $current[$k] = [];
            }
            $current = &$current[$k];
        }

        $current = $value;
    }

    private function writePhpLangFile(string $path, array $data): void
    {
        $dir = dirname($path);
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $exported = var_export($data, true);
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn {$exported};\n";

        File::put($path, $content);
    }
}
