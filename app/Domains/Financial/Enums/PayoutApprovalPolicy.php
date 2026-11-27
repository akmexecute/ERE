<?php

declare(strict_types=1);

namespace App\Domains\Financial\Enums;

enum PayoutApprovalPolicy: string
{
    case SingleAuthorizedUser = 'single_authorized_user';
    case TwoPersonApproval = 'two_person_approval';

    public function label(): string
    {
        return match ($this) {
            self::SingleAuthorizedUser => 'Single-Authorized-User',
            self::TwoPersonApproval => 'Two-Person Approval (Maker-Checker)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SingleAuthorizedUser => 'An authorized Finance Officer or Super Admin can independently prepare, approve, hold, release, and process payouts, provided they hold the individual permissions required for each stage.',
            self::TwoPersonApproval => 'Strict separation of duties enforced: A user who prepares and submits a payout cannot approve or process that same payout. A different authorized manager must approve it, and an authorized non-initiator must process it.',
        };
    }
}
