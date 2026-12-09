<?php

declare(strict_types=1);

namespace App\Domains\CMA\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaTheme;
use App\Domains\User\Models\User;
use Illuminate\Support\Facades\Cache;

final class CmaThemeManager
{
    public const string CACHE_KEY = 'cma_active_theme_global';

    /**
     * Canonical brand identity defaults used across the public site, dashboards, auth, and exports.
     *
     * @var array{site_title: string, brand_wordmark: string, site_tagline: string, logo_type: string, monogram_text: string, logo_url: string, logo_bg_color: string, logo_text_color: string}
     */
    public const array DEFAULT_BRAND = [
        'site_title' => 'EthioProperty',
        'brand_wordmark' => 'ere',
        'site_tagline' => 'National Real Estate Marketplace & Stays',
        'logo_type' => 'monogram',
        'monogram_text' => 'E',
        'logo_url' => '',
        'logo_bg_color' => '#1d1d1f',
        'logo_text_color' => '#ffffff',
    ];

    private ?CmaTheme $activeThemeMemo = null;

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Retrieve the currently active published global theme.
     */
    public function getActiveGlobalTheme(): CmaTheme
    {
        if ($this->activeThemeMemo instanceof CmaTheme) {
            return $this->activeThemeMemo;
        }

        $cached = Cache::get(self::CACHE_KEY);
        if ($cached instanceof CmaTheme) {
            return $this->activeThemeMemo = $cached;
        }

        $theme = CmaTheme::query()
            ->where('scope', 'global')
            ->where('is_active', true)
            ->where('status', 'published')
            ->latest('version')
            ->first();

        if (! $theme) {
            $theme = CmaTheme::query()
                ->where('scope', 'global')
                ->latest('id')
                ->first();
        }

        $result = $theme ?? $this->createDefaultFallbackTheme();
        Cache::put(self::CACHE_KEY, $result, 3600);

        return $this->activeThemeMemo = $result;
    }

    /**
     * Resolve global system brand identity (logo, monogram, wordmark, site title, tagline).
     *
     * @return array{site_title: string, brand_wordmark: string, site_tagline: string, logo_type: string, monogram_text: string, logo_url: string, logo_bg_color: string, logo_text_color: string, has_image_logo: bool, favicon_url: string}
     */
    public function resolveBrand(?CmaTheme $theme = null): array
    {
        $resolvedTheme = $theme;

        if ($resolvedTheme === null) {
            $previewToken = request()?->query('preview_theme');
            $resolvedTheme = $previewToken
                ? ($this->getPreviewTheme((string) $previewToken) ?? $this->getActiveGlobalTheme())
                : $this->getActiveGlobalTheme();
        }

        $raw = (array) ($resolvedTheme->tokens_json['brand'] ?? []);

        $siteTitle = trim((string) ($raw['site_title'] ?? ''));
        $brandWordmark = trim((string) ($raw['brand_wordmark'] ?? ''));
        $siteTagline = trim((string) ($raw['site_tagline'] ?? ''));
        $monogramText = trim((string) ($raw['monogram_text'] ?? ''));
        $logoUrl = trim((string) ($raw['logo_url'] ?? ''));
        $logoType = ($raw['logo_type'] ?? self::DEFAULT_BRAND['logo_type']) === 'image' ? 'image' : 'monogram';
        $logoBgColor = trim((string) ($raw['logo_bg_color'] ?? ''));
        $logoTextColor = trim((string) ($raw['logo_text_color'] ?? ''));

        $resolvedMonogram = $monogramText !== '' ? $monogramText : self::DEFAULT_BRAND['monogram_text'];
        $resolvedBgColor = $logoBgColor !== '' ? $logoBgColor : self::DEFAULT_BRAND['logo_bg_color'];
        $resolvedTextColor = $logoTextColor !== '' ? $logoTextColor : self::DEFAULT_BRAND['logo_text_color'];
        $hasImageLogo = $logoType === 'image' && $logoUrl !== '';

        return [
            'site_title' => $siteTitle !== '' ? $siteTitle : self::DEFAULT_BRAND['site_title'],
            'brand_wordmark' => $brandWordmark !== '' ? $brandWordmark : self::DEFAULT_BRAND['brand_wordmark'],
            'site_tagline' => $siteTagline !== '' ? $siteTagline : self::DEFAULT_BRAND['site_tagline'],
            'logo_type' => $logoType,
            'monogram_text' => $resolvedMonogram,
            'logo_url' => $logoUrl,
            'logo_bg_color' => $resolvedBgColor,
            'logo_text_color' => $resolvedTextColor,
            'has_image_logo' => $hasImageLogo,
            'favicon_url' => $hasImageLogo
                ? $logoUrl
                : 'data:image/svg+xml,'.rawurlencode($this->buildMonogramFaviconSvg($resolvedMonogram, $resolvedBgColor, $resolvedTextColor)),
        ];
    }

