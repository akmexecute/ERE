<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\CMA\Models\CmaMedia;
use App\Domains\CMA\Models\CmaTheme;
use App\Domains\CMA\Services\CmaPublishService;
use App\Domains\CMA\Services\CmaThemeManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CmaThemeController extends Controller
{
    public function __construct(
        private readonly CmaThemeManager $themeManager,
        private readonly CmaPublishService $publishService
    ) {}

    public function index(Request $request): View
    {
        $activeTheme = $this->themeManager->getActiveGlobalTheme();

        // Check if there is a preview theme requested
        $previewTheme = null;
        if ($request->filled('preview_theme')) {
            $previewTheme = $this->themeManager->getPreviewTheme((string) $request->query('preview_theme'));
        }

        $themeToEdit = $previewTheme ?? $activeTheme;
        $tokens = $themeToEdit->tokens_json ?? [];

        $mediaList = CmaMedia::query()->latest('created_at')->limit(30)->get();
        $recentVersions = CmaTheme::query()
            ->where('scope', 'global')
            ->latest('version')
            ->limit(10)
            ->get();

        return view('admin.cma.theme.index', [
            'theme' => $themeToEdit,
            'tokens' => $tokens,
            'mediaList' => $mediaList,
            'recentVersions' => $recentVersions,
            'previewCss' => $this->themeManager->renderCssCustomProperties($themeToEdit),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme_name' => ['required', 'string', 'max:120'],
            'action_type' => ['required', 'in:save_draft,submit_publish,reset_default,publish_now'],
            'change_summary' => ['nullable', 'string', 'max:500'],
            // Canvas tokens
            'canvas' => ['nullable', 'array'],
            'canvas.target' => ['nullable', 'string', 'in:main_wrapper,body,whole_app,homepage_only'],
            'canvas.bg_type' => ['nullable', 'string', 'in:color,gradient,image,video'],
            'canvas.bg_color' => ['nullable', 'string', 'max:32'],
            'canvas.gradient_from' => ['nullable', 'string', 'max:32'],
            'canvas.gradient_to' => ['nullable', 'string', 'max:32'],
            'canvas.overlay_opacity' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'canvas.media_url' => ['nullable', 'string', 'max:500'],
            'canvas.media_type' => ['nullable', 'string', 'in:image,gif,video'],
            'canvas.video_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:60'],
            'canvas.video_loop' => ['nullable', 'boolean'],
            'canvas.video_muted' => ['nullable', 'boolean'],
            // Card tokens
            'cards' => ['nullable', 'array'],
            'cards.property' => ['nullable', 'array'],
            'cards.agent' => ['nullable', 'array'],
            'cards.company' => ['nullable', 'array'],
            // Button tokens
            'buttons' => ['nullable', 'array'],
            'buttons.primary' => ['nullable', 'array'],
            'buttons.secondary' => ['nullable', 'array'],
            'buttons.dark' => ['nullable', 'array'],
            // Typography tokens
            'typography' => ['nullable', 'array'],
            'typography.heading_color' => ['nullable', 'string', 'max:32'],
            'typography.body_color' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();

        if ($validated['action_type'] === 'reset_default') {
            $this->themeManager->resetToDefault($user);

            return redirect()->route('admin.cma.theme.index')->with('status', 'Theme reset to canonical ERE defaults.');
        }

        // Construct complete tokens array
        $activeTheme = $this->themeManager->getActiveGlobalTheme();
        $baseTokens = $activeTheme->tokens_json ?? [];

        $newTokens = [
            'canvas' => array_merge($baseTokens['canvas'] ?? [], $validated['canvas'] ?? []),
            'cards' => array_merge($baseTokens['cards'] ?? [], $validated['cards'] ?? []),
            'buttons' => array_merge($baseTokens['buttons'] ?? [], $validated['buttons'] ?? []),
            'typography' => array_merge($baseTokens['typography'] ?? [], $validated['typography'] ?? []),
        ];

        // 1. Create a draft version
        $draft = $this->themeManager->createDraft(
            $validated['theme_name'],
            $newTokens,
            $user
        );

        // 2. If publishing immediately (authorized admin / super admin instant apply)
        if ($validated['action_type'] === 'publish_now') {
            $this->themeManager->publish($draft, $user);

            return redirect()->route('admin.cma.theme.index')
                ->with('status', "Theme [{$draft->name}] v{$draft->version} published and applied live to the website.");
        }

        // 3. If submitting for publishing approval
        if ($validated['action_type'] === 'submit_publish') {
            $summary = $validated['change_summary'] ?: "Theme modifications for [{$draft->name}] v{$draft->version}.";
            $this->publishService->submitForApproval(
                'theme',
                $draft->id,
                $user,
                $summary,
                $newTokens
            );

            return redirect()->route('admin.cma.publishing.index')
                ->with('status', "Theme draft v{$draft->version} created and submitted for 4-eyes approval.");
        }

        return redirect()->route('admin.cma.theme.index', ['preview_theme' => $draft->uuid])
            ->with('status', "Theme draft v{$draft->version} saved. Preview mode active.");
    }

    public function applyPreset(Request $request): RedirectResponse
    {
        $request->validate([
            'preset_key' => ['required', 'string'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $presetKey = (string) $request->input('preset_key');
        $presetTokens = $this->themeManager->getPreset($presetKey);
        $presetName = 'Preset: '.ucwords(str_replace('_', ' ', $presetKey));

        $draft = $this->themeManager->createDraft(
            $presetName,
            $presetTokens,
            $request->user()
        );

        if ($request->boolean('publish_now')) {
            $this->themeManager->publish($draft, $request->user());

            return redirect()->route('admin.cma.theme.index')
                ->with('status', "Applied preset [{$presetName}] and published live (v{$draft->version}).");
        }

        return redirect()->route('admin.cma.theme.index', ['preview_theme' => $draft->uuid])
            ->with('status', "Applied preset [{$presetName}]. Draft v{$draft->version} created.");
    }

    public function preview(Request $request): View
    {
        $viewport = $request->query('viewport', 'desktop');
        $activeTheme = $this->themeManager->getActiveGlobalTheme();
        $previewTheme = $request->filled('preview_theme')
            ? $this->themeManager->getPreviewTheme((string) $request->query('preview_theme'))
            : $activeTheme;

        $theme = $previewTheme ?? $activeTheme;

        return view('admin.cma.theme.preview', [
            'theme' => $theme,
            'tokens' => $theme->tokens_json ?? [],
            'viewport' => $viewport,
            'previewCss' => $this->themeManager->renderCssCustomProperties($theme),
        ]);
    }
}
