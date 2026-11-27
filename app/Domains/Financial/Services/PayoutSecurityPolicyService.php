<?php

declare(strict_types=1);

namespace App\Domains\Financial\Services;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Administration\Models\SystemSetting;
use App\Domains\Administration\Services\AuditService;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\User\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class PayoutSecurityPolicyService
{
    public const string SETTING_KEY = 'financial_security.payout_approval_policy';

    public const string SETTING_GROUP = 'financial_security';

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Retrieve the currently active payout approval policy enum.
     */
    public function getActivePolicy(): PayoutApprovalPolicy
    {
        return $this->getActivePolicyDetails()['policy'];
    }

    /**
     * Retrieve the complete active policy metadata (policy enum, version, updater, timestamp, reason).
     *
     * @return array{
     *     policy: PayoutApprovalPolicy,
     *     version: int,
     *     updated_by: ?int,
     *     updated_by_user: ?User,
     *     updated_at: ?CarbonImmutable,
     *     reason: ?string
     * }
     */
    public function getActivePolicyDetails(): array
    {
        $setting = Cache::remember('system_setting:'.self::SETTING_KEY, 3600, function () {
            return SystemSetting::query()->where('key', self::SETTING_KEY)->first();
        });

        if (! $setting) {
            // Default initial policy is always Two-Person Approval
            return [
                'policy' => PayoutApprovalPolicy::TwoPersonApproval,
                'version' => 1,
                'updated_by' => null,
                'updated_by_user' => null,
                'updated_at' => null,
                'reason' => 'Initial platform security default: Two-Person Approval (Maker-Checker).',
            ];
        }

        $raw = $setting->getTypedValue();
        $policyValue = is_array($raw) ? ($raw['policy'] ?? null) : (string) $raw;
        $policy = PayoutApprovalPolicy::tryFrom((string) $policyValue) ?? PayoutApprovalPolicy::TwoPersonApproval;
        $version = is_array($raw) ? (int) ($raw['version'] ?? 1) : 1;
        $reason = is_array($raw) ? ($raw['reason'] ?? null) : null;
        $updatedAt = $setting->updated_at ? CarbonImmutable::parse($setting->updated_at) : null;

        $updater = null;
        if ($setting->updated_by) {
            $updater = User::query()->find($setting->updated_by);
        }

        return [
            'policy' => $policy,
            'version' => $version,
            'updated_by' => $setting->updated_by,
            'updated_by_user' => $updater,
            'updated_at' => $updatedAt,
            'reason' => $reason,
        ];
    }

    /**
     * Atomically switch the active payout security policy with explicit reason and audit log.
     *
     * @return array{
     *     policy: PayoutApprovalPolicy,
     *     version: int,
     *     updated_by: int,
     *     updated_at: CarbonImmutable,
     *     reason: string
     * }
     */
    public function setPolicy(PayoutApprovalPolicy $newPolicy, User $admin, string $reason): array
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('A non-empty reason is required to change the payout approval security policy.');
        }

        $this->authorizePolicyManagement($admin);

        return DB::transaction(function () use ($newPolicy, $admin, $trimmedReason) {
            $setting = SystemSetting::query()
                ->where('key', self::SETTING_KEY)
                ->lockForUpdate()
                ->first();

            $oldPolicy = PayoutApprovalPolicy::TwoPersonApproval->value;
            $oldVersion = 1;

            if ($setting) {
                $raw = $setting->getTypedValue();
                if (is_array($raw)) {
                    $oldPolicy = (string) ($raw['policy'] ?? PayoutApprovalPolicy::TwoPersonApproval->value);
                    $oldVersion = (int) ($raw['version'] ?? 1);
                } else {
                    $oldPolicy = (string) $raw;
                }
            } else {
                $setting = new SystemSetting([
                    'group' => self::SETTING_GROUP,
                    'key' => self::SETTING_KEY,
                    'type' => 'json',
                    'is_public' => false,
                    'description' => 'Configurable payout approval policy: single_authorized_user or two_person_approval.',
                ]);
            }

            $newVersion = $oldVersion + 1;
            $payload = [
                'policy' => $newPolicy->value,
                'version' => $newVersion,
                'reason' => $trimmedReason,
                'updated_by' => $admin->id,
                'updated_at' => now()->toIso8601String(),
            ];

            $setting->setTypedValue($payload);
            $setting->updated_by = $admin->id;
            $setting->save();

            Cache::forget('system_setting:'.self::SETTING_KEY);

            // Log independent append-only audit event
            $this->auditService->log(
                action: 'payout_security_policy_updated',
                auditable: $setting,
                oldValues: [
                    'policy' => $oldPolicy,
                    'version' => $oldVersion,
                ],
                newValues: [
                    'policy' => $newPolicy->value,
                    'version' => $newVersion,
                ],
                reason: $trimmedReason,
                userId: $admin->id
            );

            return [
                'policy' => $newPolicy,
                'version' => $newVersion,
                'updated_by' => $admin->id,
                'updated_at' => CarbonImmutable::now(),
                'reason' => $trimmedReason,
            ];
        });
    }

    /**
     * Retrieve the immutable historical audit records of policy changes.
     *
     * @return Collection<int, AuditLog>
     */
    public function getPolicyHistory(): Collection
    {
        return AuditLog::query()
            ->where('action', 'payout_security_policy_updated')
            ->with('user')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();
    }

    private function authorizePolicyManagement(User $user): void
    {
        $canManage = $user->hasPermission('payouts.policy.manage') || $user->hasRole('super_admin');

        if (! $canManage) {
            $this->auditService->log(
                action: 'payout_security_policy_change_denied',
                auditable: 'financial_security',
                oldValues: null,
                newValues: ['attempted_by' => $user->id],
                reason: 'Unauthorized user attempted to change the payout approval policy.',
                userId: $user->id
            );

            throw new AuthorizationException('Unauthorized to manage payout approval security policies. Super Admin privilege required.');
        }
    }
}
