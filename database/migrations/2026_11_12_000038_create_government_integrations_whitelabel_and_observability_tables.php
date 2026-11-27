<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Government Connector Configs (Default-Disabled & Authorization-First)
        Schema::create('government_connector_configs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('connector_identifier', 64)->unique(); // fayda_national_id, municipal_land_cadastre, mor_tin_registry, motri_business_license, municipal_building_permit
            $table->string('agency_name_en', 255);
            $table->string('agency_name_am', 255);
            $table->string('authorization_status', 32)->default('unauthorized'); // unauthorized, pending_mou, authorized, revoked
            $table->string('authorization_reference', 128)->nullable();
            $table->string('authorized_by', 128)->nullable();
            $table->timestamp('authorized_at')->nullable();
            $table->boolean('is_enabled')->default(false); // DEFAULT DISABLED
            $table->string('api_endpoint_url', 512)->nullable();
            $table->unsignedInteger('timeout_seconds')->default(10);
            $table->text('credentials_encrypted')->nullable();
            $table->string('fallback_mode', 32)->default('manual_officer_queue'); // manual_officer_queue, fail_closed
            $table->timestamp('last_connected_at')->nullable();
            $table->text('last_error_message')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['authorization_status', 'is_enabled']);
        });

        // 2. Government Verification Logs (Sanitized & Auditable)
        Schema::create('government_verification_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('connector_identifier', 64);
            $table->foreignId('requesting_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verifiable_type', 128)->nullable();
            $table->unsignedBigInteger('verifiable_id')->nullable();
            $table->string('external_reference_masked', 128)->nullable();
            $table->string('resolution_status', 64); // verified_api, mismatch, api_unavailable_queued_manual, manual_fallback_created, auth_error, timeout, test_simulation
            $table->unsignedInteger('http_status')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->json('sanitized_response_json')->nullable();
            $table->boolean('is_simulation')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['connector_identifier', 'resolution_status']);
            $table->index(['verifiable_type', 'verifiable_id']);
        });

        // 3. White-Label Tenants
        Schema::create('white_label_tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('tenant_slug', 64)->unique();
            $table->string('custom_domain', 255)->nullable()->unique();
            $table->timestamp('custom_domain_verified_at')->nullable();
            $table->string('custom_domain_verification_token', 64)->nullable();
            $table->string('brand_name_en', 255);
            $table->string('brand_name_am', 255);
            $table->string('primary_brand_color', 16)->default('#1e3a8a');
            $table->string('accent_brand_color', 16)->default('#d97706');
            $table->string('logo_path')->nullable();
            $table->json('enabled_modules')->nullable(); // ['BUY', 'RENT', 'LEASE', 'STAY', 'NEW_PROJECTS']
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_slug', 'is_active']);
            $table->index(['custom_domain', 'is_active']);
        });

        // 4. Data Retention Policies
        Schema::create('data_retention_policies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('data_category', 64)->unique(); // audit_logs, financial_ledger, expired_otps, raw_webhook_payloads, verification_logs
            $table->unsignedInteger('retention_days');
            $table->boolean('is_cold_storage_archived')->default(false);
            $table->boolean('never_purge')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_executed_at')->nullable();
            $table->unsignedInteger('last_purged_count')->default(0);
            $table->unsignedInteger('last_archived_count')->default(0);
            $table->timestamps();
        });

        // 5. System Operational Metrics (Observability Snapshots)
        Schema::create('system_operational_metrics', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('metric_category', 64); // database, redis, horizon, storage, external_gateway, system
            $table->string('metric_name', 128);
            $table->string('status', 32); // healthy, degraded, unhealthy, critical
            $table->decimal('metric_value', 12, 4)->nullable();
            $table->json('context_json')->nullable();
            $table->timestamp('recorded_at')->useCurrent();

            $table->index(['metric_category', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_operational_metrics');
        Schema::dropIfExists('data_retention_policies');
        Schema::dropIfExists('white_label_tenants');
        Schema::dropIfExists('government_verification_logs');
        Schema::dropIfExists('government_connector_configs');
    }
};
