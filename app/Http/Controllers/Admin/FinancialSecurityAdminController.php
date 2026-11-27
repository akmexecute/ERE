<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Services\PayoutSecurityPolicyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class FinancialSecurityAdminController extends Controller
{
    public function __construct(
        private readonly PayoutSecurityPolicyService $policyService
    ) {}

    /**
     * Display the financial security policy management dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('payouts.policy.manage') && ! $user->hasRole('super_admin'))) {
            abort(403, 'Unauthorized access to financial security settings. Super Admin or payouts.policy.manage permission required.');
        }

        $policyDetails = $this->policyService->getActivePolicyDetails();
        $history = $this->policyService->getPolicyHistory();

        return view('admin.settings.financial-security', [
            'activePolicy' => $policyDetails['policy'],
            'policyDetails' => $policyDetails,
            'history' => $history,
        ]);
    }

    /**
     * Atomically switch the platform payout approval security policy.
     */
    public function updatePolicy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->hasPermission('payouts.policy.manage') && ! $user->hasRole('super_admin'))) {
            abort(403, 'Unauthorized to update financial security settings. Super Admin or payouts.policy.manage permission required.');
        }

        $validated = $request->validate([
            'policy' => [
                'required',
                'string',
                Rule::in([
                    PayoutApprovalPolicy::SingleAuthorizedUser->value,
                    PayoutApprovalPolicy::TwoPersonApproval->value,
                ]),
            ],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'You must acknowledge and confirm the policy change and that in-flight payouts retain their captured snapshots.',
            'reason.min' => 'Please provide a clear justification of at least 5 characters for this financial governance change.',
        ]);

        $newPolicy = PayoutApprovalPolicy::from($validated['policy']);

        $result = $this->policyService->setPolicy(
            newPolicy: $newPolicy,
            admin: $user,
            reason: $validated['reason']
        );

        return redirect()->route('admin.settings.financial_security')->with(
            'status',
            "Payout security policy successfully updated to \"{$newPolicy->label()}\" (Version {$result['version']}). All newly submitted payouts will inherit this policy snapshot."
        );
    }
}