    /**
     * Generate a square SVG badge representing the active brand monogram for browser tab icons.
     */
    public function buildMonogramFaviconSvg(string $monogramText, string $bgColor, string $textColor): string
    {
        $safeBg = preg_match('/^#[0-9a-fA-F]{3,8}$/', trim($bgColor)) === 1
            ? trim($bgColor)
            : self::DEFAULT_BRAND['logo_bg_color'];
        $safeText = preg_match('/^#[0-9a-fA-F]{3,8}$/', trim($textColor)) === 1
            ? trim($textColor)
            : self::DEFAULT_BRAND['logo_text_color'];

        $cleanText = mb_substr(trim($monogramText), 0, 4);
        if ($cleanText === '') {
            $cleanText = self::DEFAULT_BRAND['monogram_text'];
        }

        $charLen = mb_strlen($cleanText);
        $fontSize = match (true) {
            $charLen <= 1 => 36,
            $charLen === 2 => 27,
            default => 20,
        };

        $escapedText = htmlspecialchars($cleanText, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="%s"/><text x="32" y="32" fill="%s" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif" font-size="%d" font-weight="700" text-anchor="middle" dominant-baseline="central">%s</text></svg>',
            $safeBg,
            $safeText,
            $fontSize,
            $escapedText
        );
    }

    /**
     * Format browser document title consistently with the active system brand title.
     */
    public function formatPageTitle(?string $pageTitle = null, ?CmaTheme $theme = null): string
    {
        $brand = $this->resolveBrand($theme);
        $trimmed = trim((string) ($pageTitle ?? ''));

        if ($trimmed === '') {
            return "{$brand['site_title']} — {$brand['site_tagline']}";
        }

        if (str_contains($trimmed, $brand['site_title'])) {
            return $trimmed;
        }

        return "{$trimmed} — {$brand['site_title']}";
    }

    /**
     * Get the latest draft theme if one exists.
     */
    public function getDraftTheme(): ?CmaTheme
    {
        return CmaTheme::query()
            ->where('scope', 'global')
            ->where('status', 'draft')
            ->latest('id')
            ->first();
    }

