<?php

declare(strict_types=1);

namespace App\Domains\Identity\Services;

use App\Domains\Listing\Models\Listing;
use App\Domains\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Throwable;

final class IdentityGateService
{
    /**
     * Qualifying protected transactions under ERE trust and regulatory standards.
     */
    public const ACTION_BOOK_STAY = 'book_stay';

    public const ACTION_MAKE_OFFER = 'make_offer';

    public const ACTION_RENTAL_APPLICATION = 'rental_application';

    public const ACTION_SIGN_LEASE = 'sign_lease';

    public const ACTION_RESERVE_UNIT = 'reserve_unit';

    public const ACTION_PUBLISH_LISTING = 'publish_listing';

    public const ACTION_HOST_STAY = 'host_stay';

    /**
     * Check whether the user has satisfied the National ID/Fayda, document images, and phone verification.
     *
     * @return array{
     *   allowed: bool,
     *   missing: array<string>,
     *   status: string,
     *   masked_id: ?string,
     *   requires_phone_otp: bool,
     *   requires_front_image: bool,
     *   requires_back_image: bool,
     *   requires_id_number: bool
     * }
     */
    public function check(User $user, string $action): array
    {
        $missing = [];

        // 1. Valid telephone number verified through OTP
        $phoneVerified = $user->phone_verified_at !== null;
        if (! $phoneVerified) {
            $missing[] = 'phone_verification';
        }

        $isIdentityVerified = $user->isIdentityVerified();

        // 2. National ID / Fayda identifier
        $hasIdNumber = ! empty($user->national_id_number);
        if (! $hasIdNumber && ! $isIdentityVerified) {
            $missing[] = 'national_id_number';
        }

        // 3. Front image of National ID/Fayda
        $hasFront = $user->id_front_document_id !== null;
        if (! $hasFront && ! $isIdentityVerified) {
            $missing[] = 'front_document_image';
        }

        // 4. Back image (required unless single-sided credential: digital QR ID or Passport)
        $isDigitalSingleSided = in_array($user->national_id_type, ['fayda_digital_qr', 'digital_id', 'passport'], true);
        $hasBack = $isDigitalSingleSided || $user->id_back_document_id !== null;
        if (! $hasBack && ! $isIdentityVerified) {
            $missing[] = 'back_document_image';
        }

        // 5. Verification approval status
        $status = 'unsubmitted';
        if ($isIdentityVerified) {
            $status = 'approved';
        } elseif ($hasIdNumber && $hasFront) {
            $status = 'pending_review';
        }

        $allowed = empty($missing);

        return [
            'allowed' => $allowed,
            'is_allowed' => $allowed,
            'missing' => $missing,
            'missing_requirement' => ! empty($missing) ? $missing[0] : null,
            'status' => $status,
            'masked_id' => $user->masked_national_id,
            'requires_phone_otp' => ! $phoneVerified,
            'requires_front_image' => ! $hasFront,
            'requires_back_image' => ! $hasBack,
            'requires_id_number' => ! $hasIdNumber,
        ];
    }

    public function requiresIdentityVerification(string $action): bool
    {
        return in_array($action, [
            self::ACTION_BOOK_STAY,
            self::ACTION_MAKE_OFFER,
            self::ACTION_RENTAL_APPLICATION,
            self::ACTION_SIGN_LEASE,
            self::ACTION_RESERVE_UNIT,
            self::ACTION_PUBLISH_LISTING,
            self::ACTION_HOST_STAY,
            'book_stay',
            'make_offer',
            'rental_application',
            'sign_lease',
            'reserve_unit',
            'publish_listings',
            'host_stay',
        ], true);
    }

    public function canPerformAction(User $user, string $action): bool
    {
        if (! $this->requiresIdentityVerification($action)) {
            return true;
        }

        return $this->check($user, $action)['allowed'];
    }

