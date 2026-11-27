<?php

declare(strict_types=1);

namespace App\Domains\Experience\Actions;

use App\Domains\Experience\Models\TourismExperience;
use App\Domains\User\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class CreateExperienceAction
{
    /**
     * @param array{
     *   category: string,
     *   city: string,
     *   subcity?: string|null,
     *   title_en: string,
     *   title_am: string,
     *   title_om: string,
     *   description_en: string,
     *   description_am: string,
     *   description_om: string,
     *   duration_hours: float|int,
     *   max_participants_per_slot: int,
     *   price_per_person_etb: float|int,
     *   languages_offered?: array<string>,
     *   included_items?: array<string>,
     *   latitude?: float|null,
     *   longitude?: float|null,
     *   featured_image_path?: string|null,
     *   gallery_images?: array<string>|null,
     *   status?: string
     * } $data
     */
    public function execute(User $host, array $data): TourismExperience
    {
        $allowedCategories = [
            'cultural_heritage',
            'coffee_ceremony',
            'historical_tour',
            'culinary_tour',
            'nature_trek',
            'city_walk',
        ];

        if (! in_array($data['category'], $allowedCategories, true)) {
            throw ValidationException::withMessages([
                'category' => ["Invalid experience category [{$data['category']}]."],
            ]);
        }

        if ((float) $data['price_per_person_etb'] < 0) {
            throw ValidationException::withMessages([
                'price_per_person_etb' => ['Price per person cannot be negative.'],
            ]);
        }

        $maxParticipants = (int) ($data['max_participants_per_slot'] ?? $data['max_group_size'] ?? 10);
        if ($maxParticipants < 1) {
            throw ValidationException::withMessages([
                'max_participants_per_slot' => ['Maximum participants must be at least 1.'],
            ]);
        }

        $code = 'EXP-'.date('Y').'-'.strtoupper(Str::random(7));
        $baseSlug = Str::slug($data['title_en'] ?: 'experience');
        $slug = $baseSlug.'-'.strtolower(Str::random(6));

        $status = in_array($data['status'] ?? 'draft', ['draft', 'pending_approval', 'published'], true)
            ? ($data['status'] ?? 'draft')
            : 'draft';

        $durationHours = isset($data['duration_hours'])
            ? (float) $data['duration_hours']
            : (isset($data['duration_minutes']) ? (float) $data['duration_minutes'] / 60 : 2.0);

        return TourismExperience::query()->create([
            'uuid' => (string) Str::uuid(),
            'experience_code' => $code,
            'slug' => $slug,
            'host_user_id' => $host->id,
            'city' => trim((string) ($data['city'] ?? 'Addis Ababa')),
            'subcity' => isset($data['subcity']) ? trim((string) $data['subcity']) : null,
            'category' => $data['category'],
            'title_en' => trim((string) $data['title_en']),
            'title_am' => trim((string) ($data['title_am'] ?? $data['title_en'])),
            'title_om' => trim((string) ($data['title_om'] ?? $data['title_en'])),
            'description_en' => trim((string) ($data['description_en'] ?? '')),
            'description_am' => trim((string) ($data['description_am'] ?? '')),
            'description_om' => trim((string) ($data['description_om'] ?? '')),
            'duration_hours' => $durationHours,
            'max_participants_per_slot' => $maxParticipants,
            'price_per_person_etb' => (float) $data['price_per_person_etb'],
            'languages_offered' => $data['languages_offered'] ?? ['en', 'am'],
            'included_items' => $data['included_items'] ?? [],
            'latitude' => isset($data['latitude']) ? (float) $data['latitude'] : null,
            'longitude' => isset($data['longitude']) ? (float) $data['longitude'] : null,
            'featured_image_path' => $data['featured_image_path'] ?? null,
            'gallery_images' => $data['gallery_images'] ?? [],
            'status' => $status,
        ]);
    }
}