    /**
     * Get predefined theme preset design tokens.
     */
    public function getPreset(string $key): array
    {
        $presets = [
            'corporate_gold' => [
                'canvas' => [
                    'target' => 'main_wrapper',
                    'bg_type' => 'color',
                    'bg_color' => '#E9ECEF',
                    'overlay_opacity' => 0.0,
                ],
                'cards' => [
                    'property' => [
                        'bg_color' => '#FFFFFF',
                        'title_color' => '#0B0D0E',
                        'text_color' => '#5A626A',
                        'price_color' => '#0B0D0E',
                        'border_color' => 'rgba(11, 13, 14, 0.1)',
                        'border_radius' => '24px',
                    ],
                ],
                'buttons' => [
                    'primary' => [
                        'bg_color' => '#00E640',
                        'text_color' => '#0B0D0E',
                    ],
                ],
            ],
            'modern_dark' => [
                'canvas' => [
                    'target' => 'main_wrapper',
                    'bg_type' => 'color',
                    'bg_color' => '#121217',
                    'overlay_opacity' => 0.0,
                ],
                'cards' => [
                    'property' => [
                        'bg_color' => '#1E1E26',
                        'title_color' => '#F4F4F4',
                        'text_color' => '#A0A5B5',
                        'price_color' => '#00E640',
                        'border_color' => 'rgba(255, 255, 255, 0.1)',
                        'border_radius' => '24px',
                    ],
                ],
                'buttons' => [
                    'primary' => [
                        'bg_color' => '#00E640',
                        'text_color' => '#0B0D0E',
                    ],
                ],
            ],
            'warm_terracotta' => [
                'canvas' => [
                    'target' => 'main_wrapper',
                    'bg_type' => 'color',
                    'bg_color' => '#FAF5F0',
                    'overlay_opacity' => 0.0,
                ],
                'cards' => [
                    'property' => [
                        'bg_color' => '#FFFFFF',
                        'title_color' => '#7C2D12',
                        'text_color' => '#78350F',
                        'price_color' => '#9A3412',
                        'border_color' => '#FED7AA',
                        'border_radius' => '12px',
                    ],
                ],
                'buttons' => [
                    'primary' => [
                        'bg_color' => '#EA580C',
                        'text_color' => '#FFFFFF',
                    ],
                ],
            ],
            'ethiopian_saffron' => [
                'canvas' => [
                    'target' => 'main_wrapper',
                    'bg_type' => 'color',
                    'bg_color' => '#FFFDF0',
                    'overlay_opacity' => 0.0,
                ],
                'cards' => [
                    'property' => [
                        'bg_color' => '#FFFFFF',
                        'title_color' => '#005B41',
                        'text_color' => '#474C5C',
                        'price_color' => '#D97706',
                        'border_color' => '#FDE68A',
                        'border_radius' => '16px',
                    ],
                ],
                'buttons' => [
                    'primary' => [
                        'bg_color' => '#005B41',
                        'text_color' => '#FFFFFF',
                    ],
                ],
            ],
            'viva_twilight' => [
                'canvas' => [
                    'target' => 'homepage_only',
                    'bg_type' => 'color',
                    'bg_color' => '#F4F7FB',
                    'overlay_opacity' => 0.0,
                ],
                'cards' => [
                    'property' => [
                        'bg_color' => '#FFFFFF',
                        'title_color' => '#0E2238',
                        'text_color' => '#5A6B7C',
                        'price_color' => '#F15A24',
                        'border_color' => '#E2E8F0',
                        'border_radius' => '16px',
                    ],
                ],
                'buttons' => [
                    'primary' => [
                        'bg_color' => '#F15A24',
                        'text_color' => '#FFFFFF',
                        'hover_bg' => '#D94A18',
                    ],
                ],
            ],
        ];

        return $presets[$key] ?? $presets['corporate_gold'];
    }

    /**
     * Retrieve a theme for preview mode by UUID or ID.
     */
    public function getPreviewTheme(string $identifier): ?CmaTheme
    {
        return CmaTheme::query()
            ->where('uuid', $identifier)
            ->orWhere('id', is_numeric($identifier) ? (int) $identifier : 0)
            ->first();
    }

