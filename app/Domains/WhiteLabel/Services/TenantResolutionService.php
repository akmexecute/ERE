<?php

declare(strict_types=1);

namespace App\Domains\WhiteLabel\Services;

use App\Domains\WhiteLabel\Models\WhiteLabelTenant;
use Illuminate\Http\Request;

final class TenantResolutionService
{
    private ?WhiteLabelTenant $currentTenant = null;

    public function resolveFromRequest(Request $request): ?WhiteLabelTenant
    {
        $host = strtolower($request->getHost());

        // 1. Check verified custom domain
        $byDomain = WhiteLabelTenant::query()
            ->where('custom_domain', $host)
            ->whereNotNull('custom_domain_verified_at')
            ->where('is_active', true)
            ->first();

        if ($byDomain) {
            $this->currentTenant = $byDomain;

            return $byDomain;
        }

        // 2. Check subdomain: e.g., {slug}.domain.com
        $parts = explode('.', $host);
        if (count($parts) >= 3) {
            $subdomain = $parts[0];
            if (! in_array($subdomain, ['www', 'api', 'admin', 'mail', 'staging', 'dev'], true)) {
                $bySubdomain = WhiteLabelTenant::query()
                    ->where('tenant_slug', $subdomain)
                    ->where('is_active', true)
                    ->first();

                if ($bySubdomain) {
                    $this->currentTenant = $bySubdomain;

                    return $bySubdomain;
                }
            }
        }

        // 3. Check explicit route parameter or header
        $slug = $request->route('tenant_slug') ?? $request->header('X-Tenant-Slug');
        if ($slug && is_string($slug)) {
            $bySlug = WhiteLabelTenant::query()
                ->where('tenant_slug', strtolower(trim($slug)))
                ->where('is_active', true)
                ->first();

            if ($bySlug) {
                $this->currentTenant = $bySlug;

                return $bySlug;
            }
        }

        return null;
    }

    public function resolveBySlug(string $slug): ?WhiteLabelTenant
    {
        $tenant = WhiteLabelTenant::query()
            ->where('tenant_slug', strtolower(trim($slug)))
            ->where('is_active', true)
            ->first();

        if ($tenant) {
            $this->currentTenant = $tenant;
        }

        return $tenant;
    }

    public function resolveByHost(string $host): ?WhiteLabelTenant
    {
        $tenant = WhiteLabelTenant::query()
            ->where('custom_domain', strtolower(trim($host)))
            ->whereNotNull('custom_domain_verified_at')
            ->where('is_active', true)
            ->first();

        if ($tenant) {
            $this->currentTenant = $tenant;
        }

        return $tenant;
    }

    public function getCurrentTenant(): ?WhiteLabelTenant
    {
        return $this->currentTenant;
    }

    public function setCurrentTenant(?WhiteLabelTenant $tenant): void
    {
        $this->currentTenant = $tenant;
    }
}
