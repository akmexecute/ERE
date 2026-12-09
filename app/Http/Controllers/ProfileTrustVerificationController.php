<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\User\Models\User;
use App\Domains\Verification\Actions\SubmitProfileTrustStageAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ProfileTrustVerificationController extends Controller
{
    /**
     * Handle sequential submission for Trust & Verification Levels 1 through 5 from /dashboard?tab=profile.
     */
    public function submit(
        int $level,
        Request $request,
        SubmitProfileTrustStageAction $submitAction
    ): RedirectResponse|JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $validated = $this->validateForStage($request, $level);

        $files = match ($level) {
            2 => [
                'front_image' => $request->file('front_image'),
                'back_image' => $request->file('back_image'),
            ],
            3 => [
                'title_deed_file' => $request->file('title_deed_file'),
            ],
            4 => [
                'inspection_photo' => $request->file('inspection_photo'),
            ],
            5 => [
                'trade_license_file' => $request->file('trade_license_file'),
                'tin_certificate_file' => $request->file('tin_certificate_file'),
            ],
            default => [],
        };

        $verification = $submitAction->execute(
            user: $user,
            level: $level,
            validated: $validated,
            files: $files,
        );

        $message = "Level {$level} verification submitted ({$verification->verification_reference}). Awaiting staff verification before Level "
            .min(5, $level + 1).' unlocks.';

        if ($level === 5) {
            $message = "Level 5 Trade License / TIN verification submitted ({$verification->verification_reference}). Awaiting final staff approval.";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'verification' => $verification,
            ]);
        }

        return redirect()
            ->route('dashboard', ['tab' => 'profile'])
            ->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateForStage(Request $request, int $level): array
    {
        return match ($level) {
            1 => $request->validate([]),
            2 => $request->validate([
                'id_type' => ['required', 'string', 'in:fayda,passport'],
                'fan_number' => [
                    Rule::requiredIf(fn (): bool => $request->input('id_type') === 'fayda'),
                    'nullable',
                    'string',
                    'min:4',
                    'max:64',
                ],
                'passport_number' => [
                    Rule::requiredIf(fn (): bool => $request->input('id_type') === 'passport'),
                    'nullable',
                    'string',
                    'min:4',
                    'max:64',
                ],
                'front_image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'],
                'back_image' => [
                    Rule::requiredIf(fn (): bool => $request->input('id_type') === 'fayda'),
                    'nullable',
                    'file',
                    'mimes:jpeg,jpg,png,webp,pdf',
                    'max:10240',
                ],
            ]),
            3 => $request->validate([
                'property_id' => ['nullable', 'integer', 'min:1'],
                'title_deed_number' => ['required', 'string', 'min:3', 'max:100'],
                'issuing_authority' => ['required', 'string', 'min:2', 'max:120'],
                'parcel_reference' => ['nullable', 'string', 'max:100'],
                'title_deed_file' => ['required', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:10240'],
                'vault_notes' => ['nullable', 'string', 'max:500'],
            ]),
            4 => $request->validate([
                'property_id' => ['nullable', 'integer', 'min:1'],
                'property_address' => ['required', 'string', 'min:4', 'max:255'],
                'city_subcity' => ['required', 'string', 'min:2', 'max:120'],
                'preferred_inspection_date' => ['required', 'date', 'after_or_equal:today'],
                'contact_phone' => ['required', 'string', 'min:6', 'max:32'],
                'inspection_notes' => ['nullable', 'string', 'max:1000'],
                'inspection_photo' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'],
            ]),
            5 => $request->validate([
                'business_legal_name' => ['required', 'string', 'min:2', 'max:160'],
                'trade_license_number' => ['required', 'string', 'min:3', 'max:100'],
                'tin_number' => ['required', 'string', 'min:4', 'max:64'],
                'trade_license_file' => ['required', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:10240'],
                'tin_certificate_file' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:10240'],
            ]),
            default => [],
        };
    }
}
