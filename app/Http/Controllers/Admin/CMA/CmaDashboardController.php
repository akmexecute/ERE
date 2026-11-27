<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\CMA\Models\CmaMedia;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\CMA\Models\CmaPublishSubmission;
use App\Domains\CMA\Models\CmaSection;
use App\Domains\CMA\Services\CmaThemeManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CmaDashboardController extends Controller
{
    public function __construct(
        private readonly CmaThemeManager $themeManager
    ) {}

    public function index(Request $request): View
    {
        $totalPages = CmaPage::query()->count();
        $publishedPages = CmaPage::query()->where('status', 'published')->count();
        $draftPages = CmaPage::query()->where('status', 'draft')->count();

        $totalSections = CmaSection::query()->count();
        $enabledSections = CmaSection::query()->where('is_enabled', true)->count();

        $totalMedia = CmaMedia::query()->count();
        $mediaSizeBytes = (int) CmaMedia::query()->sum('size_bytes');

        $pendingApprovals = CmaPublishSubmission::query()->where('status', 'pending_approval')->count();

        $activeTheme = $this->themeManager->getActiveGlobalTheme();

        $recentSubmissions = CmaPublishSubmission::query()
            ->with(['submitter', 'reviewer'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $recentActivity = AuditLog::query()
            ->where('action', 'like', 'cma_%')
            ->with('user')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('admin.cma.index', [
            'metrics' => [
                'total_pages' => $totalPages,
                'published_pages' => $publishedPages,
                'draft_pages' => $draftPages,
                'total_sections' => $totalSections,
                'enabled_sections' => $enabledSections,
                'total_media' => $totalMedia,
                'media_size_mb' => round($mediaSizeBytes / 1048576, 2),
                'pending_approvals' => $pendingApprovals,
            ],
            'activeTheme' => $activeTheme,
            'recentSubmissions' => $recentSubmissions,
            'recentActivity' => $recentActivity,
        ]);
    }
}
