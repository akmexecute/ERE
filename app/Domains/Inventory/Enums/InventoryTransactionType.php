<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Enums;

enum InventoryTransactionType: string
{
    case PropertyBuying = 'property_buying';
    case LandAcquisition = 'land_acquisition';
    case ShortStay = 'short_stay';
    case PropertyLeasing = 'property_leasing';
    case PropertyRenting = 'property_renting';
    case ProjectUnitPurchase = 'project_unit_purchase';

    public function label(): string
    {
        return match ($this) {
            self::PropertyBuying => 'Property Buying',
            self::LandAcquisition => 'Land Acquisition',
            self::ShortStay => 'Short-Stay Booking',
            self::PropertyLeasing => 'Property Leasing',
            self::PropertyRenting => 'Property Renting',
            self::ProjectUnitPurchase => 'Developer Project Unit',
        };
    }

    public function isPeriodBased(): bool
    {
        return in_array($this, [
            self::ShortStay,
            self::PropertyLeasing,
            self::PropertyRenting,
        ], true);
    }

    public function isExclusiveAsset(): bool
    {
        return in_array($this, [
            self::PropertyBuying,
            self::LandAcquisition,
            self::ProjectUnitPurchase,
        ], true);
    }
}
