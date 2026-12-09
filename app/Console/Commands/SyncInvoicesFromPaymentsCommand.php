<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Invoice\Actions\SyncInvoiceFromPaymentAction;
use App\Domains\Invoice\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class SyncInvoicesFromPaymentsCommand extends Command
{
    protected $signature = 'invoices:sync-from-payments {--prune-demo : Remove obsolete QA demo invoices without real linked platform transactions}';

    protected $description = 'Backfill real ETB tax invoices from settled platform payments and optionally remove unlinked QA demo invoices.';

    public function handle(SyncInvoiceFromPaymentAction $syncAction): int
    {
        if ($this->option('prune-demo')) {
            $demoIds = Invoice::query()
                ->whereNull('reference_type')
                ->where(function ($q): void {
                    $q->where('notes', 'like', '%Duplicate draft issued by mistake during commercial tenant onboarding%')
                        ->orWhereHas('lineItems', function ($liq): void {
                            $liq->where('description', 'candy')
                                ->orWhere('description', 'like', '%November 2026 Commercial Office Lease%')
                                ->orWhere('description', 'Residential Property Lease (Period Installment)');
                        });
                })
                ->pluck('id')
                ->all();

            if ($demoIds !== []) {
                DB::table('invoice_line_items')->whereIn('invoice_id', $demoIds)->delete();
                DB::table('invoices')->whereIn('id', $demoIds)->delete();
                $this->info('Pruned '.count($demoIds).' obsolete QA demo invoices.');
            }
        }

        $created = $syncAction->syncAllSettled();
        $this->info("Synchronized {$created} new invoice(s) from settled platform payments.");

        return self::SUCCESS;
    }
}
