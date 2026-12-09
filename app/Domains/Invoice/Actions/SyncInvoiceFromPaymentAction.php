<?php

declare(strict_types=1);

namespace App\Domains\Invoice\Actions;

use App\Domains\Booking\Models\Booking;
use App\Domains\Company\Models\Company;
use App\Domains\Developer\Models\ContractInstallment;
use App\Domains\Developer\Models\DeveloperSalesContract;
use App\Domains\Developer\Models\UnitReservation;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Invoice\Models\InvoiceLineItem;
use App\Domains\Invoice\Models\TaxRule;
use App\Domains\Lease\Models\Lease;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\Subscription\Models\UserSubscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final readonly class SyncInvoiceFromPaymentAction
{
    public function __construct(
        private GenerateInvoiceNumberAction $numberGenerator,
    ) {}

    /**
     * Create or synchronize a real persisted ETB Tax Invoice linked to a Payment transaction.
     */
    public function execute(Payment $payment): ?Invoice
    {
        if ($payment->payable_type === Invoice::class) {
            return null;
        }

        if (! Schema::hasTable('invoices') || ! Schema::hasTable('companies')) {
            return null;
        }

        $payment->loadMissing(['customer', 'property.company', 'payable']);

        $existing = Invoice::query()
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->first();

        if ($existing) {
            if (
                $payment->status === PaymentStatus::Successful
                && ! in_array($existing->payment_status, ['paid', 'voided'], true)
            ) {
                $existing->paid_amount_etb = $existing->total_amount_etb;
                $existing->outstanding_balance_etb = '0.00';
                $existing->payment_status = 'paid';
                $existing->save();
            }

            return $existing;
        }

        $company = $this->resolveIssuingCompany($payment);
        if (! $company || ! $payment->customer) {
            return null;
        }

        $principal = round((float) $payment->principal_amount_etb, 2);
        $fee = round((float) $payment->fee_amount_etb, 2);
        $tax = round((float) $payment->tax_amount_etb, 2);
        $total = round((float) $payment->total_amount_etb, 2);
        $subtotal = round($total - $tax, 2);

        if ($subtotal < 0.00) {
            $subtotal = $principal;
        }

        $serviceType = $this->resolveServiceType($payment);
        $payableLabel = $this->buildLineDescription($payment);
        $isPaid = $payment->status === PaymentStatus::Successful;

        $issueDate = ($payment->confirmed_at ?? $payment->created_at ?? now())->toDateString();
        $dueDate = ($payment->confirmed_at ?? $payment->created_at ?? now())->copy()->addDays(14)->toDateString();

        $taxSnapshot = $this->buildTaxSnapshot($subtotal, $tax);
        $primaryTaxCode = $taxSnapshot[0]['tax_code'] ?? null;
        $primaryTaxName = $taxSnapshot[0]['name_en'] ?? null;
        $primaryTaxRate = $taxSnapshot[0]['rate_pct'] ?? 0.00;

        return DB::transaction(function () use (
            $payment,
            $company,
            $serviceType,
            $payableLabel,
            $principal,
            $fee,
            $tax,
            $subtotal,
            $total,
            $isPaid,
            $issueDate,
            $dueDate,
            $taxSnapshot,
            $primaryTaxCode,
            $primaryTaxName,
            $primaryTaxRate
        ): Invoice {
            // Double check under lock inside transaction to preserve idempotency
            $existingLocked = Invoice::query()
                ->where('reference_type', Payment::class)
                ->where('reference_id', $payment->id)
                ->lockForUpdate()
                ->first();

            if ($existingLocked) {
                return $existingLocked;
            }

            $invoiceNumber = $this->numberGenerator->execute();

            $invoice = Invoice::query()->create([
                'uuid' => (string) Str::uuid(),
                'invoice_number' => $invoiceNumber,
                'company_id' => $company->id,
                'branch_id' => $payment->property?->branch_id,
                'customer_user_id' => $payment->customer_user_id,
                'customer_name_snapshot' => $payment->customer->name,
                'customer_tin_snapshot' => $payment->customer->tin_number ?? null,
                'service_type' => $serviceType,
                'reference_type' => Payment::class,
                'reference_id' => $payment->id,
                'currency' => $payment->currency ?: 'ETB',
                'subtotal_amount_etb' => $subtotal,
                'tax_amount_etb' => $tax,
                'total_amount_etb' => $total,
                'paid_amount_etb' => $isPaid ? $total : 0.00,
                'outstanding_balance_etb' => $isPaid ? 0.00 : $total,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'payment_status' => $isPaid ? 'paid' : 'unpaid',
                'tax_snapshots_json' => $taxSnapshot,
                'notes' => sprintf(
                    'Payment Ref: %s (%s) | Synchronized from platform transaction ledger.',
                    $payment->reference_code,
                    $payment->payment_method->label()
                ),
            ]);

            if ($fee > 0.00 && abs($subtotal - ($principal + $fee)) < 0.05) {
                $line1Subtotal = $principal;
                $line2Subtotal = round($subtotal - $principal, 2);

                InvoiceLineItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'description' => $payableLabel,
                    'quantity' => 1.00,
                    'unit_price_etb' => $line1Subtotal,
                    'line_subtotal_etb' => $line1Subtotal,
                    'tax_code' => $tax > 0 ? $primaryTaxCode : null,
                    'tax_name_snapshot' => $tax > 0 ? $primaryTaxName : null,
                    'tax_rate_pct' => $tax > 0 ? $primaryTaxRate : 0.00,
                    'tax_amount_etb' => $tax,
                    'line_total_etb' => round($line1Subtotal + $tax, 2),
                    'created_at' => now(),
                ]);

                InvoiceLineItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'description' => 'Platform & Property Facilitation Service Fees',
                    'quantity' => 1.00,
                    'unit_price_etb' => $line2Subtotal,
                    'line_subtotal_etb' => $line2Subtotal,
                    'tax_code' => null,
                    'tax_name_snapshot' => null,
                    'tax_rate_pct' => 0.00,
                    'tax_amount_etb' => 0.00,
                    'line_total_etb' => $line2Subtotal,
                    'created_at' => now(),
                ]);
            } else {
                InvoiceLineItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'description' => $payableLabel,
                    'quantity' => 1.00,
                    'unit_price_etb' => $subtotal,
                    'line_subtotal_etb' => $subtotal,
                    'tax_code' => $tax > 0 ? $primaryTaxCode : null,
                    'tax_name_snapshot' => $tax > 0 ? $primaryTaxName : null,
                    'tax_rate_pct' => $tax > 0 ? $primaryTaxRate : 0.00,
                    'tax_amount_etb' => $tax,
                    'line_total_etb' => $total,
                    'created_at' => now(),
                ]);
            }

            return $invoice->fresh(['company', 'customer', 'lineItems', 'reference']);
        });
    }

    /**
     * Backfill persisted invoices for all settled platform payments lacking one.
     */
    public function syncAllSettled(): int
    {
        if (! Schema::hasTable('payments') || ! Schema::hasTable('invoices')) {
            return 0;
        }

        $settledPayments = Payment::query()
            ->where('status', PaymentStatus::Successful->value)
            ->where('payable_type', '!=', Invoice::class)
            ->orderBy('id')
            ->get();

        $createdCount = 0;
        foreach ($settledPayments as $payment) {
            $alreadyExists = Invoice::query()
                ->where('reference_type', Payment::class)
                ->where('reference_id', $payment->id)
                ->exists();

            $invoice = $this->execute($payment);
            if ($invoice !== null && ! $alreadyExists) {
                $createdCount++;
            }
        }

        return $createdCount;
    }

    private function resolveIssuingCompany(Payment $payment): ?Company
    {
        if ($payment->property?->company) {
            return $payment->property->company;
        }

        $ownerUserId = $payment->property?->owner_id;
        if (! $ownerUserId && $payment->payable instanceof PropertyOffer) {
            $ownerUserId = $payment->payable->seller_user_id;
        } elseif (! $ownerUserId && $payment->payable instanceof Booking) {
            $ownerUserId = $payment->payable->host?->user_id;
        } elseif (! $ownerUserId && $payment->payable instanceof Lease) {
            $ownerUserId = $payment->payable->landlord_id;
        }

        if ($ownerUserId) {
            $ownedCompany = Company::query()
                ->where('owner_user_id', $ownerUserId)
                ->orderBy('id')
                ->first();

            if ($ownedCompany) {
                return $ownedCompany;
            }
        }

        return Company::query()
            ->where('status', 'verified')
            ->orderBy('id')
            ->first()
            ?? Company::query()->orderBy('id')->first();
    }

    private function resolveServiceType(Payment $payment): string
    {
        return match ($payment->payable_type) {
            Booking::class => 'short_stay',
            RentSchedule::class, Lease::class => 'rent',
            PropertyOffer::class, DeveloperSalesContract::class, ContractInstallment::class, UnitReservation::class => 'lease',
            UserSubscription::class => 'other',
            default => 'other',
        };
    }

    private function buildLineDescription(Payment $payment): string
    {
        $payable = $payment->payable;
        $propertyTitle = $payment->property?->title_en
            ?? $payment->property?->property_code
            ?? null;

        $subject = match (true) {
            $payable instanceof Booking => "Short-Stay Booking {$payable->booking_code}",
            $payable instanceof PropertyOffer => "Property Purchase Payment (Offer #{$payable->id})",
            $payable instanceof DeveloperSalesContract => "Developer Sales Contract {$payable->contract_code}",
            $payable instanceof ContractInstallment => "Sales Contract Installment #{$payable->id}",
            $payable instanceof UnitReservation => "Unit Reservation Deposit #{$payable->id}",
            $payable instanceof RentSchedule => "Rent Installment ({$payable->period_label})",
            $payable instanceof Lease => "Property Lease Settlement ({$payable->lease_code})",
            $payable instanceof UserSubscription => 'Platform Subscription Plan Charge',
            default => ucfirst(str_replace('_', ' ', $payment->payment_type->value))." ({$payment->reference_code})",
        };

        return $propertyTitle ? "{$subject} — {$propertyTitle}" : $subject;
    }

    /**
     * @return array<int, array{tax_code: string, name_en: string, rate_pct: float, tax_amount_etb: float, is_compound: bool, is_withholding: bool, tax_rule_id: int|null}>
     */
    private function buildTaxSnapshot(float $subtotal, float $tax): array
    {
        if ($tax <= 0.00 || $subtotal <= 0.00) {
            return [];
        }

        $effectiveRate = round(($tax / $subtotal) * 100.0, 2);
        $matchedRule = Schema::hasTable('tax_rules')
            ? TaxRule::query()->where('is_active', true)->where('tax_code', 'VAT')->first()
            : null;

        return [[
            'tax_code' => $matchedRule?->tax_code ?? 'VAT',
            'name_en' => $matchedRule?->name_en ?? 'Statutory Transaction Tax',
            'rate_pct' => $effectiveRate,
            'tax_amount_etb' => $tax,
            'is_compound' => false,
            'is_withholding' => false,
            'tax_rule_id' => $matchedRule?->id,
        ]];
    }
}