    /**
     * Generate dynamic inline CSS custom properties based on theme tokens.
     */
    public function renderCssCustomProperties(?CmaTheme $theme = null): string
    {
        $activeTheme = $theme ?? $this->getActiveGlobalTheme();
        $tokens = $activeTheme->tokens_json ?? [];

        $canvas = $tokens['canvas'] ?? [];
        $propertyCard = $tokens['cards']['property'] ?? [];
        $agentCard = $tokens['cards']['agent'] ?? [];
        $companyCard = $tokens['cards']['company'] ?? [];
        $primaryBtn = $tokens['buttons']['primary'] ?? [];
        $darkBtn = $tokens['buttons']['dark'] ?? [];
        $typography = $tokens['typography'] ?? [];
        $brand = $this->resolveBrand($activeTheme);

        $css = ":root {\n";
        $css .= "    --ere-brand-mark-bg: {$brand['logo_bg_color']};\n";
        $css .= "    --ere-brand-mark-text: {$brand['logo_text_color']};\n";

        // Canvas Tokens
        $canvasBg = $canvas['bg_color'] ?? '#f6f5f2';
        $canvasType = $canvas['bg_type'] ?? 'color';
        if ($canvasType === 'gradient') {
            $from = $canvas['gradient_from'] ?? '#ffffff';
            $to = $canvas['gradient_to'] ?? '#ece8df';
            $canvasBg = "linear-gradient(to bottom, {$from}, {$to})";
        }
        $css .= "    --ere-canvas-bg: {$canvasBg};\n";
        $css .= '    --ere-canvas-overlay: rgba(0, 0, 0, '.($canvas['overlay_opacity'] ?? 0.0).");\n";

        // Card Tokens (Property)
        $css .= '    --ere-card-bg: '.($propertyCard['bg_color'] ?? '#ffffff').";\n";
        $css .= '    --ere-card-title-color: '.($propertyCard['title_color'] ?? '#0f1512').";\n";
        $css .= '    --ere-card-text-color: '.($propertyCard['text_color'] ?? '#727d78').";\n";
        $css .= '    --ere-card-price-color: '.($propertyCard['price_color'] ?? '#0f1512').";\n";
        $css .= '    --ere-card-border-color: '.($propertyCard['border_color'] ?? '#e5e3de').";\n";
        $css .= '    --ere-card-radius: '.($propertyCard['border_radius'] ?? '22px').";\n";

        // Agent Card Tokens
        $css .= '    --ere-agent-card-bg: '.($agentCard['bg_color'] ?? '#ffffff').";\n";
        $css .= '    --ere-agent-card-title: '.($agentCard['title_color'] ?? '#0f1512').";\n";
        $css .= '    --ere-agent-card-badge: '.($agentCard['badge_color'] ?? '#12715c').";\n";

        // Company Card Tokens
        $css .= '    --ere-company-card-bg: '.($companyCard['bg_color'] ?? '#ffffff').";\n";
        $css .= '    --ere-company-card-title: '.($companyCard['title_color'] ?? '#0f1512').";\n";
        $css .= '    --ere-company-card-accent: '.($companyCard['accent_color'] ?? '#12715c').";\n";

        // Button Tokens
        $css .= '    --ere-btn-primary-bg: '.($primaryBtn['bg_color'] ?? '#e6f2ee').";\n";
        $css .= '    --ere-btn-primary-text: '.($primaryBtn['text_color'] ?? '#0f1512').";\n";
        $css .= '    --ere-btn-primary-hover-bg: '.($primaryBtn['hover_bg'] ?? '#d3e8e0').";\n";
        $css .= '    --ere-btn-primary-hover-text: '.($primaryBtn['hover_text'] ?? '#0f1512').";\n";
        $css .= '    --ere-btn-primary-radius: '.($primaryBtn['border_radius'] ?? '9999px').";\n";

        $css .= '    --ere-btn-dark-bg: '.($darkBtn['bg_color'] ?? '#0f1512').";\n";
        $css .= '    --ere-btn-dark-text: '.($darkBtn['text_color'] ?? '#ffffff').";\n";
        $css .= '    --ere-btn-dark-hover-bg: '.($darkBtn['hover_bg'] ?? '#1e2823').";\n";
        $css .= '    --ere-btn-dark-radius: '.($darkBtn['border_radius'] ?? '9999px').";\n";

        // Typography Tokens
        $css .= '    --ere-font-family-sans: '.($typography['font_sans'] ?? "'Inter', 'Noto Sans Ethiopic', 'Noto Sans Arabic', system-ui, -apple-system, sans-serif").";\n";
        $css .= '    --ere-font-family-display: '.($typography['font_display'] ?? "'Plus Jakarta Sans', 'Noto Sans Ethiopic', system-ui, sans-serif").";\n";
        if (! empty($typography['heading_color'])) {
            $css .= "    --ere-heading-color: {$typography['heading_color']};\n";
        }
        if (! empty($typography['body_color'])) {
            $css .= "    --ere-body-color: {$typography['body_color']};\n";
        }

        // Centralized Bridges to ERE System Tokens & Tailwind v4
        if (! empty($primaryBtn['bg_color'])) {
            $css .= "    --ere-color-primary: {$primaryBtn['bg_color']};\n";
            $accentHex = $agentCard['badge_color'] ?? ($primaryBtn['bg_color'] === '#e6f2ee' || $primaryBtn['bg_color'] === '#dce8e2' ? '#12715c' : $primaryBtn['bg_color']);
            $css .= "    --ere-color-gold: {$accentHex};\n";
        }
        if (! empty($primaryBtn['hover_bg'])) {
            $css .= "    --ere-color-primary-hover: {$primaryBtn['hover_bg']};\n";
            $css .= "    --ere-color-gold-hover: {$primaryBtn['hover_bg']};\n";
        }
        if (! empty($canvasBg)) {
            $css .= "    --ere-color-bg: {$canvasBg};\n";
            $css .= "    --ere-color-canvas: {$canvasBg};\n";
        }
        if (! empty($propertyCard['bg_color'])) {
            $css .= "    --ere-color-surface: {$propertyCard['bg_color']};\n";
            $css .= "    --ere-color-card-bg: {$propertyCard['bg_color']};\n";
        }
        if (! empty($propertyCard['border_color'])) {
            $css .= "    --ere-color-border: {$propertyCard['border_color']};\n";
            $css .= "    --ere-color-line: {$propertyCard['border_color']};\n";
        }
        if (! empty($typography['heading_color'])) {
            $css .= "    --ere-color-text: {$typography['heading_color']};\n";
        }
        if (! empty($typography['body_color'])) {
            $css .= "    --ere-color-muted: {$typography['body_color']};\n";
        }

        $css .= "}\n";

        // Ensure Haven Dark Mode always switches CMA semantic surfaces & contrast tokens cleanly
        $css .= ":root[data-theme=\"dark\"], html.dark {\n";
        $css .= "    --ere-canvas-bg: #0b100f;\n";
        $css .= "    --ere-card-bg: #131918;\n";
        $css .= "    --ere-card-title-color: #f1f5f3;\n";
        $css .= "    --ere-card-text-color: #8b968f;\n";
        $css .= "    --ere-card-price-color: #f1f5f3;\n";
        $css .= "    --ere-card-border-color: rgba(255, 255, 255, 0.11);\n";
        $css .= "    --ere-agent-card-bg: #131918;\n";
        $css .= "    --ere-agent-card-title: #f1f5f3;\n";
        $css .= "    --ere-agent-card-badge: #38c79f;\n";
        $css .= "    --ere-company-card-bg: #131918;\n";
        $css .= "    --ere-company-card-title: #f1f5f3;\n";
        $css .= "    --ere-company-card-accent: #38c79f;\n";
        $css .= "    --ere-btn-primary-bg: #38c79f;\n";
        $css .= "    --ere-btn-primary-text: #06231b;\n";
        $css .= "    --ere-btn-primary-hover-bg: #5adcb8;\n";
        $css .= "    --ere-btn-dark-bg: #38c79f;\n";
        $css .= "    --ere-btn-dark-text: #06231b;\n";
        $css .= "    --ere-heading-color: #f1f5f3;\n";
        $css .= "    --ere-body-color: #8b968f;\n";
        $css .= "    --ere-color-bg: #0b100f;\n";
        $css .= "    --ere-color-canvas: #0b100f;\n";
        $css .= "    --ere-color-surface: #131918;\n";
        $css .= "    --ere-color-card-bg: #131918;\n";
        $css .= "    --ere-color-text: #f1f5f3;\n";
        $css .= "    --ere-color-muted: #8b968f;\n";
        $css .= "    --ere-color-border: rgba(255, 255, 255, 0.11);\n";
        $css .= "    --ere-color-line: rgba(255, 255, 255, 0.11);\n";
        $css .= "    --ere-color-gold: #38c79f;\n";
        $css .= "    --ere-color-primary: rgba(56, 199, 159, 0.16);\n";
        $css .= "}\n";

        // Background DOM Target Scoping
        $target = $canvas['target'] ?? 'main_wrapper';

        if ($target === 'whole_app') {
            // Whole Web Application (All Pages, Dashboards, and Shells)
            $css .= "html, body {\n";
            $css .= "    background: var(--ere-canvas-bg) !important;\n";
            $css .= "    min-height: 100%;\n";
            $css .= "}\n";
            $css .= "#ere-main-canvas, #main-content, .bg-ere-canvas, .bg-ere-bg {\n";
            $css .= "    background-color: var(--ere-canvas-bg) !important;\n";
            $css .= "}\n";

            if ($canvasType === 'image' && ! empty($canvas['media_url'])) {
                $css .= "html, body, #ere-main-canvas, #main-content {\n";
                $css .= "    background-image: url('{$canvas['media_url']}') !important;\n";
                $css .= "    background-size: cover !important;\n";
                $css .= "    background-attachment: fixed !important;\n";
                $css .= "    background-position: center !important;\n";
                $css .= "}\n";
            }
        } elseif ($target === 'body') {
            // Global Body Element
            $css .= "body {\n";
            $css .= "    background: var(--ere-canvas-bg) !important;\n";
            $css .= "}\n";
            $css .= "#ere-main-canvas {\n";
            $css .= "    background: transparent;\n";
            $css .= "}\n";

            if ($canvasType === 'image' && ! empty($canvas['media_url'])) {
                $css .= "body {\n";
                $css .= "    background-image: url('{$canvas['media_url']}') !important;\n";
                $css .= "    background-size: cover !important;\n";
                $css .= "    background-attachment: fixed !important;\n";
                $css .= "    background-position: center !important;\n";
                $css .= "}\n";
            }
        } elseif ($target === 'homepage_only') {
            // Homepage Landing Canvas Only
            $css .= "body.is-homepage, .is-homepage #ere-main-canvas {\n";
            $css .= "    background: var(--ere-canvas-bg) !important;\n";
            $css .= "}\n";

            if ($canvasType === 'image' && ! empty($canvas['media_url'])) {
                $css .= "body.is-homepage #ere-main-canvas {\n";
                $css .= "    background-image: url('{$canvas['media_url']}') !important;\n";
                $css .= "    background-size: cover !important;\n";
                $css .= "    background-position: center !important;\n";
                $css .= "}\n";
            }
        } else {
            // Main Content Wrapper (#ere-main-canvas) — Framed
            $css .= "#ere-main-canvas {\n";
            $css .= "    background: var(--ere-canvas-bg);\n";
            $css .= "}\n";

            if ($canvasType === 'image' && ! empty($canvas['media_url'])) {
                $css .= "#ere-main-canvas {\n";
                $css .= "    background-image: url('{$canvas['media_url']}');\n";
                $css .= "    background-size: cover;\n";
                $css .= "    background-position: center;\n";
                $css .= "}\n";
            }
        }

        $css .= ".ere-card {\n";
        $css .= "    background-color: var(--ere-card-bg) !important;\n";
        $css .= "    border-color: var(--ere-card-border-color) !important;\n";
        if (! empty($propertyCard['border_radius'])) {
            $css .= "    border-radius: var(--ere-card-radius, 16px) !important;\n";
        }
        $css .= "}\n";

        $css .= ".ere-btn-primary {\n";
        $css .= "    background-color: var(--ere-btn-primary-bg) !important;\n";
        $css .= "    color: var(--ere-btn-primary-text) !important;\n";
        if (! empty($primaryBtn['border_radius'])) {
            $css .= "    border-radius: var(--ere-btn-primary-radius, 9999px) !important;\n";
        }
        $css .= "}\n";

        return $css;
    }

