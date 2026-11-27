<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tourism Experiences
        Schema::create('tourism_experiences', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('experience_code', 32)->unique();
            $table->string('slug')->unique();
            $table->foreignId('host_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('city', 100);
            $table->string('subcity', 100)->nullable();
            $table->string('category', 64); // cultural_heritage, coffee_ceremony, historical_tour, culinary_tour, nature_trek, city_walk
            $table->string('title_en', 255);
            $table->string('title_am', 255);
            $table->string('title_om', 255);
            $table->text('description_en');
            $table->text('description_am');
            $table->text('description_om');
            $table->decimal('duration_hours', 4, 2)->default(3.00);
            $table->unsignedInteger('max_participants_per_slot')->default(10);
            $table->decimal('price_per_person_etb', 12, 2);
            $table->json('languages_offered')->nullable();
            $table->json('included_items')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('featured_image_path')->nullable();
            $table->json('gallery_images')->nullable();
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('review_count')->default(0);
            $table->string('status', 32)->default('draft'); // draft, pending_approval, published, paused, archived
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'city']);
            $table->index(['category', 'status']);
        });

        // 2. Experience Availability & Time Slots
        Schema::create('experience_slots', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('experience_id')->constrained('tourism_experiences')->cascadeOnDelete();
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('max_capacity');
            $table->unsignedInteger('reserved_capacity')->default(0);
            $table->string('slot_status', 32)->default('available'); // available, full, cancelled, closed
            $table->timestamps();

            $table->unique(['experience_id', 'slot_date', 'start_time'], 'exp_slot_unique');
            $table->index(['experience_id', 'slot_date', 'slot_status']);
        });

        // 3. Experience Bookings
        Schema::create('experience_bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('booking_code', 32)->unique();
            $table->string('idempotency_key', 128)->unique();
            $table->foreignId('experience_id')->constrained('tourism_experiences')->restrictOnDelete();
            $table->foreignId('slot_id')->nullable()->constrained('experience_slots')->nullOnDelete();
            $table->foreignId('linked_short_stay_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('guest_user_id')->constrained('users')->restrictOnDelete();
            $table->date('experience_date');
            $table->string('time_slot', 64);
            $table->unsignedInteger('participant_count');
            $table->decimal('unit_price_etb', 12, 2);
            $table->decimal('platform_fee_etb', 12, 2)->default(0.00);
            $table->decimal('tax_amount_etb', 12, 2)->default(0.00);
            $table->decimal('total_amount_etb', 12, 2);
            $table->string('currency', 10)->default('ETB');
            $table->string('payment_reference', 128)->nullable();
            $table->string('payment_status', 32)->default('unpaid'); // unpaid, paid, refunded, failed
            $table->string('status', 32)->default('pending_payment'); // pending_payment, confirmed, completed, cancelled, refunded
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['guest_user_id', 'status']);
            $table->index(['experience_id', 'experience_date']);
        });

        // 4. Professional Profiles
        Schema::create('professional_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('professional_code', 32)->unique();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('profession_type', 64); // licensed_valuer, real_estate_lawyer, land_surveyor, structural_engineer, property_inspector, architect, photographer
            $table->string('license_number', 128)->nullable();
            $table->string('licensing_authority', 255)->nullable();
            $table->date('license_issue_date')->nullable();
            $table->date('license_expiry_date')->nullable();
            $table->string('primary_city', 100);
            $table->text('bio_en')->nullable();
            $table->text('bio_am')->nullable();
            $table->text('bio_om')->nullable();
            $table->decimal('starting_fee_etb', 12, 2)->default(0.00);
            $table->unsignedInteger('estimated_turnaround_days')->default(3);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('completed_jobs_count')->default(0);
            $table->string('license_verification_status', 32)->default('unverified'); // unverified, pending, verified, rejected, expired
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->string('profile_status', 32)->default('active'); // active, inactive, suspended
            $table->timestamps();
            $table->softDeletes();

            $table->index(['profession_type', 'primary_city', 'license_verification_status'], 'prof_dir_idx');
        });

        // 5. Professional Service Bookings
        Schema::create('professional_service_bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('professional_profile_id')->constrained('professional_profiles')->restrictOnDelete();
            $table->foreignId('client_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('service_scope', 64); // statutory_valuation, legal_contract_review, boundary_survey, structural_inspection, pre_purchase_inspection, photography_360
            $table->date('requested_date');
            $table->timestamp('scheduled_site_visit_at')->nullable();
            $table->decimal('agreed_fee_etb', 12, 2);
            $table->text('client_instructions')->nullable();
            $table->foreignId('deliverable_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('status', 32)->default('requested'); // requested, accepted, scheduled, report_uploaded, completed, cancelled
            $table->timestamp('completed_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_user_id', 'status']);
            $table->index(['professional_profile_id', 'status']);
        });

        // 6. Property Inspection Reports
        Schema::create('property_inspection_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('report_code', 32)->unique();
            $table->foreignId('professional_service_booking_id')->nullable()->constrained('professional_service_bookings')->nullOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('inspector_user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('structural_score', 5, 2);
            $table->decimal('electrical_score', 5, 2);
            $table->decimal('plumbing_score', 5, 2);
            $table->decimal('roof_score', 5, 2);
            $table->decimal('overall_score', 5, 2);
            $table->string('verdict', 32); // pass, conditional_pass, fail_major_defects
            $table->boolean('verification_level_4_eligible')->default(false);
            $table->decimal('estimated_repair_cost_etb', 12, 2)->default(0.00);
            $table->json('checklist_findings_json');
            $table->text('professional_notes')->nullable();
            $table->foreignId('signed_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('signature_hash', 128)->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signer_license_snapshot', 128)->nullable();
            $table->string('status', 32)->default('draft'); // draft, finalized, signed, revoked
            $table->timestamp('inspection_timestamp');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['property_id', 'verdict']);
            $table->index(['inspector_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_inspection_reports');
        Schema::dropIfExists('professional_service_bookings');
        Schema::dropIfExists('professional_profiles');
        Schema::dropIfExists('experience_bookings');
        Schema::dropIfExists('experience_slots');
        Schema::dropIfExists('tourism_experiences');
    }
};
