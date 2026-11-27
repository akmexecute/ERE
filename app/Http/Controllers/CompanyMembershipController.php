<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Company\Services\CompanyMembershipService;
use App\Domains\User\Models\Permission;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CompanyMembershipController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CompanyMembershipService $membershipService
    ) {}

    public function index(Request $request, Company $company): View
    {
        $this->authorize('manageMembers', $company);

        $query = CompanyMembership::query()
            ->where('company_id', $company->id)
            ->with(['user', 'role', 'primaryBranch', 'branches'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $request->query('role')));
        }

        if ($request->filled('branch')) {
            $branchId = (int) $request->query('branch');
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereHas('branches', fn ($bq) => $bq->where('company_branches.id', $branchId));
            });
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'ilike', "%{$search}%")
                    ->orWhere('phone', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        $members = $query->paginate(15)->withQueryString();

        $companyRoles = Role::query()
            ->where('is_company_role', true)
            ->orderBy('name_en')
            ->get();

        $branches = $company->branches()
            ->where('is_active', true)
            ->orderBy('is_head_office', 'desc')
            ->orderBy('name_en')
            ->get();

        $stats = [
            'total' => CompanyMembership::query()->where('company_id', $company->id)->count(),
            'active' => CompanyMembership::query()->where('company_id', $company->id)->where('status', 'active')->count(),
            'suspended' => CompanyMembership::query()->where('company_id', $company->id)->where('status', 'suspended')->count(),
            'revoked' => CompanyMembership::query()->where('company_id', $company->id)->where('status', 'revoked')->count(),
        ];

        return view('company.members.index', [
            'company' => $company,
            'members' => $members,
            'companyRoles' => $companyRoles,
            'branches' => $branches,
            'stats' => $stats,
        ]);
    }

    public function show(Company $company, CompanyMembership $member): View
    {
        $this->authorize('manageMembers', $company);

        if ((int) $member->company_id !== (int) $company->id) {
            abort(404);
        }

        $member->load(['user', 'role', 'primaryBranch', 'branches', 'createdBy']);

        // Inspect effective permissions inside this company
        $catalogPermissions = Permission::query()->orderBy('module')->orderBy('slug')->get();
        $rolePermissions = $member->role
            ? $member->role->permissions()->pluck('slug')->all()
            : [];

        $effectivePermissions = [];
        foreach ($catalogPermissions as $perm) {
            $hasPerm = in_array($perm->slug, $rolePermissions, true);
            $effectivePermissions[] = [
                'id' => $perm->id,
                'slug' => $perm->slug,
                'module' => $perm->module,
                'description' => $perm->description,
                'is_effective' => $member->isActive() && $hasPerm,
                'source' => $hasPerm ? "Role: {$member->role->name_en}" : 'None',
            ];
        }

        $companyRoles = Role::query()
            ->where('is_company_role', true)
            ->orderBy('name_en')
            ->get();

        $branches = $company->branches()
            ->where('is_active', true)
            ->orderBy('is_head_office', 'desc')
            ->orderBy('name_en')
            ->get();

        return view('company.members.show', [
            'company' => $company,
            'member' => $member,
            'effectivePermissions' => collect($effectivePermissions)->groupBy('module'),
            'companyRoles' => $companyRoles,
            'branches' => $branches,
        ]);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->authorize('manageMembers', $company);

        $validated = $request->validate([
            'user_identifier' => 'required|string',
            'role_slug' => 'required|string|exists:roles,slug',
            'branch_id' => 'nullable|integer|exists:company_branches,id',
            'branches' => 'nullable|array',
            'branches.*' => 'integer|exists:company_branches,id',
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $identifier = trim($validated['user_identifier']);
        $targetUser = User::query()
            ->where('phone', $identifier)
            ->orWhere('email', $identifier)
            ->orWhere('id', is_numeric($identifier) ? (int) $identifier : 0)
            ->first();

        if (! $targetUser) {
            return back()->withInput()->withErrors([
                'user_identifier' => 'No user found with the provided phone, email, or user ID.',
            ]);
        }

        $branchIds = $validated['branches'] ?? [];
        if (! empty($validated['branch_id']) && ! in_array((int) $validated['branch_id'], $branchIds, true)) {
            $branchIds[] = (int) $validated['branch_id'];
        }

        $this->membershipService->addMember(
            actor: $request->user(),
            company: $company,
            targetUser: $targetUser,
            role: $validated['role_slug'],
            primaryBranchId: ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            branchIds: $branchIds,
            reason: $validated['reason']
        );

        return redirect()->route('company.members.index', $company->id)
            ->with('status', "Member {$targetUser->name} successfully added to {$company->legal_name}.");
    }

    public function updateRole(Request $request, Company $company, CompanyMembership $member): RedirectResponse
    {
        $this->authorize('manageMembers', $company);

        if ((int) $member->company_id !== (int) $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'role_slug' => 'required|string|exists:roles,slug',
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $this->membershipService->updateMemberRole(
            actor: $request->user(),
            membership: $member,
            role: $validated['role_slug'],
            reason: $validated['reason']
        );

        return redirect()->route('company.members.show', [$company->id, $member->id])
            ->with('status', 'Member role updated successfully.');
    }

    public function updateBranches(Request $request, Company $company, CompanyMembership $member): RedirectResponse
    {
        $this->authorize('manageMembers', $company);

        if ((int) $member->company_id !== (int) $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'branch_id' => 'nullable|integer|exists:company_branches,id',
            'branches' => 'nullable|array',
            'branches.*' => 'integer|exists:company_branches,id',
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $branchIds = $validated['branches'] ?? [];
        if (! empty($validated['branch_id']) && ! in_array((int) $validated['branch_id'], $branchIds, true)) {
            $branchIds[] = (int) $validated['branch_id'];
        }

        $this->membershipService->assignBranches(
            actor: $request->user(),
            membership: $member,
            primaryBranchId: ! empty($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            branchIds: $branchIds,
            reason: $validated['reason']
        );

        return redirect()->route('company.members.show', [$company->id, $member->id])
            ->with('status', 'Branch assignments updated successfully.');
    }

    public function suspend(Request $request, Company $company, CompanyMembership $member): RedirectResponse
    {
        $this->authorize('manageMembers', $company);

        if ((int) $member->company_id !== (int) $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $this->membershipService->suspendMembership(
            actor: $request->user(),
            membership: $member,
            reason: $validated['reason']
        );

        return back()->with('status', 'Membership suspended successfully.');
    }

    public function reinstate(Request $request, Company $company, CompanyMembership $member): RedirectResponse
    {
        $this->authorize('manageMembers', $company);

        if ((int) $member->company_id !== (int) $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $this->membershipService->reinstateMembership(
            actor: $request->user(),
            membership: $member,
            reason: $validated['reason']
        );

        return back()->with('status', 'Membership reinstated successfully.');
    }

    public function destroy(Request $request, Company $company, CompanyMembership $member): RedirectResponse
    {
        $this->authorize('manageMembers', $company);

        if ((int) $member->company_id !== (int) $company->id) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $this->membershipService->revokeMembership(
            actor: $request->user(),
            membership: $member,
            reason: $validated['reason']
        );

        return redirect()->route('company.members.index', $company->id)
            ->with('status', 'Membership revoked successfully.');
    }
}
