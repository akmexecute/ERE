<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

final class CmaMedia extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cma_media';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'file_name',
        'original_name',
        'disk',
        'path',
        'mime_type',
        'media_type',
        'size_bytes',
        'width',
        'height',
        'duration_seconds',
        'alt_text_en',
        'alt_text_am',
        'alt_text_om',
        'poster_image_path',
        'usage_count',
        'created_by_user_id',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'duration_seconds' => 'integer',
        'usage_count' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CmaSection::class, 'media_id');
    }

    public function url(): string
    {
        if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')) {
            return $this->path;
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    public function posterUrl(): ?string
    {
        if (! $this->poster_image_path) {
            return null;
        }

        if (str_starts_with($this->poster_image_path, 'http://') || str_starts_with($this->poster_image_path, 'https://')) {
            return $this->poster_image_path;
        }

        return Storage::disk($this->disk)->url($this->poster_image_path);
    }

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public function isGif(): bool
    {
        return $this->media_type === 'gif';
    }

    public function isImage(): bool
    {
        return $this->media_type === 'image';
    }
}
