<?php

namespace App\Console\Commands\Etl;

use App\Models\ValuePoint;
use Illuminate\Support\Facades\DB;

/**
 * Skeleton ETL for VPTS1 → value_points and VPTS2 → value_point_items.
 *
 * The legacy VPTS1/VPTS2 tables have no documented schema and are likely empty.
 * This command exists as infrastructure for when the legacy DB schema is confirmed
 * and data needs to be migrated. Update transformRow() once column names are known.
 */
class EtlValuePoints extends EtlCommand
{
    protected $signature = 'etl:value-points {--fresh : Truncate target table first}';

    protected $description = 'Migrate VPTS1/VPTS2 from legacy SQL Server to value_points/value_point_items (skeleton)';

    public function handle(): int
    {
        if (! $this->legacyTableExists($this->legacyTable())) {
            $this->info("Legacy table {$this->legacyTable()} not present — skipping.");

            return self::SUCCESS;
        }

        return parent::handle();
    }

    protected function legacyTable(): string
    {
        return 'VPTS1';
    }

    protected function model(): string
    {
        return ValuePoint::class;
    }

    protected function transformRow(object $row): array
    {
        // Skeleton: column names unknown until legacy DB schema is queried.
        // Return empty to skip all rows for now.
        return [];
    }

    private function legacyTableExists(string $table): bool
    {
        $row = DB::connection($this->legacyConnection)->selectOne(
            'SELECT 1 AS present FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = ?',
            [$table]
        );

        return $row !== null;
    }
}