    /**
     * Enforce customer information gate before transaction initiation.
     *
     * @throws ValidationException
     */
    public function enforce(User $user, string $action): void
    {
        $result = $this->check($user, $action);

        if (! $result['allowed']) {
            $messages = [];
            if ($result['requires_phone_otp']) {
                $messages['phone'] = ['A verified telephone number via OTP is required before continuing.'];
            }
            if ($result['requires_id_number']) {
                $messages['national_id_number'] = ['A valid National ID or Fayda identification number is required.'];
            }
            if ($result['requires_front_image']) {
                $messages['id_front_image'] = ['A clear front-side photograph of your National ID or Fayda card is required.'];
            }
            if ($result['requires_back_image']) {
                $messages['id_back_image'] = ['A clear back-side photograph of your physical National ID or Fayda card is required.'];
            }

            throw ValidationException::withMessages($messages ?: [
                'identity' => ['Identity verification with National ID/Fayda and verified phone is required for this transaction.'],
            ]);
        }
    }

    /**
     * Resolve a safe GET-navigable return URL when a protected request is halted for identity verification.
     */
    public function resolveRedirectUrlForBlockedRequest(Request $request): string
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $this->resolveSafeRedirectUrl($request->fullUrl(), null, $request);
        }

        $referer = $request->headers->get('referer');
        if (is_string($referer) && $referer !== '') {
            $safeReferer = $this->resolveSafeRedirectUrl($referer, '', $request);
            if ($safeReferer !== '') {
                return $safeReferer;
            }
        }

        return $this->resolveSafeRedirectUrl($request->fullUrl(), null, $request);
    }

    /**
     * Sanitize and normalize a post-verification redirect URL so it stays same-origin and GET-accessible.
     */
    public function resolveSafeRedirectUrl(?string $candidateUrl, ?string $fallbackUrl = null, ?Request $contextRequest = null): string
    {
        $fallback = $fallbackUrl ?? route('dashboard');

        if (! is_string($candidateUrl) || trim($candidateUrl) === '') {
            return $fallback;
        }

        $trimmed = trim($candidateUrl);
        if (str_starts_with($trimmed, '//')) {
            return $fallback;
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed)) {
            return $fallback;
        }

        $scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : null;
        if ($scheme !== null && ! in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        $host = isset($parsed['host']) ? strtolower((string) $parsed['host']) : null;
        if ($host !== null) {
            $activeRequest = $contextRequest ?? (app()->bound('request') ? request() : null);
            $allowedHosts = array_filter([
                $activeRequest?->getHost() ? strtolower((string) $activeRequest->getHost()) : null,
                parse_url((string) config('app.url'), PHP_URL_HOST) ? strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)) : null,
            ]);

            if (! in_array($host, $allowedHosts, true)) {
                return $fallback;
            }
        }

        $path = '/'.ltrim((string) ($parsed['path'] ?? '/'), '/');
        if (str_starts_with($path, '/identity/verify')) {
            return $fallback;
        }

        $mappedParent = $this->resolveParentResourcePath($path);
        $query = ($mappedParent === null && isset($parsed['query']) && $parsed['query'] !== '')
            ? '?'.$parsed['query']
            : '';
        $normalizedPath = ($mappedParent ?? $path).$query;

        if (! $this->isGetSupportedPath($normalizedPath)) {
            return $fallback;
        }

        if ($host !== null) {
            $resolvedScheme = $scheme ?: ($contextRequest?->getScheme() ?? 'http');
            $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

            return "{$resolvedScheme}://{$parsed['host']}{$port}{$normalizedPath}";
        }

        return url($normalizedPath);
    }

    /**
     * Map POST-only transaction action endpoints to their canonical GET resource page.
     */
    private function resolveParentResourcePath(string $path): ?string
    {
        if (preg_match('#^/leases/([^/]+)/sign/?$#i', $path, $matches) === 1) {
            return '/leases/'.$matches[1];
        }

        if (preg_match('#^/listings/([^/]+)/offers/?$#i', $path, $matches) === 1) {
            $listingKey = $matches[1];
            $slug = ctype_digit($listingKey)
                ? Listing::query()->whereKey((int) $listingKey)->value('slug')
                : $listingKey;

            return is_string($slug) && $slug !== '' ? '/listings/'.$slug : null;
        }

        return null;
    }

    /**
     * Confirm that the normalized local path matches a GET-accessible Laravel route.
     */
    private function isGetSupportedPath(string $pathWithQuery): bool
    {
        try {
            $probe = Request::create($pathWithQuery, 'GET');
            Route::getRoutes()->match($probe);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
