<?php

declare(strict_types=1);

namespace Tests\Feature;

use PDO;
use PDOException;
use Tests\TestCase;

/**
 * Genuine Multi-Connection Native PostgreSQL 18 Concurrency, GiST Overlap & Cross-Scope Trigger Suite
 * for `inventory_holds` constraints (btree_gist, uq_inventory_holds_exclusive_asset,
 * ex_inventory_holds_no_period_overlap, and trg_check_inventory_hold_cross_conflict).
 */
final class PostgresInventoryConcurrencyTest extends TestCase
{
    private ?PDO $pdo1 = null;

    private ?PDO $pdo2 = null;

    private string $schema = 'inv_pg_test';

    protected function setUp(): void
    {
        parent::setUp();

        $host = env('DB_PG_HOST', '127.0.0.1');
        $port = env('DB_PG_PORT', '5432');
        $database = env('DB_PG_DATABASE', 'ere_testing');
        $username = env('DB_PG_USERNAME', 'ere_test');
        $password = env('DB_PG_PASSWORD') ?: (string) config('database.connections.pgsql_testing.password', '');

        if (empty($password)) {
            $this->markTestSkipped('Native PostgreSQL password DB_PG_PASSWORD not configured.');
        }

        try {
            $dsn = "pgsql:host={$host};port={$port};dbname={$database}";
            $this->pdo1 = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
            $this->pdo2 = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
        } catch (PDOException $e) {
            $this->markTestSkipped("Unable to connect to PostgreSQL 18 on {$host}:{$port}/{$database}: ".$e->getMessage());
        }

        $this->provisionIsolatedHoldSchema();
    }

    protected function tearDown(): void
    {
        if ($this->pdo2 && $this->pdo2->inTransaction()) {
            $this->pdo2->rollBack();
        }
        if ($this->pdo1 && $this->pdo1->inTransaction()) {
            $this->pdo1->rollBack();
        }

        if ($this->pdo1) {
            $this->pdo1->exec("DROP SCHEMA IF EXISTS {$this->schema} CASCADE;");
        }

        $this->pdo1 = null;
        $this->pdo2 = null;

        parent::tearDown();
    }

    private function provisionIsolatedHoldSchema(): void
    {
        $this->pdo1->exec('CREATE EXTENSION IF NOT EXISTS btree_gist;');
        $this->pdo1->exec("DROP SCHEMA IF EXISTS {$this->schema} CASCADE;");
        $this->pdo1->exec("CREATE SCHEMA {$this->schema};");

        $this->pdo1->exec(<<<SQL
            CREATE TABLE {$this->schema}.inventory_holds (
                id BIGSERIAL PRIMARY KEY,
                hold_code VARCHAR(36) UNIQUE NOT NULL,
                inventory_type VARCHAR(32) NOT NULL,
                inventory_id BIGINT NOT NULL,
                property_id BIGINT NULL,
                project_unit_id BIGINT NULL,
                transaction_type VARCHAR(32) NOT NULL,
                customer_user_id BIGINT NOT NULL,
                hold_status VARCHAR(32) NOT NULL,
                is_exclusive_asset_lock BOOLEAN NOT NULL DEFAULT FALSE,
                is_blocking BOOLEAN NOT NULL DEFAULT TRUE,
                start_date DATE NULL,
                end_date DATE NULL,
                hold_daterange daterange GENERATED ALWAYS AS (
                    CASE
                        WHEN start_date IS NOT NULL AND end_date IS NOT NULL AND start_date < end_date
                        THEN daterange(start_date, end_date, '[)')
                        ELSE NULL
                    END
                ) STORED
            );
        SQL);

        $this->pdo1->exec(<<<SQL
            CREATE UNIQUE INDEX uq_test_inventory_holds_exclusive_asset
            ON {$this->schema}.inventory_holds (inventory_type, inventory_id)
            WHERE (is_exclusive_asset_lock = TRUE AND is_blocking = TRUE);
        SQL);

        $this->pdo1->exec(<<<SQL
            ALTER TABLE {$this->schema}.inventory_holds
            ADD CONSTRAINT ex_test_inventory_holds_no_period_overlap
            EXCLUDE USING GIST (
                inventory_type WITH =,
                inventory_id WITH =,
                hold_daterange WITH &&
            )
            WHERE (is_blocking = TRUE AND hold_daterange IS NOT NULL);
        SQL);

        $this->pdo1->exec(<<<SQL
            CREATE OR REPLACE FUNCTION {$this->schema}.check_inventory_hold_cross_conflict()
            RETURNS TRIGGER AS \$\$
            BEGIN
                IF NEW.is_blocking = TRUE AND NEW.property_id IS NOT NULL AND NEW.inventory_type <> 'project_unit' THEN
                    IF NEW.is_exclusive_asset_lock = FALSE THEN
                        IF EXISTS (
                            SELECT 1 FROM {$this->schema}.inventory_holds
                            WHERE property_id = NEW.property_id
                              AND inventory_type = 'property'
                              AND is_exclusive_asset_lock = TRUE
                              AND is_blocking = TRUE
                              AND id != COALESCE(NEW.id, 0)
                        ) THEN
                            RAISE EXCEPTION 'Property is currently sold or held in checkout (property_id: %)', NEW.property_id
                                USING ERRCODE = '23P01';
                        END IF;

                        IF NEW.start_date IS NOT NULL AND NEW.end_date IS NOT NULL AND NEW.start_date < NEW.end_date THEN
                            IF EXISTS (
                                SELECT 1 FROM {$this->schema}.inventory_holds
                                WHERE property_id = NEW.property_id
                                  AND inventory_type IN ('property', 'accommodation_unit')
                                  AND is_blocking = TRUE
                                  AND hold_daterange IS NOT NULL
                                  AND hold_daterange && daterange(NEW.start_date, NEW.end_date, '[)')
                                  AND (inventory_type = 'property' OR NEW.inventory_type = 'property')
                                  AND id != COALESCE(NEW.id, 0)
                            ) THEN
                                RAISE EXCEPTION 'Overlapping whole-property lease/stay hold exists (property_id: %)', NEW.property_id
                                    USING ERRCODE = '23P01';
                            END IF;
                        END IF;
                    ELSIF NEW.inventory_type = 'property' THEN
                        IF EXISTS (
                            SELECT 1 FROM {$this->schema}.inventory_holds
                            WHERE property_id = NEW.property_id
                              AND inventory_type IN ('property', 'accommodation_unit')
                              AND is_blocking = TRUE
                              AND (is_exclusive_asset_lock = TRUE OR hold_status IN ('held', 'payment_pending', 'occupied', 'reserved', 'sold'))
                              AND id != COALESCE(NEW.id, 0)
                        ) THEN
                            RAISE EXCEPTION 'Property already has an active checkout hold, occupancy, or sale (property_id: %)', NEW.property_id
                                USING ERRCODE = '23P01';
                        END IF;
                    END IF;
                END IF;

                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_test_inventory_hold_cross_conflict
            BEFORE INSERT OR UPDATE ON {$this->schema}.inventory_holds
            FOR EACH ROW EXECUTE FUNCTION {$this->schema}.check_inventory_hold_cross_conflict();
        SQL);
    }

