<?php

declare(strict_types=1);

use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Enums\InventoryTransactionType;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Enums\PurchaseAllocationStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Enums\PropertyStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('property_offers') || ! Schema::hasTable('properties') || ! Schema::hasTable('inventory_holds')) {
            return;
        }

        $acceptedBuyOffers = PropertyOffer::query()
            ->with(['property.category', 'listing'])
            ->where('status', 'accepted')
            ->whereHas('listing', function ($query): void {
                $query->whereIn('transaction_mode', ['BUY', 'SALE', 'FOR_SALE', 'INVESTMENT']);
            })
            ->get();

        foreach ($acceptedBuyOffers as $offer) {
            $property = $offer->property;
            if (! $property || ! $offer->isFullyPaid()) {
                continue;
            }

            if ($property->status !== PropertyStatus::Sold) {
                $previousStatus = $property->status instanceof PropertyStatus
                    ? $property->status->value
                    : (string) $property->status;

                DB::table('properties')
                    ->where('id', $property->id)
                    ->update([
                        'status' => PropertyStatus::Sold->value,
                        'updated_at' => now(),
                    ]);

                if (Schema::hasTable('property_status_histories')) {
                    DB::table('property_status_histories')->insert([
                        'property_id' => $property->id,
                        'from_status' => $previousStatus,
                        'to_status' => PropertyStatus::Sold->value,
                        'changed_by' => $offer->buyer_user_id,
                        'reason' => "Backfilled sold state from fully paid Offer #{$offer->offer_code}",
                        'created_at' => now(),
                    ]);
                }
            }

            $hasExclusiveHold = InventoryHold::query()
                ->where('inventory_type', 'property')
                ->where('inventory_id', $property->id)
                ->where('is_exclusive_asset_lock', true)
                ->where('is_blocking', true)
                ->exists();

            if ($hasExclusiveHold) {
                continue;
            }

            $latestPayment = Payment::query()
                ->where('payable_type', PropertyOffer::class)
                ->where('payable_id', $offer->id)
                ->where('status', PaymentStatus::Successful->value)
                ->where(function ($q): void {
                    $q->whereNull('allocation_status')
                        ->orWhere('allocation_status', PurchaseAllocationStatus::Allocated->value);
                })
                ->latest('id')
                ->first();

            $categoryCode = strtoupper((string) ($property->category?->code ?? ''));
            $txType = $categoryCode === 'LND'
                ? InventoryTransactionType::LandAcquisition
                : InventoryTransactionType::PropertyBuying;

            InventoryHold::query()->create([
                'uuid' => (string) Str::uuid(),
                'hold_code' => 'INV-'.date('Y').'-'.str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT),
                'idempotency_key' => 'backfill-sold-offer-'.$offer->id,
                'inventory_type' => 'property',
                'inventory_id' => $property->id,
                'property_id' => $property->id,
                'listing_id' => $offer->listing_id,
                'transaction_type' => $txType,
                'customer_user_id' => $offer->buyer_user_id,
                'subject_type' => PropertyOffer::class,
                'subject_id' => $offer->id,
                'payment_id' => $latestPayment?->id,
                'payment_reference' => $latestPayment?->reference_code,
                'hold_status' => InventoryHoldStatus::Sold,
                'is_exclusive_asset_lock' => true,
                'is_blocking' => true,
                'hold_expires_at' => null,
                'converted_at' => $latestPayment?->confirmed_at ?? now(),
                'metadata_json' => [
                    'backfilled_from_offer_code' => $offer->offer_code,
                ],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data sync migration is intentionally non-destructive on rollback.
    }
};
