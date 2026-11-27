<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaNavigation;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CmaNavigationController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function index(): View
    {
        $headerLinks = CmaNavigation::query()
            ->where('location', 'header')
            ->orderBy('order_index')
            ->get();

        $footerLinks = CmaNavigation::query()
            ->where('location', 'like', 'footer%')
            ->orderBy('location')
            ->orderBy('order_index')
            ->get();

        return view('admin.cma.navigation.index', [
            'headerLinks' => $headerLinks,
            'footerLinks' => $footerLinks,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'in:header,footer_col2,footer_col3,footer_col4'],
            'label_en' => ['required', 'string', 'max:80'],
            'label_am' => ['nullable', 'string', 'max:80'],
            'label_om' => ['nullable', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:255'],
            'target' => ['required', 'in:_self,_blank'],
            'badge_text' => ['nullable', 'string', 'max:20'],
            'badge_variant' => ['nullable', 'string', 'max:20'],
        ]);

        $maxOrder = CmaNavigation::query()->where('location', $validated['location'])->max('order_index') ?? 0;

        $nav = CmaNavigation::query()->create(array_merge($validated, [
            'order_index' => $maxOrder + 1,
            'is_enabled' => true,
        ]));

        $this->auditService->log(
            action: 'cma_navigation_created',
            auditable: $nav,
            oldValues: null,
            newValues: $validated,
            reason: "Created navigation link [{$nav->label_en}] in [{$nav->location}].",
            userId: $request->user()?->id
        );

        return back()->with('status', "Navigation link [{$nav->label_en}] added.");
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'label_en' => ['required', 'string', 'max:80'],
            'label_am' => ['nullable', 'string', 'max:80'],
            'label_om' => ['nullable', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:255'],
            'target' => ['nullable', 'in:_self,_blank'],
            'badge_text' => ['nullable', 'string', 'max:20'],
            'badge_variant' => ['nullable', 'string', 'max:20'],
        ]);

        $nav->update($validated);

        return back()->with('status', "Navigation link [{$nav->label_en}] updated.");
    }

    public function toggle(Request $request, string $uuid): RedirectResponse
    {
        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();
        $nav->is_enabled = ! $nav->is_enabled;
        $nav->save();

        return back()->with('status', "Navigation link [{$nav->label_en}] updated.");
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        $nav = CmaNavigation::query()->where('uuid', $uuid)->firstOrFail();
        $label = $nav->label_en;
        $nav->delete();

        return back()->with('status', "Navigation link [{$label}] deleted.");
    }
}
