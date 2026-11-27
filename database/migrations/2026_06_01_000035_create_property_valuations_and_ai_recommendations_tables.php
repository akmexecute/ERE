<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('property_valuations')) {
            Schema::create('property_valuations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('valuation_code', 32)->unique();
                $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
                $table->foreignId('requesting_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('valuation_basis', 64)->default('automated_avm_estimate');
                $table->unsignedBigInteger('certified_valuer_profile_id')->nullable();
                $table->unsignedInteger('comparables_count')->default(0);
                $table->decimal('neighborhood_median_sqm_etb', 14, 2)->default(0);
                $table->decimal('effective_area_sqm', 10, 2)->default(0);
                $table->decimal('adjusted_price_per_sqm_etb', 14, 2)->default(0);
                $table->decimal('estimated_low_etb', 16, 2)->default(0);
                $table->decimal('estimated_mid_etb', 16, 2)->default(0);
                $table->decimal('estimated_high_etb', 16, 2)->default(0);
                $table->unsignedTinyInteger('confidence_score')->default(50);
                $table->json('adjustment_factors')->nullable();
                $table->text('statutory_disclaimer_notice');
                $table->timestamps();

                $table->index(['property_id', 'created_at']);
                $table->index('requesting_user_id');
                $table->index('valuation_basis');
            });
        }

        if (! Schema::hasTable('user_recommendation_signals')) {
            Schema::create('user_recommendation_signals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
                $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
                $table->string('signal_type', 32);
                $table->decimal('signal_weight', 5, 2)->default(1.00);
                $table->string('city', 100)->nullable();
                $table->string('subcity', 100)->nullable();
                $table->string('property_type', 64)->nullable();
                $table->string('transaction_mode', 32)->nullable();
                $table->decimal('observed_price_etb', 16, 2)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['user_id', 'signal_type']);
                $table->index(['property_id', 'user_id']);
                $table->index('listing_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_recommendation_signals');
        Schema::dropIfExists('property_valuations');
    }
};
