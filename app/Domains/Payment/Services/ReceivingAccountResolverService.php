<?php

declare(strict_types=1);

namespace App\Domains\Payment\Services;

use App\Domains\Payment\Models\ReceivingPaymentAccount;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

final class ReceivingAccountResolverService
{
    /**
     * Resolve active receiving/escrow accounts for checkout & slip upload UI.
     *
     * @return Collection<int, ReceivingPaymentAccount>
     */
    public function getActiveCheckoutAccounts(string $method = 'bank_transfer'): Collection
    {
        if (! Schema::hasTable('receiving_payment_accounts')) {
            return new Collection;
        }

        return ReceivingPaymentAccount::query()
            ->active()
            ->forMethod($method)
            ->ordered()
            ->get();
    }

    /**
     * Format active receiving accounts cleanly for BankTransferAdapter API handoff payloads.
     *
     * @return array<int, array{
     *     uuid: string,
     *     bank_name: string,
     *     account_name: string,
     *     account_number: string,
     *     branch: ?string,
     *     swift: ?string,
     *     is_primary: bool,
     *     instructions: ?string
     * }>
     */
    public function formatForBankTransferAdapter(): array
    {
        return $this->getActiveCheckoutAccounts('bank_transfer')
            ->map(static fn (ReceivingPaymentAccount $account): array => [
                'uuid' => (string) $account->uuid,
                'bank_name' => $account->bank_name,
                'account_name' => $account->account_name,
                'account_number' => $account->account_number,
                'branch' => $account->branch_name,
                'swift' => $account->swift_code,
                'is_primary' => (bool) $account->is_primary,
                'instructions' => $account->instructions,
            ])
            ->values()
            ->all();
    }
}
