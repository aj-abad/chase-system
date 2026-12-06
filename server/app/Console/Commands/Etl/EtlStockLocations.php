<?php

namespace App\Console\Commands\Etl;

use App\Models\StockLocation;

class EtlStockLocations extends EtlCommand
{
    protected $signature = 'etl:stock-locations {--fresh : Truncate target table first}';

    protected $description = 'Migrate STKLOC from legacy SQL Server to stock_locations';

    protected function legacyTable(): string
    {
        return 'STKLOC';
    }

    protected function model(): string
    {
        return StockLocation::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'ITEMCODE';
    }

    protected function loadUserMap(): void
    {
        // No audit columns on STKLOC
    }

    protected function transformRow(object $row): array
    {
        return [
            'legacy_item_code' => $this->trimOrNull($row->ITEMCODE) ?? '',
            'legacy_location' => $this->trimOrNull($row->LOCATION) ?? '',
            'stocks' => $row->STOCKS,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
