<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Identity\Actions\SendOtpAction;
use App\Domains\Identity\Actions\SubmitNationalIdVerificationAction;
use App\Domains\Identity\Actions\VerifyAuthenticatedUserPhoneOtpAction;
use App\Domains\Identity\Services\IdentityGateService;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\User\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

final class IdentityVerificationController extends Controller
{
    public function show(Request $request, IdentityGateService $gateService): View
    {
        $user = $request->user();
        $intendedAction = (string) $request->query('action', 'general_transaction');
        $redirectUrl = $gateService->resolveSafeRedirectUrl(
            candidateUrl: $request->query('redirect'),
            fallbackUrl: route('dashboard'),
            contextRequest: $request,
        );

        $gateCheck = $gateService->check($user, $intendedAction);
        $latestVerification = $user->verifications()->latest('id')->first();

        return view('identity.verify', [
            'user' => $user,
            'gateCheck' => $gateCheck,
            'intendedAction' => $intendedAction,
            'redirectUrl' => $redirectUrl,
            'latestVerification' => $latestVerification,
        ]);
    }

    public function status(Request $request, IdentityGateService $gateService): JsonResponse
    {
        $user = $request->user();
        $action = (string) $request->query('action', 'general_transaction');
        $check = $gateService->check($user, $action);

        return response()->json([
            'success' => true,
            'data' => $check,
        ]);
    }

    public function store(Request $request, SubmitNationalIdVerificationAction $action, IdentityGateService $gateService): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $rules = [
            'national_id_number' => ['required', 'string', 'min:4', 'max:64'],
            'national_id_type' => ['required', 'string', 'in:fayda,national_id,kebele_id,fayda_digital_qr,passport'],
            'id_front_image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'],
            'id_back_image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'],
        ];

        // Back image required unless user selects single-sided Fayda Digital QR or Passport
        if (! in_array($request->input('national_id_type'), ['fayda_digital_qr', 'passport'], true)) {
            $rules['id_back_image'] = ['required', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'];
        }

        $validated = $request->validate($rules);

        $action->execute(
            user: $user,
            nationalIdNumber: (string) $validated['national_id_number'],
            nationalIdType: (string) $validated['national_id_type'],
            frontImage: $request->file('id_front_image'),
            backImage: $request->file('id_back_image')
        );

        $redirect = $gateService->resolveSafeRedirectUrl(
            candidateUrl: $request->input('redirect_url'),
            fallbackUrl: route('dashboard'),
            contextRequest: $request,
        );
        $message = 'Your identification documents have been securely uploaded and submitted for verification.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'National ID and documentation submitted for verification successfully.',
                'redirect' => $redirect,
            ]);
        }

        return redirect($redirect)
            ->with('success', $message)
            ->with('status', $message);
    }

    /**
     * Issue a 6-digit SMS OTP for the authenticated user's Ethiopian phone number
     * directly from /identity/verify (works regardless of global auth_primary_mode).
     */
    public function sendPhoneOtp(Request $request, SendOtpAction $sendOtpAction): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $rawPhone = trim((string) ($validated['phone'] ?? $user->phone ?? ''));

        if ($rawPhone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid Ethiopian mobile number.',
                'errors' => ['phone' => ['Please enter a valid Ethiopian mobile number.']],
            ], 422);
        }

        try {
            $phone = EthiopianPhoneNormalizer::normalize($rawPhone);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => ['phone' => [$e->getMessage()]],
            ], 422);
        }

        $phoneTaken = User::query()
            ->where('phone', $phone)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($phoneTaken) {
            return response()->json([
                'success' => false,
                'message' => 'This Ethiopian phone number is already linked to another account.',
                'errors' => ['phone' => ['This Ethiopian phone number is already linked to another account.']],
            ], 422);
        }

        $plainCode = $sendOtpAction->execute($phone, 'phone_verification', $request->ip());

        $payload = [
            'success' => true,
            'phone' => $phone,
            'message' => 'A 6-digit SMS verification code has been dispatched to '.$phone.'.',
        ];

        if (app()->environment(['local', 'testing']) && (bool) config('app.debug')) {
            $payload['debug_code'] = $plainCode;
        }

        return response()->json($payload);
    }

    /**
     * Confirm the 6-digit SMS OTP for the authenticated user and mark phone_verified_at.
     */
    public function verifyPhoneOtp(
        Request $request,
        VerifyAuthenticatedUserPhoneOtpAction $verifyAction,
        IdentityGateService $gateService
    ): JsonResponse|RedirectResponse {
        $user = $request->user();

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
            'code' => ['required', 'string', 'min:4', 'max:12'],
            'action' => ['nullable', 'string', 'max:64'],
        ]);

        $rawPhone = trim((string) ($validated['phone'] ?? $user->phone ?? ''));

        $updatedUser = $verifyAction->execute(
            user: $user,
            rawPhone: $rawPhone,
            code: (string) $validated['code'],
            purpose: 'phone_verification',
            ipAddress: $request->ip(),
        );

        $intendedAction = (string) ($validated['action'] ?? 'general_transaction');
        $gateCheck = $gateService->check($updatedUser, $intendedAction);
        $message = 'Telephone number '.$updatedUser->phone.' has been verified via SMS OTP.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'phone' => $updatedUser->phone,
                'phone_verified_at' => $updatedUser->phone_verified_at?->toIso8601String(),
                'gate_passed' => (bool) ($gateCheck['allowed'] ?? false),
                'gate_check' => $gateCheck,
            ]);
        }

        return back()
            ->with('success', $message)
            ->with('status', $message);
    }
}
