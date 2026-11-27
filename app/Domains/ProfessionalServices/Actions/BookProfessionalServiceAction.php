<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Actions;

use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class BookProfessionalServiceAction
{
    /**
     * @param array{
     *   professional_profile_id: int,
     *   service_scope: string,
     *   requested_date: string,
     *   agreed_fee_etb?: float|int|null,
     *   client_instructions?: string|null,
     *   property_id?: int|null
     * } $data
     */
    /**
     * @param  ProfessionalProfile|array<string, mixed>  $profileOrData
     * @param  array<string, mixed>|null  $data
     */
    public function execute(User $client, ProfessionalProfile|array $profileOrData, ?array $data = null): ProfessionalServiceBooking
    {
        if ($profileOrData instanceof ProfessionalProfile) {
            $data = $data ?? [];
            $data['professional_profile_id'] = $profileOrData->id;
            $data['service_scope'] = $data['service_scope'] ?? $data['service_category'] ?? $profileOrData->profession_type;
            $data['agreed_fee_etb'] = $data['agreed_fee_etb'] ?? $data['agreed_price_etb'] ?? $profileOrData->starting_fee_etb;
            $data['requested_date'] = $data['requested_date'] ?? now()->addDays(2)->toDateString();
            $data['scope_of_work'] = $data['scope_of_work'] ?? $data['client_instructions'] ?? 'Standard professional service engagement';
        } else {
            $data = $profileOrData;
        }

        $profile = ProfessionalProfile::query()->findOrFail($data['professional_profile_id']);

        // Prevent professional from booking their own service
        if ($profile->user_id === $client->id) {
            throw new AuthorizationException('Professionals cannot book their own services.');
        }

        $scope = $data['service_scope'] ?? $data['service_category'] ?? $profile->profession_type;
        if (! in_array($scope, ProfessionalServiceBooking::SCOPES, true)) {
            throw ValidationException::withMessages([
                'service_scope' => ["Invalid service scope [{$scope}]."],
            ]);
        }

        $propertyId = isset($data['property_id']) && $data['property_id']
            ? (int) $data['property_id']
            : null;

        if ($propertyId !== null) {
            $property = Property::query()->find($propertyId);
            if (! $property) {
                throw ValidationException::withMessages([
                    'property_id' => ['Linked property not found.'],
                ]);
            }
        }

        $fee = isset($data['agreed_fee_etb']) && (float) $data['agreed_fee_etb'] > 0
            ? (float) $data['agreed_fee_etb']
            : (float) $profile->starting_fee_etb;

        $code = 'PSB-'.date('Y').'-'.strtoupper(Str::random(6));

        return ProfessionalServiceBooking::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_code' => $code,
            'professional_profile_id' => $profile->id,
            'client_user_id' => $client->id,
            'property_id' => $propertyId,
            'service_scope' => $data['service_scope'],
            'requested_date' => $data['requested_date'],
            'agreed_fee_etb' => $fee,
            'client_instructions' => $data['client_instructions'] ?? null,
            'status' => 'requested',
        ]);
    }
}
