<?php

namespace App\Console\Commands\Etl;

use App\Models\MiscStockIn;
use App\Models\TransferIn;
use App\Models\TransferOut;
use Illuminate\Support\Facades\DB;

/**
 * Backfill the party on the transfer documents — supplier_id, or branch_id
 * for what is not a supplier — from the legacy BRANCHCODE.
 *
 * The stock-movement ETL had never loaded its branch map, so every migrated
 * transfer-out, transfer-in and misc stock-in carried no party at all; and
 * the party is a supplier in the first place (see resolveTransferParty).
 * Re-reads the legacy header by DOCNO and sets both columns; idempotent, and
 * touches only rows that still exist under their legacy id.
 */
class EtlLinkTransferParties extends EtlCommand
{
    protected $signature = 'etl:link-transfer-parties {--fresh : Accepted for etl:all parity; this backfill is idempotent}';

    protected $description = 'Backfill supplier_id / branch_id on transfer-outs, transfer-ins and misc stock-ins from the legacy BRANCHCODE';

    private const SOURCES = [
        ['TTO1', TransferOut::class],
        ['TTI1', TransferIn::class],
        ['TMSCI1', MiscStockIn::class],
    ];

    protected function legacyTable(): string
    {
        return 'TTO1';
    }

    protected function model(): string
    {
        return TransferOut::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadSupplierMap();
        $this->loadBranchMap();

        foreach (self::SOURCES as [$legacyTable, $model]) {
            $table = (new $model)->getTable();
            $rows = DB::connection('legacy')->select("SELECT DOCNO, BRANCHCODE FROM {$legacyTable}");

            $supplier = 0;
            $branch = 0;
            $none = 0;
            DB::transaction(function () use ($rows, $table, &$supplier, &$branch, &$none) {
                foreach ($rows as $row) {
                    $party = $this->resolveTransferParty($row->BRANCHCODE);
                    if ($party['supplier_id']) {
                        $supplier++;
                    } elseif ($party['branch_id']) {
                        $branch++;
                    } else {
                        $none++;
                    }
                    DB::table($table)->where('id', $row->DOCNO)->update($party);
                }
            });

            $this->info("{$table}: ".count($rows)." legacy rows — supplier {$supplier}, branch {$branch}, unresolved {$none}.");
        }

        return self::SUCCESS;
    }
}