    /**
     * Create a new draft theme version from existing tokens.
     */
    public function createDraft(string $name, array $tokens, User $creator, string $scope = 'global', ?int $scopeId = null): CmaTheme
    {
        return CmaTheme::query()->create([
            'name' => $name,
            'scope' => $scope,
            'scope_id' => $scopeId,
            'status' => 'draft',
            'version' => $this->getNextVersionNumber($scope, $scopeId),
            'is_active' => false,
            'tokens_json' => $tokens,
            'created_by_user_id' => $creator->id,
        ]);
    }

    /**
     * Publish an approved theme, making it active and archiving previous versions.
     */
    public function publish(CmaTheme $theme, User $publisher): CmaTheme
    {
        // Deactivate older active themes in the same scope
        CmaTheme::query()
            ->where('scope', $theme->scope)
            ->where('scope_id', $theme->scope_id)
            ->where('id', '!=', $theme->id)
            ->update(['is_active' => false]);

        $theme->status = 'published';
        $theme->is_active = true;
        $theme->published_at = now();
        $theme->save();

        Cache::forget(self::CACHE_KEY);
        $this->activeThemeMemo = null;

        $this->auditService->log(
            action: 'cma_theme_published',
            auditable: $theme,
            oldValues: null,
            newValues: ['version' => $theme->version, 'name' => $theme->name],
            reason: "Theme [{$theme->name}] v{$theme->version} published live.",
            userId: $publisher->id
        );

        return $theme;
    }

