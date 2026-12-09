<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_gateway_configurations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('provider', 40)->unique();
            $table->string('display_name', 120);
            $table->boolean('is_enabled')->default(false);
            $table->string('mode', 20)->default('sandbox');
            $table->text('credentials_encrypted')->nullable();
            $table->string('endpoint_url', 500)->nullable();
            $table->integer('timeout_seconds')->default(15);
            $table->timestamp('credentials_updated_at')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 40)->default('untested');
            $table->string('last_test_message', 500)->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();

        DB::table('payment_gateway_configurations')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'provider' => 'telebirr',
                'display_name' => 'Telebirr SuperApp (Ethio Telecom)',
                'is_enabled' => false,
                'mode' => 'sandbox',
                'credentials_encrypted' => null,
                'endpoint_url' => 'https://app.ethiomobilemoney.et:2121/ammapi/payment/service-openup/toTradeWebPay',
                'timeout_seconds' => 15,
                'credentials_updated_at' => null,
                'last_tested_at' => null,
                'last_test_status' => 'untested',
                'last_test_message' => null,
                'updated_by_user_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'provider' => 'chapa',
                'display_name' => 'Chapa Payment Gateway (Cards, Telebirr & Banks)',
                'is_enabled' => false,
                'mode' => 'sandbox',
                'credentials_encrypted' => null,
                'endpoint_url' => 'https://api.chapa.co/v1',
                'timeout_seconds' => 15,
                'credentials_updated_at' => null,
                'last_tested_at' => null,
                'last_test_status' => 'untested',
                'last_test_message' => null,
                'updated_by_user_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'provider' => 'cbe_birr',
                'display_name' => 'CBE Birr Direct (Commercial Bank of Ethiopia)',
                'is_enabled' => false,
                'mode' => 'sandbox',
                'credentials_encrypted' => null,
                'endpoint_url' => null,
                'timeout_seconds' => 15,
                'credentials_updated_at' => null,
                'last_tested_at' => null,
                'last_test_status' => 'untested',
                'last_test_message' => null,
                'updated_by_user_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_configurations');
    }
};
