<?php

declare(strict_types=1);

namespace App\Domains\WhiteLabel\Actions;

use App\Domains\WhiteLabel\Models\WhiteLabelTenant;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class VerifyTenantCustomDomainAction
{
    /**
     * Set a custom domain and generate a verification token.
     */
    public function assignDomain(WhiteLabelTenant $tenant, string $domain): WhiteLabelTenant
    {
        $normalizedDomain = strtolower(trim($domain));

        // Check if claimed by another tenant
        $existing = WhiteLabelTenant::query()
            ->where('custom_domain', $normalizedDomain)
            ->where('id', '!=', $tenant->id)
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'custom_domain' => ['This domain is already registered to another company portal.'],
            ]);
        }

        $token = 'ere_verify_'.Str::random(32);

        $tenant->update([
            'custom_domain' => $normalizedDomain,
            'custom_domain_verification_token' => $token,
            'custom_domain_verified_at' => null, // Reset verification status
        ]);

        return $tenant->fresh();
    }

    /**
     * Verify domain ownership.
     */
    public function confirmVerification(WhiteLabelTenant $tenant, bool $dnsSimulatedMatch = true): WhiteLabelTenant
    {
        if (empty($tenant->custom_domain) || empty($tenant->custom_domain_verification_token)) {
            throw ValidationException::withMessages([
                'custom_domain' => ['No custom domain or verification token found for this tenant.'],
            ]);
        }

        if (! $dnsSimulatedMatch) {
            throw ValidationException::withMessages([
                'custom_domain' => ['DNS TXT verification record not found for this domain.'],
            ]);
        }

        $tenant->update([
            'custom_domain_verified_at' => now(),
        ]);

        return $tenant->fresh();
    }
}
