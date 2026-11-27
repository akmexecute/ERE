<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Financial\Actions\ApproveOrRejectPayoutAction;
use App\Domains\Financial\Actions\HoldOrReleasePayoutAction;
use App\Domains\Financial\Actions\InitiateHostPayoutAction;
use App\Domains\Financial\Actions\ProcessHostPayoutAction;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Host\Models\Host;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HostPayoutController extends Controller
{
    public function __construct(
        private readonly ProcessHostPayoutAction $processAction,
        private readonly HoldOrReleasePayoutAction $holdAction,
        private readonly InitiateHostPayoutAction $initiateAction,
        private readonly ApproveOrRejectPayoutAction $approveAction
    ) {}

    /**
     * Host Payout Console: overview of waterfall balances and upcoming schedules.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $host = Host::query()->where('user_id', $user->id)->with('payoutDestinations')->first();
        $isStaffAuthorized = $user->hasPermission('payouts.view.authorized')
            || $user->hasRole('finance_manager')
            || $user->hasRole('finance_officer')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');

        // Non-hosts without staff financial permissions are strictly denied
        if (! $host && ! $isStaffAuthorized) {
            abort(403, 'Access denied. You are not authorized to view host payout records.');
        }

        $query = HostPayout::query()->with([
            'booking',
            'destination',
            'adjustments',
            'initiatedBy',
            'approvedBy',
            'rejectedBy',
            'heldBy',
            'releasedBy',
        ]);

        if ($host && ! $isStaffAuthorized) {
            // Normal host sees ONLY their own payouts
            $query->where('host_id', $host->id);
        } elseif ($request->filled('host_id') && $isStaffAuthorized) {
            $query->where('host_id', (int) $request->query('host_id'));
        }

        $payouts = $query->orderByDesc('scheduled_for')->paginate(15);

        // Compute summary waterfall metrics strictly scoped to permitted records
        $grossSum = (float) (clone $query)->sum('gross_revenue_etb');
        $deductionsSum = (float) (clone $query)->sum('platform_deductions_etb');
        $adjustmentsSum = (float) (clone $query)->sum('adjustments_amount_etb');
        $netSum = (float) (clone $query)->sum('net_payable_etb');

        return view('payments.checkout-and-payouts', [
            'payouts' => $payouts,
            'host' => $host,
            'summary' => [
                'gross_revenue_etb' => $grossSum,
                'platform_deductions_etb' => $deductionsSum,
                'adjustments_amount_etb' => $adjustmentsSum,
                'net_payable_etb' => $netSum,
            ],
            'viewMode' => 'payouts',
        ]);
    }

    /**
     * Prepare a payout draft (Finance Officer / Staff).
     */
    public function prepare(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = $this->findPayout($uuid);

        try {
            $updated = $this->initiateAction->prepare($payout, $request->user(), $request->input('note'));
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status->value,
                'message' => 'Payout prepared successfully.',
            ]);
        }

        return back()->with('status', 'Payout prepared successfully.');
    }

    /**
     * Submit payout for managerial two-person approval.
     */
    public function submitForApproval(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = $this->findPayout($uuid);

        try {
            $updated = $this->initiateAction->submitForApproval($payout, $request->user(), $request->input('note'));
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status->value,
                'message' => 'Payout submitted for approval.',
            ]);
        }

        return back()->with('status', 'Payout submitted for approval.');
    }

    /**
     * Managerial approval (Finance Manager / Super Admin) with separation of duties enforcement.
     */
    public function approve(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = $this->findPayout($uuid);

        try {
            $updated = $this->approveAction->approve($payout, $request->user(), $request->input('reason'));
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status->value,
                'message' => 'Payout approved successfully.',
            ]);
        }

        return back()->with('status', 'Payout approved successfully.');
    }

    /**
     * Managerial rejection with mandatory reason.
     */
    public function reject(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $payout = $this->findPayout($uuid);

        try {
            $updated = $this->approveAction->reject($payout, $request->user(), (string) $request->input('reason'));
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status->value,
                'message' => 'Payout rejected.',
            ]);
        }

        return back()->with('status', 'Payout rejected.');
    }

    /**
     * Place payout on hold.
     */
    public function hold(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:400'],
        ]);

        $payout = $this->findPayout($uuid);

        try {
            $updated = $this->holdAction->hold($payout, (string) $request->input('reason'), $request->user());
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status->value,
                'message' => 'Payout placed on hold.',
            ]);
        }

        return back()->with('status', 'Payout placed on hold.');
    }

    /**
     * Release payout from hold.
     */
    public function release(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $request->validate([
            'release_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = $this->findPayout($uuid);

        try {
            $updated = $this->holdAction->release($payout, $request->user(), $request->input('release_reason'));
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status->value,
                'message' => 'Payout released from hold.',
            ]);
        }

        return back()->with('status', 'Payout released.');
    }

    /**
     * Settle an eligible host payout.
     */
    public function process(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $payout = $this->findPayout($uuid);

        try {
            $settled = $this->processAction->execute($payout, $request->user());
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $settled->status->value,
                'reference' => $settled->provider_reference,
                'message' => 'Payout successfully settled and posted to ledger.',
            ]);
        }

        return back()->with('status', 'Payout settled successfully.');
    }

    private function findPayout(string $uuid): HostPayout
    {
        return HostPayout::query()
            ->where(function ($q) use ($uuid): void {
                $q->where('uuid', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->firstOrFail();
    }
}
