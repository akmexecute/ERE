<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use Tests\TestCase;

/**
 * Dedicated Native PostgreSQL 18 + PostGIS 3.6+ Spatial Integration Test Suite.
 *
 * Verifies real PostGIS extension activation, SRID 4326 geography columns,
 * GiST spatial indexes, geodesic calculations (ST_Distance, ST_DWithin),
 * and application-level spatial queries against real database storage.
 */
final class PostGisSpatialIntegrationTest extends TestCase
{
    private string $connName = 'pgsql_postgis_test';

    private ?string $previousDefaultConn = null;

    private ?PDO $pdo = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePostGisAvailableOrSkip();
    }

    protected function tearDown(): void
    {
        if ($this->previousDefaultConn !== null) {
            Config::set('database.default', $this->previousDefaultConn);
            DB::setDefaultConnection($this->previousDefaultConn);
        }

        $this->pdo = null;

        parent::tearDown();
    }

    private function ensurePostGisAvailableOrSkip(): void
    {
        $host = env('DB_PG_HOST', '127.0.0.1');
        $port = env('DB_PG_PORT', '5433');
        $database = env('DB_PG_DATABASE', 'ere_testing');
        $username = env('DB_PG_USERNAME', 'ere_test');
        $password = env('DB_PG_PASSWORD') ?: (string) config('database.connections.pgsql_testing.password', '');

        if (empty($password)) {
            $this->markTestSkipped(
                'Native PostGIS verification requires authorized credentials. Set DB_PG_PASSWORD in .env.testing to run spatial tests.'
            );
        }

        try {
            $dsn = "pgsql:host={$host};port={$port};dbname={$database}";
            $this->pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 2,
            ]);

            Config::set("database.connections.{$this->connName}", [
                'driver' => 'pgsql',
                'host' => $host,
                'port' => $port,
                'database' => $database,
                'username' => $username,
                'password' => $password,
                'charset' => 'utf8',
                'prefix' => '',
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ]);

            $this->previousDefaultConn = Config::get('database.default');
            Config::set('database.default', $this->connName);
            DB::setDefaultConnection($this->connName);

            // Verify PostGIS extension is actually active in this database
            $hasPostgis = (bool) $this->pdo->query("SELECT 1 FROM pg_extension WHERE extname = 'postgis'")->fetchColumn();
            if (! $hasPostgis) {
                $this->markTestSkipped("PostgreSQL connected on port {$port}, but PostGIS extension is not active in '{$database}'.");
            }
        } catch (PDOException $e) {
            $this->markTestSkipped("PostgreSQL connection failed on {$host}:{$port} ({$e->getMessage()}). Skipping native PostGIS tests.");
        }
    }

    public function test_postgis_extension_version_and_capabilities(): void
    {
        $versionInfo = (string) $this->pdo->query('SELECT PostGIS_Full_Version()')->fetchColumn();

        $this->assertNotEmpty($versionInfo);
        $this->assertStringContainsString('POSTGIS=', $versionInfo);
        $this->assertStringContainsString('GEOS=', $versionInfo);
        $this->assertStringContainsString('PROJ=', $versionInfo);

        $majorVersion = (string) $this->pdo->query("SELECT substring(postgis_lib_version() from '^([0-9]+)')::integer")->fetchColumn();
        $this->assertGreaterThanOrEqual(3, (int) $majorVersion, 'PostGIS major version must be 3 or higher.');
    }

    public function test_spatial_point_generation_and_srid_4326_verification(): void
    {
        // Coordinates for Meskel Square, Addis Ababa: 38.7610° E, 9.0102° N
        $stmt = $this->pdo->query('
            SELECT 
                ST_SRID(ST_SetSRID(ST_MakePoint(38.7610, 9.0102), 4326)::geometry) as geom_srid,
                ST_AsText(ST_SetSRID(ST_MakePoint(38.7610, 9.0102), 4326)::geography) as wkt,
                ST_X(ST_SetSRID(ST_MakePoint(38.7610, 9.0102), 4326)::geometry) as longitude,
                ST_Y(ST_SetSRID(ST_MakePoint(38.7610, 9.0102), 4326)::geometry) as latitude
        ');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertSame(4326, (int) $row['geom_srid']);
        $this->assertStringContainsString('POINT(38.761 9.0102)', $row['wkt']);
        $this->assertEqualsWithDelta(38.7610, (float) $row['longitude'], 0.0001);
        $this->assertEqualsWithDelta(9.0102, (float) $row['latitude'], 0.0001);
    }

    public function test_geodesic_distance_calculation_between_addis_ababa_landmarks(): void
    {
        // Landmark 1: Bole Medhanialem Cathedral (8.9972° N, 38.7868° E)
        // Landmark 2: Kazanchis UNECA Headquarters (9.0152° N, 38.7712° E)
        $stmt = $this->pdo->query('
            SELECT ST_Distance(
                ST_SetSRID(ST_MakePoint(38.7868, 8.9972), 4326)::geography,
                ST_SetSRID(ST_MakePoint(38.7712, 9.0152), 4326)::geography
            ) as distance_meters
        ');
        $distance = (float) $stmt->fetchColumn();

        // True geodesic distance is approximately 2.6 km to 2.9 km
        $this->assertGreaterThan(2500, $distance);
        $this->assertLessThan(3000, $distance);
    }

    public function test_spatial_radius_filtering_with_st_dwithin(): void
    {
        $centerLng = 38.7524635;
        $centerLat = 9.0191936; // Addis Ababa Center

        // Point Near: 500 meters away
        // Point Far: 25 kilometers away (e.g., Debre Zeyit / Bishoftu direction)
        $stmt = $this->pdo->query("
            SELECT 
                ST_DWithin(
                    ST_SetSRID(ST_MakePoint(38.7525, 9.0230), 4326)::geography,
                    ST_SetSRID(ST_MakePoint({$centerLng}, {$centerLat}), 4326)::geography,
                    1000
                ) as is_near,
                ST_DWithin(
                    ST_SetSRID(ST_MakePoint(38.9800, 8.7500), 4326)::geography,
                    ST_SetSRID(ST_MakePoint({$centerLng}, {$centerLat}), 4326)::geography,
                    1000
                ) as is_far
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertTrue((bool) $row['is_near'], 'Point 500m away must be within 1000m radius.');
        $this->assertFalse((bool) $row['is_far'], 'Point 25km away must NOT be within 1000m radius.');
    }

    public function test_locations_table_spatial_columns_and_seeded_hierarchy(): void
    {
        // Query locations populated by EthiopianLocationsSeeder
        $stmt = $this->pdo->query('
            SELECT code, name_en, ST_AsText(center_point) as point_wkt, latitude, longitude
            FROM locations 
            WHERE center_point IS NOT NULL 
            ORDER BY code
        ');
        $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($locations, 'Seeded locations must have populated center_point PostGIS geography.');

        $bole = collect($locations)->firstWhere('code', 'BOLE');
        $this->assertNotNull($bole);
        $this->assertStringContainsString('POINT(38.789 8.9894)', $bole['point_wkt']);

        // Execute spatial query: Find all locations within 10 km of Addis Ababa Center
        $proximityStmt = $this->pdo->query('
            SELECT code, name_en, 
                   ST_Distance(center_point, ST_SetSRID(ST_MakePoint(38.7524635, 9.0191936), 4326)::geography) as dist
            FROM locations 
            WHERE center_point IS NOT NULL 
              AND ST_DWithin(center_point, ST_SetSRID(ST_MakePoint(38.7524635, 9.0191936), 4326)::geography, 10000)
            ORDER BY dist
        ');
        $nearby = $proximityStmt->fetchAll(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($nearby);
        $nearbyCodes = array_column($nearby, 'code');
        $this->assertContains('AA', $nearbyCodes);
    }

    public function test_properties_spatial_insertion_and_gist_index_usage(): void
    {
        // Insert a test property with real PostGIS geography point
        $user = User::first();
        if (! $user) {
            $user = User::create([
                'first_name' => 'Spatial',
                'last_name' => 'Tester',
                'email' => 'spatial_test_'.uniqid().'@example.com',
                'password' => bcrypt('Password123!'),
                'phone' => '+251911998877',
            ]);
        }

        $propertyId = DB::table('properties')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-GIS-'.strtoupper(bin2hex(random_bytes(4))),
            'title_en' => 'PostGIS Verified Bole Apartment',
            'description_en' => 'Test property with native geography coordinates.',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'city_id' => 1,
            'latitude' => 8.9894,
            'longitude' => 38.7890,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Populate geography coordinates
        $this->pdo->prepare('
            UPDATE properties 
            SET coordinates = ST_SetSRID(ST_MakePoint(38.7890, 8.9894), 4326)::geography 
            WHERE id = ?
        ')->execute([$propertyId]);

        // Retrieve and verify coordinates
        $row = $this->pdo->query("
            SELECT id, property_code, ST_AsText(coordinates) as coords_wkt,
                   ST_Distance(coordinates, ST_SetSRID(ST_MakePoint(38.7890, 8.9894), 4326)::geography) as dist_to_self
            FROM properties 
            WHERE id = {$propertyId}
        ")->fetch(PDO::FETCH_ASSOC);

        $this->assertNotNull($row);
        $this->assertStringContainsString('POINT(38.789 8.9894)', $row['coords_wkt']);
        $this->assertEqualsWithDelta(0.0, (float) $row['dist_to_self'], 0.001);

        // Verify index definition exists for properties.coordinates
        $indexStmt = $this->pdo->query("
            SELECT indexdef 
            FROM pg_indexes 
            WHERE tablename = 'properties' AND indexname = 'idx_properties_coordinates_gist'
        ");
        $indexDef = (string) $indexStmt->fetchColumn();

        $this->assertStringContainsString('USING gist (coordinates)', $indexDef);
    }

    public function test_all_expected_gist_indexes_exist_in_database(): void
    {
        $expectedIndexes = [
            'locations' => [
                'idx_locations_center_point_gist',
                'idx_locations_boundary_gist',
            ],
            'properties' => [
                'idx_properties_coordinates_gist',
                'idx_properties_parcel_polygon_gist',
            ],
            'development_projects' => [
                'idx_development_projects_boundary_gist',
            ],
        ];

        foreach ($expectedIndexes as $table => $indexes) {
            foreach ($indexes as $indexName) {
                $stmt = $this->pdo->prepare("
                    SELECT 1 FROM pg_indexes 
                    WHERE schemaname = 'public' AND tablename = ? AND indexname = ?
                ");
                $stmt->execute([$table, $indexName]);
                $exists = (bool) $stmt->fetchColumn();

                $this->assertTrue(
                    $exists,
                    "Expected GiST spatial index '{$indexName}' on table '{$table}' was not found in pg_indexes."
                );
            }
        }
    }
}
