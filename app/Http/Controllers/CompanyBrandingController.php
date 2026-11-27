<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Services\CompanyBranchAccessGuard;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CompanyBrandingController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CompanyBranchAccessGuard $branchGuard,
        private readonly AuditService $auditService
    ) {}

    public function edit(Request $request, Company $company): View
    {
        $this->authorize('update', $company);

        return view('company.branding.edit', [
            'company' => $company,
        ]);
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $this->authorize('update', $company);

        $validated = $request->validate([
            'brand_accent_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_am' => ['nullable', 'string', 'max:2000'],
            'description_om' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'headquarters_address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'logo_file' => ['nullable', 'image', 'max:5120'],
            'cover_file' => ['nullable', 'image', 'max:8192'],
        ]);

        if ($request->hasFile('logo_file')) {
            $logoPath = $request->file('logo_file')->store('company_logos', 'public');
            $validated['logo_path'] = $logoPath;
        }

        if ($request->hasFile('cover_file')) {
            $coverPath = $request->file('cover_file')->store('company_covers', 'public');
            $validated['cover_image_path'] = $coverPath;
        }

        unset($validated['logo_file'], $validated['cover_file']);

        $old = $company->only(array_keys($validated));
        $company->update($validated);

        $this->auditService->log(
            action: 'company_branding_updated',
            auditable: $company,
            oldValues: $old,
            newValues: $validated,
            reason: "Updated company branding profile for [{$company->legal_name}].",
            userId: $request->user()?->id
        );

        return back()->with('status', 'Company branding updated successfully.');
    }
}