    /**
     * Reset global theme to canonical default tokens.
     */
    public function resetToDefault(User $admin): CmaTheme
    {
        $defaultTheme = $this->createDefaultFallbackTheme();
        $draft = $this->createDraft('Canonical Reset Default Theme', $defaultTheme->tokens_json, $admin);

        return $this->publish($draft, $admin);
    }

    private function getNextVersionNumber(string $scope, ?int $scopeId): int
    {
        $latest = CmaTheme::query()
            ->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->max('version');

        return ((int) $latest) + 1;
    }

    private function createDefaultFallbackTheme(): CmaTheme
    {
        $tokens = [
            'canvas' => [
                'target' => 'main_wrapper',
                'bg_type' => 'color',
                'bg_color' => '#f6f5f2',
                'overlay_opacity' => 0.0,
            ],
            'cards' => [
                'property' => [
                    'bg_color' => '#ffffff',
                    'title_color' => '#0f1512',
                    'text_color' => '#727d78',
                    'price_color' => '#0f1512',
                    'border_color' => '#e5e3de',
                    'border_radius' => '22px',
                    'shadow' => 'sm',
                    'media_mode' => 'image',
                ],
                'agent' => [
                    'bg_color' => '#ffffff',
                    'title_color' => '#0f1512',
                    'text_color' => '#727d78',
                    'badge_color' => '#12715c',
                    'border_color' => '#e5e3de',
                    'border_radius' => '22px',
                ],
                'company' => [
                    'bg_color' => '#ffffff',
                    'title_color' => '#0f1512',
                    'text_color' => '#727d78',
                    'accent_color' => '#12715c',
                    'border_color' => '#e5e3de',
                    'border_radius' => '22px',
                ],
            ],
            'buttons' => [
                'primary' => [
                    'bg_color' => '#e6f2ee',
                    'text_color' => '#0f1512',
                    'hover_bg' => '#d3e8e0',
                    'hover_text' => '#0f1512',
                    'border_radius' => '9999px',
                    'font_weight' => '700',
                ],
                'dark' => [
                    'bg_color' => '#12715c',
                    'text_color' => '#ffffff',
                    'hover_bg' => '#1aa37f',
                    'hover_text' => '#ffffff',
                    'border_radius' => '9999px',
                    'font_weight' => '600',
                ],
            ],
            'typography' => [
                'font_sans' => "'Inter', 'Noto Sans Ethiopic', 'Noto Sans Arabic', system-ui, -apple-system, sans-serif",
                'font_display' => "'Plus Jakarta Sans', 'Noto Sans Ethiopic', system-ui, sans-serif",
                'heading_color' => '#0f1512',
                'body_color' => '#727d78',
            ],
            'brand' => self::DEFAULT_BRAND,
        ];

        return new CmaTheme([
            'name' => 'ERE Default Fallback Theme',
            'scope' => 'global',
            'status' => 'published',
            'version' => 1,
            'is_active' => true,
            'tokens_json' => $tokens,
        ]);
    }
}
