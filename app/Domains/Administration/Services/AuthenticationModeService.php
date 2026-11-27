<?php

declare(strict_types=1);

namespace App\Domains\Administration\Services;

use App\Domains\Administration\Models\SystemSetting;
use App\Domains\User\Models\User;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

final class AuthenticationModeService
{
    public const string SETTING_KEY = 'auth_primary_mode';

    public const string MODE_OTP = 'otp';

    public const string MODE_PASSWORD = 'password';

    public const array VALID_MODES = [self::MODE_OTP, self::MODE_PASSWORD];

    public function __construct(
        private readonly SettingService $settingService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Retrieve the active authentication mode (safe fallback to 'otp').
     */
    public static function getActiveMode(): string
    {
        return app(self::class)->resolveActiveMode();
    }

    public static function isPasswordMode(): bool
    {
        return app(self::class)->resolveIsPasswordMode();
    }

    public static function isOtpMode(): bool
    {
        return app(self::class)->resolveIsOtpMode();
    }

    /**
     * Update the active authentication mode with validation, audit logging, and cache invalidation.
     */
    public static function setActiveMode(string $mode, ?int $adminUserId = null): SystemSetting
    {
        return app(self::class)->resolveSetActiveMode($mode, $adminUserId);
    }

    public function resolveActiveMode(): string
    {
        $mode = (string) $this->settingService->get(self::SETTING_KEY, self::MODE_OTP, allowPrivate: true);

        return in_array($mode, self::VALID_MODES, true) ? $mode : self::MODE_OTP;
    }

    public function resolveIsPasswordMode(): bool
    {
        return $this->resolveActiveMode() === self::MODE_PASSWORD;
    }

    public function resolveIsOtpMode(): bool
    {
        return $this->resolveActiveMode() === self::MODE_OTP;
    }

    public function resolveSetActiveMode(string $mode, ?int $adminUserId = null): SystemSetting
    {
        if (! in_array($mode, self::VALID_MODES, true)) {
            throw new InvalidArgumentException("Invalid authentication mode [{$mode}]. Permitted values: ".implode(', ', self::VALID_MODES));
        }

        $previousMode = $this->resolveActiveMode();

        // Ensure setting is registered
        if (! $this->settingService->has(self::SETTING_KEY)) {
            $this->settingService->register(
                group: 'authentication',
                key: self::SETTING_KEY,
                defaultValue: self::MODE_OTP,
                type: 'string',
                isPublic: true,
                description: 'Primary platform authentication method (otp or password)',
                userId: $adminUserId
            );
        }

        $setting = $this->settingService->set(self::SETTING_KEY, $mode, $adminUserId);

        // Immediate cache flush
        Cache::forget('system_setting:'.self::SETTING_KEY);

        // Audit Logging
        $this->auditService->log(
            action: 'authentication_mode.updated',
            auditable: $setting,
            oldValues: ['mode' => $previousMode],
            newValues: ['mode' => $mode],
            reason: 'Administrator updated platform primary authentication mode',
            userId: $adminUserId
        );

        return $setting;
    }

    /**
     * Get detailed status metadata for admin dashboard display.
     *
     * @return array{mode: string, updated_at: ?string, updated_by_name: ?string}
     */
    public function getMetadata(): array
    {
        $setting = SystemSetting::where('key', self::SETTING_KEY)->first();
        $updatedByName = null;

        if ($setting?->updated_by) {
            $admin = User::find($setting->updated_by);
            $updatedByName = $admin?->name;
        }

        return [
            'mode' => $this->getActiveMode(),
            'updated_at' => $setting?->updated_at?->toIso8601String(),
            'updated_by_name' => $updatedByName,
        ];
    }
}