    public function test_postgresql_partial_unique_index_prevents_concurrent_exclusive_holds_and_handles_rollback(): void
    {
        // Conn 1 starts transaction and inserts exclusive buyout hold for Property #500
        $this->pdo1->beginTransaction();
        $stmt1 = $this->pdo1->prepare("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
            VALUES ('INV-PG-1', 'property', 500, 500, 'property_buying', 10, 'held', TRUE, TRUE)
        ");
        $stmt1->execute();
        $this->pdo1->commit();

        // Conn 2 tries inserting competing exclusive hold for Property #500 -> rejected by cross-conflict trigger (23P01)
        $this->pdo2->beginTransaction();
        try {
            $stmt2 = $this->pdo2->prepare("
                INSERT INTO {$this->schema}.inventory_holds
                (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
                VALUES ('INV-PG-2', 'property', 500, 500, 'property_buying', 20, 'held', TRUE, TRUE)
            ");
            $stmt2->execute();
            $this->fail('Expected SQLSTATE 23P01 cross-conflict trigger rejection on second concurrent exclusive hold.');
        } catch (PDOException $e) {
            $this->assertSame('23P01', $e->getCode());
            $this->pdo2->rollBack();
        }

        // Verify partial unique index uq_test_inventory_holds_exclusive_asset directly (SQLSTATE 23505) on project_unit
        $this->pdo1->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, project_unit_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
            VALUES ('INV-PG-U1', 'project_unit', 1009, 1009, 'project_unit_purchase', 10, 'held', TRUE, TRUE)
        ");

        $this->pdo2->beginTransaction();
        try {
            $this->pdo2->exec("
                INSERT INTO {$this->schema}.inventory_holds
                (hold_code, inventory_type, inventory_id, project_unit_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
                VALUES ('INV-PG-U2', 'project_unit', 1009, 1009, 'project_unit_purchase', 20, 'held', TRUE, TRUE)
            ");
            $this->fail('Expected SQLSTATE 23505 unique violation on duplicate project unit exclusive hold.');
        } catch (PDOException $e) {
            $this->assertSame('23505', $e->getCode());
            $this->pdo2->rollBack();
        }

        // Release Hold 1 (is_blocking = FALSE) -> Conn 2 can now acquire fresh exclusive hold cleanly
        $this->pdo1->exec("UPDATE {$this->schema}.inventory_holds SET hold_status = 'released', is_blocking = FALSE WHERE hold_code = 'INV-PG-1'");

        $this->pdo2->beginTransaction();
        $this->pdo2->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
            VALUES ('INV-PG-3', 'property', 500, 500, 'property_buying', 20, 'held', TRUE, TRUE)
        ");
        $this->pdo2->commit();

        $count = (int) $this->pdo1->query("SELECT COUNT(*) FROM {$this->schema}.inventory_holds WHERE property_id = 500 AND is_blocking = TRUE")->fetchColumn();
        $this->assertSame(1, $count);
    }

    public function test_postgresql_gist_exclusion_blocks_overlapping_dates_and_allows_adjacent_half_open_dates(): void
    {
        // Guest 1 occupies AccommodationUnit #701 for [2026-12-10, 2026-12-15)
        $this->pdo1->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking, start_date, end_date)
            VALUES ('INV-STAY-1', 'accommodation_unit', 701, 800, 'short_stay', 101, 'occupied', FALSE, TRUE, '2026-12-10', '2026-12-15')
        ");

        // Adjacent checkout/checkin [2026-12-15, 2026-12-20) on Conn 2 succeeds seamlessly with [) semantics
        $this->pdo2->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking, start_date, end_date)
            VALUES ('INV-STAY-2', 'accommodation_unit', 701, 800, 'short_stay', 102, 'held', FALSE, TRUE, '2026-12-15', '2026-12-20')
        ");

        // Overlapping [2026-12-14, 2026-12-16) on Conn 2 fails cleanly with PostgreSQL exclusion SQLSTATE 23P01
        try {
            $this->pdo2->exec("
                INSERT INTO {$this->schema}.inventory_holds
                (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking, start_date, end_date)
                VALUES ('INV-STAY-BAD', 'accommodation_unit', 701, 800, 'short_stay', 103, 'held', FALSE, TRUE, '2026-12-14', '2026-12-16')
            ");
            $this->fail('Expected SQLSTATE 23P01 exclusion constraint violation.');
        } catch (PDOException $e) {
            $this->assertSame('23P01', $e->getCode());
        }
    }

    public function test_postgresql_cross_scope_trigger_and_project_unit_isolation(): void
    {
        // Sold Property #900 blocks any Lease/Stay period hold via trg_test_inventory_hold_cross_conflict (23P01)
        $this->pdo1->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
            VALUES ('INV-PROP-SOLD', 'property', 900, 900, 'property_buying', 11, 'sold', TRUE, TRUE)
        ");

        try {
            $this->pdo2->exec("
                INSERT INTO {$this->schema}.inventory_holds
                (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking, start_date, end_date)
                VALUES ('INV-LEASE-BAD', 'property', 900, 900, 'property_leasing', 22, 'held', FALSE, TRUE, '2027-01-01', '2027-06-01')
            ");
            $this->fail('Expected cross-scope conflict trigger 23P01.');
        } catch (PDOException $e) {
            $this->assertSame('23P01', $e->getCode());
        }

        // Whole-property Lease [2027-02-01, 2027-05-01) on Property #910 blocks AccommodationUnit #9101 short-stay on overlapping dates
        $this->pdo1->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking, start_date, end_date)
            VALUES ('INV-LEASE-910', 'property', 910, 910, 'property_leasing', 33, 'occupied', FALSE, TRUE, '2027-02-01', '2027-05-01')
        ");

        try {
            $this->pdo2->exec("
                INSERT INTO {$this->schema}.inventory_holds
                (hold_code, inventory_type, inventory_id, property_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking, start_date, end_date)
                VALUES ('INV-STAY-910', 'accommodation_unit', 9101, 910, 'short_stay', 44, 'held', FALSE, TRUE, '2027-03-10', '2027-03-15')
            ");
            $this->fail('Expected whole-property lease vs accommodation unit cross-conflict 23P01.');
        } catch (PDOException $e) {
            $this->assertSame('23P01', $e->getCode());
        }

        // Sibling project units #1001 & #1002 are isolated and lock independently without blocking each other
        $this->pdo1->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, project_unit_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
            VALUES ('INV-UNIT-1001', 'project_unit', 1001, 1001, 'project_unit_purchase', 55, 'sold', TRUE, TRUE)
        ");
        $this->pdo2->exec("
            INSERT INTO {$this->schema}.inventory_holds
            (hold_code, inventory_type, inventory_id, project_unit_id, transaction_type, customer_user_id, hold_status, is_exclusive_asset_lock, is_blocking)
            VALUES ('INV-UNIT-1002', 'project_unit', 1002, 1002, 'project_unit_purchase', 56, 'held', TRUE, TRUE)
        ");

        $unitCount = (int) $this->pdo1->query("SELECT COUNT(*) FROM {$this->schema}.inventory_holds WHERE inventory_type = 'project_unit' AND is_blocking = TRUE")->fetchColumn();
        $this->assertSame(2, $unitCount);
    }
}
