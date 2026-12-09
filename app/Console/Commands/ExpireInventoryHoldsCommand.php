<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Inventory\Actions\ExpireInventoryHoldsAction;
use Illuminate\Console\Command;

final class ExpireInventoryHoldsCommand extends Command
{
    protected $signature = 'inventory:expire-holds';

    protected $description = 'Expire overdue temporary checkout holds and release elapsed lease occupancies across all transaction types.';

    public function handle(ExpireInventoryHoldsAction $action): int
    {
        $summary = $action->execute();

        $this->info(sprintf(
            'Inventory hold sweep finished: %d hold(s), %d booking(s), %d unit reservation(s), %d expired lease(s) released.',
            $summary['expired_holds'],
            $summary['expired_bookings'],
            $summary['expired_unit_reservations'],
            $summary['completed_leases'],
        ));

        return self::SUCCESS;
    }
}
