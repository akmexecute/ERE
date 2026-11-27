<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CompanyBranchController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function index(Request $request, Company $company): View
    {
        $this->authorize('view', $company);

        $branches = $company->branches()
            ->with(['manager', 'region', 'city', 'subcity'])
            ->withCount(['primaryMemberships', 'properties'])
            ->orderByDesc('is_head_office')
            ->orderBy('name_en')
            ->paginate(15);

        return view('company.branches.index', [
            'company' => $company,
            'branches' => $branches,
        ]);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->authorize('create', [CompanyBranch::class, $company]);

        $validated = $request->validate([
            'branch_code' => 'required|string|max:32|unique:company_branches,branch_code',
            'name_en' => 'required|string|max:120',
            'name_am' => 'nullable|string|max:120',
            'name_om' => 'nullable|string|max:120',
            'is_head_office' => 'nullable|boolean',
            'manager_user_id' => 'nullable|exists:users,id',
            'region_id' => 'nullable|exists:locations,id',
            'city_id' => 'nullable|exists:locations,id',
            'subcity_id' => 'nullable|exists:locations,id',
            'phone' => 'nullable|string|max:32',
            'email' => 'nullable|email|max:120',
            'address_line' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $branch = DB::transaction(function () use ($company, $validated, $request): CompanyBranch {
            $branch = CompanyBranch::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'branch_code' => strtoupper(trim($validated['branch_code'])),
                'name_en' => trim($validated['name_en']),
                'name_am' => isset($validated['name_am']) ? trim($validated['name_am']) : null,
                'name_om' => isset($validated['name_om']) ? trim($validated['name_om']) : null,
                'is_head_office' => (bool) ($validated['is_head_office'] ?? false),
                'manager_user_id' => ! empty($validated['manager_user_id']) ? (int) $validated['manager_user_id'] : null,
                'region_id' => ! empty($validated['region_id']) ? (int) $validated['region_id'] : null,
                'city_id' => ! empty($validated['city_id']) ? (int) $validated['city_id'] : null,
                'subcity_id' => ! empty($validated['subcity_id']) ? (int) $validated['subcity_id'] : null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address_line' => $validated['address_line'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->auditService->log(
                action: 'company.branch_created',
                auditable: $branch,
                oldValues: null,
                newValues: [
                    'company_id' => $company->id,
                    'branch_code' => $branch->branch_code,
                    'name_en' => $branch->name_en,
                    'is_head_office' => $branch->is_head_office,
                ],
                reason: 'Branch created via administrative portal.',
                userId: $request->user()->id
            );

            return $branch;
        });

        return redirect()->route('company.branches.index', $company->id)
            ->with('status', "Branch {$branch->name_en} ({$branch->branch_code}) created successfully.");
    }

    public function show(Company $company, CompanyBranch $branch): View
    {
        if ((int) $branch->company_id !== (int) $company->id) {
            abort(404);
        }

        $this->authorize('view', $branch);

        $branch->load(['manager', 'region', 'city', 'subcity', 'primaryMemberships.user', 'assignedMemberships.user']);

        return view('company.branches.show', [
            'company' => $company,
            'branch' => $branch,
        ]);
    }

    public function update(Request $request, Company $company, CompanyBranch $branch): RedirectResponse
    {
        if ((int) $branch->company_id !== (int) $company->id) {
            abort(404);
        }

        $this->authorize('update', $branch);

        $validated = $request->validate([
            'name_en' => 'required|string|max:120',
            'name_am' => 'nullable|string|max:120',
            'name_om' => 'nullable|string|max:120',
            'is_head_office' => 'nullable|boolean',
            'manager_user_id' => 'nullable|exists:users,id',
            'region_id' => 'nullable|exists:locations,id',
            'city_id' => 'nullable|exists:locations,id',
            'subcity_id' => 'nullable|exists:locations,id',
            'phone' => 'nullable|string|max:32',
            'email' => 'nullable|email|max:120',
            'address_line' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($branch, $validated, $request): void {
            /** @var CompanyBranch $locked */
            $locked = CompanyBranch::query()->where('id', $branch->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name_en' => $locked->name_en,
                'is_head_office' => $locked->is_head_office,
                'manager_user_id' => $locked->manager_user_id,
                'is_active' => $locked->is_active,
            ];

            $locked->update([
                'name_en' => trim($validated['name_en']),
                'name_am' => isset($validated['name_am']) ? trim($validated['name_am']) : null,
                'name_om' => isset($validated['name_om']) ? trim($validated['name_om']) : null,
                'is_head_office' => (bool) ($validated['is_head_office'] ?? $locked->is_head_office),
                'manager_user_id' => ! empty($validated['manager_user_id']) ? (int) $validated['manager_user_id'] : null,
                'region_id' => ! empty($validated['region_id']) ? (int) $validated['region_id'] : null,
                'city_id' => ! empty($validated['city_id']) ? (int) $validated['city_id'] : null,
                'subcity_id' => ! empty($validated['subcity_id']) ? (int) $validated['subcity_id'] : null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address_line' => $validated['address_line'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? $locked->is_active),
            ]);

            $this->auditService->log(
                action: 'company.branch_updated',
                auditable: $locked,
                oldValues: $oldValues,
                newValues: [
                    'name_en' => $locked->name_en,
                    'is_head_office' => $locked->is_head_office,
                    'manager_user_id' => $locked->manager_user_id,
                    'is_active' => $locked->is_active,
                ],
                reason: 'Branch updated via administrative portal.',
                userId: $request->user()->id
            );
        });

        return redirect()->route('company.branches.show', [$company->id, $branch->id])
            ->with('status', 'Branch details updated successfully.');
    }

    public function destroy(Request $request, Company $company, CompanyBranch $branch): RedirectResponse
    {
        if ((int) $branch->company_id !== (int) $company->id) {
            abort(404);
        }

        $this->authorize('delete', $branch);

        // Safeguard 1: Cannot delete head office if active
        if ($branch->is_head_office && $branch->is_active) {
            throw ValidationException::withMessages([
                'branch' => ['The active company head office cannot be deleted. Designate another head office first.'],
            ]);
        }

        // Safeguard 2: Cannot delete branch with associated properties or memberships
        if ($branch->primaryMemberships()->exists() || $branch->assignedMemberships()->exists()) {
            throw ValidationException::withMessages([
                'branch' => ['Cannot delete branch with active staff memberships. Reassign or remove members first.'],
            ]);
        }

        if ($branch->properties()->exists()) {
            throw ValidationException::withMessages([
                'branch' => ['Cannot delete branch with assigned physical properties. Reassign properties first.'],
            ]);
        }

        // Safeguard 3: Cannot delete branch with active operational records
        if (DB::table('invoices')->where('branch_id', $branch->id)->whereIn('payment_status', ['unpaid', 'partially_paid'])->exists()) {
            throw ValidationException::withMessages([
                'branch' => ['Cannot delete branch with active invoices. Reassign or resolve invoices first.'],
            ]);
        }

        if (DB::table('maintenance_requests')->where('branch_id', $branch->id)->whereNotIn('status', ['closed', 'cancelled'])->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages([
                'branch' => ['Cannot delete branch with active maintenance requests. Reassign or close tickets first.'],
            ]);
        }

        if (DB::table('crm_leads')->where('branch_id', $branch->id)->whereNotIn('stage', ['closed', 'lost'])->exists()) {
            throw ValidationException::withMessages([
                'branch' => ['Cannot delete branch with active CRM leads. Reassign leads first.'],
            ]);
        }

        if (DB::table('property_management_mandates')->where('branch_id', $branch->id)->where('status', 'active')->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages([
                'branch' => ['Cannot delete branch with active property management mandates. Reassign mandates first.'],
            ]);
        }

        DB::transaction(function () use ($branch, $company, $request): void {
            /** @var CompanyBranch $locked */
            $locked = CompanyBranch::query()->where('id', $branch->id)->lockForUpdate()->firstOrFail();

            $branchCode = $locked->branch_code;
            $branchName = $locked->name_en;

            $locked->delete();

            $this->auditService->log(
                action: 'company.branch_deleted',
                auditable: $company,
                oldValues: ['branch_code' => $branchCode, 'name_en' => $branchName],
                newValues: null,
                reason: 'Branch deleted by authorized administrator.',
                userId: $request->user()->id
            );
        });

        return redirect()->route('company.branches.index', $company->id)
            ->with('status', 'Branch deleted successfully.');
    }
}
