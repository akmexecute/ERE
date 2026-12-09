<?php

declare(strict_types=1);

namespace App\Domains\Payment\Actions;

use App\Domains\Payment\Models\Payment;
use App\Domains\RentalFinancial\Actions\ConfirmRentalPaymentAction;
use App\Domains\RentalFinancial\Actions\RecordRentalPaymentAction;
use App\Domains\RentalFinancial\Models\RentalReceipt;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\User\Models\User;

final readonly class SettleRentSchedulePaymentAction
{
    public function __construct(
        private RecordRentalPaymentAction $recordRentalPaymentAction,
        private ConfirmRentalPaymentAction $confirmRentalPaymentAction,
    ) {}

    /**
     * Records a confirmed RentalPayment, reconciles RentSchedule balances,
     * and generates an official RentalReceipt idempotently from a settled checkout Payment.
     */
    public function execute(
        RentSchedule $schedule,
        Payment $payment,
        string $confirmedByLabel,
        ?User $officer = null
    ): RentalReceipt {
        $lease = $schedule->lease;
        $payer = $lease?->tenant ?? $payment->customer;

        $rentalPayment = $this->recordRentalPaymentAction->execute($payer, [
            'lease_id' => $schedule->lease_id,
            'rent_schedule_id' => $schedule->id,
            'amount_etb' => (float) $payment->total_amount_etb,
            'payment_method' => $payment->payment_method->value,
            'provider_reference' => $payment->provider_transaction_reference ?? $payment->reference_code,
            'idempotency_key' => 'payment_'.$payment->uuid,
            'notes' => 'Settled via Unified Checkout #'.$payment->reference_code,
        ]);

        return $this->confirmRentalPaymentAction->confirmVerifiedOnlinePayment(
            $rentalPayment,
            $confirmedByLabel,
            $officer
        );
    }
}
