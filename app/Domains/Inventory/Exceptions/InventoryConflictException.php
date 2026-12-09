<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Exceptions;

use DomainException;

/**
 * Thrown when an inventory asset or period is already held, reserved, sold,
 * or occupied by another non-compatible transaction.
 */
final class InventoryConflictException extends DomainException {}
