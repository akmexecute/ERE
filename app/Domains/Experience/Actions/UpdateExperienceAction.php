<?php

declare(strict_types=1);

namespace App\Domains\Experience\Actions;

use App\Domains\Experience\Models\TourismExperience;
use App\Domains\User\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final readonly class UpdateExperienceAction
{
    public function execute(TourismExperience $experience, User $actor, array $data): TourismExperience
    {
        // Enforce host ownership isolation: only the host or Super Admin can edit
        $isHost = $experience->host_user_id === $actor->id;
        $isSuperAdmin = method_exists($actor, 'hasRole') && $actor->hasRole('super_admin');

        if (! $isHost && ! $isSuperAdmin) {
            throw new AuthorizationException('You are not authorized to update this experience.');
        }

        if (isset($data['price_per_person_etb']) && (float) $data['price_per_person_etb'] < 0) {
            throw ValidationException::withMessages([
                'price_per_person_etb' => ['Price per person cannot be negative.'],
            ]);
        }

        if (isset($data['max_participants_per_slot']) && (int) $data['max_participants_per_slot'] < 1) {
            throw ValidationException::withMessages([
                'max_participants_per_slot' => ['Maximum participants must be at least 1.'],
            ]);
        }

        $fillable = [
            'city', 'subcity', 'category',
            'title_en', 'title_am', 'title_om',
            'description_en', 'description_am', 'description_om',
            'duration_hours', 'max_participants_per_slot',
            'price_per_person_etb', 'languages_offered', 'included_items',
            'latitude', 'longitude', 'featured_image_path', 'gallery_images',
            'status',
        ];

        $updateData = [];
        foreach ($fillable as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        // Host cannot self-approve a draft to published without platform moderation
        if (isset($updateData['status']) && $updateData['status'] === 'published' && ! $isSuperAdmin) {
            if ($experience->status !== 'published') {
                $updateData['status'] = 'pending_approval';
            }
        }

        $experience->update($updateData);

        return $experience->fresh();
    }
}
