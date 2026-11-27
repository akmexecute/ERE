<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaMedia;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\CMA\Models\CmaSection;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CmaPageController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function index(): View
    {
        $pages = CmaPage::query()
            ->withCount('sections')
            ->orderBy('id')
            ->get();

        return view('admin.cma.pages.index', [
            'pages' => $pages,
        ]);
    }

    public function show(string $slug): View
    {
        $page = CmaPage::query()
            ->where('slug', $slug)
            ->with(['sections' => fn ($q) => $q->orderBy('order_index'), 'sections.media'])
            ->firstOrFail();

        $availableMedia = CmaMedia::query()->latest('created_at')->limit(30)->get();

        return view('admin.cma.pages.show', [
            'page' => $page,
            'availableMedia' => $availableMedia,
        ]);
    }

    public function updatePageMeta(Request $request, string $slug): RedirectResponse
    {
        $page = CmaPage::query()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'title_en' => ['nullable', 'string', 'max:255'],
            'title_am' => ['nullable', 'string', 'max:255'],
            'title_om' => ['nullable', 'string', 'max:255'],
            'meta_description_en' => ['nullable', 'string', 'max:1000'],
            'meta_description_am' => ['nullable', 'string', 'max:1000'],
            'meta_description_om' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:published,draft'],
        ]);

        $old = $page->only(array_keys($validated));
        $page->update($validated);

        $this->auditService->log(
            action: 'cma_page_meta_updated',
            auditable: $page,
            oldValues: $old,
            newValues: $validated,
            reason: "Updated SEO metadata for page [{$page->slug}].",
            userId: $request->user()?->id
        );

        return back()->with('status', 'Page metadata updated successfully.');
    }

    public function toggleSection(Request $request, string $sectionUuid): RedirectResponse|JsonResponse
    {
        $section = CmaSection::query()->where('uuid', $sectionUuid)->firstOrFail();
        $section->is_enabled = ! $section->is_enabled;
        $section->save();

        $this->auditService->log(
            action: 'cma_section_toggled',
            auditable: $section,
            oldValues: ['is_enabled' => ! $section->is_enabled],
            newValues: ['is_enabled' => $section->is_enabled],
            reason: "Toggled section [{$section->section_key}] to ".($section->is_enabled ? 'enabled' : 'disabled'),
            userId: $request->user()?->id
        );

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'is_enabled' => $section->is_enabled]);
        }

        return back()->with('status', "Section [{$section->name}] updated.");
    }

    public function reorderSections(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'string'], // section uuids in new order
        ]);

        foreach ($validated['order'] as $index => $uuid) {
            CmaSection::query()->where('uuid', $uuid)->update(['order_index' => $index + 1]);
        }

        return response()->json(['success' => true, 'message' => 'Section order updated.']);
    }

    public function updateSectionContent(Request $request, string $sectionUuid): RedirectResponse
    {
        $section = CmaSection::query()->where('uuid', $sectionUuid)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'settings' => ['nullable', 'array'],
            'media_id' => ['nullable', 'integer', 'exists:cma_media,id'],
        ]);

        $currentSettings = $section->settings_json ?? [];
        $newSettings = array_merge($currentSettings, $validated['settings'] ?? []);

        $section->name = $validated['name'];
        $section->settings_json = $newSettings;
        $section->media_id = $validated['media_id'] ?? null;
        $section->save();

        $this->auditService->log(
            action: 'cma_section_content_updated',
            auditable: $section,
            oldValues: null,
            newValues: $newSettings,
            reason: "Updated content settings for section [{$section->section_key}].",
            userId: $request->user()?->id
        );

        return back()->with('status', "Section [{$section->name}] content updated.");
    }
}
