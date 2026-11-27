<?php

declare(strict_types=1);

namespace App\Domains\CMA\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaMedia;
use App\Domains\CMA\Models\CmaSection;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class CmaMediaService
{
    public const array ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/webp', 'image/svg+xml',
        'image/gif',
        'video/mp4', 'video/webm',
    ];

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Store and register an uploaded media asset.
     */
    public function storeMedia(
        UploadedFile $file,
        User $uploader,
        ?string $altTextEn = null,
        ?string $altTextAm = null,
        ?string $altTextOm = null,
        ?int $durationSeconds = null,
        ?UploadedFile $posterFile = null
    ): CmaMedia {
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new DomainException("Unsupported media type [{$mime}]. Allowed: JPG, PNG, WEBP, SVG, GIF, MP4, WEBM.");
        }

        $mediaType = 'image';
        if ($mime === 'image/gif') {
            $mediaType = 'gif';
        } elseif (str_starts_with($mime, 'video/')) {
            $mediaType = 'video';
        }

        $size = $file->getSize();
        // 25MB max for video, 8MB max for images/gifs
        $maxBytes = $mediaType === 'video' ? 26214400 : 8388608;
        if ($size > $maxBytes) {
            $maxMb = $maxBytes / 1048576;
            throw new DomainException("File size exceeds maximum limit of {$maxMb}MB for {$mediaType}.");
        }

        $fileName = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs('cma_media', $fileName, 'public');

        $posterPath = null;
        if ($posterFile && $mediaType === 'video') {
            $posterName = Str::uuid().'-poster.'.$posterFile->getClientOriginalExtension();
            $posterPath = $posterFile->storeAs('cma_media', $posterName, 'public');
        }

        $width = null;
        $height = null;
        if ($mediaType === 'image' || $mediaType === 'gif') {
            $dimensions = @getimagesize($file->getRealPath());
            if ($dimensions) {
                $width = (int) $dimensions[0];
                $height = (int) $dimensions[1];
            }
        }

        $media = CmaMedia::query()->create([
            'file_name' => $fileName,
            'original_name' => $file->getClientOriginalName(),
            'disk' => 'public',
            'path' => $path,
            'mime_type' => $mime,
            'media_type' => $mediaType,
            'size_bytes' => $size,
            'width' => $width,
            'height' => $height,
            'duration_seconds' => $durationSeconds ?? ($mediaType === 'video' ? 5 : null),
            'alt_text_en' => $altTextEn,
            'alt_text_am' => $altTextAm,
            'alt_text_om' => $altTextOm,
            'poster_image_path' => $posterPath,
            'usage_count' => 0,
            'created_by_user_id' => $uploader->id,
        ]);

        $this->auditService->log(
            action: 'cma_media_uploaded',
            auditable: $media,
            oldValues: null,
            newValues: ['file_name' => $fileName, 'media_type' => $mediaType, 'size_bytes' => $size],
            reason: "Uploaded {$mediaType} [{$media->original_name}].",
            userId: $uploader->id
        );

        return $media;
    }

    /**
     * Safely delete a media asset with in-use reference protection.
     */
    public function deleteMedia(CmaMedia $media, User $actor): void
    {
        // 1. Check if media is currently assigned to any section
        $assignedSectionCount = CmaSection::query()->where('media_id', $media->id)->count();
        if ($assignedSectionCount > 0 || $media->usage_count > 0) {
            throw new DomainException("Cannot delete media [{$media->original_name}]: It is actively referenced by {$assignedSectionCount} page section(s). Reassign or detach it first.");
        }

        // 2. Remove files from storage disk
        if (Storage::disk($media->disk)->exists($media->path)) {
            Storage::disk($media->disk)->delete($media->path);
        }
        if ($media->poster_image_path && Storage::disk($media->disk)->exists($media->poster_image_path)) {
            Storage::disk($media->disk)->delete($media->poster_image_path);
        }

        $mediaId = $media->id;
        $mediaName = $media->original_name;
        $media->delete();

        $this->auditService->log(
            action: 'cma_media_deleted',
            auditable: 'cma_media',
            oldValues: ['id' => $mediaId, 'name' => $mediaName],
            newValues: null,
            reason: "Safely deleted unreferenced media asset [{$mediaName}].",
            userId: $actor->id
        );
    }

    /**
     * Increment usage count when assigned to a section.
     */
    public function incrementUsage(int $mediaId): void
    {
        CmaMedia::query()->where('id', $mediaId)->increment('usage_count');
    }

    /**
     * Decrement usage count when detached from a section.
     */
    public function decrementUsage(int $mediaId): void
    {
        CmaMedia::query()->where('id', $mediaId)->where('usage_count', '>', 0)->decrement('usage_count');
    }
}
