<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Forward-only corrective migration to safely restore PostGIS geography columns
 * and GiST indexes on databases where previous migrations ran without PostGIS.
 */
return new class extends Migration
{
    public function up(): void
    {
        $conn = Schema::getConnection();
        if ($conn->getDriverName() !== 'pgsql') {
            return;
        }

        $hasPostgis = (bool) $conn->selectOne("SELECT 1 FROM pg_available_extensions WHERE name = 'postgis'");
        if (! $hasPostgis) {
            throw new RuntimeException(
                'PostGIS extension is required to restore spatial columns on PostgreSQL but is not installed on this server.'
            );
        }

        $conn->statement('CREATE EXTENSION IF NOT EXISTS postgis;');

        // 1. Restore locations spatial columns & GiST indexes
        if (Schema::hasTable('locations')) {
            $hasCenterPoint = (bool) $conn->selectOne("
                SELECT 1 FROM information_schema.columns 
                WHERE table_schema = 'public' AND table_name = 'locations' AND column_name = 'center_point'
            ");
            if (! $hasCenterPoint) {
                $conn->statement('ALTER TABLE locations ADD COLUMN center_point GEOGRAPHY(Point, 4326);');
            }

            $hasBoundary = (bool) $conn->selectOne("
                SELECT 1 FROM information_schema.columns 
                WHERE table_schema = 'public' AND table_name = 'locations' AND column_name = 'boundary'
            ");
            if (! $hasBoundary) {
                $conn->statement('ALTER TABLE locations ADD COLUMN boundary GEOGRAPHY(MultiPolygon, 4326);');
            }

            // Backfill center_point from existing lat/lng
            $conn->statement('
                UPDATE locations 
                SET center_point = ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography 
                WHERE center_point IS NULL AND longitude IS NOT NULL AND latitude IS NOT NULL
            ');

            $conn->statement('CREATE INDEX IF NOT EXISTS idx_locations_center_point_gist ON locations USING GIST (center_point);');
            $conn->statement('CREATE INDEX IF NOT EXISTS idx_locations_boundary_gist ON locations USING GIST (boundary);');
        }

        // 2. Restore properties spatial columns & GiST indexes
        if (Schema::hasTable('properties')) {
            $hasCoords = (bool) $conn->selectOne("
                SELECT 1 FROM information_schema.columns 
                WHERE table_schema = 'public' AND table_name = 'properties' AND column_name = 'coordinates'
            ");
            if (! $hasCoords) {
                $conn->statement('ALTER TABLE properties ADD COLUMN coordinates GEOGRAPHY(Point, 4326);');
            }

            $hasParcel = (bool) $conn->selectOne("
                SELECT 1 FROM information_schema.columns 
                WHERE table_schema = 'public' AND table_name = 'properties' AND column_name = 'parcel_polygon'
            ");
            if (! $hasParcel) {
                $conn->statement('ALTER TABLE properties ADD COLUMN parcel_polygon GEOGRAPHY(Polygon, 4326);');
            }

            // Backfill coordinates from existing lat/lng
            $conn->statement('
                UPDATE properties 
                SET coordinates = ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography 
                WHERE coordinates IS NULL AND longitude IS NOT NULL AND latitude IS NOT NULL
            ');

            $conn->statement('CREATE INDEX IF NOT EXISTS idx_properties_coordinates_gist ON properties USING GIST (coordinates);');
            $conn->statement('CREATE INDEX IF NOT EXISTS idx_properties_parcel_polygon_gist ON properties USING GIST (parcel_polygon);');
        }

        // 3. Restore development_projects spatial columns & GiST indexes
        if (Schema::hasTable('development_projects')) {
            $hasDevBoundary = (bool) $conn->selectOne("
                SELECT 1 FROM information_schema.columns 
                WHERE table_schema = 'public' AND table_name = 'development_projects' AND column_name = 'boundary'
            ");
            if (! $hasDevBoundary) {
                $conn->statement('ALTER TABLE development_projects ADD COLUMN boundary GEOGRAPHY(MultiPolygon, 4326);');
            }

            $conn->statement('CREATE INDEX IF NOT EXISTS idx_development_projects_boundary_gist ON development_projects USING GIST (boundary);');
        }
    }

    public function down(): void
    {
        $conn = Schema::getConnection();
        if ($conn->getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('development_projects')) {
            $conn->statement('DROP INDEX IF EXISTS idx_development_projects_boundary_gist;');
            $conn->statement('ALTER TABLE development_projects DROP COLUMN IF EXISTS boundary;');
        }

        if (Schema::hasTable('properties')) {
            $conn->statement('DROP INDEX IF EXISTS idx_properties_coordinates_gist;');
            $conn->statement('DROP INDEX IF EXISTS idx_properties_parcel_polygon_gist;');
            $conn->statement('ALTER TABLE properties DROP COLUMN IF EXISTS coordinates;');
            $conn->statement('ALTER TABLE properties DROP COLUMN IF EXISTS parcel_polygon;');
        }

        if (Schema::hasTable('locations')) {
            $conn->statement('DROP INDEX IF EXISTS idx_locations_center_point_gist;');
            $conn->statement('DROP INDEX IF EXISTS idx_locations_boundary_gist;');
            $conn->statement('ALTER TABLE locations DROP COLUMN IF EXISTS center_point;');
            $conn->statement('ALTER TABLE locations DROP COLUMN IF EXISTS boundary;');
        }
    }
};
