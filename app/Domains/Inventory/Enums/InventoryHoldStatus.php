<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Enums;

enum InventoryHoldStatus: string
{
    case Held = 'held';
    case PaymentPending = 'payment_pending';
    case PaymentConfirmed = 'payment_confirmed';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Occupied = 'occupied';
    case Released = 'released';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Held => 'Held in Checkout',
            self::PaymentPending => 'Payment Pending',
            self::PaymentConfirmed => 'Payment Confirmed',
            self::Reserved => 'Reserved / Contracted',
            self::Sold => 'Sold',
            self::Occupied => 'Occupied / Active Term',
            self::Released => 'Released',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
        };
    }

    public function isBlocking(): bool
    {
        return in_array($this, [
            self::Held,
            self::PaymentPending,
            self::PaymentConfirmed,
            self::Reserved,
            self::Sold,
            self::Occupied,
        ], true);
    }

    public function isTemporary(): bool
    {
        return in_array($this, [
            self::Held,
            self::PaymentPending,
        ], true);
    }

    public function isCommitted(): bool
    {
        return in_array($this, [
            self::PaymentConfirmed,
            self::Reserved,
            self::Sold,
            self::Occupied,
        ], true);
    }

    public function isTerminalReleased(): bool
    {
        return in_array($this, [
            self::Released,
            self::Expired,
            self::Cancelled,
        ], true);
    }
}
