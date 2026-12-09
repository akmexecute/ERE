<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Payment\Actions\ReviewBankTransferAction;
use App\Domains\Payment\Enums\BankTransferVerificationStatus;
use App\Domains\Payment\Models\BankTransferProof;
use App\Domains\Payment\Models\ReceivingPaymentAccount;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BankTransferReviewController extends Controller
{
    public function __construct(
        private readonly ReviewBankTransferAction $reviewAction,
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canReviewSlips($user)) {
            abort(403, __('Finance officer or administrator access required to verify bank deposit slips.'));
        }

        $statusFilter = (string) $request->query('status', 'submitted');
        if (! in_array($statusFilter, ['submitted', 'verified', 'rejected', 'all'], true)) {
            $statusFilter = 'submitted';
        }

        $search = trim((string) $request->query('q', ''));

        $query = BankTransferProof::query()
            ->with([
                'payment.customer:id,name,email,phone',
                'payment.property:id,title_en,title_am,title_om,property_code,owner_id',
                'payment.payable',
                'verifiedBy:id,name,email',
            ])
            ->when($statusFilter === 'submitted', function (Builder $builder): void {
                $builder->whereIn('verification_status', [
                    BankTransferVerificationStatus::Submitted->value,
                    BankTransferVerificationStatus::UnderReview->value,
                    BankTransferVerificationStatus::RequiresInformation->value,
                ]);
            })
            ->when($statusFilter === 'verified', function (Builder $builder): void {
                $builder->where('verification_status', BankTransferVerificationStatus::Verified->value);
            })
            ->when($statusFilter === 'rejected', function (Builder $builder): void {
                $builder->where('verification_status', BankTransferVerificationStatus::Rejected->value);
            })
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.$search.'%';

                $builder->where(function (Builder $nested) use ($like): void {
                    $nested->where('transfer_reference', 'like', $like)
                        ->orWhere('bank_name', 'like', $like)
                        ->orWhere('account_number', 'like', $like)
                        ->orWhere('account_holder_name', 'like', $like)
                        ->orWhereHas('payment', function (Builder $paymentQuery) use ($like): void {
                            $paymentQuery->where('reference_code', 'like', $like)
                                ->orWhere('transaction_id', 'like', $like)
                                ->orWhere('uuid', 'like', $like)
                                ->orWhereHas('customer', function (Builder $customerQuery) use ($like): void {
                                    $customerQuery->where('name', 'like', $like)
                                        ->orWhere('email', 'like', $like);
                                });
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $slips = $query->paginate(15)->withQueryString();

        $statusCounts = BankTransferProof::query()
            ->selectRaw('verification_status, COUNT(*) as total, COALESCE(SUM(deposited_amount_etb), 0) as total_amount')
            ->groupBy('verification_status')
            ->get()
            ->keyBy(static fn (BankTransferProof $row): string => $row->verification_status instanceof BankTransferVerificationStatus
                ? $row->verification_status->value
                : (string) $row->verification_status);

        $pendingCount = 0;
        $pendingAmountEtb = 0.0;
        foreach ([
            BankTransferVerificationStatus::Submitted->value,
            BankTransferVerificationStatus::UnderReview->value,
            BankTransferVerificationStatus::RequiresInformation->value,
        ] as $pendingStatus) {
            if ($statusCounts->has($pendingStatus)) {
                $row = $statusCounts->get($pendingStatus);
                $pendingCount += (int) $row->total;
                $pendingAmountEtb += (float) $row->total_amount;
            }
        }

        $verifiedRow = $statusCounts->get(BankTransferVerificationStatus::Verified->value);
        $rejectedRow = $statusCounts->get(BankTransferVerificationStatus::Rejected->value);

        $verifiedCount = $verifiedRow ? (int) $verifiedRow->total : 0;
        $verifiedAmountEtb = $verifiedRow ? (float) $verifiedRow->total_amount : 0.0;
        $rejectedCount = $rejectedRow ? (int) $rejectedRow->total : 0;
        $totalCount = $pendingCount + $verifiedCount + $rejectedCount;

        $activeEscrowAccountsCount = Schema::hasTable('receiving_payment_accounts')
            ? ReceivingPaymentAccount::query()->active()->count()
            : 0;

        return view('admin.payments.slips', [
            'user' => $user,
            'slips' => $slips,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'stats' => [
                'pending_count' => $pendingCount,
                'pending_amount_etb' => $pendingAmountEtb,
                'verified_count' => $verifiedCount,
                'verified_amount_etb' => $verifiedAmountEtb,
                'rejected_count' => $rejectedCount,
                'total_count' => $totalCount,
                'active_escrow_accounts' => $activeEscrowAccountsCount,
            ],
        ]);
    }

    public function file(Request $request, string $uuid): StreamedResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $proof = BankTransferProof::query()
            ->with('payment:id,customer_user_id')
            ->where('uuid', $uuid)
            ->firstOrFail();

        $isOwnerCustomer = (int) ($proof->payment?->customer_user_id ?? 0) === (int) $user->id;
        if (! $this->canReviewSlips($user) && ! $isOwnerCustomer) {
            abort(403, __('You are not authorized to inspect this bank deposit slip document.'));
        }

        $path = (string) $proof->proof_file_path;
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404, __('Bank deposit slip file could not be found in secure storage.'));
        }

        $headers = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($path, basename($path), $headers);
        }

        return Storage::disk('local')->response($path, basename($path), $headers);
    }

    public function review(Request $request, string $uuid): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canReviewSlips($user)) {
            abort(403, __('Finance officer or administrator access required to review bank deposit slips.'));
        }

        $proof = BankTransferProof::query()
            ->with('payment')
            ->where('uuid', $uuid)
            ->firstOrFail();

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:verify,reject'],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:decision,reject'],
        ], [
            'reason.required_if' => __('Please provide a clear rejection reason so the payer knows what to correct.'),
        ]);

        $decision = (string) $validated['decision'];
        $reason = trim((string) ($validated['reason'] ?? ''));

        if ($decision === 'reject' && $reason === '') {
            return back()
                ->withErrors(['reason' => __('Please provide a clear rejection reason so the payer knows what to correct.')])
                ->withInput();
        }

        try {
            $updated = $this->reviewAction->execute(
                proof: $proof,
                officer: $user,
                decision: $decision,
                reason: $reason !== '' ? $reason : null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['review' => $e->getMessage()]);
        }

        $reference = $updated->payment?->reference_code ?? $updated->transfer_reference;

        return redirect()
            ->route('admin.payments.slips.index', array_filter([
                'status' => $request->input('redirect_status', 'submitted'),
                'q' => $request->input('redirect_q'),
            ]))
            ->with('success', $decision === 'verify'
                ? __('Deposit slip verified for payment :ref. Funds posted to escrow ledger and related transaction confirmed.', ['ref' => $reference])
                : __('Deposit slip rejected for payment :ref. The customer can now upload a corrected slip.', ['ref' => $reference]));
    }

    private function canReviewSlips(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasRole('finance_officer')
            || $user->hasRole('finance_manager')
            || $user->hasPermission('payment.reconcile')
            || $user->hasPermission('payouts.approve')
            || $user->hasPermission('payouts.prepare');
    }
}
