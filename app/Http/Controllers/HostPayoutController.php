<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Financial\Actions\ApproveOrRejectPayoutAction;
use App\Domains\Financial\Actions\HoldOrReleasePayoutAction;
use App\Domains\Financial\Actions\InitiateHostPayoutAction;
use App\Domains\Financial\Actions\ProcessHostPayoutAction;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Models\HostPayoutDestination;
use App\Domains\Host\Models\Host;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class HostPayoutController extends Controller
{
    public function __construct(
        private readonly ProcessHostPayoutAction $processAction,
        private readonly HoldOrReleasePayoutAction $holdAction,
        private readonly InitiateHostPayoutAction $initiateAction,
        private readonly ApproveOrRejectPayoutAction $approveAction,
        private readonly AuditService $auditService,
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
        $isStaffAuthorized = $this->isStaffPayoutManager($user);

        // Non-hosts without staff financial permissions are strictly denied
        if (! $host && ! $isStaffAuthorized) {
            abort(403, 'Access denied. You are not authorized to view host payout records.');
        }

        $query = HostPayout::query()->with([
            'host',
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

        $payouts = $query->orderByDesc('scheduled_for')
            ->paginate(15, ['*'], 'page')
            ->withQueryString();

        // Compute summary waterfall metrics strictly scoped to permitted records
        $grossSum = (float) (clone $query)->sum('gross_revenue_etb');
        $deductionsSum = (float) (clone $query)->sum('platform_deductions_etb');
        $adjustmentsSum = (float) (clone $query)->sum('adjustments_amount_etb');
        $netSum = (float) (clone $query)->sum('net_payable_etb');

        $canVerifyDestinations = $this->canVerifyPayoutDestination($user);
        $baseDestQuery = HostPayoutDestination::query();

        if (! $isStaffAuthorized) {
            $baseDestQuery->where('host_id', $host->id);
        } elseif ($request->filled('host_id')) {
            $baseDestQuery->where('host_id', (int) $request->query('host_id'));
        }

        $destStatusCounts = [
            'all' => (clone $baseDestQuery)->count(),
            'pending' => (clone $baseDestQuery)->where('status', 'pending')->count(),
            'verified' => (clone $baseDestQuery)->where('is_verified', true)->count(),
            'rejected' => (clone $baseDestQuery)->where('status', 'rejected')->count(),
        ];

        $requestedDestStatus = (string) $request->query('dest_status', '');
        $activeDestStatus = in_array($requestedDestStatus, ['all', 'pending', 'verified', 'rejected'], true)
            ? $requestedDestStatus
            : ($canVerifyDestinations && $destStatusCounts['pending'] > 0 ? 'pending' : 'all');

        $destSearch = trim((string) $request->query('dest_q', ''));

        $filteredDestQuery = clone $baseDestQuery;
        match ($activeDestStatus) {
            'pending' => $filteredDestQuery->where('status', 'pending'),
            'verified' => $filteredDestQuery->where('is_verified', true),
            'rejected' => $filteredDestQuery->where('status', 'rejected'),
            default => null,
        };

        if ($destSearch !== '') {
            $like = '%'.$destSearch.'%';
            $filteredDestQuery->where(function (Builder $dq) use ($like): void {
                $dq->where('institution_name', 'like', $like)
                    ->orWhere('account_holder_name', 'like', $like)
                    ->orWhere('account_number_masked', 'like', $like)
                    ->orWhere('channel', 'like', $like)
                    ->orWhereHas('host', function (Builder $hq) use ($like): void {
                        $hq->where('display_name', 'like', $like)
                            ->orWhereHas('user', function (Builder $uq) use ($like): void {
                                $uq->where('name', 'like', $like)
                                    ->orWhere('phone', 'like', $like);
                            });
                    });
            });
        }

        $destinations = $filteredDestQuery
            ->with(['host.user', 'verifiedBy'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'active' THEN 1 ELSE 2 END")
            ->orderByDesc('is_primary')
            ->orderByDesc('id')
            ->paginate(4, ['*'], 'dest_page')
            ->withQueryString();

        $hostsList = $isStaffAuthorized
            ? Host::query()->orderBy('display_name')->limit(100)->get(['id', 'user_id', 'display_name'])
            : collect();

        return view('payments.checkout-and-payouts', [
            'payouts' => $payouts,
            'host' => $host,
            'destinations' => $destinations,
            'destStatusCounts' => $destStatusCounts,
            'activeDestStatus' => $activeDestStatus,
            'destSearch' => $destSearch,
            'hostsList' => $hostsList,
            'isStaffAuthorized' => $isStaffAuthorized,
            'canVerifyDestinations' => $canVerifyDestinations,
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
     * Store a new Host Payout Destination (Bank Account, Telebirr, or CBE Birr).
     */
    public function storeDestination(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        $ownHost = Host::query()->where('user_id', $user->id)->first();
        $isStaff = $this->isStaffPayoutManager($user);

        if (! $ownHost && ! $isStaff) {
            abort(403, 'Unauthorized to register a payout destination.');
        }

        $validated = $request->validate([
            'host_id' => ['nullable', 'integer', 'exists:hosts,id'],
            'channel' => ['required', 'string', 'in:bank_account,telebirr,cbe_birr'],
            'institution_name' => ['required', 'string', 'max:120'],
            'account_holder_name' => ['required', 'string', 'max:160'],
            'account_number' => ['required', 'string', 'min:6', 'max:40'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'swift_code' => ['nullable', 'string', 'max:32'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $targetHostId = isset($validated['host_id']) ? (int) $validated['host_id'] : $ownHost?->id;
        if (! $targetHostId) {
            return back()->withErrors(['host_id' => 'Please select a host profile for this payout destination.'])->withInput();
        }

        if (! $isStaff && (int) $targetHostId !== (int) $ownHost?->id) {
            abort(403, 'Access denied. You cannot add a payout destination for another host.');
        }

        $targetHost = Host::query()->findOrFail($targetHostId);
        $makePrimary = $request->boolean('is_primary')
            || ! HostPayoutDestination::query()->where('host_id', $targetHost->id)->exists();

        $destination = DB::transaction(function () use ($targetHost, $validated, $makePrimary, $user): HostPayoutDestination {
            if ($makePrimary) {
                HostPayoutDestination::query()
                    ->where('host_id', $targetHost->id)
                    ->update(['is_primary' => false]);
            }

            $dest = new HostPayoutDestination([
                'uuid' => (string) Str::uuid(),
                'host_id' => $targetHost->id,
                'user_id' => $targetHost->user_id,
                'channel' => $validated['channel'],
                'institution_name' => $validated['institution_name'],
                'account_holder_name' => $validated['account_holder_name'],
                'branch_name' => $validated['branch_name'] ?? null,
                'swift_code' => $validated['swift_code'] ?? null,
                'is_verified' => false,
                'is_primary' => $makePrimary,
                'status' => 'pending',
            ]);
            $dest->setAccountNumber($validated['account_number']);
            $dest->save();

            $this->auditService->log(
                action: 'host_payout_destination_created',
                auditable: $dest,
                oldValues: null,
                newValues: [
                    'host_id' => $targetHost->id,
                    'channel' => $dest->channel,
                    'institution_name' => $dest->institution_name,
                    'account_number_masked' => $dest->account_number_masked,
                    'is_verified' => false,
                ],
                reason: 'Payout destination submitted for finance verification.',
                userId: $user->id,
            );

            return $dest;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'destination_uuid' => $destination->uuid,
                'message' => 'Payout destination added and awaiting finance verification.',
            ], 201);
        }

        return back()->with('status', "Payout account {$destination->institution_name} ({$destination->account_number_masked}) added and queued for verification.");
    }

    /**
     * Verify a pending Host Payout Destination and link it to any waiting payouts (Finance / Admin only).
     */
    public function verifyDestination(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $this->canVerifyPayoutDestination($user)) {
            abort(403, 'Unauthorized to verify host payout destinations.');
        }

        $destination = $this->findDestination($uuid);

        $linkedCount = DB::transaction(function () use ($destination, $user): int {
            /** @var HostPayoutDestination $locked */
            $locked = HostPayoutDestination::query()->where('id', $destination->id)->lockForUpdate()->firstOrFail();

            $hasPrimaryVerified = HostPayoutDestination::query()
                ->where('host_id', $locked->host_id)
                ->where('id', '!=', $locked->id)
                ->where('is_verified', true)
                ->where('is_primary', true)
                ->exists();

            $locked->is_verified = true;
            $locked->verified_at = now();
            $locked->verified_by_user_id = $user->id;
            $locked->status = 'active';
            $locked->rejection_reason = null;
            if (! $hasPrimaryVerified) {
                $locked->is_primary = true;
            }
            $locked->save();

            // Attach newly verified destination to waiting host payouts missing one
            $attached = HostPayout::query()
                ->where('host_id', $locked->host_id)
                ->whereNull('payout_destination_id')
                ->whereNotIn('status', [PayoutStatus::Paid->value, PayoutStatus::Cancelled->value])
                ->update(['payout_destination_id' => $locked->id]);

            $this->auditService->log(
                action: 'host_payout_destination_verified',
                auditable: $locked,
                oldValues: ['is_verified' => false],
                newValues: [
                    'is_verified' => true,
                    'verified_by_user_id' => $user->id,
                    'linked_payouts_count' => $attached,
                ],
                reason: 'Verified host payout destination via Payout Console.',
                userId: $user->id,
            );

            return $attached;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'linked_payouts' => $linkedCount,
                'message' => 'Payout destination verified successfully.',
            ]);
        }

        return back()->with('status', "Payout account verified & activated ({$linkedCount} waiting payout(s) linked). You can now submit payouts for approval.");
    }

    /**
     * Reject a Host Payout Destination with mandatory reason and unlink unapproved/unpaid payouts (Finance / Admin only).
     */
    public function rejectDestination(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $this->canVerifyPayoutDestination($user)) {
            abort(403, 'Unauthorized to reject host payout destinations.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $destination = $this->findDestination($uuid);

        $unlinkedCount = DB::transaction(function () use ($destination, $validated, $user): int {
            /** @var HostPayoutDestination $locked */
            $locked = HostPayoutDestination::query()->where('id', $destination->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;

            $locked->is_verified = false;
            $locked->verified_at = null;
            $locked->verified_by_user_id = null;
            $locked->is_primary = false;
            $locked->status = 'rejected';
            $locked->rejection_reason = trim((string) $validated['reason']);
            $locked->save();

            // Prevent rejected destinations from staying attached to unsettled payouts
            $unlinked = HostPayout::query()
                ->where('payout_destination_id', $locked->id)
                ->whereNotIn('status', [PayoutStatus::Paid->value, PayoutStatus::Cancelled->value])
                ->update(['payout_destination_id' => null]);

            $this->auditService->log(
                action: 'host_payout_destination_rejected',
                auditable: $locked,
                oldValues: ['status' => $oldStatus, 'is_verified' => true],
                newValues: [
                    'status' => 'rejected',
                    'is_verified' => false,
                    'rejection_reason' => $locked->rejection_reason,
                    'unlinked_payouts_count' => $unlinked,
                ],
                reason: $locked->rejection_reason,
                userId: $user->id,
            );

            return $unlinked;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unlinked_payouts' => $unlinkedCount,
                'message' => 'Payout destination rejected.',
            ]);
        }

        return back()->with('status', "Payout account {$destination->account_number_masked} rejected: {$validated['reason']}");
    }

    /**
     * Audited reveal of full decrypted account number strictly for authorized Finance / Admin verification.
     */
    public function revealDestination(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $this->canVerifyPayoutDestination($user)) {
            abort(403, 'Unauthorized to inspect decrypted payout account numbers.');
        }

        $destination = $this->findDestination($uuid);

        try {
            $decryptedAccount = $destination->getDecryptedAccountNumber();
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to decrypt legacy account number.',
            ], 422);
        }

        $this->auditService->log(
            action: 'host_payout_destination_account_revealed',
            auditable: $destination,
            oldValues: null,
            newValues: [
                'host_id' => $destination->host_id,
                'channel' => $destination->channel,
                'account_number_masked' => $destination->account_number_masked,
                'viewer_user_id' => $user->id,
            ],
            reason: 'Authorized finance reviewer unmasked payout account number for verification.',
            userId: $user->id,
        );

        return response()->json([
            'success' => true,
            'account_number' => $decryptedAccount,
            'account_holder_name' => $destination->account_holder_name,
            'institution_name' => $destination->institution_name,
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

    private function findDestination(string $uuid): HostPayoutDestination
    {
        return HostPayoutDestination::query()
            ->where(function ($q) use ($uuid): void {
                $q->where('uuid', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->firstOrFail();
    }

    private function isStaffPayoutManager(User $user): bool
    {
        return $user->hasPermission('payouts.view.authorized')
            || $user->hasRole('finance_manager')
            || $user->hasRole('finance_officer')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');
    }

    private function canVerifyPayoutDestination(User $user): bool
    {
        return $user->hasPermission('payouts.approve')
            || $user->hasPermission('payouts.prepare')
            || $user->hasPermission('payouts.process')
            || $user->hasRole('finance_manager')
            || $user->hasRole('finance_officer')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');
    }
}
