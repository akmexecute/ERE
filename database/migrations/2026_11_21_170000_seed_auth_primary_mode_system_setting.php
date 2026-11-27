<?php

declare(strict_types=1);

use App\Domains\Administration\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (! SystemSetting::where('key', 'auth_primary_mode')->exists()) {
            SystemSetting::create([
                'group' => 'authentication',
                'key' => 'auth_primary_mode',
                'value_json' => ['value' => 'otp'],
                'type' => 'string',
                'is_public' => true,
                'description' => 'Primary platform authentication method (otp or password)',
            ]);
        }
    }

    public function down(): void
    {
        SystemSetting::where('key', 'auth_primary_mode')->delete();
    }
};
