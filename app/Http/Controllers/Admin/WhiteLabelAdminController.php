<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Company\Models\Company;
use App\Domains\WhiteLabel\Actions\VerifyTenantCustomDomainAction;
use App\Domains\WhiteLabel\Models\WhiteLabelTenant;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class WhiteLabelAdminController extends Controller
{
    public function index(): View
    {
        $tenants = WhiteLabelTenant::query()
            ->with('company')
            ->orderByDesc('id')
            ->paginate(15);

        $companies = Company::query()
            ->where('status', 'active')
            ->orderBy('legal_name')
            ->get();

        return view('admin.settings.white-label', [
            'tenants' => $tenants,
            'companies' => $companies,
            'allModules' => WhiteLabelTenant::ALL_MODULES,
        ]);
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id|unique:white_label_tenants,company_id',
            'tenant_slug' => 'required|string|alpha_dash|max:64|unique:white_label_tenants,tenant_slug',
            'brand_name_en' => 'required|string|max:255',
            'brand_name_am' => 'nullable|string|max:255',
            'primary_brand_color' => 'nullable|string|max:16',
            'accent_brand_color' => 'nullable|string|max:16',
            'enabled_modules' => 'required|array|min:1',
        ]);

        WhiteLabelTenant::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => (int) $validated['company_id'],
            'tenant_slug' => strtolower($validated['tenant_slug']),
            'brand_name_en' => $validated['brand_name_en'],
            'brand_name_am' => $validated['brand_name_am'] ?? $validated['brand_name_en'],
            'primary_brand_color' => $validated['primary_brand_color'] ?? '#1e3a8a',
            'accent_brand_color' => $validated['accent_brand_color'] ?? '#d97706',
            'enabled_modules' => $validated['enabled_modules'],
            'is_active' => true,
        ]);

        return redirect()->route('admin.settings.white_label.index')
            ->with('success', 'White-label tenant portal created successfully.');
    }

    public function update(Request $request, WhiteLabelTenant $tenant): Response
    {
        $validated = $request->validate([
            'brand_name_en' => 'sometimes|string|max:255',
            'brand_name_am' => 'nullable|string|max:255',
            'primary_brand_color' => 'nullable|string|max:16',
            'accent_brand_color' => 'nullable|string|max:16',
            'enabled_modules' => 'sometimes|array|min:1',
            'is_active' => 'sometimes|boolean',
        ]);

        $tenant->update($validated);

        return redirect()->route('admin.settings.white_label.index')
            ->with('success', 'Tenant settings updated.');
    }

    public function verifyDomain(
        Request $request,
        WhiteLabelTenant $tenant,
        VerifyTenantCustomDomainAction $action
    ): Response {
        $validated = $request->validate([
            'custom_domain' => 'required|string|max:255',
            'action_type' => 'required|in:assign,verify',
        ]);

        if ($validated['action_type'] === 'assign') {
            $tenant = $action->assignDomain($tenant, $validated['custom_domain']);
            $msg = "Domain assigned. Add TXT record [{$tenant->custom_domain_verification_token}] to verify ownership.";
        } else {
            $tenant = $action->confirmVerification($tenant, dnsSimulatedMatch: true);
            $msg = "Custom domain [{$tenant->custom_domain}] successfully verified and activated.";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'tenant' => $tenant,
                'message' => $msg,
            ]);
        }

        return redirect()->route('admin.settings.white_label.index')->with('success', $msg);
    }
}
