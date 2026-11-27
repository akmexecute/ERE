<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\CMA\Models\CmaPublishSubmission;
use App\Domains\CMA\Services\CmaPublishService;
use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CmaPublishController extends Controller
{
    public function __construct(
        private readonly CmaPublishService $publishService
    ) {}

    public function index(Request $request): View
    {
        $pendingSubmissions = CmaPublishSubmission::query()
            ->where('status', 'pending_approval')
            ->with(['submitter'])
            ->latest('submitted_at')
            ->get();

        $approvedSubmissions = CmaPublishSubmission::query()
            ->where('status', 'approved')
            ->with(['submitter', 'reviewer'])
            ->latest('reviewed_at')
            ->get();

        $history = CmaPublishSubmission::query()
            ->whereIn('status', ['published', 'rejected'])
            ->with(['submitter', 'reviewer'])
            ->latest('updated_at')
            ->paginate(15);

        return view('admin.cma.publishing.index', [
            'pendingSubmissions' => $pendingSubmissions,
            'approvedSubmissions' => $approvedSubmissions,
            'history' => $history,
        ]);
    }

    public function approve(Request $request, string $uuid): RedirectResponse
    {
        $submission = CmaPublishSubmission::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $this->publishService->approve($submission, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('status', "Submission #{$submission->id} approved. Ready for live publishing.");
    }

    public function reject(Request $request, string $uuid): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $submission = CmaPublishSubmission::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $this->publishService->reject($submission, $request->user(), (string) $request->input('reason'));
        } catch (DomainException $e) {
            return back()->withErrors(['rejection' => $e->getMessage()]);
        }

        return back()->with('status', "Submission #{$submission->id} rejected.");
    }

    public function publish(Request $request, string $uuid): RedirectResponse
    {
        $submission = CmaPublishSubmission::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $this->publishService->executePublish($submission, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['publish' => $e->getMessage()]);
        }

        return back()->with('status', "Submission #{$submission->id} published live to website.");
    }

    public function rollback(Request $request): RedirectResponse
    {
        $request->validate([
            'target_version' => ['required', 'integer', 'min:1'],
        ]);

        $this->publishService->rollbackTheme(
            themeId: 0,
            targetVersion: (int) $request->input('target_version'),
            admin: $request->user()
        );

        return back()->with('status', 'Theme rolled back to v'.$request->input('target_version').' successfully.');
    }
}
