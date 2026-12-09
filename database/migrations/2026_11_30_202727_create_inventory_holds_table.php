<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist;');
        }

        Schema::create('inventory_holds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('hold_code', 36)->unique();
            $table->string('idempotency_key', 100)->unique();

            // Target inventory identity: property | project_unit | accommodation_unit
            $table->string('inventory_type', 32);
            $table->unsignedBigInteger('inventory_id');

            // Explicit foreign key links for quick cross-scope visibility & auditing
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->foreignId('project_unit_id')->nullable()->constrained('project_units')->nullOnDelete();
            $table->foreignId('accommodation_unit_id')->nullable()->constrained('accommodation_units')->nullOnDelete();

            // property_buying | land_acquisition | short_stay | property_leasing | property_renting | project_unit_purchase
            $table->string('transaction_type', 32)->index();
            $table->foreignId('customer_user_id')->constrained('users')->restrictOnDelete();

            // Polymorphic business transaction subject (PropertyOffer, Booking, RentalApplication, Lease, RentSchedule, UnitReservation, DeveloperSalesContract)
            $table->string('subject_type', 120);
            $table->unsignedBigInteger('subject_id');

            // Payment linkage
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('payment_reference', 64)->nullable()->index();

            // Period boundaries for date-range transactions [start_date, end_date)
            $table->date('start_date')->nullable()->index();
            $table->date('end_date')->nullable()->index();

            // Authoritative lifecycle state
            $table->string('hold_status', 32)->default('held')->index();
            $table->boolean('is_exclusive_asset_lock')->default(false);
            $table->boolean('is_blocking')->default(true)->index();

            $table->timestampTz('hold_expires_at')->nullable()->index();
            $table->timestampTz('converted_at')->nullable();
            $table->timestampTz('released_at')->nullable();
            $table->string('release_reason', 400)->nullable();
            $table->foreignId('released_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata_json')->nullable();
            $table->timestampsTz();

            $table->index(['inventory_type', 'inventory_id', 'is_blocking'], 'idx_inv_holds_target_blocking');
            $table->index(['property_id', 'is_blocking'], 'idx_inv_holds_property_blocking');
            $table->index(['is_blocking', 'hold_expires_at'], 'idx_inv_holds_expiry_sweep');
            $table->index(['subject_type', 'subject_id'], 'idx_inv_holds_subject');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            // 1. At most ONE active exclusive hold/sale per (inventory_type, inventory_id)
            DB::statement(<<<'SQL'
                CREATE UNIQUE INDEX uq_inventory_holds_exclusive_asset
                ON inventory_holds (inventory_type, inventory_id)
                WHERE (is_exclusive_asset_lock = TRUE AND is_blocking = TRUE);
            SQL);

            // 2. Half-open generated daterange + GiST exclusion preventing overlapping active holds/bookings/leases/rents
            DB::statement(<<<'SQL'
                ALTER TABLE inventory_holds
                ADD COLUMN hold_daterange daterange
                GENERATED ALWAYS AS (
                    CASE
                        WHEN start_date IS NOT NULL AND end_date IS NOT NULL AND start_date < end_date
                        THEN daterange(start_date, end_date, '[)')
                        ELSE NULL
                    END
                ) STORED;
            SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE inventory_holds
                ADD CONSTRAINT ex_inventory_holds_no_period_overlap
                EXCLUDE USING GIST (
                    inventory_type WITH =,
                    inventory_id WITH =,
                    hold_daterange WITH &&
                )
                WHERE (is_blocking = TRUE AND hold_daterange IS NOT NULL);
            SQL);

            // 3. Cross-scope integrity trigger:
            //    - Blocks period/unit-stay holds on properties that are exclusively held/reserved/sold
            //    - Blocks accommodation_unit period overlap against whole-property lease/rental periods on the same property_id (and vice versa)
            //    - Never blocks sibling project units or sibling accommodation units against each other
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION check_inventory_hold_cross_conflict()
                RETURNS TRIGGER AS $$
                BEGIN
                    IF NEW.is_blocking = TRUE AND NEW.property_id IS NOT NULL AND NEW.inventory_type <> 'project_unit' THEN
                        -- Any exclusive whole-property lock blocks period holds/accommodations on that property
                        IF NEW.is_exclusive_asset_lock = FALSE THEN
                            IF EXISTS (
                                SELECT 1 FROM inventory_holds
                                WHERE property_id = NEW.property_id
                                  AND inventory_type = 'property'
                                  AND is_exclusive_asset_lock = TRUE
                                  AND is_blocking = TRUE
                                  AND id != COALESCE(NEW.id, 0)
                            ) THEN
                                RAISE EXCEPTION 'Property is currently sold or held in checkout (property_id: %)', NEW.property_id
                                    USING ERRCODE = '23P01';
                            END IF;

                            -- Whole-property period (Lease/Rent) overlaps any accommodation_unit period on the same property_id (and vice versa)
                            IF NEW.start_date IS NOT NULL AND NEW.end_date IS NOT NULL AND NEW.start_date < NEW.end_date THEN
                                IF EXISTS (
                                    SELECT 1 FROM inventory_holds
                                    WHERE property_id = NEW.property_id
                                      AND inventory_type IN ('property', 'accommodation_unit')
                                      AND is_blocking = TRUE
                                      AND hold_daterange IS NOT NULL
                                      AND hold_daterange && daterange(NEW.start_date, NEW.end_date, '[)')
                                      AND (
                                          inventory_type = 'property'
                                          OR NEW.inventory_type = 'property'
                                      )
                                      AND id != COALESCE(NEW.id, 0)
                                ) THEN
                                    RAISE EXCEPTION 'Overlapping whole-property lease/stay hold exists (property_id: %)', NEW.property_id
                                        USING ERRCODE = '23P01';
                                END IF;
                            END IF;
                        ELSIF NEW.inventory_type = 'property' THEN
                            -- Whole-property exclusive checkout lock cannot be acquired while another blocking hold exists on the property
                            IF EXISTS (
                                SELECT 1 FROM inventory_holds
                                WHERE property_id = NEW.property_id
                                  AND inventory_type IN ('property', 'accommodation_unit')
                                  AND is_blocking = TRUE
                                  AND (
                                      is_exclusive_asset_lock = TRUE
                                      OR hold_status IN ('held', 'payment_pending', 'occupied', 'reserved', 'sold')
                                  )
                                  AND id != COALESCE(NEW.id, 0)
                            ) THEN
                                RAISE EXCEPTION 'Property already has an active checkout hold, occupancy, or sale (property_id: %)', NEW.property_id
                                    USING ERRCODE = '23P01';
                            END IF;
                        END IF;
                    END IF;

                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;

                CREATE TRIGGER trg_check_inventory_hold_cross_conflict
                BEFORE INSERT OR UPDATE ON inventory_holds
                FOR EACH ROW EXECUTE FUNCTION check_inventory_hold_cross_conflict();
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_check_inventory_hold_cross_conflict ON inventory_holds;');
            DB::unprepared('DROP FUNCTION IF EXISTS check_inventory_hold_cross_conflict();');
        }

        Schema::dropIfExists('inventory_holds');
    }
};
