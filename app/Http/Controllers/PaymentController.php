<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Developer\Enums\ReservationStatus;
use App\Domains\Developer\Models\ContractInstallment;
use App\Domains\Developer\Models\DeveloperSalesContract;
use App\Domains\Developer\Models\UnitReservation;
use App\Domains\Financial\Services\DoubleEntryPostingService;
use App\Domains\Inventory\Actions\CancelCheckoutAction;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Exceptions\InventoryConflictException;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Lease\Models\Lease;
use App\Domains\Listing\Models\Listing;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Payment\Actions\InitiatePaymentAction;
use App\Domains\Payment\Actions\ProcessWebhookEventAction;
use App\Domains\Payment\Actions\SubmitBankTransferSlipAction;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Enums\PaymentType;
use App\Domains\Payment\Enums\PurchaseAllocationStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Models\PaymentIdempotency;
use App\Domains\Payment\Services\PaymentGatewayConfigResolver;
use App\Domains\Payment\Services\PaymentManager;
use App\Domains\Payment\Services\ReceivingAccountResolverService;
use App\Domains\RentalFinancial\Models\RentalPayment;
use App\Domains\RentalFinancial\Models\RentalReceipt;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\Subscription\Models\UserSubscription;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentManager $paymentManager,
        private readonly InitiatePaymentAction $initiateAction,
        private readonly SubmitBankTransferSlipAction $submitSlipAction,
        private readonly DoubleEntryPostingService $postingService,
        private readonly InventoryHoldService $inventoryHoldService,
        private readonly CancelCheckoutAction $cancelCheckoutAction,
        private readonly ReceivingAccountResolverService $accountResolver,
        private readonly PaymentGatewayConfigResolver $gatewayConfigResolver,
    ) {}

    /**
     * Unified Payment Checkout & Payout Interface.
     */
    public function checkout(Request $request): View
    {
        $user = $request->user();
        $payableType = $request->query('payable_type');
        $payableId = $request->query('payable_id');

        $payable = null;
        $serverPricing = null;
        $purchaseDetails = null;
        $activeHold = null;
        $holdError = null;
        $isHoldExpired = false;

        if ($payableType && $payableId) {
            if (! in_array($payableType, Payment::ALLOWED_PAYABLE_TYPES, true)) {
                throw new DomainException("Invalid payable type [{$payableType}].");
            }

            $payable = $payableType::query()->findOrFail($payableId);

            // Enforce ownership authorization on GET checkout as well as POST initiate
            $isAuthorizedOwner = match (true) {
                $payable instanceof Booking => (int) $payable->guest_user_id === (int) $user->id,
                $payable instanceof UnitReservation => (int) $payable->buyer_user_id === (int) $user->id,
                $payable instanceof DeveloperSalesContract => (int) $payable->buyer_user_id === (int) $user->id,
                $payable instanceof ContractInstallment => (int) ($payable->contract?->buyer_user_id ?? 0) === (int) $user->id,
                $payable instanceof PropertyOffer => (int) $payable->buyer_user_id === (int) $user->id,
                $payable instanceof RentSchedule => (int) ($payable->lease?->tenant_id ?? 0) === (int) $user->id,
                $payable instanceof Lease => (int) $payable->tenant_id === (int) $user->id,
                $payable instanceof Invoice => (int) $payable->user_id === (int) $user->id,
                $payable instanceof Listing => (int) ($payable->property?->owner_id ?? 0) === (int) $user->id,
                $payable instanceof UserSubscription => (int) $payable->user_id === (int) $user->id,
                default => true,
            };

            if (! $isAuthorizedOwner && ! $user->hasRole('super_admin') && ! $user->hasRole('platform_admin')) {
                abort(403, 'Unauthorized payment checkout access: You do not own this obligation.');
            }

            $serverPricing = $this->paymentManager->calculateServerAmounts($payable);

            if ($payable instanceof PropertyOffer) {
                $agreedPrice = (float) $payable->latest_amount_etb;
                $totalPaid = $payable->calculateTotalPaidEtb();
                $remaining = $payable->calculateRemainingBalanceEtb();

                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => $totalPaid,
                    'remaining_balance_etb' => $remaining,
                    'deal_type' => 'Secondary / Direct Sale',
                    'offer_code' => $payable->offer_code,
                    'property_title' => $payable->listing?->title_en ?? ($payable->property?->title_en ?? 'Property #'.$payable->property_id),
                    'is_fully_paid' => $payable->isFullyPaid(),
                ];
            } elseif ($payable instanceof DeveloperSalesContract) {
                $agreedPrice = (float) $payable->contract_price_etb;
                $totalPaid = $payable->calculateTotalPaidEtb();
                $remaining = $payable->calculateRemainingBalanceEtb();

                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => $totalPaid,
                    'remaining_balance_etb' => $remaining,
                    'deal_type' => 'Developer Off-Plan Contract',
                    'offer_code' => $payable->contract_code,
                    'property_title' => $payable->project?->title_en ?? 'Developer Project #'.$payable->project_id,
                    'is_fully_paid' => $payable->isFullyPaid(),
                ];
            } elseif ($payable instanceof ContractInstallment) {
                $agreedPrice = (float) $payable->amount_etb;
                $totalPaid = $payable->calculateTotalPaidEtb();
                $remaining = $payable->calculateOutstandingBalanceEtb();

                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => $totalPaid,
                    'remaining_balance_etb' => $remaining,
                    'deal_type' => 'Milestone Installment #'.$payable->sequence_number,
                    'offer_code' => ($payable->contract?->contract_code ?? 'CNT')." (Milestone #{$payable->sequence_number})",
                    'property_title' => $payable->contract?->project?->title_en ?? 'Developer Installment',
                    'is_fully_paid' => $payable->isFullyPaid(),
                ];
            } elseif ($payable instanceof UserSubscription) {
                $agreedPrice = (float) $payable->price_etb;
                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => $payable->status->value === 'active' ? $agreedPrice : 0.0,
                    'remaining_balance_etb' => $payable->status->value === 'active' ? 0.0 : $agreedPrice,
                    'deal_type' => 'Platform Subscription: '.($payable->plan?->name_en ?? 'Plan'),
                    'offer_code' => $payable->uuid,
                    'property_title' => 'Subscription: '.($payable->plan?->name_en ?? 'Plan'),
                    'is_fully_paid' => $payable->status->value === 'active',
                ];
            } elseif ($payable instanceof Booking) {
                $agreedPrice = (float) $payable->total_amount_etb;
                $isConfirmed = ($payable->status->value ?? (string) $payable->status) === 'confirmed';
                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => $isConfirmed ? $agreedPrice : 0.0,
                    'remaining_balance_etb' => $isConfirmed ? 0.0 : $agreedPrice,
                    'deal_type' => 'Short-Stay Reservation ('.$payable->nights_count.' Nights)',
                    'offer_code' => $payable->booking_code,
                    'property_title' => $payable->property?->title_en ?? 'Short-Stay Booking',
                    'is_fully_paid' => $isConfirmed,
                ];
            } elseif ($payable instanceof RentSchedule) {
                $agreedPrice = (float) $payable->net_amount_due_etb;
                $totalPaid = (float) $payable->confirmed_paid_etb;
                $remaining = (float) $payable->outstanding_balance_etb;
                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => $totalPaid,
                    'remaining_balance_etb' => $remaining,
                    'deal_type' => 'Lease / Rent Schedule ('.$payable->period_label.')',
                    'offer_code' => ($payable->lease?->lease_code ?? 'LEASE').' #'.$payable->period_sequence,
                    'property_title' => $payable->lease?->property?->title_en ?? 'Leased Property',
                    'is_fully_paid' => $remaining <= 0.0,
                ];
            } elseif ($payable instanceof Lease) {
                $agreedPrice = (float) $payable->monthly_rent_etb;
                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => 0.0,
                    'remaining_balance_etb' => $agreedPrice,
                    'deal_type' => 'Lease Agreement Advance / Rent Payment',
                    'offer_code' => $payable->lease_code,
                    'property_title' => $payable->property?->title_en ?? 'Lease Contract',
                    'is_fully_paid' => false,
                ];
            } elseif ($payable instanceof UnitReservation) {
                $agreedPrice = (float) $payable->deposit_amount_etb;
                $isConverted = ($payable->status->value ?? (string) $payable->status) === 'converted';
                $purchaseDetails = [
                    'agreed_price_etb' => $agreedPrice,
                    'total_paid_etb' => 0.0,
                    'remaining_balance_etb' => $agreedPrice,
                    'deal_type' => 'Developer Unit Reservation Deposit',
                    'offer_code' => $payable->reservation_code,
                    'property_title' => ($payable->project?->title_en ?? 'Development Project').' — Unit '.($payable->unit?->unit_number ?? $payable->project_unit_id),
                    'is_fully_paid' => $isConverted,
                ];
            }
        }

        if ($payable && $this->inventoryHoldService->supportsHoldTracking($payable)) {
            $ctx = $this->inventoryHoldService->resolvePayableContext($payable);
            if ($ctx['subject'] instanceof Booking && $ctx['subject']->status === BookingStatus::Expired) {
                $isHoldExpired = true;
                $holdError = 'Your temporary booking hold has expired and the dates were released.';
            } elseif ($ctx['subject'] instanceof UnitReservation && $ctx['subject']->status === ReservationStatus::Expired) {
                $isHoldExpired = true;
                $holdError = 'Your temporary unit reservation hold has expired and the unit was released.';
            } else {
                try {
                    $activeHold = $this->inventoryHoldService->acquireCheckoutHold(
                        customer: $user,
                        payable: $payable,
                        ttlMinutes: $this->inventoryHoldService->defaultHoldMinutes(),
                        markPaymentPending: false,
                    );
                } catch (InventoryConflictException|DomainException $e) {
                    $holdError = $e->getMessage();
                    $isHoldExpired = str_contains(mb_strtolower($holdError), 'expired');
                }
            }
        }

        return view('payments.checkout-and-payouts', [
            'payable' => $payable,
            'serverPricing' => $serverPricing,
            'purchaseDetails' => $purchaseDetails,
            'activeHold' => $activeHold,
            'holdError' => $holdError,
            'isHoldExpired' => $isHoldExpired,
            'holdDurationMinutes' => $this->inventoryHoldService->defaultHoldMinutes(),
            'user' => $user,
            'paymentMethods' => PaymentMethod::cases(),
            'paymentTypes' => PaymentType::cases(),
            'escrowBankAccounts' => $this->accountResolver->getActiveCheckoutAccounts('bank_transfer'),
            'gatewayStatuses' => [
                'telebirr' => $this->gatewayConfigResolver->isEnabled('telebirr'),
                'cbe_birr' => $this->gatewayConfigResolver->isEnabled('cbe_birr'),
                'chapa' => $this->gatewayConfigResolver->isEnabled('chapa'),
            ],
        ]);
    }

    /**
     * Create an idempotent payment intent.
     */
    public function initiate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'payable_type' => ['required', 'string', 'in:'.implode(',', Payment::ALLOWED_PAYABLE_TYPES)],
            'payable_id' => ['required', 'integer'],
            'payment_method' => ['required', 'string'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
            'custom_amount_etb' => ['nullable', 'numeric', 'min:1'],
            'payment_type' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $payable = $validated['payable_type']::query()->findOrFail($validated['payable_id']);

        try {
            $result = $this->initiateAction->execute($request->user(), [
                'payable' => $payable,
                'payment_method' => $validated['payment_method'],
                'idempotency_key' => $validated['idempotency_key'] ?? null,
                'custom_amount_etb' => isset($validated['custom_amount_etb']) ? (float) $validated['custom_amount_etb'] : null,
                'payment_type' => $validated['payment_type'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (DomainException $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'payment' => [
                    'uuid' => $result['payment']->uuid,
                    'transaction_id' => $result['payment']->transaction_id,
                    'reference_code' => $result['payment']->reference_code,
                    'amount_etb' => (float) $result['payment']->total_amount_etb,
                    'status' => $result['payment']->status->value,
                ],
                'provider' => $result['provider_response'],
                'is_duplicate' => $result['is_duplicate_replay'],
            ]);
        }

        return redirect()->route('payments.show', $result['payment']->uuid)
            ->with('status', 'Payment intent initiated successfully.');
    }

    /**
     * Upload manual bank deposit slip.
     */
    public function submitBankSlip(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $payment = Payment::query()
            ->where(function ($q) use ($uuid): void {
                $q->where('uuid', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->firstOrFail();

        $validated = $request->validate([
            'slip_file' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:10240'],
            'transfer_reference' => ['required', 'string', 'max:100'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'account_holder_name' => ['nullable', 'string', 'max:160'],
            'deposited_amount_etb' => ['nullable', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $proof = $this->submitSlipAction->execute(
            $payment,
            $request->user(),
            $request->file('slip_file'),
            $validated
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'proof_uuid' => $proof->uuid,
                'status' => $proof->verification_status->value,
                'message' => 'Bank transfer slip uploaded. Awaiting officer verification.',
            ]);
        }

        return redirect()->route('payments.show', $payment->uuid)
            ->with('status', 'Bank transfer slip uploaded. Verification pending.');
    }

    /**
     * Display payment status and receipt.
     */
    public function show(Request $request, string $uuid): View
    {
        $payment = Payment::query()
            ->with(['bankTransferProof', 'customer', 'payable'])
            ->where(function ($q) use ($uuid): void {
                $q->where('uuid', $uuid)
                    ->orWhere('reference_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->firstOrFail();

        // Customer, Admin, or Finance Staff authorization
        $viewer = $request->user();
        $isGlobalFinanceViewer = $viewer && (
            $viewer->hasRole('super_admin')
            || $viewer->hasRole('platform_admin')
            || $viewer->hasRole('finance_officer')
            || $viewer->hasRole('finance_manager')
            || $viewer->hasPermission('payment.reconcile')
        );
        if ((int) $payment->customer_user_id !== (int) $viewer?->id && ! $isGlobalFinanceViewer) {
            abort(403, 'Unauthorized to view this transaction record.');
        }

        $gatewayPrompt = $this->resolveGatewayPrompt($payment);

        $officialReceipt = null;
        if ($payment->payable instanceof RentSchedule) {
            $linkedRentalPayment = RentalPayment::query()
                ->where('idempotency_key', 'payment_'.$payment->uuid)
                ->with('receipt')
                ->first();
            $officialReceipt = $linkedRentalPayment?->receipt
                ?? RentalReceipt::query()
                    ->where('rent_schedule_id', $payment->payable->id)
                    ->latest('id')
                    ->first();
        }

        $activeHold = null;
        $isHoldExpired = false;
        if ($payment->payable && $this->inventoryHoldService->supportsHoldTracking($payment->payable)) {
            $ctx = $this->inventoryHoldService->resolvePayableContext($payment->payable);
            $activeHold = InventoryHold::query()
                ->where(function ($q) use ($payment, $ctx): void {
                    $q->where('payment_id', $payment->id)
                        ->orWhere(function ($sub) use ($ctx): void {
                            $sub->where('subject_type', $ctx['subject_type'])
                                ->where('subject_id', $ctx['subject_id'])
                                ->where('customer_user_id', $ctx['customer_user_id']);
                        });
                })
                ->orderByDesc('is_blocking')
                ->orderByDesc('id')
                ->first();

            if ($payment->status !== PaymentStatus::Successful) {
                $isHoldExpired = $payment->hasExpiredReservation()
                    || ($activeHold !== null && (
                        $activeHold->hold_status === InventoryHoldStatus::Expired
                        || ($activeHold->hold_status->isTemporary() && $activeHold->isExpired())
                    ));
            }
        } elseif ($payment->status !== PaymentStatus::Successful && $payment->hasExpiredReservation()) {
            $isHoldExpired = true;
        }

        return view('payments.show', [
            'payment' => $payment,
            'gatewayPrompt' => $gatewayPrompt,
            'officialReceipt' => $officialReceipt,
            'activeHold' => $activeHold,
            'isHoldExpired' => $isHoldExpired,
            'escrowBankAccounts' => $this->accountResolver->getActiveCheckoutAccounts('bank_transfer'),
        ]);
    }

    /**
     * Cancel an active checkout page hold before or instead of payment initiation.
     */
    public function cancelCheckout(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'payable_type' => ['required', 'string', 'in:'.implode(',', Payment::ALLOWED_PAYABLE_TYPES)],
            'payable_id' => ['required', 'integer'],
            'reason' => ['nullable', 'string', 'max:300'],
        ]);

        $payable = $validated['payable_type']::query()->findOrFail($validated['payable_id']);

        try {
            $released = $this->cancelCheckoutAction->cancelSubjectCheckout(
                actor: $request->user(),
                payable: $payable,
                reason: (string) ($validated['reason'] ?? 'Customer cancelled checkout'),
            );
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }

        $message = 'Checkout cancelled and temporary inventory hold released immediately.';
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'hold_status' => $released?->hold_status->value,
            ]);
        }

        return redirect()->route('dashboard')->with('status', $message);
    }

    /**
     * Cancel an initiated/pending payment and release its uncommitted temporary inventory hold.
     */
    public function cancelPayment(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $payment = Payment::query()
            ->with('payable')
            ->where(function ($q) use ($uuid): void {
                $q->where('uuid', $uuid)
                    ->orWhere('reference_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->firstOrFail();

        try {
            $released = $this->cancelCheckoutAction->cancelPayment(
                actor: $request->user(),
                payment: $payment,
                reason: (string) ($request->input('reason') ?: 'Customer cancelled payment checkout'),
            );
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }

        $message = 'Payment cancelled and temporary inventory hold released.';
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'payment_status' => $payment->fresh()->status->value,
                'hold_status' => $released?->hold_status->value,
            ]);
        }

        return redirect()->route('payments.show', $payment->uuid)->with('status', $message);
    }

    /**
     * Complete or fail a scaffolded digital payment intent through the real signed webhook pipeline
     * in non-production sandbox environments when live provider credentials are disabled.
     */
    public function completeSandbox(
        Request $request,
        string $uuid,
        ProcessWebhookEventAction $webhookAction
    ): RedirectResponse|JsonResponse {
        if (app()->isProduction()) {
            abort(403, 'Sandbox payment completion is disabled in production.');
        }

        $payment = Payment::query()
            ->with('payable')
            ->where(function ($q) use ($uuid): void {
                $q->where('uuid', $uuid)
                    ->orWhere('reference_code', $uuid);
                if (is_numeric($uuid)) {
                    $q->orWhere('id', (int) $uuid);
                }
            })
            ->firstOrFail();

        $user = $request->user();
        if ($payment->customer_user_id !== $user->id && ! $user->hasRole('super_admin') && ! $user->hasRole('platform_admin')) {
            abort(403, 'Unauthorized sandbox settlement attempt.');
        }

        if ($payment->payment_method === PaymentMethod::BankTransfer) {
            return back()->withErrors(['error' => 'Bank transfers must be completed by uploading a deposit slip for officer verification.']);
        }

        if ($payment->status === PaymentStatus::Successful) {
            $message = 'This payment has already been confirmed and settled.';

            return $request->wantsJson()
                ? response()->json(['success' => true, 'message' => $message, 'status' => 'successful'])
                : redirect()->route('payments.show', $payment->uuid)->with('status', $message);
        }

        if (! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Processing], true)) {
            return back()->withErrors(['error' => "Cannot process payment from status '{$payment->status->value}'."]);
        }

        $serviceKey = match ($payment->payment_method) {
            PaymentMethod::Telebirr => 'telebirr',
            PaymentMethod::CbeBirr => 'cbe_birr',
            PaymentMethod::Card, PaymentMethod::Chapa => 'chapa',
            default => 'telebirr',
        };

        if ($this->gatewayConfigResolver->isEnabled($serviceKey)) {
            abort(403, 'Sandbox simulator is disabled while live payment gateway credentials are enabled.');
        }

        $validated = $request->validate([
            'outcome' => ['required', 'string', 'in:success,failed'],
        ]);

        $outcome = (string) $validated['outcome'];
        [$provider, $headers, $rawBody, $payload, $signature] = $this->buildSandboxWebhookPayload($payment, $outcome);

        try {
            $result = $webhookAction->execute($provider, $headers, $rawBody, $payload, $signature);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }

        $message = match ($result['status']) {
            'success' => "Payment confirmed via {$payment->payment_method->label()} sandbox and ledger settled cleanly.",
            'unapplied_reconciliation_required' => $result['message'],
            'failed_recorded' => 'Payment failure was recorded by the sandbox gateway.',
            default => $result['message'],
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $result['status'] !== 'failed_recorded',
                'message' => $message,
                'result' => $result,
                'payment_status' => $payment->fresh()->status->value,
            ]);
        }

        return redirect()->route('payments.show', $payment->uuid)->with('status', $message);
    }

    /**
     * Build display metadata and sandbox/gateway handoff details for payments.show.
     *
     * @return array{
     *     provider_key: string,
     *     provider_label: string,
     *     is_digital: bool,
     *     provider_enabled: bool,
     *     is_sandbox_eligible: bool,
     *     action_url: string|null,
     *     instructions: string
     * }
     */
    private function resolveGatewayPrompt(Payment $payment): array
    {
        $method = $payment->payment_method;
        if ($method === PaymentMethod::BankTransfer) {
            return [
                'provider_key' => 'bank_transfer',
                'provider_label' => $method->label(),
                'is_digital' => false,
                'provider_enabled' => false,
                'is_sandbox_eligible' => false,
                'action_url' => null,
                'instructions' => 'Upload your stamped deposit slip below for financial verification.',
            ];
        }

        $serviceKey = match ($method) {
            PaymentMethod::Telebirr => 'telebirr',
            PaymentMethod::CbeBirr => 'cbe_birr',
            PaymentMethod::Card, PaymentMethod::Chapa => 'chapa',
        };

        $providerEnabled = $this->gatewayConfigResolver->isEnabled($serviceKey);
        $isSandboxEligible = ! app()->isProduction() && ! $providerEnabled;

        $storedCheckoutUrl = is_array($payment->metadata_json)
            ? ($payment->metadata_json['provider_checkout_url'] ?? null)
            : null;

        if (! is_string($storedCheckoutUrl) || $storedCheckoutUrl === '') {
            $idempotency = PaymentIdempotency::query()
                ->where('payment_id', $payment->id)
                ->first();
            $payload = is_array($idempotency?->response_payload_json) ? $idempotency->response_payload_json : [];
            $storedCheckoutUrl = $payload['checkout_url'] ?? $payload['payment_url'] ?? null;
        }

        $actionUrl = ($providerEnabled && is_string($storedCheckoutUrl) && $storedCheckoutUrl !== '')
            ? $storedCheckoutUrl
            : null;

        $instructions = match ($serviceKey) {
            'telebirr' => $providerEnabled
                ? 'Continue to the Telebirr SuperApp gateway to authorize ETB '.number_format((float) $payment->total_amount_etb, 2).' under reference '.$payment->reference_code.'.'
                : 'Telebirr is running in local sandbox mode. Authorize the mock SuperApp payment below to trigger the signed Telebirr webhook and settle the ledger.',
            'cbe_birr' => $providerEnabled
                ? 'Dial *847# or approve the push prompt on your CBE Birr app using reference '.$payment->reference_code.'.'
                : 'CBE Birr is running in local sandbox mode. Authorize the *847# payment below to trigger the signed CBE Birr webhook and settle the ledger.',
            'chapa' => $providerEnabled
                ? 'Proceed to the Chapa Visa/Mastercard hosted checkout to complete ETB '.number_format((float) $payment->total_amount_etb, 2).'.'
                : 'Card Checkout (Chapa) is running in local sandbox mode. Authorize the card payment below to trigger the signed Chapa webhook and settle the ledger.',
        };

        return [
            'provider_key' => $serviceKey,
            'provider_label' => $method->label(),
            'is_digital' => true,
            'provider_enabled' => $providerEnabled,
            'is_sandbox_eligible' => $isSandboxEligible,
            'action_url' => $actionUrl,
            'instructions' => $instructions,
        ];
    }

    /**
     * Construct a signed webhook event matching the adapter's exact HMAC protocol.
     *
     * @return array{0: string, 1: array<string, string>, 2: string, 3: array<string, mixed>, 4: string}
     */
    private function buildSandboxWebhookPayload(Payment $payment, string $outcome): array
    {
        $suffix = Str::upper(Str::random(8));
        $amount = (float) $payment->total_amount_etb;

        if ($payment->payment_method === PaymentMethod::CbeBirr) {
            $resolvedCbe = $this->gatewayConfigResolver->resolve('cbe_birr')['credentials'];
            $secret = (string) (($resolvedCbe['app_secret'] ?? '') !== '' ? $resolvedCbe['app_secret'] : config('services.cbe_birr.app_secret', ''));
            if ($secret === '') {
                $secret = 'cbe_mock_signing_key_secret_2026';
                Config::set('services.cbe_birr.app_secret', $secret);
            }

            $payload = [
                'reference' => $payment->reference_code,
                'cbe_txn_id' => 'CBE-SBX-'.$suffix,
                'event_type' => $outcome === 'success' ? 'cbe.payment.success' : 'cbe.payment.failed',
                'amount' => $amount,
                'status' => $outcome === 'success' ? 'completed' : 'failed',
            ];
            $rawBody = (string) json_encode($payload, JSON_THROW_ON_ERROR);
            $sig = hash_hmac('sha256', $rawBody, $secret);

            return ['cbe_birr', ['x-signature' => $sig, 'content-type' => 'application/json'], $rawBody, $payload, $sig];
        }

        if (in_array($payment->payment_method, [PaymentMethod::Card, PaymentMethod::Chapa], true)) {
            $resolvedChapa = $this->gatewayConfigResolver->resolve('chapa')['credentials'];
            $secret = (string) (
                ($resolvedChapa['webhook_secret'] ?? '') !== ''
                    ? $resolvedChapa['webhook_secret']
                    : (($resolvedChapa['secret_key'] ?? '') !== ''
                        ? $resolvedChapa['secret_key']
                        : (config('services.chapa.webhook_secret') ?: config('services.chapa.secret_key') ?: ''))
            );
            if ($secret === '') {
                $secret = 'chapa_mock_signing_key_secret_2026';
                Config::set('services.chapa.webhook_secret', $secret);
            }

            $payload = [
                'event' => $outcome === 'success' ? 'charge.complete' : 'charge.failed',
                'event_id' => 'chp_sbx_'.$suffix,
                'tx_ref' => $payment->reference_code,
                'reference' => $payment->reference_code,
                'amount' => $amount,
                'currency' => 'ETB',
                'status' => $outcome === 'success' ? 'success' : 'failed',
            ];
            $rawBody = (string) json_encode($payload, JSON_THROW_ON_ERROR);
            $sig = hash_hmac('sha256', $rawBody, $secret);

            return ['chapa', ['x-chapa-signature' => $sig, 'content-type' => 'application/json'], $rawBody, $payload, $sig];
        }

        $resolvedTelebirr = $this->gatewayConfigResolver->resolve('telebirr')['credentials'];
        $secret = (string) (($resolvedTelebirr['app_key'] ?? '') !== '' ? $resolvedTelebirr['app_key'] : (config('services.telebirr.app_key') ?: 'telebirr_mock_signing_key_secret_2026'));
        if (empty(config('services.telebirr.app_key'))) {
            Config::set('services.telebirr.app_key', $secret);
        }

        $payload = [
            'outTradeNo' => $payment->reference_code,
            'tradeNo' => 'TB-SBX-'.$suffix,
            'msisdn' => 'evt_sbx_'.$payment->reference_code.'_'.$suffix,
            'tradeStatus' => $outcome === 'success' ? 'COMPLETED' : 'FAILED',
            'totalAmount' => $amount,
        ];
        $rawBody = (string) json_encode($payload, JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $rawBody, $secret);

        return ['telebirr', ['x-signature' => $sig, 'content-type' => 'application/json'], $rawBody, $payload, $sig];
    }

    /**
     * View payments requiring administrative financial reconciliation (e.g. late callbacks exceeding balance).
     */
    public function reconciliationIndex(Request $request): View
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->hasRole('super_admin') || $user->hasRole('platform_admin')),
            403,
            'Unauthorized. Administrative financial clearance required to view reconciliation console.'
        );

        $exceptions = Payment::query()
            ->with(['customer', 'payable'])
            ->where('allocation_status', PurchaseAllocationStatus::ReconciliationRequired)
            ->latest()
            ->paginate(20);

        return view('payments.reconciliation', [
            'exceptions' => $exceptions,
        ]);
    }

    /**
     * Process authorized refund for unapplied customer funds.
     */
    public function refundUnapplied(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->hasRole('super_admin') || $user->hasRole('platform_admin')),
            403,
            'Unauthorized. Administrative financial clearance required to authorize refunds.'
        );

        $payment = Payment::query()
            ->where('uuid', $uuid)
            ->orWhere('id', is_numeric($uuid) ? (int) $uuid : 0)
            ->lockForUpdate()
            ->firstOrFail();

        if ($payment->allocation_status !== PurchaseAllocationStatus::ReconciliationRequired) {
            throw new DomainException("Payment [{$payment->reference_code}] does not require unapplied reconciliation.");
        }

        $refundAmount = (float) $payment->unapplied_amount_etb;
        $reason = $request->input('reason', 'Administrative refund of unapplied customer funds due to contractual balance limit.');

        // Stage 1 of Two-Stage Settlement: Debit 2040 Unapplied Funds, Credit 2050 Customer Refunds Payable
        $postingGroup = $this->postingService->postPaymentRefund($payment, $refundAmount, $reason, $user, false);

        // Record centralized audit trail
        app(AuditService::class)->log(
            'reconciliation_refund_authorized',
            $payment,
            [
                'allocation_status' => 'reconciliation_required',
                'unapplied_amount_etb' => (string) $payment->unapplied_amount_etb,
                'status' => $payment->status->value,
            ],
            [
                'allocation_status' => 'refunded',
                'refunded_amount_etb' => (string) $refundAmount,
                'status' => 'refunded',
                'disbursement_mode' => 'manual_banking_disbursement_authorized',
                'provider_settlement_confirmed' => false,
            ],
            $reason,
            $user->id
        );

        // Record operational settlement metadata (distinguishing internal ledger release from external provider settlement)
        $meta = $payment->metadata_json ?? [];
        $meta['refund_authorization'] = [
            'authorized_by_user_id' => $user->id,
            'authorized_by_name' => $user->name,
            'authorized_at' => now()->toIso8601String(),
            'reason' => $reason,
            'ledger_recorded' => true,
            'ledger_posting_group_id' => $postingGroup->id,
            'disbursement_status' => 'pending_manual_disbursement',
            'provider_settlement_confirmed' => false,
        ];
        $payment->metadata_json = $meta;
        $payment->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Unapplied customer funds refunded successfully.',
                'payment_status' => $payment->status->value,
                'allocation_status' => $payment->allocation_status->value,
                'ledger_recorded' => true,
                'provider_settlement_confirmed' => false,
            ]);
        }

        return back()->with('status', 'Unapplied customer funds refunded successfully.');
    }

    /**
     * Confirm external disbursement of an authorized refund (Stage 2 of Two-Stage Settlement).
     * Clears Customer Refunds Payable (Account 2050) and credits Cash & Clearing (Account 1010).
     */
    public function confirmRefundDisbursement(Request $request, string $uuid): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->hasRole('super_admin') || $user->hasRole('platform_admin')),
            403,
            'Unauthorized. Administrative financial clearance required to confirm refund disbursements.'
        );

        $validated = $request->validate([
            'disbursement_reference' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = Payment::query()
            ->where('uuid', $uuid)
            ->orWhere('id', is_numeric($uuid) ? (int) $uuid : 0)
            ->lockForUpdate()
            ->firstOrFail();

        $meta = $payment->metadata_json ?? [];
        if (! isset($meta['refund_authorization'])) {
            throw new DomainException("Payment [{$payment->reference_code}] does not have an authorized refund pending disbursement.");
        }

        if (! empty($meta['refund_settlement']['provider_settlement_confirmed'])) {
            throw new DomainException("Disbursement for payment [{$payment->reference_code}] has already been settled.");
        }

        $postingGroup = $this->postingService->confirmRefundDisbursement(
            $payment,
            $validated['disbursement_reference'],
            $user
        );

        // Record centralized audit log
        app(AuditService::class)->log(
            'reconciliation_refund_disbursed',
            $payment,
            [
                'provider_settlement_confirmed' => false,
                'disbursement_status' => 'pending_manual_disbursement',
            ],
            [
                'provider_settlement_confirmed' => true,
                'disbursement_status' => 'settled',
                'disbursement_reference' => $validated['disbursement_reference'],
                'disbursed_at' => now()->toIso8601String(),
            ],
            $validated['notes'] ?? 'External refund payout confirmed via provider/bank transfer.',
            $user->id
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Refund disbursement confirmed and posted to general ledger.',
                'payment_status' => $payment->status->value,
                'provider_settlement_confirmed' => true,
                'disbursement_reference' => $validated['disbursement_reference'],
                'ledger_posting_group_id' => $postingGroup->id,
            ]);
        }

        return back()->with('status', 'Refund disbursement confirmed successfully.');
    }
}
