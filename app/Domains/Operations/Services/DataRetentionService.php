<?php

declare(strict_types=1);

namespace App\Domains\Operations\Services;

use App\Domains\Operations\Models\DataRetentionPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DataRetentionService
{
    public function ensureDefaultPolicies(): void
    {
        foreach (DataRetentionPolicy::CATEGORIES as $category) {
            DataRetentionPolicy::query()->firstOrCreate(
                ['data_category' => $category],
                [
                    'uuid' => (string) Str::uuid(),
                    'retention_days' => match ($category) {
                        'audit_logs' => 365,
                        'financial_ledger' => 2555,
                        'expired_otps' => 7,
                        'raw_webhook_payloads' => 90,
                        'verification_logs' => 180,
                        default => 365,
                    },
                    'is_cold_storage_archived' => in_array($category, ['audit_logs', 'raw_webhook_payloads', 'verification_logs'], true),
                    'never_purge' => $category === 'financial_ledger',
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * Execute retention processing for one or all policies.
     *
     * @return array<string, array{
     *   category: string,
     *   retention_days: int,
     *   is_dry_run: bool,
     *   eligible_count: int,
     *   archived_count: int,
     *   purged_count: int,
     *   protected_count: int,
     *   status: string
     * }>
     */
    public function processPolicies(bool $dryRun = true, ?string $specificCategory = null): array
    {
        $this->ensureDefaultPolicies();

        $query = DataRetentionPolicy::query()->where('is_active', true);
        if ($specificCategory) {
            $query->where('data_category', $specificCategory);
        }

        $policies = $query->get();
        $results = [];

        foreach ($policies as $policy) {
            $results[$policy->data_category] = $this->applyPolicy($policy, $dryRun);
        }

        return $results;
    }

    /**
     * @return array{
     *   category: string,
     *   retention_days: int,
     *   is_dry_run: bool,
     *   eligible_count: int,
     *   archived_count: int,
     *   purged_count: int,
     *   protected_count: int,
     *   status: string
     * }
     */
    public function applyPolicy(DataRetentionPolicy $policy, bool $dryRun = true): array
    {
        $category = $policy->data_category;
        $cutoff = CarbonImmutable::now()->subDays($policy->retention_days);

        // Section 10.3: Never-purge and financial ledger safeguards
        if ($policy->isImmutable()) {
            return [
                'category' => $category,
                'retention_days' => $policy->retention_days,
                'is_dry_run' => $dryRun,
                'eligible_count' => 0,
                'archived_count' => 0,
                'purged_count' => 0,
                'protected_count' => $this->countEligibleRecords($category, $cutoff),
                'never_purge' => true,
                'status' => 'protected_immutable',
            ];
        }

        $eligibleCount = $this->countEligibleRecords($category, $cutoff);

        if ($dryRun) {
            return [
                'category' => $category,
                'retention_days' => $policy->retention_days,
                'is_dry_run' => true,
                'eligible_count' => $eligibleCount,
                'archived_count' => $policy->is_cold_storage_archived ? $eligibleCount : 0,
                'purged_count' => $eligibleCount,
                'protected_count' => 0,
                'status' => 'dry_run_simulation',
            ];
        }

        // Live execution
        $archivedCount = 0;
        $purgedCount = 0;

        if ($eligibleCount > 0) {
            if ($policy->is_cold_storage_archived) {
                $archivedCount = $this->archiveRecords($category, $cutoff);
            }

            $purgedCount = $this->purgeRecords($category, $cutoff);
        }

        $policy->update([
            'last_executed_at' => now(),
            'last_purged_count' => $purgedCount,
            'last_archived_count' => $archivedCount,
        ]);

        return [
            'category' => $category,
            'retention_days' => $policy->retention_days,
            'is_dry_run' => false,
            'eligible_count' => $eligibleCount,
            'archived_count' => $archivedCount,
            'purged_count' => $purgedCount,
            'protected_count' => 0,
            'status' => 'executed_successfully',
        ];
    }

    private function getTableNameForCategory(string $category): ?string
    {
        return match ($category) {
            'audit_logs' => 'audit_logs',
            'financial_ledger' => 'ledger_entries',
            'expired_otps' => 'system_settings',
            'raw_webhook_payloads' => 'webhook_events',
            'verification_logs' => 'government_verification_logs',
            default => null,
        };
    }

    private function countEligibleRecords(string $category, CarbonImmutable $cutoff): int
    {
        $table = $this->getTableNameForCategory($category);
        if ($table === null || ! Schema::hasTable($table)) {
            return 0;
        }

        if ($category === 'expired_otps') {
            return DB::table($table)->where('key', 'like', 'otp_%')->where('created_at', '<', $cutoff)->count();
        }

        return DB::table($table)->where('created_at', '<', $cutoff)->count();
    }

    private function archiveRecords(string $category, CarbonImmutable $cutoff): int
    {
        $table = $this->getTableNameForCategory($category);
        if ($table === null || ! Schema::hasTable($table)) {
            return 0;
        }

        $records = DB::table($table)->where('created_at', '<', $cutoff)->limit(5000)->get();

        if ($records->isEmpty()) {
            return 0;
        }

        $filename = "cold_storage/{$category}/archive_".date('Y_m_d_His').'_'.Str::random(6).'.json';
        $disk = config('filesystems.default', 'local');
        Storage::disk($disk)->put($filename, $records->toJson(JSON_PRETTY_PRINT));

        return $records->count();
    }

    private function purgeRecords(string $category, CarbonImmutable $cutoff): int
    {
        $table = $this->getTableNameForCategory($category);
        if ($table === null || ! Schema::hasTable($table)) {
            return 0;
        }

        if ($category === 'expired_otps') {
            return DB::table($table)->where('key', 'like', 'otp_%')->where('created_at', '<', $cutoff)->delete();
        }

        return DB::table($table)->where('created_at', '<', $cutoff)->delete();
    }
}
