<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\CMA;

use App\Domains\CMA\Models\CmaMedia;
use App\Domains\CMA\Services\CmaMediaService;
use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class CmaMediaController extends Controller
{
    public function __construct(
        private readonly CmaMediaService $mediaService
    ) {}

    public function index(Request $request): View
    {
        $query = CmaMedia::query()->with('creator');

        if ($request->filled('type') && in_array($request->query('type'), ['image', 'gif', 'video'])) {
            $query->where('media_type', $request->query('type'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('original_name', $likeOp, "%{$search}%")
                    ->orWhere('alt_text_en', $likeOp, "%{$search}%")
                    ->orWhere('alt_text_am', $likeOp, "%{$search}%")
                    ->orWhere('alt_text_om', $likeOp, "%{$search}%");
            });
        }

        $mediaItems = $query->latest('created_at')->paginate(24)->withQueryString();

        return view('admin.cma.media.index', [
            'mediaItems' => $mediaItems,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'media_file' => ['required', 'file', 'max:26214'], // 25MB max
            'alt_text_en' => ['nullable', 'string', 'max:255'],
            'alt_text_am' => ['nullable', 'string', 'max:255'],
            'alt_text_om' => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:60'],
            'poster_file' => ['nullable', 'file', 'image', 'max:5120'], // 5MB max
        ]);

        try {
            $media = $this->mediaService->storeMedia(
                file: $request->file('media_file'),
                uploader: $request->user(),
                altTextEn: $request->input('alt_text_en'),
                altTextAm: $request->input('alt_text_am'),
                altTextOm: $request->input('alt_text_om'),
                durationSeconds: $request->filled('duration_seconds') ? (int) $request->input('duration_seconds') : null,
                posterFile: $request->file('poster_file')
            );
        } catch (DomainException $e) {
            return back()->withErrors(['media_file' => $e->getMessage()]);
        }

        return back()->with('status', "Media asset [{$media->original_name}] uploaded successfully.");
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        $media = CmaMedia::query()->where('uuid', $uuid)->firstOrFail();

        try {
            $this->mediaService->deleteMedia($media, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['media' => $e->getMessage()]);
        }

        return back()->with('status', "Media asset [{$media->original_name}] deleted safely.");
    }
}
